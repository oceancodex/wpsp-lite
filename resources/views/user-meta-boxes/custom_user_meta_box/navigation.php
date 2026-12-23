<div class="nav-tab-wrapper">
    <a href="<?php echo esc_url($editUserURL); ?>&custom_user_meta_box-tab=tab-1" class="nav-tab <?php echo esc_attr(!isset($requestParams['custom_user_meta_box-tab']) || $requestParams['custom_user_meta_box-tab'] == 'tab-1' ? 'nav-tab-active' : ''); ?>">Tab 1</a>
    <a href="<?php echo esc_url($editUserURL); ?>&custom_user_meta_box-tab=tab-2" class="nav-tab <?php echo esc_attr(isset($requestParams['custom_user_meta_box-tab']) && $requestParams['custom_user_meta_box-tab'] == 'tab-2' ? 'nav-tab-active' : ''); ?>">Tab 2</a>
</div>