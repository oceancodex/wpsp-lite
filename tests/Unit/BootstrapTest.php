<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** tests/bootstrap.php chạy ở tiến trình riêng, với wp-load.php giả. */
class BootstrapTest extends TestCase {

	/** @return array{int, string} Mã thoát và nội dung in ra. */
	private function bootstrap(string $wpLoadCode, string $host = ''): array {
		if (!function_exists('proc_open')) {
			$this->markTestSkipped('Cần proc_open().');
		}

		$wpLoad = tempnam(sys_get_temp_dir(), 'wpsp');
		file_put_contents($wpLoad, '<?php ' . $wpLoadCode);

		try {
			$env     = ['WP_LOAD_PATH' => $wpLoad, 'WP_TEST_HOST' => $host] + getenv();
			$process = proc_open([PHP_BINARY, dirname(__DIR__) . '/bootstrap.php'], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, null, $env);
			$output  = stream_get_contents($pipes[1]);
			fclose($pipes[1]);

			return [proc_close($process), $output];
		}
		finally {
			unlink($wpLoad);
		}
	}

	/** WordPress multisite gọi exit khi không tìm thấy site: không được báo là test đã đạt. */
	public function test_it_fails_when_wordpress_stops_while_loading(): void {
		[$code, $output] = $this->bootstrap('exit;');

		$this->assertSame(1, $code);
		$this->assertStringContainsString('WP_TEST_HOST', $output);
	}

	public function test_the_host_can_be_changed(): void {
		$print = 'echo "[", $_SERVER["HTTP_HOST"], "]";';

		$this->assertSame([0, '[localhost]'], $this->bootstrap($print));
		$this->assertSame([0, '[shop.test:8102]'], $this->bootstrap($print, 'shop.test:8102'));
	}

}
