<?php /* Hộp thoại ngừng kích hoạt, in ở chân trang Plugin. Dữ liệu truyền vào: xem BaseDeactivation::render(). */ ?>
<dialog id="<?php echo esc_attr($id); ?>" class="wpsp-lite-deactivation" aria-labelledby="<?php echo esc_attr($id); ?>_title">
    <form method="dialog">
        <input type="hidden" name="action" value="<?php echo esc_attr($action); ?>"/>
        <input type="hidden" name="_nonce" value="<?php echo esc_attr($nonce); ?>"/>

        <h2 id="<?php echo esc_attr($id); ?>_title"><?php echo esc_html(wpsp_lite_trans('Deactivate', null, true)); ?>: <?php echo esc_html($title); ?></h2>

        <fieldset>
            <legend><?php echo esc_html(wpsp_lite_trans('Why are you deactivating this plugin? (optional)', null, true)); ?></legend>
            <?php foreach ($reasons as $code => $label): ?>
                <label><input type="radio" name="reason" value="<?php echo esc_attr($code); ?>"/> <?php echo esc_html($label); ?></label>
            <?php endforeach; ?>
            <textarea name="note" rows="3" maxlength="1000" aria-label="<?php echo esc_attr(wpsp_lite_trans('Write your reason or more details...', null, true)); ?>" placeholder="<?php echo esc_attr(wpsp_lite_trans('Write your reason or more details...', null, true)); ?>"></textarea>
        </fieldset>

        <fieldset>
            <legend><?php echo esc_html(wpsp_lite_trans('Plugin data', null, true)); ?></legend>
            <label><input type="radio" name="delete_data" value="0" checked/> <?php echo esc_html(wpsp_lite_trans('Keep the data', null, true)); ?></label>
            <label><input type="radio" name="delete_data" value="1"/> <?php echo esc_html(wpsp_lite_trans('Delete all data when I delete the plugin', null, true)); ?></label>
            <p class="wpsp-lite-deactivation__warning" hidden><?php echo esc_html(wpsp_lite_trans('Settings, database tables and cache of this plugin will be permanently deleted when you click "Delete" on the Plugins page. Activating the plugin again cancels this choice.', null, true)); ?></p>
        </fieldset>

        <p class="wpsp-lite-deactivation__error" role="alert" hidden>
            <?php echo esc_html(wpsp_lite_trans('Your choice could not be saved. Please try again.', null, true)); ?>
            <a href="#"><?php echo esc_html(wpsp_lite_trans('Deactivate without saving', null, true)); ?></a>
        </p>

        <div class="wpsp-lite-deactivation__buttons">
            <button type="button" class="button" value="cancel"><?php echo esc_html(wpsp_lite_trans('Cancel', null, true)); ?></button>
            <button type="submit" class="button button-primary"><?php echo esc_html(wpsp_lite_trans('Deactivate', null, true)); ?></button>
        </div>
    </form>
</dialog>

<style>
    .wpsp-lite-deactivation { width: 520px; max-width: calc(100vw - 32px); box-sizing: border-box; padding: 20px 24px; border: 0; border-radius: 6px; color: #1d2327; box-shadow: 0 8px 40px rgba(0, 0, 0, .3); }
    .wpsp-lite-deactivation::backdrop { background: rgba(0, 0, 0, .5); }
    .wpsp-lite-deactivation h2 { margin: 0 0 16px; font-size: 18px; line-height: 1.4; }
    .wpsp-lite-deactivation fieldset { margin: 0 0 16px; }
    .wpsp-lite-deactivation legend { margin-bottom: 8px; font-weight: 600; }
    .wpsp-lite-deactivation label { display: block; margin-bottom: 8px; }
    .wpsp-lite-deactivation textarea { width: 100%; }
    .wpsp-lite-deactivation__warning, .wpsp-lite-deactivation__error { margin: 8px 0; padding: 8px 12px; border-left: 4px solid #d63638; background: #fcf0f1; }
    .wpsp-lite-deactivation__buttons { display: flex; justify-content: flex-end; gap: 8px; }
    .wpsp-lite-deactivation [hidden] { display: none; }
</style>
<script>
    (function() {
        const dialog   = document.getElementById(<?php echo wp_json_encode($id); ?>);
        const basename = <?php echo wp_json_encode($basename); ?>;
        const ajaxUrl  = <?php echo wp_json_encode($ajaxUrl); ?>;
        const form     = dialog.querySelector('form');
        const warning  = dialog.querySelector('.wpsp-lite-deactivation__warning');
        const error    = dialog.querySelector('.wpsp-lite-deactivation__error');
        const submit   = form.querySelector('[type="submit"]');

        // Gắn vào document vì WordPress vẽ lại bảng khi tìm kiếm plugin.
        document.addEventListener('click', function(event) {
            const link = event.target.closest('tr[data-plugin] .deactivate a');

            // Trình duyệt cũ không có <dialog>: ngừng kích hoạt như bình thường.
            if (!link || link.closest('tr').dataset.plugin !== basename || !dialog.showModal) return;

            event.preventDefault();
            error.hidden = true;
            error.querySelector('a').href = link.href;
            dialog.showModal();
        });

        form.addEventListener('change', function() {
            warning.hidden = form.elements.delete_data.value !== '1';
        });

        form.querySelector('[value="cancel"]').addEventListener('click', function() {
            dialog.close();
        });

        // Lưu lựa chọn xong mới chuyển tới link ngừng kích hoạt của WordPress.
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            submit.disabled = true;
            error.hidden = true;

            fetch(ajaxUrl, {method: 'POST', credentials: 'same-origin', body: new FormData(form)})
                .then(function(response) { return response.json(); })
                .then(function(result) {
                    if (!result.success) throw new Error('not saved');
                    window.location.href = error.querySelector('a').href;
                })
                .catch(function() {
                    submit.disabled = false;
                    error.hidden = false;
                });
        });
    })();
</script>
