<?php
// Thông báo cho các trang trong thư mục này, theo mã ?auth=... do ApisController::respond() thêm vào URL.
$messages = [
	'login-failed'          => wpsp_lite_trans('Incorrect username or password.', null, true),
	'registration-disabled' => wpsp_lite_trans('Registration is currently disabled on this website.', null, true),
	'registration-failed'   => wpsp_lite_trans('Your account could not be created. Please try again.', null, true),
	'reset-link-sent'       => wpsp_lite_trans('If an account uses this email address, a password reset link has been sent to your inbox.', null, true),
	'reset-password-failed' => wpsp_lite_trans('This password reset link is invalid or has expired. Please request a new one.', null, true),
	'changed-password'      => wpsp_lite_trans('Your password has been changed. Please log in with your new password.', null, true),
	'logout-success'        => wpsp_lite_trans('You have logged out.', null, true),
	'verify-failed'         => wpsp_lite_trans('This verification link is invalid or has expired. Please request a new one.', null, true),
	'verify-send-failed'    => wpsp_lite_trans('The email could not be sent. Please try again later.', null, true),
];
$code = $_GET['auth'] ?? null;

if (is_string($code) && isset($messages[$code])): ?>
    <div class="form" role="status" style="background: #fffed3; margin-bottom: 15px;"><?php echo esc_html($messages[$code]); ?></div>
<?php endif; ?>
