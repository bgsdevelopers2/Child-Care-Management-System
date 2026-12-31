function start_loader() {
    if (!document.getElementById('preloader')) {
        $('body').append('<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div></div></div>');
    }
}

function end_loader() {
    var el = document.getElementById('preloader');
    if (!el) return;
    if (window.jQuery) {
        $('#preloader').fadeOut('fast', function() {
            $(this).remove();
        });
    } else {
        el.style.display = 'none';
        if (el.parentNode) el.parentNode.removeChild(el);
    }
}

// Pure vanilla JS preloader safety fallback so no spinner ever remains stuck
(function() {
    function hideAnyPreloader() {
        var el = document.getElementById('preloader');
        if (el) {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.2s ease';
            setTimeout(function() {
                if (el.parentNode) el.parentNode.removeChild(el);
            }, 220);
        }
    }
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(hideAnyPreloader, 50);
    } else {
        document.addEventListener('DOMContentLoaded', hideAnyPreloader);
    }
    window.addEventListener('load', hideAnyPreloader);
    setTimeout(hideAnyPreloader, 5000);
})();

window.alert_toast = function($msg = 'TEST', $bg = 'success', $pos = '') {
    var Toast = Swal.mixin({
        toast: true,
        position: $pos || 'top',
        showConfirmButton: false,
        timer: 3500
    });
    Toast.fire({
        icon: $bg,
        title: $msg
    });
};

$(document).ready(function() {
    // Admin / Staff Login
    $('#login-frm').submit(function(e) {
        e.preventDefault();
        start_loader();
        if ($('.err_msg').length > 0) {
            $('.err_msg').remove();
        }
        $.ajax({
            url: _base_url_ + 'classes/Login.php?f=login',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            error: function(err) {
                console.log(err);
                var _frm = $('#login-frm');
                var _msg = "<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Unable to sign in right now. Please try again.</div>";
                _frm.prepend(_msg);
                end_loader();
            },
            success: function(resp) {
                if (resp && resp.status == 'success') {
                    location.replace(_base_url_ + 'admin/');
                } else if (resp && resp.status == 'incorrect') {
                    var _frm = $('#login-frm');
                    var _msg = "<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Incorrect username or password</div>";
                    _frm.prepend(_msg);
                    _frm.find('input').addClass('is-invalid');
                    $('[name="username"]').focus();
                } else if (resp && resp.status == 'notverified') {
                    var _frm = $('#login-frm');
                    var _msg = "<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Your Account is not yet verified.</div>";
                    _frm.prepend(_msg);
                    _frm.find('input').addClass('is-invalid');
                    $('[name="username"]').focus();
                }
                end_loader();
            }
        });
    });

    // System Info
    $('#system-frm').submit(function(e) {
        e.preventDefault();
        start_loader();
        if ($('.err_msg').length > 0) {
            $('.err_msg').remove();
        }
        $.ajax({
            url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
            data: new FormData($(this)[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            dataType: 'json',
            error: function(err) {
                console.log(err);
                $('#msg').html('<div class="alert alert-danger err_msg">An error occurred while updating system info.</div>');
                end_loader();
            },
            success: function(resp) {
                if (resp == 1 || (resp && resp.status == 'success')) {
                    location.reload();
                } else {
                    var msgText = (resp && resp.msg) ? resp.msg : 'An error occurred.';
                    var errDiv = $('<div class="alert alert-danger err_msg">').text(msgText);
                    $('#msg').empty().append(errDiv);
                    end_loader();
                }
            }
        });
    });
});
