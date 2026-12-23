<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo esc_url(wpsp_lite_asset('auth/main.css')); ?>" />
    <title>Email verification</title>
</head>

<body>
<div class="main">

    <div class="signIn">
        Email verification
    </div>

    <?php echo $this->include('auth.message'); ?>

    <?php if (!empty($verified)): ?>
        <div class="form">
            Địa chỉ email của bạn đã được xác thực. <a href="<?php echo esc_url(home_url('/')); ?>">Về trang chủ</a>.
        </div>
    <?php elseif (isset($resend) && $resend): ?>
        <div class="form" style="background: #fffed3;">
            Một email chứa liên kết xác thực đã được gửi lại đến địa chỉ email của bạn! Vui lòng kiểm tra email và kích hoạt tài khoản.
        </div>
    <?php else: ?>
        <div class="form">
            Chúng tôi đã gửi một liên kết xác thực đến địa chỉ email của bạn. Vui lòng kiểm tra email và kích hoạt tài khoản.
        </div>
    <?php endif; ?>

    <?php if (empty($verified)): ?>
    <div class="login-callout">
        Chưa nhận được email? <a href="<?php echo esc_url(wpsp_lite_route('RewriteFrontPages', 'wpsp_lite_verification.resend', true)); ?>">Gửi lại</a>.
    </div>
    <?php endif; ?>

    <div class="footer">
        <ul>
            <li><a href="#">Terms</a></li>
            <li><a href="#">Privacy</a></li>
            <li><a href="#">Security</a></li>
        </ul>
        <br/>
        <ul>
            <li><a href="#">OCEANCODEX</a></li>
        </ul>
    </div>
</div>
</body>
</html>