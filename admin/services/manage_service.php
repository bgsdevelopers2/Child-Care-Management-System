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
<div class="container-fluid">
    <form action="" id="service-form">
        <input type="hidden" name="id" value="<?= !empty($service['id']) ? (int)$service['id'] : '' ?>">
        <div class="form-group">
            <label for="name" class="control-label">Name</label>
            <input type="text" name="name" id="name" class="form-control form-control-border" placeholder="Service Name" value="<?= e($service['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="description" class="control-label">Description</label>
            <textarea rows="3" name="description" id="description" class="form-control form-control-border summernote" placeholder="Write the service description here." required><?= isset($service['description']) ? e(html_entity_decode((string)$service['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '' ?></textarea>
        </div>
        <div class="form-group">
            <label for="status" class="control-label">Status</label>
            <select name="status" id="status" class="form-control form-control-border" required>
                <option value="1" <?= (!isset($service['status']) || (int)$service['status'] === 1) ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (isset($service['status']) && (int)$service['status'] === 0) ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#uni_modal #service-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_service",
                data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                dataType: 'json',
                error:function(err){
                    console.log(err)
                    alert_toast("An error occurred", 'error');
                    end_loader();
                },
                success:function(resp){
                    if(resp.status == 'success'){
                        location.reload();
                    }else if(!!resp.msg){
                        el.addClass("alert-danger")
                        el.text(resp.msg)
                        _this.prepend(el)
                    }else{
                        el.addClass("alert-danger")
                        el.text("An error occurred due to unknown reason.")
                        _this.prepend(el)
                    }
                    el.show('slow')
                    end_loader();
                }
            })
        })
    })
</script>
