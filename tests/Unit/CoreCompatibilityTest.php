<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Http\IpUtils;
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

	public function test_container_fills_a_variadic_parameter_from_a_binding(): void {
		$app = Funcs::app();
		$app->bind(CompatInterface::class, fn() => [new CompatClass(), new CompatClass()]);

		try {
			$this->assertCount(2, $app->call(fn(CompatInterface ...$items) => $items));
			$this->assertCount(2, $app->make(CompatList::class)->items);
		}
		finally {
			unset($app[CompatInterface::class]);
		}
	}

	public function test_resolving_callbacks_run_once_for_an_interface(): void {
		$app   = Funcs::app();
		$calls = [];
		$app->bind(CompatInterface::class, CompatClass::class);
		$app->resolving(CompatInterface::class, function() use (&$calls) { $calls[] = 'resolving'; });
		$app->afterResolving(CompatInterface::class, function() use (&$calls) { $calls[] = 'after'; });

		try {
			$app->make(CompatInterface::class);
			$this->assertSame(['resolving', 'after'], $calls);

			$app->make(CompatClass::class);
			$this->assertSame(['resolving', 'after', 'resolving', 'after'], $calls);
		}
		finally {
			unset($app[CompatInterface::class]);
		}
	}

	/** Máy chủ nghe cả IPv4 và IPv6 báo địa chỉ dạng "::ffff:1.2.3.4". */
	public function test_ipv4_mapped_addresses_are_ipv4_hosts(): void {
		$this->assertTrue(IpUtils::checkIp('::ffff:1.2.3.4', '1.2.3.4'));
		$this->assertTrue(IpUtils::checkIp('::ffff:10.1.2.3', ['10.0.0.0/8']));
		$this->assertFalse(IpUtils::checkIp('::ffff:1.2.3.5', '1.2.3.4'));
		$this->assertFalse(IpUtils::checkIp('1.2.3.4', '::ffff:0:0/96'));
		$this->assertTrue(IpUtils::isPrivateIp('100.64.0.1'));
		$this->assertTrue(IpUtils::isPrivateIp('2001:db8::1'));
		$this->assertFalse(IpUtils::isPrivateIp('8.8.8.8'));
	}

	/** Người ngoài không được nhận là proxy của website để giả địa chỉ IP. */
	public function test_private_proxies_do_not_include_public_visitors(): void {
		$proxies = Request::getTrustedProxies();
		$headers = Request::getTrustedHeaderSet();
		$ip      = fn($remote) => (new Request([], [], [], [], [], ['REMOTE_ADDR' => $remote, 'HTTP_X_FORWARDED_FOR' => '9.9.9.9']))->ip();

		try {
			Request::setTrustedProxies(['PRIVATE_SUBNETS'], Request::HEADER_X_FORWARDED_FOR);
			$this->assertSame('9.9.9.9', $ip('10.0.0.1'));
			$this->assertSame('9.9.9.9', $ip('::ffff:10.0.0.1'));
			$this->assertSame('::ffff:8.8.8.8', $ip('::ffff:8.8.8.8'));
			$this->assertSame('8.8.8.8', $ip('8.8.8.8'));
		}
		finally {
			Request::setTrustedProxies($proxies, $headers);
		}
	}

	public function test_trans_replaces_laravel_placeholders(): void {
		$this->assertSame('Chào An', Funcs::trans('Chào :name', ['name' => 'An']));
	}

}

interface CompatInterface {}

class CompatClass implements CompatInterface {}

class CompatList {

	public array $items;

	public function __construct(CompatInterface ...$items) {
		$this->items = $items;
	}

}
