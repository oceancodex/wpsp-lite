<?php echo $this->yield('before-meta-box'); ?>
<?php echo $this->stack('before-meta-box-stack'); ?>
<div id="poststuff">
    <div id="post-body" class="metabox-holder columns-1">
        <div class="postbox-container">
            <div id="normal-sortables" class="meta-box-sortables ui-sortable">
                <div id="<?php echo esc_attr($id); ?>" class="postbox">
                    <div class="postbox-header">
                        <h2 class="hndle"><?php echo esc_html($title ?? 'Custom meta box: ' . $id); ?></h2>
                    </div>
                    <?php echo $this->yield('after-meta-box-header'); ?>
                    <?php echo $this->stack('after-meta-box-header-stack'); ?>
                    <div class="inside form-table w-auto">
                        <?php echo $this->yield('content'); ?>
                        <?php echo $this->stack('content-stack'); ?>
                    </div>
                    <?php echo $this->yield('after-content'); ?>
                    <?php echo $this->stack('after-content-stack'); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php echo $this->yield('after-meta-box'); ?>
<?php echo $this->stack('after-meta-box-stack'); ?>