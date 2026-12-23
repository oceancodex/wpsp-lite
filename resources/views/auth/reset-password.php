<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo esc_url(wpsp_lite_asset('auth/main.css')); ?>" />
    <title>Reset password</title>
</head>

<body>
<div class="main">

    <div class="signIn">
        Reset password
    </div>

    <?php echo $this->include('auth.message'); ?>

    <form method="POST" action="<?php echo esc_url(wpsp_lite_route('Apis', 'auth.reset_password', true)); ?>" class="form">
		<?php wpsp_lite_nonce_field('wp_rest'); ?>
        <input type="hidden" name="token" value="<?php echo esc_attr($token); ?>"/>
        <label for="email">Email address</label>
        <input type="text" name="email" id="email" tabindex="2" value="<?php echo esc_attr($email); ?>" readonly/>
        <label for="password">New password</label>
        <input type="password" name="password" id="password" tabindex="3" value="" autocomplete="new-password"/>
        <label for="password_confirmation">New password confirm</label>
        <input type="password" name="password_confirmation" id="password_confirmation" tabindex="4" value="" autocomplete="new-password"/>
        <input type="submit" name="commit" value="Reset password" tabindex="5" class="lastInput" style="margin-bottom: 0;"/>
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