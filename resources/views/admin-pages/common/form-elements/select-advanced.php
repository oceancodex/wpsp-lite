<select id="<?php echo esc_attr($id ?? $name ?? ''); ?>" name="<?php echo esc_attr($name ?? ''); ?>" class="<?php echo esc_attr($class ?? ''); ?>" size="<?php echo esc_attr($size ?? 1); ?>" <?php echo esc_attr(isset($multiple) && $multiple ? 'multiple' : ''); ?>
<?php foreach ($atts ?? [] as $attKey => $attValue): ?>
	<?php echo esc_attr($attKey); ?>="<?php echo esc_attr($attValue); ?>"
<?php endforeach; ?>>
	<?php if (isset($placeholder)): ?>
		<option value=""><?php echo esc_html($placeholder); ?></option>
	<?php endif; ?>
	<?php if (isset($options) && is_array($options)): ?>
		<?php foreach ($options as $key => $option): ?>
			<option value="<?php echo esc_attr((isset($option_value) && $option_value == '%key%') ? $key : ($option[$option_value] ?? null)); ?>"
			        <?php if (isset($value) && !is_array($value) && $value == ((isset($option_value) && $option_value == '%key%') ? $key : ($option[$option_value] ?? null))): ?> selected <?php endif; ?>
					<?php if (isset($value) && is_array($value) && in_array(((isset($option_value) && $option_value == '%key%') ? $key : ($option[$option_value] ?? null)), $value)): ?> selected <?php endif; ?>
					<?php if (isset($data) && is_array($data)): ?>
						<?php foreach ($data as $data_key => $data_val): ?>
							data-<?php echo esc_attr($data_key); ?>="<?php echo esc_attr($option[$data_val] ?? ''); ?>"
					<?php endforeach; ?>
					<?php endif; ?>
			>
				<?php
					$finalOptionLabel = preg_replace_callback('/\{(.*?)}/i', function($matches) use ($option) {
						$matchKey = $matches[1] ?? null;
						if ($matchKey) {
							return $option[$matchKey] ?? null;
						}
						return null;
					}, $option_label ?? '');
					echo esc_html($finalOptionLabel);
				?>
			</option>
		<?php endforeach; ?>
	<?php endif; ?>
</select>