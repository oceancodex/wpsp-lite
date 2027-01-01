<?php

namespace WPSPLITE\Tests\Feature;

use WPSPCORELITE\App\Validation\ValidationException;
use WPSPLITE\App\Http\Controllers\ApisController;
use WPSPLITE\App\Http\Middleware\ApiTokenAuthentication;
use WPSPLITE\App\Http\Middleware\EnsureEmailIsVerified;
use WPSPLITE\App\Http\Middleware\PreventRequestForgery;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\App\Widen\Support\Facades\Auth;
use WPSPLITE\Funcs;
use WPSPLITE\Tests\TestCase;

class AuthTest extends TestCase {

	private function controller(): ApisController {
		return new ApisController(Funcs::instance()->_getMainPath(), Funcs::instance()->_getRootNamespace(), Funcs::instance()->_getPrefixEnv());
	}

	public function test_login(): void {
		$password = 'a"b\\c\'' . bin2hex(random_bytes(6)); // Ký tự bị WordPress thêm slash.
		$user     = $this->makeUser('subscriber', $password);

		$response = $this->controller()->login($this->jsonRequest(['login' => $user->login, 'password' => 'sai']));
		$this->assertSame(422, $response->get_status());
		$this->assertFalse(is_user_logged_in());

		foreach ([$user->login, $user->email] as $login) {
			wp_set_current_user(0);
			$response = $this->controller()->login($this->jsonRequest(['login' => $login, 'password' => $password]));
			$this->assertSame(200, $response->get_status());
			$this->assertSame($user->id, get_current_user_id());
		}
	}

	/** Site đơn và multisite lưu cài đặt này ở hai nơi khác nhau. null: trả lại cài đặt của website. */
	private function allowRegistration(?bool $allow): void {
		remove_all_filters('pre_option_users_can_register');
		remove_all_filters('pre_site_option_registration');

		if ($allow !== null) {
			add_filter('pre_option_users_can_register', fn() => $allow ? '1' : '0');
			add_filter('pre_site_option_registration', fn() => $allow ? 'user' : 'none');
		}
	}

	/** Trước đây database báo lỗi ở rule "unique" và trang trả về 500. */
	public function test_register_rejects_a_name_with_invalid_utf8(): void {
		$this->allowRegistration(true);

		try {
			$this->controller()->register($this->jsonRequest(['name' => "a\xff\xfe", 'email' => 'a@example.com', 'password' => 'mat-khau-123', 'password_confirmation' => 'mat-khau-123']));
			$this->fail('Tên sai UTF-8 không bị từ chối.');
		}
		catch (ValidationException $e) {
			$this->assertSame(['name'], array_keys($e->errors()));
		}
		finally {
			$this->allowRegistration(null);
		}
	}

	/** Hai lần gửi form cùng lúc: lần sau phải chờ rồi mới kiểm tra, nếu không WordPress tạo hai tài khoản trùng nhau. */
	public function test_register_waits_for_another_registration(): void {
		global $wpdb;

		$name  = 'wpsp_test_' . bin2hex(random_bytes(5));
		$data  = ['name' => $name, 'email' => $name . '@example.com', 'password' => 'mat-khau-123', 'password_confirmation' => 'mat-khau-123'];
		$other = new \wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST); // Kết nối của request khác.
		$lock  = null;
		$state = [];

