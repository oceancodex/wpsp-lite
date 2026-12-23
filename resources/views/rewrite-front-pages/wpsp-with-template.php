<?php $this->extends('rewrite-front-pages.layout.main-without-skeleton'); ?>

<?php $this->section('content'); ?>
    Front page with template.
    <?php $current_wp_user = wp_get_current_user(); ?>
    <?php if ($current_wp_user->exists()): ?>
        <pre><?php echo esc_html($current_wp_user->user_login . ' (' . implode(', ', $current_wp_user->roles) . ')'); ?></pre>
    <?php endif; ?>
<?php $this->endSection(); ?>
