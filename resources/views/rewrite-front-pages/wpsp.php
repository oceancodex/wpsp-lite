<?php $this->extends('rewrite-front-pages.layout.main'); ?>

<?php $this->section('title'); ?>
    wpsp
<?php $this->endSection(); ?>

<?php $this->section('content'); ?>
    Front page without template.
    <br/>
    <br/>
    <form method="POST" style="border: 1px solid red; padding: 20px;">
        <h3 style="margin-top: 0;">TEST SUBMIT FORM (Method: POST)</h3>
        <input type="text" name="input_1" value="Test value"/>
        <input type="submit" value="Test submit"/>
        <br/><br/>
        Submited value:
        <mark><?php echo esc_html(wp_unslash($_POST['input_1'] ?? '...')); ?></mark>
    </form>

    <br/>

    <?php $current_wp_user = wp_get_current_user(); ?>
    <?php if (!$current_wp_user->exists()): ?>
        <form method="POST" style="border: 1px solid red; padding: 20px;" action="<?php echo esc_url(wpsp_lite_route('Apis', 'auth.login', true)); ?>">
            <input type="hidden" name="action" value="login"/>
            <h3 style="margin-top: 0;">CUSTOM LOGIN FORM</h3>
            <p>This is custom login form using: <b>wpsp-lite-auth</b></p>
				<?php wpsp_lite_nonce_field('wp_rest'); ?>

            <div class="field" style="margin: 10px 0;">
                <label style="margin-bottom: 5px; display: block;">Username or Email:</label>
                <input type="text" name="login" value=""/>
            </div>

            <div class="field" style="margin: 10px 0;">
                <label style="margin-bottom: 5px; display: block;">Password:</label>
                <input type="password" name="password" value="" autocomplete="current-password"/>
            </div>

            <div class="field" style="margin: 10px 0;">
                <label><input type="checkbox" name="remember" value="1"/> Remember me</label>
            </div>

            <button type="submit">Login</button>
        </form>
    <?php else: ?>
        <div style="border: 1px solid red; padding: 20px;">
            <h3 style="margin-top: 0;">YOU ARE LOGGED IN !!!</h3>
            <b>* Your data:</b>
            <pre><?php echo esc_html(print_r([
                'ID'           => $current_wp_user->ID,
                'user_login'   => $current_wp_user->user_login,
                'user_email'   => $current_wp_user->user_email,
                'display_name' => $current_wp_user->display_name,
            ], true)); ?></pre>
            <hr/>
            <b>* Your roles:</b>
            <pre><?php echo esc_html(print_r($current_wp_user->roles, true)); ?></pre>
            <hr/>
            <b>* Your permissions:</b>
            <pre><?php echo esc_html(print_r(array_keys(array_filter($current_wp_user->allcaps)), true)); ?></pre>
            <hr/>
            <b>* Check user can do somethings:</b><br/>
            <?php echo $current_wp_user->has_cap('edit_articles') ? 'You can: <b>edit_articles</b>' : 'You can not: <b>edit_articles</b>'; ?>
            <hr/>
            <a href="<?php echo esc_url(wp_logout_url(home_url())); ?>">Logout</a>
        </div>
    <?php endif; ?>
<?php $this->endSection(); ?>
