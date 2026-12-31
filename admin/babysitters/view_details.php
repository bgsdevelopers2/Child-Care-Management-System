<?php
require_once dirname(__DIR__, 2) . '/config.php';
require_auth_html();

$bs = [];
$meta = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $row = $conn->fetchOne('SELECT id, code, fullname, status, date_updated FROM babysitter_list WHERE id = ? LIMIT 1', [$id]);
    if ($row) {
        $bs = $row;
        $metaRows = $conn->fetchAll('SELECT meta_field, meta_value FROM babysitter_details WHERE babysitter_id = ?', [$id]);
        foreach ($metaRows as $m) {
            $meta[$m['meta_field']] = $m['meta_value'];
        }
    }
}
?>
<style>
    #uni_modal .modal-footer{
        display:none !important;
    }
    #bs-img-modal{
        width:10em;
        height:10em;
        object-fit:cover;
        object-position:center center;
    }
</style>
<div class="container-fluid">
    <?php if (empty($bs)): ?>
        <div class="alert alert-warning">Babysitter not found.</div>
    <?php else:
        $imgVersion = !empty($bs['date_updated']) ? '?v=' . strtotime((string)$bs['date_updated']) : '';
        $imgSrc = validate_image("uploads/babysitters/{$bs['id']}.png" . $imgVersion);
    ?>
    <div class="row">
        <div class="col-md-3">
            <center>
                <img id="bs-img-modal" src="<?= e($imgSrc) ?>" alt="BS Image" class="bg-gradient-dark">
            </center>
        </div>
        <div class="col-md-9">
            <dl>
                <dt class="text-primary">Babysitter's Code</dt>
                <dd class="pl-4"><?= e($bs['code'] ?? '') ?></dd>
                <dt class="text-primary">Fullname</dt>
                <dd class="pl-4"><?= e($bs['fullname'] ?? '') ?></dd>
                <dt class="text-primary">Gender</dt>
                <dd class="pl-4"><?= e($meta['gender'] ?? '') ?></dd>
                <dt class="text-primary">Email</dt>
                <dd class="pl-4"><?= e($meta['email'] ?? '') ?></dd>
                <dt class="text-primary">Contact #</dt>
                <dd class="pl-4"><?= e($meta['contact'] ?? '') ?></dd>
                <dt class="text-primary">Address</dt>
                <dd class="pl-4"><?= e($meta['address'] ?? '') ?></dd>
                <dt class="text-primary">Skills</dt>
                <dd class="pl-4"><?= e($meta['skills'] ?? '') ?></dd>
                <dt class="text-primary">Year of Experience</dt>
                <dd class="pl-4"><?= e($meta['years_experience'] ?? '') ?></dd>
                <dt class="text-primary">Achievements</dt>
                <dd class="pl-4"><?= e($meta['achievement'] ?? '') ?></dd>
                <dt class="text-primary">Other Information</dt>
                <dd class="pl-4"><?= e($meta['other'] ?? '') ?></dd>
            </dl>
        </div>
    </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-12 text-right">
            <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
        </div>
    </div>
</div>
