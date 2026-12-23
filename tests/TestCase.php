<?php

namespace WPSPLITE\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Models\UsersModel;

/**
 * Base cho feature test chạy trên WordPress thật.
 *
 * Mỗi test nằm trong 1 transaction và được ROLLBACK khi xong, nên dữ liệu tạo ra không ở lại database.
 * Email không được gửi thật, xem $this->mails.
 */
abstract class TestCase extends BaseTestCase {

	/** @var array<array{to: string|array, subject: string, message: string}> */
	protected array $mails = [];

	private \Closure $mailFilter;

	protected function setUp(): void {
		parent::setUp();

		if (!function_exists('wp_insert_user') || !class_exists(\WPSPLITE\Funcs::class)) {
			$this->markTestSkipped('Cần WordPress đang kích hoạt WPSP Lite.');
		}

		global $wpdb;

		// Transaction chỉ có tác dụng với InnoDB.
		foreach ([$wpdb->users, $wpdb->usermeta, $wpdb->options] as $table) {
			if ($wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS LIKE %s', $table))?->Engine !== 'InnoDB') {
				$this->markTestSkipped('Bảng ' . $table . ' không phải InnoDB, không thể hoàn tác dữ liệu test.');
			}
		}

		$this->mails      = [];
		$this->mailFilter = function($result, $mail) {
			$this->mails[] = $mail;
			return true;
		};
		add_filter('pre_wp_mail', $this->mailFilter, 10, 2);
		add_filter('send_auth_cookies', '__return_false');
		$_SERVER['HTTP_ACCEPT'] = 'application/json';

		$wpdb->query('START TRANSACTION');
	}

	protected function tearDown(): void {
		if (isset($this->mailFilter)) {
			global $wpdb;
			$wpdb->query('ROLLBACK');

			remove_filter('pre_wp_mail', $this->mailFilter, 10);
			remove_filter('send_auth_cookies', '__return_false');
			unset($_SERVER['HTTP_ACCEPT']);

			// Bộ nhớ đệm vẫn giữ dữ liệu vừa hoàn tác.
			wp_cache_flush();
			wp_set_current_user(0);
			wp_roles()->for_site();
		}

		parent::tearDown();
	}

	/** Request JSON để gọi thẳng method của controller. */
	protected function jsonRequest(array $data): Request {
		return new Request([], $data, [], [], [], ['REQUEST_METHOD' => 'POST', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '127.0.0.1']);
	}

	/** User tạm với mật khẩu ngẫu nhiên, biến mất khi test xong. */
	protected function makeUser(string $role = 'subscriber', ?string $password = null): UsersModel {
		$login = 'wpsp_test_' . bin2hex(random_bytes(5));

		return UsersModel::create([
			'login'    => $login,
			'email'    => $login . '@example.com',
			'password' => $password ?? bin2hex(random_bytes(12)),
			'role'     => $role,
		]);
	}

}
