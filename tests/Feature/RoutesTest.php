<?php

namespace WPSPLITE\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use WPSPCORELITE\App\Auth\Access\AuthorizationException;
use WPSPCORELITE\App\Http\Controllers\BaseController;
use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\Validation\ValidationException;
use WPSPCORELITE\App\WordPress\NavigationMenus\Menus\BaseNavigationMenu;
use WPSPCORELITE\App\WordPress\PostTypes\BasePostType;
use WPSPCORELITE\App\WordPress\RewriteFrontPages\BaseRewriteFrontPage;
use WPSPCORELITE\App\WordPress\Shortcodes\BaseShortcode;
use WPSPCORELITE\App\WordPress\Taxonomies\BaseTaxonomy;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\App\Widen\Routes\AdminPages\AdminPages;
use WPSPLITE\App\Widen\Routes\Apis\Apis;
use WPSPLITE\App\Widen\Routes\Filters\Filters;
use WPSPLITE\App\Widen\Routes\PostTypes\PostTypes;
use WPSPLITE\App\Widen\Routes\RouteManager;
use WPSPLITE\App\Widen\Routes\RouteMap;
use WPSPLITE\App\Widen\Routes\Shortcodes\Shortcodes;
use WPSPLITE\App\Widen\Routes\Taxonomies\Taxonomies;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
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

	/** Website không có Page "rewrite-front-pages": body_class() không được đọc thuộc tính của null. */
	public function test_rewrite_page_without_a_page_has_a_queried_object(): void {
		global $wp_query;
		$backup   = $wp_query;
		$wp_query = new \WP_Query();
		$wp_query->set('is_rewrite', 'true');
		$wp_query->set_404();

		try {
			(new \ReflectionClass(\WPSPLITE\App\WordPress\RewriteFrontPages\wpsp_lite_with_template::class))->newInstanceWithoutConstructor()->preventNotFound();

			$this->assertFalse($wp_query->is_404);
			$this->assertSame('page', $wp_query->get_queried_object()->post_type);
			$this->assertContains('page-id-0', get_body_class());
			// WordPress 6.4 đọc comment_count của $post khi in link RSS bình luận.
			$this->assertFalse(apply_filters('feed_links_extra_show_post_comments_feed', true));
		} finally {
			remove_filter('feed_links_extra_show_post_comments_feed', '__return_false');
			$wp_query = $backup;
		}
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
			'nhóm OR, phần tử để trống'      => [['relation' => 'OR', null, [], ['relation' => 'AND', false], $wpsp], false, null],
			'nhóm OR chỉ có phần tử trống'   => [['relation' => 'OR', null], true, null],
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

	/** [đường dẫn, action, URL, kết quả] */
	public static function restActions(): array {
		return [
			'tham số tuỳ chọn'               => ['{id}', fn($id, $page = 1) => [$id, $page], '3', ['3', 1]],
			'tham số tuỳ chọn đứng trước'    => ['{id}', fn($page = 1, $id = 0) => [$id, $page], '3', ['3', 1]],
			'tên tham số khác tên trong URL' => ['{id}/{type}', fn($postId, $type, $page = 1) => [$postId, $type, $page], '3/sach', ['3', 'sach', 1]],
			'capture có tên lẫn không tên'   => ['(?P<id>\d+)/(\w+)', fn($id, $slug, $page = 1) => [$id, $slug, $page], '3/abc', ['3', 'abc', 1]],
			'...$params'                     => ['{id}', fn($id, ...$rest) => [$id, $rest], '3', ['3', []]],
		];
	}

	/** Giá trị đã gán cho tham số cùng tên không được gán tiếp cho tham số khác. */
	#[DataProvider('restActions')]
	public function test_rest_action_parameters(string $path, \Closure $action, string $url, array $expected): void {
		rest_get_server();
		$route = Apis::instance()->get('wpsp-lite-test-action/' . $path, $action);
		Apis::instance()->registerRestRoute($route);

		$this->assertSame($expected, rest_do_request(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-action/$url"))->get_data());
	}

	/** Tham số kiểu enum nhận case có giá trị tương ứng, giá trị lạ là 404. Middleware "can:" cũng nhận enum như action. */
	public function test_enum_parameters(): void {
		rest_get_server();

		$seen = [];
		$hook = Funcs::instance()->_getAppShortName() . '_authorization_denied';
		add_filter($hook, $listener = function($ability, $arguments) use (&$seen) {
			$seen = $arguments;
		}, 10, 2);

		$action = fn(Status $status, Level $level = Level::Low, ?Status $other = null) => [$status, $level, $other];
		$open   = Apis::instance()->get('wpsp-lite-test-enum/{status}', $action);
		$closed = Apis::instance()->get('wpsp-lite-test-enum-can/{status}', $action)->middleware('can:wpsp-lite-khong-co,status');

		$call = function($route, string $status, array $query = []) {
			Apis::instance()->registerRestRoute($route);
			$request = new \WP_REST_Request('GET', "/$route->namespace/$route->version/" . str_replace('{status}', $status, $route->fullPath));
			$request->set_query_params($query);
			return rest_do_request($request);
		};

		try {
			$this->assertSame([Status::Draft, Level::Low, null], $call($open, 'draft')->get_data());
			$this->assertSame([Status::Public, Level::High, Status::Draft], $call($open, 'public', ['level' => '2', 'other' => 'draft'])->get_data());
			$this->assertSame([Status::Draft, Level::Low, null], $call($open, 'draft', ['level' => '', 'other' => ''])->get_data());

			foreach ([['khac', []], ['draft', ['level' => '9']], ['draft', ['level' => 'abc']], ['draft', ['other' => ['draft']]]] as [$status, $query]) {
				$this->assertSame(404, $call($open, $status, $query)->get_status());
			}

			wp_set_current_user($this->makeUser()->id);
			$this->assertSame(403, $call($closed, 'draft')->get_status());
			$this->assertSame([Status::Draft], $seen);
			$this->assertSame(404, $call($closed, 'khac')->get_status());
		}
		finally {
			remove_filter($hook, $listener);
		}
	}

	/** Middleware của trang quản trị chạy trên mọi trang: không có model hay case của enum thì chỉ chặn route đó, không dừng trang đang mở. */
	public function test_missing_route_model_does_not_stop_other_pages(): void {
		$user = $this->makeUser('administrator');
		wp_set_current_user($user->id);

		$pages   = AdminPages::instance();
		$request = fn(array $query) => new Request($query, [], [], [], [], ['REQUEST_URI' => '/wp-admin/admin.php?' . http_build_query($query)]);
		$call    = fn(string $method, ...$args) => (new \ReflectionMethod($pages, $method))->invoke($pages, ...$args);

		foreach ([
			'user'   => [fn(UsersModel $user) => null, 'edit_user', [[], ['user' => 0], ['user' => PHP_INT_MAX]], ['user' => $user->id]],
			'status' => [fn(Status $status) => null, 'read', [['status' => 'khac']], ['status' => 'draft']],
		] as $name => [$action, $ability, $missing, $found]) {
			$route  = $pages->get('wpsp-lite-test-' . $name, $action)->can($ability, $name);
			$passed = fn(array $query) => $call('isPassedMiddleware', $route->middlewares, $request($query + ['page' => 'khac']), ['route' => $route]);

			foreach ($missing as $query) {
				$this->assertFalse($passed($query));
			}

			$this->assertTrue($passed($found));

			// Mở đúng trang của route thì mới gửi trang lỗi 404.
			$this->assertFalse($call('isServingRoute', $route, $request(['page' => 'khac'])));
			$this->assertTrue($call('isServingRoute', $route, $request(['page' => 'wpsp-lite-test-' . $name])));
		}
	}

	/** [header của request, method] */
	public static function adminRequests(): array {
		$headers = [
			'trình duyệt' => [],
			'jQuery'      => ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
			'axios'       => ['HTTP_ACCEPT' => 'application/json, text/plain, */*'],
		];
		$cases   = [];

		foreach ($headers as $name => $server) {
			foreach (['GET', 'POST'] as $method) {
				$cases["$name $method"] = [$server, $method];
			}
		}

		return $cases;
	}

	/** jQuery ($.post, .load) và axios gửi kèm header riêng khi gọi trang quản trị: route vẫn phải chạy như request thường. */
	#[DataProvider('adminRequests')]
	public function test_admin_routes_run_for_every_kind_of_request(array $server, string $method): void {
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';

		$pages    = AdminPages::instance();
		$property = new \ReflectionProperty($pages, 'request');
		$before   = [$_SERVER, $property->getValue($pages), $GLOBALS['current_screen'] ?? null];

		try {
			$_SERVER                   = $server + array_diff_key($_SERVER, ['HTTP_ACCEPT' => 1]);
			$GLOBALS['current_screen'] = \WP_Screen::get('toplevel_page_wpsp-lite-test');
			$property->setValue($pages, new Request(['page' => 'wpsp-lite-test'], [], [], [], [], $server + [
				'REQUEST_METHOD' => $method,
				'REQUEST_URI'    => '/wp-admin/admin.php?page=wpsp-lite-test',
			]));

			AdminRequestPage::$calls = 0;
			$pages->execute($pages->{strtolower($method)}('wpsp-lite-test', [AdminRequestPage::class, 'save']));

			$this->assertSame(1, AdminRequestPage::$calls);
		}
		finally {
			[$_SERVER, $request, $GLOBALS['current_screen']] = $before;
			$property->setValue($pages, $request);
		}
	}

	/** [action, mã trả về khi URL không có tham số] */
	public static function actionsWithParameters(): array {
		return [
			'enum'                       => [fn(Status $status) => 'ok', 404],
			'model'                      => [fn(UsersModel $user) => 'ok', 404],
			'số'                         => [fn(int $id) => 'ok', 404],
			'không khai kiểu'            => [fn($id) => 'ok', 200],
			'cho phép null'              => [fn(?Status $status, ?UsersModel $user, ?int $id) => 'ok', 200],
			'có giá trị mặc định'        => [fn(Status $status = Status::Draft, int $id = 1) => 'ok', 200],
			'đối tượng do container tạo' => [fn(Request $request, ControllerWithErrors $controller) => 'ok', 200],
		];
	}

	/** URL thiếu tham số bắt buộc của action là 404, không phải TypeError. */
	#[DataProvider('actionsWithParameters')]
	public function test_missing_required_parameter(\Closure $action, int $status): void {
		rest_get_server();
		$route = Apis::instance()->get('wpsp-lite-test-missing', $action);
		Apis::instance()->registerRestRoute($route);

		$this->assertSame($status, rest_do_request(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-missing"))->get_status());
	}

	/** Hook không truyền enum / model mà action bắt buộc phải có: chỉ bỏ qua action đó, filter giữ nguyên giá trị, ghi log một lần. */
	public function test_hook_without_a_required_model_is_skipped(): void {
		$app = Funcs::app();
		$old = $app->bound('log') ? $app->make('log') : null; // Lite không có logger.
		$log = new class {
			public array $messages = [];

			public function error($message, array $context = []): void {
				$this->messages[] = $message;
			}
		};
		$app->instance('log', $log);

		try {
			foreach ([
				fn($value, UsersModel $user) => "$value|model",
				fn($value, Status $status) => "$value|enum",
				fn($value, ?UsersModel $user, ?Status $status) => "$value|null",
			] as $action) {
				RouteManager::instance()->executeRoute(Filters::instance()->filter('wpsp-lite-test-missing', $action));
			}

			$this->assertSame('a|null', apply_filters('wpsp-lite-test-missing', 'a'));
			$this->assertSame('b|null', apply_filters('wpsp-lite-test-missing', 'b'));
			$this->assertCount(2, $log->messages);
			$this->assertStringContainsString('Skipped the "wpsp-lite-test-missing" filter.', $log->messages[0]);
		}
		finally {
			$old ? $app->instance('log', $old) : $app->forgetInstance('log');
			remove_all_filters('wpsp-lite-test-missing');
		}
	}

	/** rest_do_request(): route từ chối thì nơi gọi nhận mã lỗi, trang đang mở vẫn chạy tiếp. */
	public function test_internal_rest_request_returns_errors(): void {
		rest_get_server();

		$call = function(string $action, array $query = []) {
			$route = Apis::instance()->get('wpsp-lite-test-error/' . $action, [ControllerWithErrors::class, $action]);
			Apis::instance()->registerRestRoute($route);
			$request = new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-error/$action");
			$request->set_query_params($query);
			return rest_do_request($request);
		};

		$this->assertSame(403, $call('denied')->get_status());
		$this->assertSame(404, $call('model', ['user' => PHP_INT_MAX])->get_status());
		$this->assertSame(403, $call('unauthorized')->get_status());

		$invalid = $call('invalid');
		$this->assertSame(422, $invalid->get_status());
		$this->assertSame(['name' => ['Sai tên.']], $invalid->get_data()['data']['errors']);

		$this->expectExceptionObject(new \RuntimeException('Lỗi trong action.'));
		$call('broken');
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

	/** Route::match() / any(): mỗi phương thức một route, name() và middleware() áp dụng cho tất cả. */
	public function test_match_and_any(): void {
		rest_get_server();

		$middleware = function($request, $next) {
			$response = $next($request);
			$response->header('X-Wpsp-Lite-Test', '1');
			return $response;
		};

		$routes = [
			'match' => [Apis::instance()->match(['GET', 'post'], 'wpsp-lite-test-match', fn() => 'ok'), ['GET' => 200, 'POST' => 200, 'PUT' => 404]],
			'any'   => [Apis::instance()->any('wpsp-lite-test-any', fn() => 'ok'), ['GET' => 200, 'POST' => 200, 'PUT' => 200, 'PATCH' => 200, 'DELETE' => 200]],
		];

		foreach ($routes as $name => [$route, $statuses]) {
			$route->name('wpsp-lite-test.' . $name)->middleware($middleware);

			foreach ([$route, ...(new \ReflectionProperty($route, 'siblings'))->getValue($route)] as $one) {
				$this->assertSame(['[AND: Closure]'], $one->gatherMiddleware());
				Apis::instance()->registerRestRoute($one);
			}

			foreach ($statuses as $method => $status) {
				$response = rest_do_request(new \WP_REST_Request($method, "/$route->namespace/$route->version/wpsp-lite-test-$name"));
				$this->assertSame($status, $response->get_status(), "$name $method");
				$this->assertSame($status === 200 ? '1' : null, $response->get_headers()['X-Wpsp-Lite-Test'] ?? null);
			}
		}
	}

	/** Route::can(...)->get(...) giống hệt Route::get(...)->can(...). */
	public function test_can_before_the_method(): void {
		rest_get_server();

		$routes = [
			'single' => fn(string $path) => Apis::instance()->can('manage_options')->get($path, fn() => 'ok'),
			'models' => fn(string $path) => Apis::instance()->can('edit_post', ['id'])->can('manage_options')->get($path . '/{id}', fn($id) => 'ok'),
			'group'  => function(string $path) {
				Apis::instance()->prefix('wpsp-lite-test-can')->can('manage_options')->group(function() use (&$route) {
					$route = Apis::instance()->get('group', fn() => 'ok');
				});
				return $route;
			},
		];

		$expected = [
			'single' => ['[AND: can:manage_options]'],
			'models' => ['[AND: can:edit_post,id]', '[AND: can:manage_options]'],
			'group'  => ['[AND: can:manage_options]'],
		];

		foreach ($routes as $name => $create) {
			$route = $create('wpsp-lite-test-can/' . $name);
			$this->assertSame($expected[$name], $route->gatherMiddleware());
		}

		foreach (['single', 'group'] as $name) {
			$route = $routes[$name]('wpsp-lite-test-can/' . $name);
			Apis::instance()->registerRestRoute($route);
			$status = fn() => rest_do_request(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-can/$name"))->get_status();

			wp_set_current_user(0);
			$this->assertSame(401, $status());

			$admin = $this->makeUser()->id;
			(new \WP_User($admin))->set_role('administrator');
			wp_set_current_user($admin);
			$this->assertSame(200, $status());
		}

		// can() không dính sang route sau.
		$this->assertSame([], Apis::instance()->get('wpsp-lite-test-can/after', fn() => 1)->gatherMiddleware());
	}

	/** Gõ sai tên phương thức: chỉ route đó bị bỏ qua, lời gọi nối tiếp không gây lỗi. */
	public function test_unknown_route_method_is_reported(): void {
		$wrong = [];
		$log   = function($function) use (&$wrong) {
			$wrong[] = $function;
		};

		add_action('doing_it_wrong_run', $log);
		add_filter('doing_it_wrong_trigger_error', '__return_false');

		try {
			Apis::instance()->gett('wpsp-lite-test', fn() => 1)->name('a')->middleware('b')->can('c');
			Apis::instance()->prefix('wpsp-lite-test')->apiResource('users', 'Controller')->only(['index']);
			Apis::instance()->match(['get', 'foo'], 'wpsp-lite-test', fn() => 1)->name('a');
		}
		finally {
			remove_action('doing_it_wrong_run', $log);
			remove_filter('doing_it_wrong_trigger_error', '__return_false');
		}

		$this->assertSame(['Route::gett', 'Route::apiResource', 'Route::match'], $wrong);
		$this->assertSame('wpsp-lite-test-after', Apis::instance()->get('wpsp-lite-test-after', fn() => 1)->path); // prefix() ở trên không dính sang route sau.
	}

	/** Danh sách middleware của route, gồm mọi lần gọi middleware(). */
	public function test_gather_middleware_lists_every_group(): void {
		$route = Apis::instance()->get('wpsp-lite-test-gather', fn() => 1)
			->middleware('throttle:50,1')
			->middleware(fn($request, $next) => $next($request))
			->middleware(['relation' => 'OR', 'can:read', ['relation' => 'AND', MiddlewareWithArgs::class, 'can:edit_posts']]);

		$this->assertSame(
			'[AND: throttle:50,1], [AND: Closure], [OR: can:read, (AND: ' . MiddlewareWithArgs::class . ', can:edit_posts)]',
			implode(', ', $route->gatherMiddleware())
		);
	}

	/** Header mà middleware đặt sau $next($request) phải tới được kết quả của route. */
	public function test_middleware_headers_reach_the_response(): void {
		rest_get_server();

		$header = fn(array $headers, bool $pass = true) => function($request, $next) use ($headers, $pass) {
			$response = $next($request);
			foreach ($headers as $name => $value) {
				$response->header($name, $value);
			}
			return $pass ? $response : false;
		};

		$call = function(string $path, \Closure $action, ...$middlewares) {
			$route = Apis::instance()->get('wpsp-lite-test-header/' . $path, $action)->middleware(...$middlewares);
			Apis::instance()->registerRestRoute($route);
			return rest_do_request(new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-header/$path"))->get_headers();
		};

		// Middleware khai báo trước nằm ngoài cùng nên giá trị của nó được giữ; Vary thì gộp lại.
		$headers = $call('order', fn() => new \WP_REST_Response([], 200, ['X-A' => 'action', 'X-B' => 'action', 'Vary' => 'C']), $header(['X-A' => '1', 'Vary' => 'A']), $header(['X-A' => '2', 'Vary' => 'B']));
		$this->assertSame(['X-A' => '1', 'X-B' => 'action', 'Vary' => 'C, A, B'], array_intersect_key($headers, ['X-A' => 1, 'X-B' => 1, 'Vary' => 1]));

		// Nhánh thua của nhóm OR không để lại header.
		$headers = $call('or', fn() => [], ['relation' => 'OR', ['relation' => 'AND', $header(['X-A' => '1']), $header([], false)], $header(['X-B' => '1'])]);
		$this->assertArrayNotHasKey('X-A', $headers);
		$this->assertSame('1', $headers['X-B']);

		// Trang lỗi không được lưu ở CDN như nội dung bình thường.
		$cache = $header(['Cache-Control' => 'public, max-age=60', 'X-A' => '1']);
		$this->assertStringContainsString('public', $call('cache', fn() => [], $cache)['Cache-Control']);
		$headers = $call('error', fn() => new \WP_REST_Response([], 404), $cache);
		$this->assertArrayNotHasKey('Cache-Control', $headers);
		$this->assertSame('1', $headers['X-A']);
	}

	/** Middleware và action phải đọc cùng một giá trị, nếu không kiểm quyền trên bài này nhưng action lại sửa bài khác. */
	public function test_middleware_and_action_read_the_same_value(): void {
		rest_get_server();

		$user  = $this->makeUser('author')->id;
		$mine  = (string)wp_insert_post(['post_title' => 'a', 'post_author' => $user]);
		$other = (string)wp_insert_post(['post_title' => 'b', 'post_author' => $this->makeUser('author')->id]);
		$route = Apis::instance()->post('wpsp-lite-test-source', fn($id) => $id)->middleware('can:edit_post,id');
		Apis::instance()->registerRestRoute($route);
		wp_set_current_user($user);

		$call = function(array $query, array $body) use ($route) {
			$request = new \WP_REST_Request('POST', "/$route->namespace/$route->version/wpsp-lite-test-source");
			$request->set_query_params($query);
			$request->set_body_params($body);
			return rest_do_request($request);
		};

		$this->assertSame(403, $call(['id' => $mine], ['id' => $other])->get_status());
		$this->assertSame($mine, $call(['id' => $other], ['id' => $mine])->get_data()); // POST trước, query sau.
		$this->assertSame($mine, $call(['id' => $mine], [])->get_data());
	}

	/** Đường dẫn được giải mã đúng một lần; GET, POST và giá trị mặc định giữ nguyên. */
	public function test_values_are_decoded_once(): void {
		rest_get_server();

		$route = Apis::instance()->post('wpsp-lite-test-decode/{name}', fn($name, $query, $body, $default = '%41+') => [$name, $query, $body, $default]);
		Apis::instance()->registerRestRoute($route);

		foreach (['C++', '100%25', 'a b', 'Việt Nam'] as $value) {
			$request = new \WP_REST_Request('POST', "/$route->namespace/$route->version/wpsp-lite-test-decode/" . rawurlencode($value));
			$request->set_query_params(['query' => $value]);
			$request->set_body_params(['body' => $value]);
			$this->assertSame([$value, $value, $value, '%41+'], rest_do_request($request)->get_data());
		}
	}

	/** Action nhận đúng request REST đang xử lý, dù đặt tên tham số là gì. */
	public function test_action_receives_the_current_rest_request(): void {
		rest_get_server();

		$route = Apis::instance()->get('wpsp-lite-test-request/{id}', fn(\WP_REST_Request $req, $id) => [$req->get_param('q'), $id]);
		Apis::instance()->registerRestRoute($route);

		$request = new \WP_REST_Request('GET', "/$route->namespace/$route->version/wpsp-lite-test-request/3");
		$request->set_query_params(['q' => 'abc']);
		$this->assertSame(['abc', '3'], rest_do_request($request)->get_data());
	}

	/** Đối số của hook, shortcode, block... không lấy từ URL hay form của người dùng. */
	public function test_component_arguments_ignore_the_request(): void {
		$request = (new \ReflectionMethod(Apis::class, 'resolveCurrentRequest'))->invoke(Apis::instance());
		$names   = ['content', 'extra', 'value'];

		foreach ($names as $name) {
			$request->query->set($name, 'query');
			$request->request->set($name, 'post');
		}

		try {
			RouteManager::instance()->executeRoute(Filters::instance()->filter('wpsp-lite-test', fn($value, $extra = 'default') => "$value|$extra"));
			$this->assertSame('100%25|default', apply_filters('wpsp-lite-test', '100%25'));

			// URL chứa tên của shortcode: "?a=wpsp-lite-test&content=...".
			$route  = Shortcodes::instance()->shortcode('wpsp-lite-test', [ControllerWithErrors::class, 'denied']);
			$params = (new \ReflectionMethod(Shortcodes::class, 'getCallParams'))->invoke(
				Shortcodes::instance(), $route->path, $route->fullPath, '/?a=wpsp-lite-test', fn($atts, $content, $extra = 'default') => null, null,
				['route' => $route, 'atts' => ['a' => '1'], 'content' => '100%25']
			);
			$this->assertSame(['atts' => ['a' => '1'], 'content' => '100%25', 'extra' => 'default'], array_slice($params, 0, 3));
		}
		finally {
			foreach ($names as $name) {
				$request->query->remove($name);
				$request->request->remove($name);
			}
			remove_all_filters('wpsp-lite-test');
		}
	}

	/** Tham số mà WordPress không truyền cho shortcode, block... nhận giá trị mặc định, dù URL có chứa tên của chúng hay không. */
	public function test_component_parameters_use_their_default_value(): void {
		$route = Shortcodes::instance()->shortcode('wpsp-lite-test', [ControllerWithErrors::class, 'denied']);

		foreach (['/', '/?a=wpsp-lite-test'] as $uri) {
			$params = (new \ReflectionMethod(Shortcodes::class, 'getCallParams'))->invoke(
				Shortcodes::instance(), $route->path, $route->fullPath, $uri, fn($atts, $missing, int $limit = 5, $none = null, ...$rest) => null, null,
				['route' => $route, 'atts' => []]
			);
			$this->assertSame(['atts' => [], 'missing' => null, 'limit' => 5, 'none' => null], array_slice($params, 0, 4));
			$this->assertArrayNotHasKey('rest', $params);
		}
	}

	/** Shortcode "contact" đặt ở trang /contact/: tên của shortcode không phải đường dẫn, model vẫn do container tạo như ở các trang khác. */
	public function test_component_name_in_the_url_does_not_bind_models(): void {
		$route = Shortcodes::instance()->shortcode('wpsp-lite-test', [ControllerWithErrors::class, 'denied']);
		$id    = $this->makeUser('administrator')->id;

		foreach (['/', '/wpsp-lite-test/', $route->fullPath] as $uri) {
			$params = (new \ReflectionMethod(Shortcodes::class, 'getCallParams'))->invoke(
				Shortcodes::instance(), $route->path, $route->fullPath, $uri, fn($atts, UsersModel $user, Status $status, UsersModel $user_id) => null, null,
				['route' => $route, 'atts' => [], 'status' => 'draft', 'user_id' => $id]
			);
			$this->assertSame([], $params['atts']);
			$this->assertArrayNotHasKey('user', $params);

			// Đối số do WordPress truyền vào vẫn được đổi thành enum và model.
			$this->assertSame(Status::Draft, $params['status']);
			$this->assertSame($id, $params['user_id']->id);
		}
	}

	/** Chữ tự in ra (echo, wp_nav_menu()...) phải nằm đúng chỗ của shortcode, không ra đầu trang hay lẫn vào JSON của REST API. */
	public function test_printed_content_stays_in_the_place_of_the_shortcode(): void {
		$level = ob_get_level();

		try {
			foreach (['printed' => 'in ra', 'returned' => 'trả về', 'both' => 'in ra, trả về', 'nothing' => ''] as $action => $expected) {
				Shortcodes::instance()->execute(Shortcodes::instance()->shortcode("wpsp-lite-test-$action", [PrintingShortcode::class, $action]));
				$this->assertSame("TRƯỚC $expected SAU", do_shortcode("TRƯỚC [wpsp-lite-test-$action] SAU"));
			}

			Shortcodes::instance()->execute(Shortcodes::instance()->shortcode('wpsp-lite-test-broken', [PrintingShortcode::class, 'broken']));

			try {
				do_shortcode('[wpsp-lite-test-broken]');
				$this->fail('The exception disappeared.');
			}
			catch (\RuntimeException $e) {
				$this->assertSame('Lỗi trong shortcode.', $e->getMessage());
			}

			$this->assertSame($level, ob_get_level());
			$this->expectOutputString('');
		}
		finally {
			foreach (['printed', 'returned', 'both', 'nothing', 'broken'] as $action) {
				remove_shortcode("wpsp-lite-test-$action");
			}
		}
	}

	/** Class của trang có tên kết thúc bằng tên của một loại route. */
	#[DataProvider('classesNamedLikeRouteTypes')]
	public function test_class_name_does_not_change_the_parameters(string $class): void {
		$route = Apis::instance()->get('wpsp-lite-test/{code}', [$class, 'show']);
		$page  = $class::instance();
		$call  = fn(string $method, ...$args) => (new \ReflectionMethod($class, $method))->invoke($page, ...$args);

		$this->assertSame('abc', $call('getCallParams', $route->path, $route->fullPath, '/wpsp-lite-test/abc', $page, 'show', ['route' => $route])['code']);

		// do_action() không có đối số vẫn truyền '' vào callback của add_menu_page().
		$this->assertSame([], $call('mapHookArgs', (new \ReflectionMethod($class, 'show'))->getParameters(), ['']));
	}

	public static function classesNamedLikeRouteTypes(): array {
		return [[OrderActions::class], [OrderAjaxs::class], [OrderFilters::class]];
	}

	/** "blog/{slug?}": bỏ trống tham số cuối thì không cần dấu "/". */
	public function test_optional_parameter(): void {
		$pattern = '/^' . Funcs::instance()->_regexPath('blog/{slug?}') . '$/iu';

		foreach (['blog' => null, 'blog/abc' => 'abc', 'blogabc' => false, 'blog/a/b' => false] as $path => $slug) {
			$this->assertSame($slug === false ? 0 : 1, preg_match($pattern, $path, $matches, PREG_UNMATCHED_AS_NULL), $path);
			$this->assertSame($slug ?: null, $matches['slug'] ?? null);
		}

		Apis::instance()->get('wpsp-lite-test-optional/{slug?}', fn($slug = 'x') => $slug)->name('wpsp-lite-test.optional');
		$this->assertStringEndsWith('/wpsp-lite-test-optional', Funcs::route('Apis', 'wpsp-lite-test.optional', true));
		$this->assertStringEndsWith('/wpsp-lite-test-optional', Funcs::route('Apis', 'wpsp-lite-test.optional', null, true));
		$this->assertStringEndsWith('/wpsp-lite-test-optional/abc', Funcs::route('Apis', 'wpsp-lite-test.optional', ['slug' => 'abc'], true));
	}

	/** Mở link do route() tạo ra phải đọc lại được đúng các giá trị đã truyền vào. */
	public function test_link_values_are_encoded(): void {
		Apis::instance()->get('wpsp-lite-test-link/{id}', fn($id) => $id)->name('wpsp-lite-test.link');

		foreach (['C++', 'a&admin=1', 'x#y', 'a/b', '100%25', 'an+thu@example.com', 'https://example.com/?a=1&b=2#c'] as $value) {
			$url = Funcs::route('Apis', 'wpsp-lite-test.link', ['id' => $value, 'q' => $value, 'list' => ['k' => $value]], true);
			$this->assertStringEndsWith('/wpsp-lite-test-link/' . rawurlencode($value), strtok($url, '?'));
			parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
			$this->assertSame(['q' => $value, 'list' => ['k' => $value]], array_intersect_key($query, ['q' => 1, 'list' => 1]));
		}

		// $sanitize = false: trả về nguyên giá trị, dùng cho mẫu như "{id}".
		$this->assertStringEndsWith('/wpsp-lite-test-link/{id}?q=a b', Funcs::route('Apis', 'wpsp-lite-test.link', ['id' => '{id}', 'q' => 'a b'], true, false));
	}

	/** Model và enum đưa vào link bằng khoá, giá trị của chúng. Không ghi tên thì điền lần lượt vào các tham số của đường dẫn. */
	public function test_link_accepts_models_and_unnamed_values(): void {
		Apis::instance()->get('wpsp-lite-test-link/{user}/{status}', fn($user, $status) => null)->name('wpsp-lite-test.link-model');

		$user = $this->makeUser();
		$link = fn($args) => Funcs::route('Apis', 'wpsp-lite-test.link-model', $args, true);
		$path = "/wpsp-lite-test-link/$user->id/draft";

		$this->assertStringEndsWith($path, $link(['user' => $user, 'status' => Status::Draft]));
		$this->assertStringEndsWith($path, $link([$user, 'draft']));
		$this->assertStringEndsWith($path, $link(['status' => 'draft', $user]));
		$this->assertStringEndsWith("/wpsp-lite-test-link/$user->id", $link($user));

		parse_str((string)parse_url($link([$user, 'draft', 'level' => Level::High, 'list' => [$user]]), PHP_URL_QUERY), $query);
		$this->assertSame(['level' => '2', 'list' => [(string)$user->id]], array_intersect_key($query, ['level' => 1, 'list' => 1]));
	}

	/** Method chưa hỗ trợ (where(), withoutMiddleware()...) hoặc gõ sai: bỏ hẳn route đó, không mở ra route thiếu ràng buộc. */
	public function test_unsupported_chained_method_drops_the_route(): void {
		$manager = RouteManager::instance();
		$count   = count($manager->all());
		$wrong   = [];
		$log     = function($function) use (&$wrong) {
			$wrong[] = $function;
		};

		add_action('doing_it_wrong_run', $log);
		add_filter('doing_it_wrong_trigger_error', '__return_false');

		try {
			Apis::instance()->get('wpsp-lite-test-drop/{id}', fn() => 1)->name('wpsp-lite-test.drop')->where('id', '\d+')->middleware('can:read');
			Apis::instance()->match(['get', 'post'], 'wpsp-lite-test-drop', fn() => 1)->midleware('can:read')->name('wpsp-lite-test.drop');
		}
		finally {
			remove_action('doing_it_wrong_run', $log);
			remove_filter('doing_it_wrong_trigger_error', '__return_false');
		}

		$this->assertSame(['Route::get()->where', 'Route::get()->midleware'], $wrong);
		$this->assertCount($count, $manager->all());
		$this->assertArrayNotHasKey('wpsp-lite-test.drop', RouteMap::instance()->getMap()['Apis']);

		// Route đã chạy: lỗi như bình thường, không bỏ route.
		$route = $manager->all()[0];
		$this->expectException(\BadMethodCallException::class);
		$route->khongCo();
	}

	public function test_taxonomy_and_post_type_use_wordpress_defaults(): void {
		$manager = RouteManager::instance();

		try {
			$manager->executeRoute(Taxonomies::instance()->taxonomy('wpsp_lite_test_tax', [TaxonomyWithoutLabels::class, 'init']));
			$manager->executeRoute(PostTypes::instance()->post_type('wpsp_lite_test_pt', [PostTypeWithDefaults::class, 'init']));
			$manager->executeRoute(PostTypes::instance()->post_type('wpsp_lite_test_pt2', [PostTypeWithoutQueryVar::class, 'init']));

			$this->assertSame(get_taxonomy('post_tag')->labels->search_items, get_taxonomy('wpsp_lite_test_tax')->labels->search_items);
			$this->assertSame('wpsp_lite_test_pt', get_post_type_object('wpsp_lite_test_pt')->query_var);
			$this->assertFalse(get_post_type_object('wpsp_lite_test_pt2')->query_var);
		}
		finally {
			unregister_taxonomy('wpsp_lite_test_tax');
			unregister_post_type('wpsp_lite_test_pt');
			unregister_post_type('wpsp_lite_test_pt2');
		}
	}

	/** Các cách đổi label và args mà stub hướng dẫn. */
	public static function customProperties(): array {
		return [
			'$this->name'                 => [function($type) {
				$type->name   = 'Sách';
				$type->public = false;
			}],
			'$this->args->labels = []'    => [function($type) {
				$type->args->labels = ['name' => 'Sách'];
				$type->args->public = false;
			}],
			"\$this->args->labels['name']" => [function($type) {
				$type->args->labels['name'] = 'Sách';
				$type->args->public         = false;
			}],
			'$this->args = []'            => [function($type) {
				$type->args = ['public' => false, 'labels' => ['name' => 'Sách']];
			}],
			'$this->name và $this->args'  => [function($type) {
				$type->name = 'Sách';
				$type->args = ['public' => false];
			}],
		];
	}

	#[DataProvider('customProperties')]
	public function test_custom_properties_of_post_type_and_taxonomy(\Closure $custom): void {
		PostTypeWithCustomProperties::$custom = TaxonomyWithCustomProperties::$custom = $custom;

		try {
			RouteManager::instance()->executeRoute(PostTypes::instance()->post_type('wpsp_lite_test_pt', [PostTypeWithCustomProperties::class, 'init']));
			RouteManager::instance()->executeRoute(Taxonomies::instance()->taxonomy('wpsp_lite_test_tax', [TaxonomyWithCustomProperties::class, 'init']));

			foreach ([get_post_type_object('wpsp_lite_test_pt'), get_taxonomy('wpsp_lite_test_tax')] as $object) {
				$this->assertSame('Sách', $object->labels->name);
				$this->assertSame('Tìm sách', $object->labels->search_items); // Khai báo ở class.
				$this->assertFalse($object->public);
			}
		}
		finally {
			unregister_post_type('wpsp_lite_test_pt');
			unregister_taxonomy('wpsp_lite_test_tax');
		}
	}

	public function test_navigation_menu_uses_wordpress_defaults(): void {
		$id = wp_create_nav_menu('wpsp-lite-test-menu');
		wp_update_nav_menu_item($id, 0, ['menu-item-title' => 'Mục', 'menu-item-url' => 'https://example.com', 'menu-item-status' => 'publish']);

		$menu = new class extends BaseNavigationMenu {
			use InstancesTrait;
			public $menu = 'wpsp-lite-test-menu';
		};

		// WordPress không in lại id đã dùng trên cùng trang.
		$html = fn(string $html) => preg_replace('/ id="[^"]*"/', '', $html);
		ob_start();
		$menu->renderNavMenu();
		$this->assertSame($html(wp_nav_menu(['menu' => 'wpsp-lite-test-menu', 'echo' => false])), $html(ob_get_clean()));
	}

	/** Giá trị "{tên}|{đường dẫn tuyệt đối}" mà bản trước đã lưu vẫn dùng được, và không lộ đường dẫn ra REST API. */
	public function test_theme_template_saved_by_previous_version(): void {
		$template = array_values(array_filter(array_keys(wp_get_theme()->get_page_templates(null, 'page')), fn($name) => str_starts_with($name, 'wpsp-lite')))[0];
		$this->assertStringEndsWith('.php', $template);

		$id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'WPSP Lite test']);
		add_post_meta($id, '_wp_page_template', substr($template, 0, -4) . '|C:%%slash%%old%%slash%%file.php');

		$this->assertSame($template, get_page_template_slug($id));
		$this->assertSame($template, rest_do_request(new \WP_REST_Request('GET', '/wp/v2/pages/' . $id))->get_data()['template']);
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

class ControllerWithErrors extends BaseController {

	use InstancesTrait;

	public function customProperties() {
		$this->middleware('can:khong-co')->only('denied');
	}

	public function denied() {}

	public function model(UsersModel $user) {}

	public function unauthorized() {
		throw new AuthorizationException();
	}

	public function invalid() {
		throw ValidationException::withMessages(['name' => ['Sai tên.']]);
	}

	public function broken() {
		throw new \RuntimeException('Lỗi trong action.');
	}

}

class PrintingShortcode extends BaseShortcode {

	use InstancesTrait;

	public function printed() {
		echo 'in ra';
	}

	public function returned() {
		return 'trả về';
	}

	public function both() {
		echo 'in ra, ';
		return 'trả về';
	}

	public function nothing() {}

	public function broken() {
		echo 'in dở';
		throw new \RuntimeException('Lỗi trong shortcode.');
	}

}

class OrderFilters extends BaseController {

	use InstancesTrait;

	public function show($code) {}

}

class OrderActions extends OrderFilters {}

class OrderAjaxs extends OrderFilters {}

/** Kiểu WPSP: $args và tham số viết sau dấu ":". */
class MiddlewareWithArgs {

	public function handle($request, \Closure $next, $args = [], ...$parameters) {
		return array_merge($args['abilities'] ?? [], $parameters) === ['a', 'b'] ? $next($request) : false;
	}

}

enum Status: string {

	case Draft  = 'draft';
	case Public = 'public';

}

enum Level: int {

	case Low  = 1;
	case High = 2;

}

/** Kiểu Laravel: không có $args, tên tham số tuỳ ý. */
class MiddlewareWithParameters {

	public function handle($req, \Closure $n, ...$roles) {
		return $roles === ['a', 'b'] ? $n($req) : false;
	}

}

class TaxonomyWithoutLabels extends BaseTaxonomy {

	use InstancesTrait;

	public $object_type = 'post';

}

class PostTypeWithDefaults extends BasePostType {

	use InstancesTrait;

}

class PostTypeWithoutQueryVar extends BasePostType {

	use InstancesTrait;

	public $query_var = false;

}

class PostTypeWithCustomProperties extends BasePostType {

	use InstancesTrait;

	public static ?\Closure $custom = null;

	public $search_items = 'Tìm sách';

	public function customProperties() {
		(self::$custom)($this);
	}

}

class TaxonomyWithCustomProperties extends BaseTaxonomy {

	use InstancesTrait;

	public static ?\Closure $custom = null;

	public $object_type  = 'post';
	public $search_items = 'Tìm sách';

	public function customProperties() {
		(self::$custom)($this);
	}

}

class AdminRequestPage {

	public static int $calls = 0;

	public function save(): void {
		self::$calls++;
	}

}
