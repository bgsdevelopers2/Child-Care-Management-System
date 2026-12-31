<?php
require_once dirname(__DIR__, 2) . '/config.php';
require_admin_html();

$service = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $row = $conn->fetchOne('SELECT id, name, description, status FROM service_list WHERE id = ? LIMIT 1', [$id]);
    if ($row) {
        $service = $row;
    }
}
?>
<style>
    #uni_modal .modal-footer{
        display:none !important;
    }
</style>
<div class="container-fluid">
    <?php if (empty($service)): ?>
        <div class="alert alert-warning">Service not found.</div>
    <?php else: ?>
    <dl>
        <dt class="text-muted">Name</dt>
        <dd class="pl-4 fs-4 fw-bold"><?= e($service['name']) ?></dd>
        <dt class="text-muted">Description</dt>
        <dd class="pl-4">
            <div class=""><small><?= sanitize_rich_html(html_entity_decode((string)$service['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></small></div>
        </dd>
        <dt class="text-muted">Status</dt>
        <dd class="pl-4">
            <?php if ((int)$service['status'] === 1): ?>
                <span class="badge badge-success badge-pill">Active</span>
            <?php else: ?>
                <span class="badge badge-secondary badge-pill">Inactive</span>
            <?php endif; ?>
        </dd>
    </dl>
    <?php endif; ?>
    <div class="col-12 text-right">
        <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
    </div>
</div>
