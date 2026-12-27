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
            <?php echo esc_html(wpsp_lite_trans('Your email address has been verified.', null, true)); ?> <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(wpsp_lite_trans('Back to the home page', null, true)); ?></a>.
        </div>
    <?php elseif (isset($resend) && $resend): ?>
        <div class="form" style="background: #fffed3;">
            <?php echo esc_html(wpsp_lite_trans('A new verification link has been sent to your email address. Please check your inbox and activate your account.', null, true)); ?>
        </div>
    <?php else: ?>
        <div class="form">
            <?php echo esc_html(wpsp_lite_trans('We have sent a verification link to your email address. Please check your inbox and activate your account.', null, true)); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($verified)): ?>
    <div class="login-callout">
        <?php echo esc_html(wpsp_lite_trans('Did not receive the email?', null, true)); ?> <a href="<?php echo esc_url(wpsp_lite_route('RewriteFrontPages', 'wpsp_lite_verification.resend', true)); ?>"><?php echo esc_html(wpsp_lite_trans('Send again', null, true)); ?></a>.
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