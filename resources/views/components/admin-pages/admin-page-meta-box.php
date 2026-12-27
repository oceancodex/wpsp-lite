<?php
/**
 * echo $this->include('components.admin-pages.admin-page-meta-box', ['id' => 'demo', 'title' => '...', 'content' => '<p>HTML</p>']);
 *
 * @var string      $id
 * @var string|null $title   Văn bản, được escape.
 * @var string      $content HTML.
 * @var string|null $footer  HTML.
 */
$isClosed = !empty($admin_page_meta_boxes['closed'][$id]);
$isHidden = !empty($admin_page_meta_boxes['hidden'][$id]);
?>
<div id="<?php echo esc_attr($id); ?>"
     class="postbox
     <?php echo esc_attr($isClosed ? 'closed' : ''); ?>
     <?php echo esc_attr($isHidden ? 'hidden' : ''); ?>
     ">
    <div class="postbox-header">
        <h2 class="hndle ui-sortable-handle">
            <?php echo esc_html($title ?? 'Meta box title'); ?>
        </h2>
        <div class="handle-actions">
            <button type="button" class="handle-order-higher" aria-disabled="true" aria-describedby="<?php echo esc_attr($id); ?>-handle-order-higher-description">
                <span class="screen-reader-text"><?php echo esc_html(wpsp_lite_trans('Move up', null, true)); ?></span>
                <span class="order-higher-indicator" aria-hidden="true"></span>
            </button>
            <span class="hidden" id="<?php echo esc_attr($id); ?>-handle-order-higher-description"><?php echo esc_html(wpsp_lite_trans('Move :name up', ['name' => $title ?? 'Meta box title'], true)); ?></span>

            <button type="button" class="handle-order-lower" aria-disabled="false" aria-describedby="<?php echo esc_attr($id); ?>-handle-order-lower-description">
                <span class="screen-reader-text"><?php echo esc_html(wpsp_lite_trans('Move down', null, true)); ?></span>
                <span class="order-lower-indicator" aria-hidden="true"></span>
            </button>
            <span class="hidden" id="<?php echo esc_attr($id); ?>-handle-order-lower-description"><?php echo esc_html(wpsp_lite_trans('Move :name down', ['name' => $title ?? 'Meta box title'], true)); ?></span>

            <button type="button" class="handlediv" aria-expanded="true">
                <span class="screen-reader-text"><?php echo esc_html(wpsp_lite_trans('Toggle panel: :name', ['name' => $title ?? 'Meta box title'], true)); ?></span>
                <span class="toggle-indicator" aria-hidden="true"></span>
            </button>
        </div>
    </div>
    <div class="inside w-auto mt-0 pt-0" style="padding: 12px;">
        <?php echo $content; ?>
    </div>

	<?php if (isset($footer)): ?>
	<div class="postbox-footer">
		<div class="bg-light border-top" style="padding: 12px;">
			<?php echo $footer; ?>
		</div>
	</div>
	<?php endif; ?>
</div>