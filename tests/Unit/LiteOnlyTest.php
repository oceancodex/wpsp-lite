<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPLITE\App\Widen\Config\Config;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\Funcs;

/**
 * Tính năng chỉ có ở Lite, liệt kê trong UPGRADE.md. Xoá file này khi chuyển sang wpsp-core.
 */
class LiteOnlyTest extends TestCase {

	public function test_file_store_supports_tags(): void {
		$cache = Cache::store('file');
		$cache->tags(['compat'])->put('k', 1, 60);
		$this->assertSame(1, $cache->tags(['compat'])->get('k'));
		$cache->tags(['compat'])->flush();
		$this->assertNull($cache->tags(['compat'])->get('k'));
	}

	/** Rule "string" của Laravel chấp nhận chuỗi sai UTF-8. */
	public function test_string_rule_rejects_invalid_utf8(): void {
		$this->assertTrue(Funcs::validation()->make(['f' => "a\xff\xfe"], ['f' => 'string'])->fails());
	}

	public function test_config_works_without_extra_packages(): void {
		$this->assertTrue(Config::instance()->has('app.name'));
	}

	/** Plugin khác có thể khai báo env() của Laravel mà thiếu phpdotenv: gọi vào sẽ làm sập website. */
	public function test_env_does_not_use_the_function_of_another_plugin(): void {
		if (!function_exists('env')) {
			eval('function env($key, $default = null) { throw new \Error("env() of another plugin"); }');
		}

		putenv('WPSP_LITE_TEST_ENV=abc');
		$this->assertSame('abc', Funcs::env('WPSP_LITE_TEST_ENV'));
		$this->assertSame('x', Funcs::env('WPSP_LITE_TEST_MISSING', false, 'x'));
		putenv('WPSP_LITE_TEST_ENV');
	}

}
