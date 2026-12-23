<select id="<?php echo esc_attr($id ?? $name ?? ''); ?>" name="<?php echo esc_attr($name ?? ''); ?>" class="<?php echo esc_attr($class ?? ''); ?>" size="<?php echo esc_attr($size ?? 1); ?>" <?php echo esc_attr(isset($multiple) && $multiple ? 'multiple' : ''); ?>
<?php foreach ($atts ?? [] as $attKey => $attValue): ?>
	<?php echo esc_attr($attKey); ?>="<?php echo esc_attr($attValue); ?>"
<?php endforeach; ?>>
    <?php if (isset($placeholder)): ?> <option value=""><?php echo esc_html($placeholder); ?></option> <?php endif; ?>
    <?php if (isset($options) && is_array($options)): ?>
        <?php foreach ($options as $optionKey => $optionLabel): ?>
            <option value="<?php echo esc_attr($optionKey); ?>"
                    <?php if (isset($value) && !is_array($value) && $value == $optionKey): ?> selected <?php endif; ?>
                    <?php if (isset($value) && is_array($value) && in_array($optionKey, $value)): ?> selected <?php endif; ?>
            >
                <?php echo esc_html($optionLabel); ?>
            </option>
        <?php endforeach; ?>
    <?php endif; ?>
</select>