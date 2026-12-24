<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPLITE\App\Widen\Config\Config;
use WPSPLITE\App\Widen\Support\Facades\Cache;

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

	public function test_config_works_without_extra_packages(): void {
		$this->assertTrue(Config::instance()->has('app.name'));
	}

}
