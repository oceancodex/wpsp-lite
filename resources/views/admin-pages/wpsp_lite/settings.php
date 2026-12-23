<form method="POST">
    <input name="action" value="save_settings" type="hidden"/>
    <?php wp_nonce_field('wpsp_lite_save_settings'); ?>

    <?php echo $this->include('admin-pages.poststuff'); ?>
</form>

<?php
    wp_enqueue_media();
?>

<script>
	jQuery(document).ready(function ($) {
		let frame;
		$('#upload_logo_button').on('click', function (e) {
			e.preventDefault();

			if (frame) {
				frame.open();
				return;
			}

			frame = wp.media({
				title: 'Chọn hoặc upload ảnh',
				button: { text: 'Sử dụng ảnh này' },
				multiple: false
			});

			frame.on('select', function() {
				const attachment = frame.state().get('selection').first().toJSON();
				$('input[name="settings[logo]"]').val(attachment.url);
				$('#preview_logo').attr('src', attachment.url);
			});

			frame.open();
		});
	});
</script>


<script src="<?php echo wpsp_lite_asset('widen/plugins/autonumeric/autoNumeric.min.js'); ?>"></script>
<script src="<?php echo wpsp_lite_asset('widen/plugins/jquery-repeater/jquery.repeater.min.js'); ?>"></script>