<?php

namespace WPSPLITE\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use WPSPCORELITE\App\WordPress\RewriteFrontPages\BaseRewriteFrontPage;
use WPSPLITE\App\Widen\Routes\Apis\Apis;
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

	/** WordPress cài trong thư mục con (https://site.com/blog) hoặc multisite dạng thư mục. */
	public function test_subdirectory_is_removed_from_request_uri(): void {
		$home = static fn() => 'https://site.com/blog';
		add_filter('home_url', $home);

		try {
			foreach (['/blog/login?a=1' => '/login?a=1', '/blog/' => '/', '/blog?a=1' => '/?a=1', '/blog-moi/login' => '/blog-moi/login', '/login' => '/login'] as $uri => $expected) {
				$this->assertSame($expected, Funcs::instance()->_stripHomePath($uri));
			}
		}
		finally {
			remove_filter('home_url', $home);
		}
	}

	/** [khai báo middleware, được đi qua, mã lỗi khi khai báo sai] */
	public static function middlewares(): array {
		$wpsp    = MiddlewareWithArgs::class;
		$laravel = MiddlewareWithParameters::class;

		return [
			'tham số của class'              => [$wpsp . ':a,b', true, null],
			'tham số có tên'                 => [[$wpsp, 'abilities:a,b'], true, null],
			'trong block con'                => [['relation' => 'AND', [$wpsp, 'abilities:a,b'], $wpsp . ':a,b'], true, null],
			'thiếu tham số'                  => [$wpsp, false, null],
			'kiểu Laravel'                   => [$laravel . ':a,b', true, null],
			'kiểu Laravel, sai tham số'      => [$laravel . ':a', false, null],
			'class không tồn tại'            => ['khong-co', false, 500],
			'middleware không nhận tham số'  => [[$laravel, 'abilities:a,b'], false, 500],
			'hai middleware lồng trong mảng' => [[$wpsp, $laravel], false, 500],
			'hai can: lồng trong mảng'       => [['can:read', 'can:khong-co'], false, 500],
			'object'                         => [new MiddlewareWithArgs(), false, 500],
			'để trống'                       => [null, true, null],
		];
	}

	/** Khai báo sai phải chặn route và báo lỗi, không được bỏ qua phần viết sai. */
	#[DataProvider('middlewares')]
	public function test_middleware_declarations($middleware, bool $passed, ?int $status): void {
		$route = Apis::instance();
		$call  = fn(string $method, ...$args) => (new \ReflectionMethod($route, $method))->invoke($route, ...$args);
		$log   = ini_set('error_log', tempnam(sys_get_temp_dir(), 'log'));

		try {
			$this->assertSame($passed, $call('isPassedMiddleware', [['relation' => 'AND', $middleware]])); // Dạng mà Route::middleware() lưu lại.
			$this->assertSame($status, $call('getResponseStatusCode', $call('getBlockedMiddlewareResponse')));
			$this->assertSame($status !== null, filesize(ini_get('error_log')) > 0);
		}
		finally {
			unlink(ini_get('error_log'));
			ini_set('error_log', (string)$log);
		}
	}

	/** Dạng mà $this->middleware() trong controller lưu lại: mọi middleware đều phải chạy. */
	public function test_consecutive_can_middlewares_are_all_checked(): void {
		wp_set_current_user($this->makeUser()->id);

		$passed = fn(array $block) => (new \ReflectionMethod(Apis::class, 'isPassedMiddleware'))->invoke(Apis::instance(), [$block]);
		$this->assertTrue($passed(['can:read', 'can:level_0']));
		$this->assertFalse($passed(['can:read', 'can:manage_options']));
		$this->assertFalse($passed(['throttle:100,1,wpsp-lite-test', 'can:manage_options']));
	}

	/** Tham số của route REST lấy từ request của WordPress, không phải từ URL của trang. */
	public function test_rest_route_parameters(): void {
		$server = rest_get_server();

		foreach (['wpsp-lite-test/{id}/{number}', 'wpsp-lite-test/([^\/]+)/number/(\d+)'] as $path) {
			$route = Apis::instance()->get($path, fn($id, $number) => [$id, $number]);
			Apis::instance()->registerRestRoute($route);
		}

		foreach (['a%20b/7', 'a%20b/number/7'] as $path) {
			$response = $server->dispatch(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test/$path"));
			$this->assertSame(['a b', '7'], $response->get_data());
		}

		// Chỉ phần sau namespace mới là tham số.
		$route = Apis::instance()->get('(wpsp-lite-test-file/.*)', fn($file) => $file);
		Apis::instance()->registerRestRoute($route);
		$response = $server->dispatch(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-file/a/b.txt"));
		$this->assertSame('wpsp-lite-test-file/a/b.txt', $response->get_data());

		// rest_do_request(): dữ liệu GET / POST cũng là của request REST.
		$route = Apis::instance()->post('wpsp-lite-test-input', fn($id, $number = 1) => [$id, $number]);
		Apis::instance()->registerRestRoute($route);

		$request = new \WP_REST_Request('POST', "/$route->namespace/$route->version/wpsp-lite-test-input");
		$request->set_body_params(['id' => '5']);
		$this->assertSame(['5', 1], $server->dispatch($request)->get_data());
	}

	/** GET và POST khai báo cho cùng một đường dẫn: phương thức sau không xoá phương thức trước. */
	public function test_rest_methods_on_same_path(): void {
		rest_get_server();

		foreach (['GET', 'POST'] as $method) {
			(new \ReflectionMethod(Apis::class, 'addRestEndpoint'))->invoke(Apis::instance(), 'wpsp-lite-test/v1', 'item', [
				'methods'             => $method,
				'callback'            => fn() => $method,
				'permission_callback' => '__return_true',
			]);
		}

		foreach (['GET', 'POST'] as $method) {
			$this->assertSame($method, rest_do_request(new \WP_REST_Request($method, '/wpsp-lite-test/v1/item'))->get_data());
		}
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

/** Kiểu WPSP: $args và tham số viết sau dấu ":". */
class MiddlewareWithArgs {

	public function handle($request, \Closure $next, $args = [], ...$parameters) {
		return array_merge($args['abilities'] ?? [], $parameters) === ['a', 'b'] ? $next($request) : false;
	}

}

/** Kiểu Laravel: không có $args, tên tham số tuỳ ý. */
class MiddlewareWithParameters {

	public function handle($req, \Closure $n, ...$roles) {
		return $roles === ['a', 'b'] ? $n($req) : false;
	}

}
