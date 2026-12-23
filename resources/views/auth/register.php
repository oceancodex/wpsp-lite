<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo esc_url(wpsp_lite_asset('auth/main.css')); ?>" />
    <title>Register</title>
</head>

<body>
<div class="main">

    <div class="signIn">
        Register
    </div>

    <?php echo $this->include('auth.message'); ?>

    <form method="POST" action="<?php echo esc_url(wpsp_lite_route('Apis', 'auth.register', true)); ?>" class="form">
	    <?php wpsp_lite_nonce_field('wp_rest'); ?>
        <label for="name">Name</label>
        <input type="text" name="name" id="name" tabindex="1" value="user_<?php echo esc_attr(time()); ?>"/>
        <label for="email">Email address</label>
        <input type="text" name="email" id="email" tabindex="2" value="user_<?php echo esc_attr(time()); ?>@example.com"/>
        <label for="password">Password</label>
        <input type="password" name="password" id="password" tabindex="3" value="" autocomplete="new-password"/>
        <label for="password_confirmation">Password confirm</label>
        <input type="password" name="password_confirmation" id="password_confirmation" tabindex="4" value="" autocomplete="new-password"/>
        <input type="submit" name="commit" value="Register" tabindex="5" class="lastInput" style="margin-bottom: 0;"/>
    </form>
    <div class="login-callout">
        Have an account? <a href="<?php echo esc_url(wpsp_lite_route('RewriteFrontPages', 'wpsp_lite_auth.login', true)); ?>">Login</a>.
    </div>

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