		// Lúc request này xin khóa, request kia vừa tạo xong tài khoản.
		$onQuery = function($query) use (&$lock, &$onQuery, $data) {
			if (preg_match("/GET_LOCK\('([^']+)'/", $query, $match)) {
				$lock = $match[1];
				remove_filter('query', $onQuery);
				UsersModel::create(['login' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
			}
			return $query;
		};
		// Lúc lưu tài khoản, request khác không lấy được khóa.
		$onInsert = function($insert) use (&$lock, &$state, $other) {
			$state[] = $other->get_var($other->prepare('SELECT IS_FREE_LOCK(%s)', (string)$lock));
			return $insert;
		};

		$this->allowRegistration(true);
		add_filter('query', $onQuery);

		try {
			try {
				// wpsp-core kiểm tra "unique" bằng kết nối riêng, không thấy tài khoản nằm trong transaction của test: WordPress từ chối ở bước lưu.
				$this->assertSame(422, $this->controller()->register($this->jsonRequest($data))->get_status(), 'Tài khoản trùng không bị từ chối.');
			}
			catch (ValidationException $e) {
				$this->assertSame(['name', 'email'], array_keys($e->errors()));
			}

			$this->assertSame('1', $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->users WHERE user_login = %s", $name)));
			$this->assertSame('1', $other->get_var($other->prepare('SELECT IS_FREE_LOCK(%s)', $lock)), 'Dữ liệu sai cũng phải mở khóa.');

			add_filter('wp_pre_insert_user_data', $onInsert);
			$response = $this->controller()->register($this->jsonRequest(['name' => $name . 'x', 'email' => 'x' . $data['email']] + $data));

			$this->assertSame(201, $response->get_status());
			$this->assertSame(['0'], $state);
			$this->assertSame('1', $other->get_var($other->prepare('SELECT IS_FREE_LOCK(%s)', $lock)));
		}
		finally {
			remove_filter('query', $onQuery);
			remove_filter('wp_pre_insert_user_data', $onInsert);
			$this->allowRegistration(null);
			$other->close();
		}
	}

	public function test_register(): void {
		$name = 'wpsp_test_' . bin2hex(random_bytes(5));
		$data = ['name' => $name, 'email' => $name . '@example.com', 'password' => 'mat-khau-123', 'password_confirmation' => 'mat-khau-123', 'role' => 'administrator'];

		$this->allowRegistration(false);
		$this->assertSame(403, $this->controller()->register($this->jsonRequest($data))->get_status());

		$this->allowRegistration(true);
		try {
			$response = $this->controller()->register($this->jsonRequest($data));
			$this->assertSame(201, $response->get_status());

			$user = get_user_by('login', $name);
			$this->assertSame([get_option('default_role')], $user->roles);
			$this->assertFalse(Auth::emailVerification()->isVerified($user));
			$this->assertStringContainsString('/wpsp-lite-verification/email/verify/' . $user->ID . '/', end($this->mails)['message']);

			// Email của user có sẵn, xem ModelsTest::test_unique_rule().
			$taken = get_users(['number' => 1, 'orderby' => 'ID'])[0]->user_email;
			$this->expectException(ValidationException::class);
			$this->controller()->register($this->jsonRequest(['name' => $name . 'x', 'email' => $taken] + $data));
		}
		finally {
			$this->allowRegistration(null);
		}
	}

	public function test_forgot_and_reset_password(): void {
		$user = $this->makeUser();

		$known   = $this->controller()->forgotPassword($this->jsonRequest(['email' => $user->email]));
		$unknown = $this->controller()->forgotPassword($this->jsonRequest(['email' => 'khong-co-' . $user->email]));
		$this->assertEquals($known->get_data(), $unknown->get_data());
		$this->assertCount(1, $this->mails);

		$this->assertSame(1, preg_match('#/wpsp-lite-auth/reset-password/([A-Za-z0-9]+)/?\?email=(\S+)#', $this->mails[0]['message'], $matches), $this->mails[0]['message']);
		$this->assertSame($user->email, rawurldecode($matches[2]));

		$reset = fn(string $token) => $this->controller()->resetPassword($this->jsonRequest([
			'email' => $user->email, 'token' => $token, 'password' => 'moi"123456', 'password_confirmation' => 'moi"123456',
		]))->get_status();

		$this->assertSame(422, $reset('sai'));
		$this->assertSame(200, $reset($matches[1]));
		$this->assertSame(422, $reset($matches[1]), 'Token chỉ dùng được 1 lần.');
		$this->assertTrue(Funcs::auth()->validate(['login' => $user->login, 'password' => 'moi"123456']));
	}

	/** Với "no-referrer", trình duyệt gửi form kèm "Origin: null" và PreventRequestForgery từ chối: không ai đặt lại được mật khẩu. */
	public function test_account_pages_let_the_browser_send_the_origin(): void {
		$root  = dirname(__DIR__, 2);
		$files = array_merge(glob($root . '/app/WordPress/RewriteFrontPages/*.php'), glob($root . '/resources/views/auth/*.php'));
		$this->assertNotEmpty($files);

		foreach ($files as $file) {
			$this->assertDoesNotMatchRegularExpression('/^(?!\s*\/\/).*(Referrer-Policy|name="referrer").*no-referrer(?!-when)/mi', file_get_contents($file), $file);
		}
	}

	public function test_email_verification(): void {
		$user   = $this->makeUser();
		$verify = Auth::emailVerification();

		$this->assertSame(1, preg_match('#/verify/(\d+)/([a-f0-9]{64})/?\?expires=(\d+)$#', $verify->url($user->wpUser()), $m), $verify->url($user->wpUser()));
		$this->assertFalse($verify->verify($user->wpUser(), $m[2], (int)$m[3] + 1), 'Đổi hạn dùng phải làm sai chữ ký.');
		$this->assertFalse($verify->verify($this->makeUser()->wpUser(), $m[2], (int)$m[3]));
		$this->assertTrue($verify->verify($user->wpUser(), $m[2], (int)$m[3]));
		$this->assertTrue($verify->isVerified($user->wpUser()));

		$user->update(['email' => 'doi-' . $user->email]);
		$this->assertFalse($verify->isVerified($user->wpUser()), 'Đổi email phải xác thực lại.');
	}

	public function test_middlewares(): void {
		$next = fn() => 'next';
		$user = $this->makeUser();

		// Email chưa xác thực: không bao giờ cho qua.
		wp_set_current_user($user->id);
		$this->assertFalse((new EnsureEmailIsVerified())->handle($this->jsonRequest([]), $next));

		// Nonce.
		$csrf = new PreventRequestForgery();
		$this->assertSame(403, $csrf->handle($this->jsonRequest([]), $next)->get_status());
		$this->assertSame(403, $csrf->handle($this->jsonRequest(['_wpnonce' => 'sai']), $next)->get_status());
		$valid = $this->jsonRequest(['_wpnonce' => wp_create_nonce('wp_rest')]);
		$this->assertSame('next', $csrf->handle($valid, $next));
		$valid->headers->set('Origin', untrailingslashit(home_url()));
		$this->assertSame('next', $csrf->handle($valid, $next));
		foreach (['https://evil.example', 'null'] as $origin) {
			$valid->headers->set('Origin', $origin);
			$this->assertSame(403, $csrf->handle($valid, $next)->get_status());
		}

		// API token.
		$token = Auth::apiToken()->issue($user->wpUser());
		$this->assertSame($user->id, Auth::apiToken()->find($token)?->ID);
		$this->assertNull(Auth::apiToken()->find('12345678'));
		$this->assertNull(Auth::apiToken()->find($user->id . '|' . str_repeat('0', 64)));
		Auth::apiToken()->issue($user->wpUser());
		$this->assertNull(Auth::apiToken()->find($token), 'Token cũ phải mất hiệu lực.');
		$this->assertFalse((new ApiTokenAuthentication())->handle($this->jsonRequest([]), $next));
	}

}
