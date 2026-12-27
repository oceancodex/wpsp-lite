<div class="wpsp-lite-admin-media-upload <?php echo esc_attr($class ?? ''); ?>" data-no_image_url="<?php echo esc_attr(wpsp_lite_asset('widen/media/images/no-image.jpg')); ?>">
    <img class="preview-image d-block mb-2 border" style="max-width:118px;" alt="" src="<?php echo esc_url(!empty($url_value) ? $url_value : wpsp_lite_asset('widen/media/images/no-image.jpg')); ?>"/>
    <div class="hiddenx mb-2">
        <input type="text"
               id="<?php echo esc_attr($attachment_id ?? ''); ?>"
               name="<?php echo esc_attr($attachment_name ?? ''); ?>"
               value="<?php echo esc_attr($attachment_value ?? ''); ?>"
               class="media-attachment-value hiddenx m-0"
               placeholder="<?php echo esc_attr($attachment_placeholder ?? 'Attachment ID'); ?>"
			   data-default_placeholder="Attachment ID"
        />
        <input type="text"
               id="<?php echo esc_attr($url_id ?? ''); ?>"
               name="<?php echo esc_attr($url_name ?? ''); ?>"
               value="<?php echo esc_attr($url_value ?? ''); ?>"
               class="media-url-value hiddenx m-0"
               placeholder="<?php echo esc_attr($url_placeholder ?? 'URL'); ?>"
			   data-default_placeholder="URL"
        />
		<input type="text"
	           id="<?php echo esc_attr($file_name_id ?? ''); ?>"
	           name="<?php echo esc_attr($file_name_name ?? ''); ?>"
	           value="<?php echo esc_attr($file_name_value ?? ''); ?>"
	           class="media-file-name-value hiddenx m-0"
	           placeholder="<?php echo esc_attr($file_name_placeholder ?? 'File name'); ?>"
			   data-default_placeholder="File name"
		/>
    </div>
    <button class="button button-primary button-small button-upload" type="button" id="<?php echo esc_attr($button_id ?? ''); ?>"><?php echo esc_html(wpsp_lite_trans('Choose a file', null, true)); ?></button>
	<button class="button button-small button-remove" type="button"><?php echo esc_html(wpsp_lite_trans('Remove', null, true)); ?></button>
</div>