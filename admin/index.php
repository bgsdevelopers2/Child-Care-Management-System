<?php
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/inc/sess_auth.php';
$page = isset($_GET['page']) ? trim((string)$_GET['page']) : 'home';
$route = resolve_admin_page($page, (int)$_settings->userdata('type'));
if ($route['status'] === 403) {
    http_response_code(403);
} elseif (!$route['allowed'] || $route['file'] === null || !is_file(__DIR__ . '/' . $route['file'])) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en" style="height: auto;">
<?php require_once __DIR__ . '/inc/header.php'; ?>
  <body class="sidebar-mini layout-fixed control-sidebar-slide-open layout-navbar-fixed sidebar-mini-md sidebar-mini-xs" style="height: auto;">
    <div class="wrapper">
     <?php require_once __DIR__ . '/inc/topBarNav.php'; ?>
     <?php require_once __DIR__ . '/inc/navigation.php'; ?>
     <?php if ($_settings->chk_flashdata('success')): ?>
      <script>
        $(function(){
          alert_toast(<?= json_encode((string)$_settings->flashdata('success')) ?>, 'success');
        });
      </script>
     <?php endif; ?>
      <!-- Content Wrapper. Contains page content -->
      <div class="content-wrapper pt-3" style="min-height: 567.854px;">
        <!-- Main content -->
        <section class="content">
          <div class="container-fluid">
            <?php
              if ($route['status'] === 403) {
                  echo '<div class="alert alert-danger mt-3"><i class="fas fa-ban mr-2"></i>Access Denied: Administrator privileges are required to view this page.</div>';
              } elseif (!$route['allowed'] || $route['file'] === null || !is_file(__DIR__ . '/' . $route['file'])) {
                  include __DIR__ . '/404.html';
              } else {
                  include __DIR__ . '/' . $route['file'];
              }
            ?>
          </div>
        </section>
        <!-- /.content -->
  <div class="modal fade" id="confirm_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title">Confirmation</h5>
      </div>
      <div class="modal-body">
        <div id="delete_content"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary btn-flat" id="confirm" onclick="">Continue</button>
        <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Close</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
      </div>
      <div class="modal-body">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary btn-flat" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
        <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Cancel</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal_right" role="dialog">
    <div class="modal-dialog modal-full-height modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span class="fa fa-arrow-right"></span>
        </button>
      </div>
      <div class="modal-body">
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="viewer_modal" role="dialog">
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
              <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
              <img src="" alt="">
      </div>
    </div>
  </div>
      </div>
      <!-- /.content-wrapper -->
      <?php require_once __DIR__ . '/inc/footer.php'; ?>
  </body>
</html>
