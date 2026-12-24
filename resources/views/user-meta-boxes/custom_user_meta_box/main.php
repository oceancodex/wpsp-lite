<?php $this->extends('user-meta-boxes.layout'); ?>

<?php $this->section('after-meta-box-header'); ?>
    <?php echo $this->include('user-meta-boxes.custom_user_meta_box.navigation'); ?>
<?php $this->endSection(); ?>

<?php $this->section('content'); ?>
    <?php if (isset($requestParams['wpsp_lite_custom_user_meta_box-tab']) && $requestParams['wpsp_lite_custom_user_meta_box-tab'] == 'tab-2'): ?>
        <?php echo $this->include('user-meta-boxes.custom_user_meta_box.tab-2'); ?>
    <?php else: ?>
        <?php echo $this->include('user-meta-boxes.custom_user_meta_box.tab-1'); ?>
    <?php endif; ?>
<?php $this->endSection(); ?>