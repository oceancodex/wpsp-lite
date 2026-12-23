<?php echo $this->yield('before-wrap'); ?>
<?php echo $this->stack('before-wrap-stack'); ?>

<div class="wrap">

    <?php echo $this->yield('before-title'); ?>
    <?php echo $this->stack('before-title-stack'); ?>

    <h1 class="wp-heading-inline">
        <?php echo $this->yield('title'); ?>
        <?php echo $this->stack('title-stack'); ?>
    </h1>

    <?php echo $this->yield('after-title'); ?>
    <?php echo $this->stack('after-title-stack'); ?>

    <hr class="wp-header-end">

    <?php echo $notice ?? ''; ?>

    <?php echo $this->yield('after-notice'); ?>
    <?php echo $this->stack('after-notice-stack'); ?>

    <?php echo $this->yield('before-admin-page-content'); ?>
    <?php echo $this->stack('before-admin-page-content-stack'); ?>

    <div class="mt-2">
    <?php echo $this->stack('breadcrumbs-stack'); ?>
    </div>

    <div class="wpsp-lite-admin-page-content">
	    <?php wp_nonce_field('meta-box-order', 'meta-box-order-nonce', false); ?>
	    <?php wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false); ?>
        <?php echo $this->yield('content'); ?>
        <?php echo $this->stack('content-stack'); ?>
    </div>

    <?php echo $this->yield('after-admin-page-content'); ?>
    <?php echo $this->stack('after-admin-page-content-stack'); ?>

</div>

<?php echo $this->yield('after-wrap'); ?>
<?php echo $this->stack('after-wrap-stack'); ?>

<script>
if (window.toastr) {
	toastr.options = {
		"closeButton"      : true,
		"debug"            : false,
		"newestOnTop"      : true,
		"progressBar"      : false,
		"positionClass"    : "toast-bottom-right",
		"preventDuplicates": false,
		"onclick"          : null,
		"showDuration"     : "300",
		"hideDuration"     : "1000",
		"timeOut"          : "5000",
		"extendedTimeOut"  : "1000",
		"showEasing"       : "swing",
		"hideEasing"       : "linear",
		"showMethod"       : "fadeIn",
		"hideMethod"       : "fadeOut"
	}
	toastr.success('ToastrJs is working!');
}
</script>

<?php echo $this->stack('scripts'); ?>