<?php
$serviceCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM service_list WHERE status = ?', [1])['cnt'] ?? 0);
$babysitterCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM babysitter_list WHERE status = ?', [1])['cnt'] ?? 0);
$pendingCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM enrollment_list WHERE status = ?', [0])['cnt'] ?? 0);
$confirmedCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM enrollment_list WHERE status = ?', [1])['cnt'] ?? 0);
?>
<h1>Welcome to <?= e($_settings->info('name')) ?></h1>
<hr class="border-info">
<div class="row">
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-th-list"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Service List</span>
                <span class="info-box-number text-right"><?= $serviceCount ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-dark elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Babysitters List</span>
                <span class="info-box-number text-right"><?= $babysitterCount ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-secondary elevation-1"><i class="fas fa-file-alt"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Pending Enrollee</span>
                <span class="info-box-number text-right"><?= $pendingCount ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-primary elevation-1"><i class="fas fa-file-alt"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Confirmed Enrollee</span>
                <span class="info-box-number text-right"><?= $confirmedCount ?></span>
            </div>
        </div>
    </div>
</div>
