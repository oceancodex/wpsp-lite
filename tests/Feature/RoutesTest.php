<?php

namespace WPSPLITE\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use WPSPCORELITE\App\WordPress\RewriteFrontPages\BaseRewriteFrontPage;
use WPSPLITE\Funcs;
use WPSPLITE\Tests\TestCase;

class RoutesTest extends TestCase {

	public static function urls(): array {
		return [
			['wpsp-lite-auth/login', '/wpsp-lite-auth/login', '/wpsp-lite-auth/login'],
			['wpsp-lite-auth/login', '/wpsp-lite-auth/login/', '/wpsp-lite-auth/login/'],
			['wpsp-lite-auth/login', '/wpsp-lite-auth/login/?a=1', '/wpsp-lite-auth/login/'],
			['demo(?P<queries>.*)$', '/demo?a=1', '/demo?a=1'],
		];
	}

	/** Đường dẫn được so khớp đầu tiên. */
	#[DataProvider('urls')]
	public function test_query_string_is_not_part_of_path(string $route, string $uri, string $first): void {
		$page = (new \ReflectionClass(\WPSPLITE\App\WordPress\RewriteFrontPages\wpsp_lite_auth::class))->newInstanceWithoutConstructor();
		$this->assertSame($first, (new \ReflectionMethod(BaseRewriteFrontPage::class, 'requestPathCandidates'))->invoke($page, $route, $uri)[0]);
	}

	public function test_named_routes_used_by_views_exist(): void {
		foreach (['login', 'register', 'forgot_password', 'reset_password', 'logout', 'nonce'] as $name) {
			$this->assertStringContainsString('/wpsp_lite/v1/auth/', Funcs::route('Apis', 'auth.' . $name, true));
		}
		foreach (['wpsp_lite_verification.notice', 'wpsp_lite_verification.resend', 'wpsp_lite_auth.login'] as $name) {
			$this->assertNotEmpty(Funcs::route('RewriteFrontPages', $name, true));
		}
	}

	public function test_view_renders_without_blade(): void {
		$html = Funcs::view('auth.login')->render();
		$this->assertStringContainsString('name="_wpnonce"', $html);
		$this->assertStringContainsString('/auth/login"', $html);
	}

}
