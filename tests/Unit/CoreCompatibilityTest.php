<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\Funcs;

/**
 * Những gì phải giống nhau giữa wpsp-core-lite và wpsp-core (sau khi chuyển theo UPGRADE.md).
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

	public function test_request_array_accepts_a_list_of_keys(): void {
		$request = new Request(['a' => '1', 'b' => ['x'], 'c' => '3']);

		$this->assertSame(['a' => '1', 'b' => ['x']], $request->array(['a', 'b', 'missing']));
		$this->assertSame(['x'], $request->array('b'));
		$this->assertSame(['1'], $request->array('a'));
		$this->assertSame([], $request->array('missing'));
		$this->assertSame(['a' => '1', 'b' => ['x'], 'c' => '3'], $request->array());
	}

	public function test_config_works_without_extra_packages(): void {
		$this->assertNotEmpty(Funcs::config('app.name'));
		$this->assertSame('x', Funcs::config('khong.co', 'x'));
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

	public function test_transient_store_supports_tags(): void {
		$cache = Cache::store('transient');
		$key   = $cache->tags(['compat'])->taggedItemKey('k');

		try {
			$cache->tags(['compat'])->put('k', 1, 60);
			$this->assertSame(1, $cache->tags(['compat'])->get('k'));
			$cache->tags(['compat'])->flush();
			$this->assertNull($cache->tags(['compat'])->get('k'));
		}
		finally {
			// flush() chỉ đổi mã của tag: xoá cả giá trị cũ và tag, để không nằm lại trong CSDL của website.
			$cache->forget($key);
			$cache->forget('tag:compat:key');
		}
	}

	public function test_container_passes_unnamed_values_to_variadic_parameter(): void {
		$this->assertSame([1, [2, 3]], Funcs::app()->call(fn($a, ...$rest) => [$a, $rest], ['a' => 1, 2, 3]));
	}

	public function test_trans_replaces_laravel_placeholders(): void {
		$this->assertSame('Chào An', Funcs::trans('Chào :name', ['name' => 'An']));
	}

}
