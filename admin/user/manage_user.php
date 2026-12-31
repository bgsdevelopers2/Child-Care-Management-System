<?php
$meta = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $row = $conn->fetchOne('SELECT id, firstname, middlename, lastname, username, avatar, type, status FROM users WHERE id = ? LIMIT 1', [$id]);
    if ($row) {
        $meta = $row;
    }
}
?>
<?php if ($_settings->chk_flashdata('success')): ?>
<script>
	$(function(){
		alert_toast(<?= json_encode((string)$_settings->flashdata('success')) ?>, 'success');
	});
</script>
<?php endif; ?>
<div class="card card-outline card-primary">
	<div class="card-body">
		<div class="container-fluid">
			<div id="msg"></div>
			<form action="" id="manage-user">
				<input type="hidden" name="id" value="<?= !empty($meta['id']) ? (int)$meta['id'] : '' ?>">
				<div class="form-group col-md-6">
					<label for="firstname">First Name</label>
					<input type="text" name="firstname" id="firstname" class="form-control" value="<?= e($meta['firstname'] ?? '') ?>" required>
				</div>
				<div class="form-group col-md-6">
					<label for="lastname">Last Name</label>
					<input type="text" name="lastname" id="lastname" class="form-control" value="<?= e($meta['lastname'] ?? '') ?>" required>
				</div>
				<div class="form-group col-md-6">
					<label for="username">Username</label>
					<input type="text" name="username" id="username" class="form-control" value="<?= e($meta['username'] ?? '') ?>" required autocomplete="off">
				</div>
				<div class="form-group col-md-6">
					<label for="password">Password</label>
					<input type="password" name="password" id="password" class="form-control" value="" autocomplete="off" <?= !empty($meta['id']) ? '' : 'required' ?>>
                    <?php if (!empty($meta['id'])): ?>
					<small class="text-info"><i>Leave this blank if you don't want to change the password.</i></small>
                    <?php endif; ?>
				</div>
				<div class="form-group col-md-6">
					<label for="type">User Type</label>
					<select name="type" id="type" class="custom-select" required>
						<option value="1" <?= (isset($meta['type']) && (int)$meta['type'] === 1) ? 'selected' : '' ?>>Administrator</option>
						<option value="2" <?= (!isset($meta['type']) || (int)$meta['type'] === 2) ? 'selected' : '' ?>>Staff</option>
					</select>
				</div>
				<div class="form-group col-md-6">
					<label for="customFile" class="control-label">Avatar</label>
					<div class="custom-file">
		              <input type="file" class="custom-file-input rounded-circle" id="customFile" name="img" accept="image/png,image/jpeg" onchange="displayImg(this,$(this))">
		              <label class="custom-file-label" for="customFile">Choose file</label>
		            </div>
				</div>
				<div class="form-group col-md-6 d-flex justify-content-center">
					<img src="<?= e(validate_image($meta['avatar'] ?? '')) ?>" alt="Avatar" id="cimg" class="img-fluid img-thumbnail">
				</div>
			</form>
		</div>
	</div>
	<div class="card-footer">
		<div class="col-md-12">
			<div class="row">
				<button class="btn btn-sm btn-primary mr-2" form="manage-user">Save</button>
				<a class="btn btn-sm btn-secondary" href="./?page=user/list">Cancel</a>
			</div>
		</div>
	</div>
</div>
<style>
	img#cimg{
		height: 15vh;
		width: 15vh;
		object-fit: cover;
		border-radius: 100% 100%;
	}
</style>
<script>
	$(function(){
		$('.select2').select2({
			width:'resolve'
		})
	})
	function displayImg(input,_this) {
	    if (input.files && input.files[0]) {
	        var reader = new FileReader();
	        reader.onload = function (e) {
	        	$('#cimg').attr('src', e.target.result);
	        	_this.siblings('.custom-file-label').html(input.files[0].name);
	        }
	        reader.readAsDataURL(input.files[0]);
	    }
	}
	$('#manage-user').submit(function(e){
		e.preventDefault();
		$('#msg').html('');
		start_loader();
		$.ajax({
			url:_base_url_+'classes/Users.php?f=save',
			data: new FormData($(this)[0]),
		    cache: false,
		    contentType: false,
		    processData: false,
		    method: 'POST',
		    dataType: 'json',
			error:function(err){
				console.log(err);
				$('#msg').html('<div class="alert alert-danger">An error occurred while saving user.</div>');
				end_loader();
			},
			success:function(resp){
				if(resp && resp.status == 'success'){
					location.href = './?page=user/list';
				}else{
					var errDiv = $('<div class="alert alert-danger">').text((resp && resp.msg) ? resp.msg : 'Failed to save user.');
					$('#msg').empty().append(errDiv);
					$("html, body").animate({ scrollTop: 0 }, "fast");
					end_loader();
				}
			}
		});
	});
</script>
