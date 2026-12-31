<?php
require_once dirname(__DIR__, 2) . '/config.php';
require_auth_html();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = isset($_GET['status']) ? (int)$_GET['status'] : 0;
?>
<div class="container-fluid">
    <form action="" id="update_status_form">
        <input type="hidden" name="id" value="<?= $id > 0 ? $id : '' ?>">
        <div class="form-group">
            <label for="status" class="control-label text-navy">Status</label>
            <select name="status" id="status" class="form-control form-control-border" required>
                <option value="0" <?= $status === 0 ? 'selected' : '' ?>>Pending</option>
                <option value="1" <?= $status === 1 ? 'selected' : '' ?>>Confirmed</option>
            </select>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#update_status_form').submit(function(e){
            e.preventDefault()
            var _this = $(this)
            $('.pop-msg').remove()
            start_loader()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            $.ajax({
                url:_base_url_+"classes/Master.php?f=update_status",
                method:"POST",
                data:_this.serialize(),
                dataType:"json",
                error:function(err){
                    console.log(err)
                    alert_toast("An error occurred while saving the data.", "error")
                    end_loader()
                },
                success:function(resp){
                    if(resp.status == 'success'){
                        location.reload()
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
