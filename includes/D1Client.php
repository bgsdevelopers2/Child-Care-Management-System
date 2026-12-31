<?php
/**
 * Cloudflare D1 (SQLite) REST API Client.
 * Supports parameterized `?` queries, atomic `batch()`, `ping()`,
 * cURL primary transport and TLS `file_get_contents()` stream fallback.
 */

require_once __DIR__ . '/env.php';

class D1Result
{
    public array $rows = [];
    public int $num_rows = 0;
    public int|string $insert_id = 0;
    public int $changes = 0;
    private int $cursor = 0;

    public function __construct(array $rows = [], int|string $insertId = 0, int $changes = 0)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
        $this->insert_id = $insertId;
        $this->changes = $changes;
    }

    public function fetch_assoc(): ?array
    {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetch_array(): ?array
    {
        return $this->fetch_assoc();
    }

    public function fetchAll(): array
    {
        return $this->rows;
    }

    public function reset(): void
    {
        $this->cursor = 0;
    }
}

class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int $timeout;

    public string $error = '';
    public int|string $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(?string $accountId = null, ?string $apiToken = null, ?string $databaseId = null, int $timeout = 20)
    {
        $this->accountId = $accountId ?? cf_env('ACCOUNT_ID');
        $this->apiToken = $apiToken ?? cf_env('API_TOKEN');
        $this->databaseId = $databaseId ?? cf_env('D1_DATABASE_ID');
        $this->timeout = $timeout;

        if ($this->accountId !== '' && $this->databaseId !== '') {
            $this->endpoint = sprintf(
                'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
                rawurlencode($this->accountId),
                rawurlencode($this->databaseId)
            );
        } else {
            $this->endpoint = '';
        }
    }

    public function isConfigured(): bool
    {
        return $this->accountId !== '' && $this->apiToken !== '' && $this->databaseId !== '';
    }

    /**
     * Execute a single parameterized SQL query against Cloudflare D1.
     */
    public function query(string $sql, array $params = []): D1Result|false
    {
        $this->error = '';
        $this->insert_id = 0;
        $this->affected_rows = 0;

        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = $this->normalizeParams($params);
        }

        $decoded = $this->request($payload);
        if ($decoded === false) {
            return false;
        }

        $first = $decoded['result'][0] ?? [];
        $rows = is_array($first['results'] ?? null) ? $first['results'] : [];
        $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];

        $insertId = $meta['last_row_id'] ?? 0;
        $changes = (int)($meta['changes'] ?? 0);

        $this->insert_id = $insertId;
        $this->affected_rows = $changes;

        return new D1Result($rows, $insertId, $changes);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $res = $this->query($sql, $params);
        if ($res === false) {
            return null;
        }
        return $res->fetch_assoc();
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->query($sql, $params);
        if ($res === false) {
            return [];
        }
        return $res->fetchAll();
    }

    public function execute(string $sql, array $params = []): bool
    {
        return $this->query($sql, $params) !== false;
    }

    /**
     * Execute multiple parameterized statements atomically using Cloudflare D1 batching.
     *
     * @param array<int, array{sql: string, params?: array}> $statements
     * @return array<int, D1Result>|false
     */
    public function batch(array $statements): array|false
    {
        $this->error = '';
        $this->insert_id = 0;
        $this->affected_rows = 0;

        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            $item = ['sql' => (string)$stmt['sql']];
            if (!empty($stmt['params'])) {
                $item['params'] = $this->normalizeParams($stmt['params']);
            }
            $batchPayload[] = $item;
        }

        $decoded = $this->request(['batch' => $batchPayload]);
        if ($decoded === false) {
            return false;
        }

        $results = [];
        $totalChanges = 0;
        foreach ($decoded['result'] ?? [] as $entry) {
            $rows = is_array($entry['results'] ?? null) ? $entry['results'] : [];
            $meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
            $insertId = $meta['last_row_id'] ?? 0;
            $changes = (int)($meta['changes'] ?? 0);
            $totalChanges += $changes;
            if ($insertId) {
                $this->insert_id = $insertId;
            }
            $results[] = new D1Result($rows, $insertId, $changes);
        }
        $this->affected_rows = $totalChanges;

        return $results;
    }

    /**
     * Execute raw multi-statement SQL script (e.g. schema.sql without params).
     */
    public function execScript(string $sql): bool
    {
        $this->error = '';
        $decoded = $this->request(['sql' => $sql]);
        return $decoded !== false;
    }

    public function ping(): bool
    {
        $row = $this->fetchOne('SELECT 1 AS ok');
        return is_array($row) && (int)($row['ok'] ?? 0) === 1;
    }

    private function normalizeParams(array $params): array
    {
        $normalized = [];
        foreach (array_values($params) as $val) {
            if (is_bool($val)) {
                $normalized[] = $val ? 1 : 0;
            } elseif ($val === null || is_int($val) || is_float($val) || is_string($val)) {
                $normalized[] = $val;
            } else {
                $normalized[] = (string)$val;
            }
        }
        return $normalized;
    }

    private function request(array $payload): array|false
    {
        if (!$this->isConfigured()) {
            $this->error = 'Cloudflare D1 credentials are not configured.';
            return false;
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            $this->error = 'Failed to encode D1 request JSON.';
            return false;
        }

        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        ];

        $rawResponse = false;
        $httpCode = 0;

        if (function_exists('curl_init') && extension_loaded('curl')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $rawResponse = curl_exec($ch);
            if ($rawResponse === false) {
                $this->error = 'D1 cURL error: ' . curl_error($ch);
                curl_close($ch);
                return false;
            }
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            // TLS file_get_contents stream fallback when cURL extension is unavailable
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers) . "\r\n",
                    'content' => $body,
                    'timeout' => $this->timeout,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);

            $rawResponse = @file_get_contents($this->endpoint, false, $context);
            if ($rawResponse === false) {
                $lastErr = error_get_last();
                $this->error = 'D1 HTTP stream error: ' . ($lastErr['message'] ?? 'Connection failed');
                return false;
            }
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $hdr) {
                    if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdr, $m)) {
                        $httpCode = (int)$m[1];
                    }
                }
            }
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            $this->error = "D1 invalid JSON response (HTTP {$httpCode}).";
            return false;
        }

        if (empty($decoded['success']) || $httpCode >= 400) {
            $errMsg = 'D1 query failed';
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                $msgs = array_map(fn($e) => $e['message'] ?? json_encode($e), $decoded['errors']);
                $errMsg = implode('; ', $msgs);
            }
            $this->error = $errMsg;
            return false;
        }

        return $decoded;
    }
}
