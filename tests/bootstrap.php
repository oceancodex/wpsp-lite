<?php

/**
 * Unit test chỉ cần autoload. Feature test cần WordPress đang cài plugin này:
 * mặc định tìm wp-load.php ở thư mục cha, hoặc khai báo biến môi trường WP_LOAD_PATH.
 *
 * Multisite: khai báo tên miền (kèm cổng nếu có) của site chính bằng biến môi trường WP_TEST_HOST, mặc định là "localhost".
 */
$wpLoad = getenv('WP_LOAD_PATH') ?: dirname(__DIR__, 4) . '/wp-load.php';

// WordPress phải nạp TRƯỚC autoload: khi plugin dùng wpsp-core, Laravel cũng khai báo hàm __() nếu chưa có.
// PHPUnit tự nạp autoload trước file này, vì vậy hãy chạy test bằng: composer test
if (is_file($wpLoad)) {
	$_SERVER += ['HTTP_HOST' => getenv('WP_TEST_HOST') ?: 'localhost', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'REMOTE_ADDR' => '127.0.0.1'];

	// Test không được làm chạy cron thật của website.
	defined('DISABLE_WP_CRON') || define('DISABLE_WP_CRON', true);

	// Chỉ bật plugin này trong lúc test, để PHPUnit trong vendor của plugin khác không bị nạp trùng.
	$GLOBALS['wp_filter']['pre_option_active_plugins'][10]['wpsp_lite_tests'] ??= [
		'function'      => static fn() => [basename(dirname(__DIR__)) . '/main.php'],
		'accepted_args' => 1,
	];

	// Multisite không có site nào ở tên miền này thì WordPress dừng với mã 0, trông như test đã đạt.
	$wpLoaded = false;
	register_shutdown_function(static function() use (&$wpLoaded) {
		if (!$wpLoaded) {
			fwrite(STDERR, "WordPress dừng trước khi nạp xong nên chưa test nào được chạy. Multisite: đặt biến môi trường WP_TEST_HOST.\n");
			exit(1);
		}
	});

	require_once $wpLoad;
	$wpLoaded = true;
}

require_once __DIR__ . '/../vendor/autoload.php';
