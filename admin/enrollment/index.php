<style>
    .img-avatar{
        width:45px;
        height:45px;
        object-fit:cover;
        object-position:center center;
        border-radius:100%;
    }
</style>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Enrollees</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="15%">
					<col width="15%">
					<col width="20%">
					<col width="20%">
					<col width="10%">
					<col width="10%">
				</colgroup>
				<thead>
					<tr>
						<th>#</th>
						<th>Date Created</th>
						<th>Enrollment Code</th>
						<th>Child's Name</th>
						<th>Parent/Guardian's Name</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
						$i = 1;
						$rows = $conn->fetchAll('SELECT id, code, child_fullname, parent_fullname, status, date_created FROM enrollment_list ORDER BY status ASC, date_created DESC, id DESC');
						foreach ($rows as $row):
					?>
						<tr>
							<td class="text-center"><?= $i++ ?></td>
							<td><?= e(date('Y-m-d H:i', strtotime((string)$row['date_created']))) ?></td>
							<td><?= e($row['code']) ?></td>
							<td><?= e(ucwords((string)$row['child_fullname'])) ?></td>
							<td><?= e(ucwords((string)$row['parent_fullname'])) ?></td>
							<td class="text-center">
								<?php if ((int)$row['status'] === 1): ?>
									<span class="badge badge-primary badge-pill">Confirmed</span>
								<?php else: ?>
									<span class="badge badge-secondary badge-pill">Pending</span>
								<?php endif; ?>
							</td>
							<td align="center">
								 <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item view_details" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>"><span class="fa fa-window-restore text-gray"></span> View</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item update_status" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>" data-status="<?= (int)$row['status'] ?>" data-code="<?= e($row['code']) ?>"><span class="fa fa-check text-dark"></span> Update Status</a>
									<div class="dropdown-divider"></div>
				                    <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?= (int)$row['id'] ?>" data-code="<?= e($row['code']) ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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
			_conf("Are you sure to delete <b>" + $('<div>').text($(this).attr('data-code')).html() + "</b> from enrollment list permanently?", "delete_enrollment", [$(this).attr('data-id')])
		})
		$('.update_status').click(function(){
            uni_modal("Update <b>" + $('<div>').text($(this).attr('data-code')).html() + "'s</b> Status", "enrollment/update_status.php?id=" + encodeURIComponent($(this).attr('data-id')) + "&status=" + encodeURIComponent($(this).attr('data-status')))
        })
		$('.view_details').click(function(){
			uni_modal("Enrollment Details", "enrollment/view_details.php?id=" + encodeURIComponent($(this).attr('data-id')), 'large')
		})
		$('.table td,.table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 6 }
            ],
        });
	})
	function delete_enrollment($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_enrollment",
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
