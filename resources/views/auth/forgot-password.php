<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo esc_url(wpsp_lite_asset('auth/main.css')); ?>" />
    <title>Forgot password</title>
</head>

<body>
<div class="main">

    <div class="signIn">
        Forgot Password
    </div>

    <?php echo $this->include('auth.message'); ?>

    <form method="POST" action="<?php echo esc_url(wpsp_lite_route('Apis', 'auth.forgot_password', true)); ?>" class="form">
	    <?php wpsp_lite_nonce_field('wp_rest'); ?>
        <label for="email">Email address</label>
        <input type="text" name="email" id="email" tabindex="1" value="<?php echo esc_attr(wp_unslash($_POST['email'] ?? '')); ?>"/>
        <input type="submit" name="commit" value="Send reset password link" tabindex="3" class="lastInput"/>
    </form>

    <div class="footer">
        <ul>
            <li><a href="#">Terms</a></li>
            <li><a href="#">Privacy</a></li>
            <li><a href="#">Security</a></li>
            <li><a href="#">Contact OceanCodex</a></li>
        </ul>
    </div>
</div>
</body>
</html>