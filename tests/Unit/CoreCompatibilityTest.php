<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Widen\Config\Config;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\Funcs;

/**
 * Plugin phải chạy giống nhau khi require wpsp-core-lite và khi đổi sang wpsp-core.
 */
class CoreCompatibilityTest extends TestCase {

	public function test_base_url_and_base_path_match_laravel(): void {
		$request = fn($uri, $script) => new Request([], [], [], [], [], [
			'REQUEST_URI' => $uri, 'SCRIPT_NAME' => $script, 'SCRIPT_FILENAME' => '/var/www' . $script,
		]);

		$admin = $request('/wp-admin/admin.php?page=x', '/wp-admin/admin.php');
		$this->assertSame('/wp-admin/admin.php', $admin->getBaseUrl());
		$this->assertSame('/wp-admin', $admin->getBasePath());

		$blog = $request('/blog/a%20b/?x=1', '/blog/index.php');
		$this->assertSame('/blog', $blog->getBaseUrl());
		$this->assertSame('a%20b', $blog->path());

		$this->assertSame('', $request('/bloggers', '/blog/index.php')->getBaseUrl());
	}

	public function test_config_works_without_extra_packages(): void {
		$config = Config::instance();
		$this->assertTrue($config->has('app.name'));
		$this->assertSame('x', $config->get('khong.co', 'x'));
	}

	public function test_validator_is_bound_and_summarizes_errors(): void {
		$validator = Funcs::app('validator')->make([], ['a' => 'required', 'b' => 'required']);
		$this->assertTrue($validator->fails());

		try {
			$validator->validate();
			$this->fail('Phải ném ValidationException.');
		}
		catch (\WPSPCORELITE\App\Validation\ValidationException $e) {
			$this->assertSame('The a field is required. (and 1 more error)', $e->getMessage());
		}
	}

	public function test_file_store_supports_tags(): void {
		$cache = Cache::store('file');
		$cache->tags(['compat'])->put('k', 1, 60);
		$this->assertSame(1, $cache->tags(['compat'])->get('k'));
		$cache->tags(['compat'])->flush();
		$this->assertNull($cache->tags(['compat'])->get('k'));
	}

	public function test_trans_replaces_laravel_placeholders(): void {
		$this->assertSame('Chào An', Funcs::trans('Chào :name', ['name' => 'An']));
	}

}
