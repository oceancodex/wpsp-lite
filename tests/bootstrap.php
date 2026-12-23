<?php

/**
 * Unit test chỉ cần autoload. Feature test cần WordPress đang cài plugin này:
 * mặc định tìm wp-load.php ở thư mục cha, hoặc khai báo biến môi trường WP_LOAD_PATH.
 */
require_once __DIR__ . '/../vendor/autoload.php';

$wpLoad = getenv('WP_LOAD_PATH') ?: dirname(__DIR__, 4) . '/wp-load.php';

if (is_file($wpLoad)) {
	$_SERVER += ['HTTP_HOST' => 'localhost', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'REMOTE_ADDR' => '127.0.0.1'];

	// Test không được làm chạy cron thật của website.
	defined('DISABLE_WP_CRON') || define('DISABLE_WP_CRON', true);

	require_once $wpLoad;
}
