<?php
// Thông báo cho các trang trong thư mục này, theo mã ?auth=... do ApisController::respond() thêm vào URL.
$messages = [
	'login-failed'          => 'Tên đăng nhập hoặc mật khẩu không đúng.',
	'registration-disabled' => 'Website hiện không cho phép đăng ký tài khoản.',
	'registration-failed'   => 'Không tạo được tài khoản, vui lòng thử lại.',
	'reset-link-sent'       => 'Nếu email này có tài khoản, liên kết đặt lại mật khẩu đã được gửi tới hộp thư của bạn.',
	'reset-password-failed' => 'Liên kết đặt lại mật khẩu không đúng hoặc đã hết hạn. Hãy yêu cầu liên kết mới.',
	'changed-password'      => 'Đã đổi mật khẩu. Hãy đăng nhập bằng mật khẩu mới.',
	'logout-success'        => 'Bạn đã đăng xuất.',
	'verify-failed'         => 'Liên kết xác thực không đúng hoặc đã hết hạn. Hãy yêu cầu gửi lại.',
	'verify-send-failed'    => 'Không gửi được email, vui lòng thử lại sau.',
];
$code = $_GET['auth'] ?? null;

if (is_string($code) && isset($messages[$code])): ?>
    <div class="form" role="status" style="background: #fffed3; margin-bottom: 15px;"><?php echo esc_html($messages[$code]); ?></div>
<?php endif; ?>
