<div id="poststuff">
    <div class="notice notice-info inline">
        <p>
            <b><?php echo esc_html(wpsp_lite_config('app.name')); ?></b> không cần bảng dữ liệu riêng:
            cài đặt và nhật ký được lưu trong bảng <code><?php echo esc_html($GLOBALS['wpdb']->options); ?></code> của WordPress.
        </p>
        <p>Cần lưu nhiều dữ liệu hơn, hãy tạo bảng riêng bằng <code>dbDelta()</code> và truy vấn bằng <code>$wpdb</code>.</p>
    </div>
</div>
