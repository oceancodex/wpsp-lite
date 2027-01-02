<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Http\UploadedFile;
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

	/** Tên tự đặt không được lấy đuôi do người gửi: route quên validate sẽ lưu tệp .php vào thư mục web. */
	public function test_uploaded_files_never_keep_the_client_extension(): void {
		foreach (['s.php' => '<?php echo 1;', 's.phtml' => '<?php echo 1;', 's.phar' => "\x00\x01\x02\x03", 's.php5' => "GIF\x00<?php", 's.xyz' => "\x00\x01\x02\x03"] as $name => $content) {
			$file = UploadedFile::fake($name, $content);

			try {
				$this->assertMatchesRegularExpression('~^\w+(\.(bin|txt))?$~', $file->hashName(), $name);
			}
			finally {
				unlink($file->getPathname());
			}
		}

		$image = UploadedFile::fake('a.php', base64_decode('R0lGODlhAQABAAAAACw='));
		$this->assertStringEndsWith('.gif', $image->hashName());
		unlink($image->getPathname());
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
