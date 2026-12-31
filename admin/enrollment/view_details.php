<?php
require_once dirname(__DIR__, 2) . '/config.php';
require_auth_html();

$enrollment = [];
$meta = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $row = $conn->fetchOne('SELECT id, code, child_fullname, parent_fullname, status, date_created FROM enrollment_list WHERE id = ? LIMIT 1', [$id]);
    if ($row) {
        $enrollment = $row;
        $metaRows = $conn->fetchAll('SELECT meta_field, meta_value FROM enrollment_details WHERE enrollment_id = ?', [$id]);
        foreach ($metaRows as $m) {
            $meta[$m['meta_field']] = $m['meta_value'];
        }
    }
}
?>
<style>
    #uni_modal .modal-footer{
        display:none;
    }
</style>
<div class="container-fluid">
    <?php if (empty($enrollment)): ?>
        <div class="alert alert-warning">Enrollment record not found.</div>
    <?php else: ?>
    <div id="outprint">
        <div class="text-muted">Enrollment Code</div>
        <h4><b><?= e($enrollment['code']) ?></b></h4>
        <hr class="bg-navy">
        <div class="row">
            <div class="col-md-6">
                <fieldset>
                    <legend class="text-navy">Child's Information</legend>
                    <dl>
                        <dt class="text-muted">Full Name</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($enrollment['child_fullname']) ?></dd>
                        <dt class="text-muted">Gender</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($meta['gender'] ?? '') ?></dd>
                        <dt class="text-muted">Birthday</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= !empty($meta['child_dob']) ? e(date('M d, Y', strtotime((string)$meta['child_dob']))) : '' ?></dd>
                    </dl>
                </fieldset>
            </div>
            <div class="col-md-6">
                <fieldset>
                    <legend class="text-navy">Parent/Guardian's Information</legend>
                    <dl>
                        <dt class="text-muted">Full Name</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($enrollment['parent_fullname']) ?></dd>
                        <dt class="text-muted">Contact #</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($meta['parent_contact'] ?? '') ?></dd>
                        <dt class="text-muted">Email</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($meta['parent_email'] ?? '') ?></dd>
                        <dt class="text-muted">Address</dt>
                        <dd class="pl-4 fs-4 fw-bold"><?= e($meta['address'] ?? '') ?></dd>
                    </dl>
                </fieldset>
            </div>
        </div>
        <hr class="bg-navy">
        <div class="text-muted">Status</div>
        <div class="pl-4">
            <?php if ((int)$enrollment['status'] === 1): ?>
                <span class="badge badge-primary badge-pill">Confirmed</span>
            <?php else: ?>
                <span class="badge badge-secondary badge-pill">Pending</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="rounded-0 text-center mt-3">
        <button class="btn btn-sm btn-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
        <button class="btn btn-dark btn-flat btn-sm" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
    </div>
    <?php endif; ?>
</div>
<script>
    $(function(){
        $('#print').click(function(){
            var _h = $("head").clone()
            var _p = $('#outprint').clone()
            var el = $("<div>")
            start_loader()
            $('script').each(function(){
                if($(this).attr('src') && _h.find('script[src="'+$(this).attr('src')+'"]').length <= 0){
                    _h.append($(this).clone())
                }
            })
            _h.find('title').text("Enrollment's Details - Print View")
            _p.prepend("<hr class='border-navy bg-navy'>")
            _p.prepend("<div class='mx-5 py-4'><h1 class='text-center'>Enrollment Details</h1>"
                        +"<h5 class='text-center'>" + <?= json_encode((string)($enrollment['code'] ?? '')) ?> + "</h5></div>")
            _p.prepend("<img src='" + <?= json_encode(validate_image($_settings->info('logo'))) ?> + "' id='print-logo' />")
            el.append(_h)
            el.append(_p)

            var nw = window.open("","_blank","height=800,width=1200,left=200")
            nw.document.write(el.html())
            nw.document.close()
            setTimeout(()=>{
                nw.print()
                setTimeout(() => {
                    nw.close()
                    end_loader()
                }, 300);
            },300)
        })
    })
</script>
