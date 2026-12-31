<style>
    .img-avatar{
        width:45px;
        height:45px;
        object-fit:cover;
        object-position:center center;
        border-radius:100%;
    }
</style>
<div class="card card-outline card-info rounded-0">
	<div class="card-header">
		<h3 class="card-title">List of Baby Sitters</h3>
		<div class="card-tools">
			<a href="./?page=babysitters/manage_babysitter" class="btn btn-flat btn-primary btn-sm"><i class="fa fa-plus"></i> Add New</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-hover table-striped">
				<thead>
					<tr>
						<th>#</th>
						<th>Avatar</th>
						<th>Code</th>
						<th>FullName</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
						$i = 1;
						$rows = $conn->fetchAll('SELECT id, code, fullname, status, date_updated FROM babysitter_list ORDER BY fullname ASC, id ASC');
						foreach ($rows as $row):
							$imgVersion = !empty($row['date_updated']) ? '?v=' . strtotime((string)$row['date_updated']) : '';
							$imgSrc = validate_image("uploads/babysitters/{$row['id']}.png" . $imgVersion);
					?>
						<tr>
							<td class="text-center"><?= $i++ ?></td>
							<td class="text-center"><img src="<?= e($imgSrc) ?>" class="img-avatar img-thumbnail p-0 border-2" alt="user_avatar"></td>
							<td><?= e($row['code']) ?></td>
							<td><?= e(ucwords((string)$row['fullname'])) ?></td>
							<td class="text-center">
								<?php if ((int)$row['status'] === 1): ?>
									<span class="badge badge-pill badge-success">Active</span>
								<?php else: ?>
									<span class="badge badge-pill badge-primary">Inactive</span>
								<?php endif; ?>
							</td>
							<td align="center">
								 <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item view_details" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
				                    <div class="dropdown-divider"></div>
									<a class="dropdown-item" href="./?page=babysitters/manage_babysitter&id=<?= (int)$row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>" data-name="<?= e($row['code']) ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
				                  </div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.delete_data').click(function(){
			_conf("Are you sure to delete <b>" + $('<div>').text($(this).attr('data-name')).html() + "</b> from babysitter List permanently?", "delete_babysitter", [$(this).attr('data-id')])
		})
		$('.table td,.table th').addClass('py-1 px-2 align-middle')
		$('.view_details').click(function(){
			uni_modal('Babysitter Details', "babysitters/view_details.php?id=" + encodeURIComponent($(this).attr('data-id')), 'mid-large')
		})
		$('.table').dataTable();
	})
	function delete_babysitter($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_babysitter",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:function(err){
				console.log(err)
				alert_toast("An error occurred.", 'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp == 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast((resp && resp.msg) ? resp.msg : "An error occurred.", 'error');
					end_loader();
				}
			}
		})
	}
</script>
