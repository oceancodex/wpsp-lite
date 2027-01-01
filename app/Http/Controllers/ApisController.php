<?php

namespace WPSPLITE\App\Http\Controllers;

use WPSPCORELITE\App\Http\Controllers\BaseController;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Models\ActivityLogModel;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\App\Widen\Support\Facades\Auth;
use WPSPLITE\App\Widen\Support\Facades\RateLimiter;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

class ApisController extends BaseController {

	use InstancesTrait;

	/*
	 *
	 */

	public function wpsp_lite(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		// Tối đa 10 request / 60 giây, đếm theo user hoặc theo IP nếu là khách.
		$key         = 'api_' . $this->funcs->_getAppShortName() . '_' . (get_current_user_id() ?: $this->request->getClientIp());
		$maxAttempts = 10;
		$accepted    = RateLimiter::attempt($key, $maxAttempts, function() {});
		$remaining   = RateLimiter::remaining($key, $maxAttempts);

		if ($accepted === false) {
			return $this->json(false, ['rate_limit_remaining' => $remaining], 'Rate limit exceeded. Please try again later.', 429);
		}

		return Funcs::response(true, [
			'rate_limit_remaining' => $remaining,
			'current_user_name'    => wp_get_current_user()->display_name,
		], 'This is a new API end point!');
	}

	/*
	 * Đăng nhập, đăng ký.
	 */

	public function wpRestNonce() {
		return $this->json(true, ['nonce' => wp_create_nonce('wp_rest')], 'Nonce retrieved');
	}

	public function login(Request $request) {
		$data = $request->validate([
			'login'       => 'required|string|max:100',
			'password'    => 'required|string|max:4096',
			'redirect_to' => 'nullable|string',
		]);

		if (!Funcs::auth()->attempt(['login' => $data['login'], 'password' => $data['password']], $request->boolean('remember'))) {
			// Không nói rõ sai tên hay sai mật khẩu, để không lộ tài khoản nào tồn tại.
			return $this->respond(false, null, 'login-failed', 422, $this->authUrl('login'));
		}

		return $this->respond(true, $this->currentUser(), 'login-success', 200, $data['redirect_to'] ?? home_url('/'));
	}

	public function register(Request $request) {
		$allowed = is_multisite()
			? in_array(get_site_option('registration'), ['user', 'all'], true)
			: (bool)get_option('users_can_register');

		// Tôn trọng cài đặt "Ai cũng có thể đăng ký" trong Cài đặt → Tổng quan.
		if (!$allowed) {
			return $this->respond(false, null, 'registration-disabled', 403, $this->authUrl('register'));
		}

		// Form được gửi nhiều lần cùng lúc: xử lý lần lượt, để request sau thấy tài khoản mà request trước vừa tạo.
		if (!$this->lockRegistration()) {
			return $this->respond(false, null, 'registration-failed', 422, $this->authUrl('register'));
		}

		try {
			$data = $request->validate([
				'name'     => ['required', 'string', 'max:60', 'unique:wp.users,user_login', function($attribute, $value, $fail) {
					if (!validate_username($value)) {
						$fail(Funcs::trans('The name contains invalid characters.', null, true));
					}
				}],
				'email'    => 'required|email|max:100|unique:wp.users,user_email',
				'password' => 'required|string|min:8|max:4096|confirmed',
			]);

			try {
				// Vai trò do WordPress gán theo "Vai trò mặc định của thành viên mới", không nhận từ request.
				$user = UsersModel::create(['login' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
			}
			catch (\RuntimeException $e) {
				return $this->respond(false, null, 'registration-failed', 422, $this->authUrl('register'));
			}
		}
		finally {
			$this->unlockRegistration();
		}

		do_action('wpsp_lite_user_registered', $user->wpUser());

		Auth::emailVerification()->send($user->wpUser());
		Funcs::auth()->login($user->wpUser());
		ActivityLogModel::record('auth', 'Đăng ký tài khoản: ' . $user->login);

		return $this->respond(true, $this->currentUser(), 'register-success', 201, Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.notice', true));
	}

	/**
	 * Bảng users của WordPress không có unique key cho tên và email, nên rule "unique" không đủ khi có nhiều request cùng lúc.
	 * Dùng khóa của MySQL: không phụ thuộc cache store, và tự mở khi kết nối đóng.
	 */
	private function lockRegistration(): bool {
		global $wpdb;

		// "0": đã chờ 5 giây mà request khác chưa xong. null: database không hỗ trợ GET_LOCK (vd: SQLite), vẫn cho đăng ký.
		return $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $this->registrationLockName())) !== '0';
	}

	private function unlockRegistration(): void {
		global $wpdb;

		$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $this->registrationLockName()));
	}

	/** Theo bảng users: multisite và các plugin khác dùng WPSP có chung bảng này. MySQL giới hạn tên khóa 64 ký tự. */
	private function registrationLockName(): string {
		global $wpdb;

		return 'wp_register_' . md5(DB_NAME . '.' . $wpdb->users);
	}

	public function logout() {
		Funcs::auth()->logout();

		return $this->respond(true, null, 'logout-success', 200, $this->authUrl('login'));
	}

	/*
	 * Quên mật khẩu.
	 */

	public function forgotPassword(Request $request) {
		$data = $request->validate(['email' => 'required|email']);

		Auth::passwords()->sendResetLink($data['email']);

		// Luôn trả cùng một kết quả, để không lộ email nào có tài khoản.
		return $this->respond(true, null, 'reset-link-sent', 200, $this->authUrl('forgot_password'));
	}

	public function resetPassword(Request $request) {
		$data = $request->validate([
			'token'    => 'required|string',
			'email'    => 'required|email',
			'password' => 'required|string|min:8|max:4096|confirmed',
		]);

		if (!Auth::passwords()->reset($data['email'], $data['token'], $data['password'])) {
			return $this->respond(false, null, 'reset-password-failed', 422, $this->authUrl('forgot_password'));
		}

		return $this->respond(true, null, 'changed-password', 200, $this->authUrl('login'));
	}

	/*
	 * API token.
	 */

	/**
	 * Đổi tên đăng nhập + mật khẩu lấy token cho ApiTokenAuthentication. Không tạo phiên đăng nhập.
	 */
	public function getApiToken(Request $request) {
		$data = $request->validate([
			'login'    => 'required|string|max:100',
			'password' => 'required|string|max:4096',
		]);

		$user = Funcs::auth()->authenticate($data);

		if (!$user) {
			return $this->json(false, null, 'Invalid credentials', 422);
		}

		if (Auth::apiToken()->exists($user) && !$request->boolean('refresh')) {
			return $this->json(false, null, 'API token already exists. Send "refresh=1" to issue a new token (the old one will be revoked).', 409);
		}

		return $this->json(true, ['token_type' => 'Bearer', 'api_token' => Auth::apiToken()->issue($user)], 'API token issued');
	}

	/** User hiện tại, dùng được với cả cookie + nonce lẫn API token. */
	public function me() {
		return $this->json(true, $this->currentUser(), 'User retrieved');
	}

	/*
	 * Users.
	 */

	public function usersUpdate(Request $request, $id) {
		$id = absint($id);

		if (!$id || !current_user_can('edit_user', $id) || !($user = UsersModel::find($id))) {
			return $this->json(false, null, 'User not found', 404);
		}

		// Chỉ nhận name / email. Không đưa thẳng toàn bộ request vào update(): sẽ cho phép ghi mật khẩu, vai trò...
		$data = $request->validate([
			'name'  => 'sometimes|required|string|max:250',
			'email' => 'sometimes|required|email|max:100|unique:wp.users,user_email,' . $id . ',ID',
		]);

		if (isset($data['name'])) {
			$data['name'] = sanitize_text_field($data['name']);
		}

		try {
			$user->update($data);
		}
		catch (\RuntimeException $e) {
			return $this->json(false, null, $e->getMessage(), 422);
		}

		return $this->json(true, ['user' => $user], 'User updated');
	}

	/*
	 *
	 */

	private function currentUser(): ?array {
		$user = Funcs::auth()->user();
		return $user ? ['user' => new UsersModel($user)] : null;
	}

	private function authUrl(string $name): string {
		return Funcs::route('RewriteFrontPages', 'wpsp_lite_auth.' . $name, true);
	}

	private function json(bool $success, $data, string $message, int $status = 200): \WP_REST_Response {
		return new \WP_REST_Response(Funcs::response($success, $data, $message), $status);
	}

	/**
	 * JSON cho client gọi bằng fetch / ajax, chuyển trang kèm ?auth={message} cho form HTML (xem views/auth/message.php).
	 */
	private function respond(bool $success, $data, string $message, int $status, string $redirect) {
		if (Funcs::wantsJson()) {
			return $this->json($success, $data, $message, $status);
		}

		// Chỉ cho chuyển tới địa chỉ thuộc website này.
		wp_safe_redirect(add_query_arg('auth', $message, wp_validate_redirect($redirect, home_url('/'))));
		exit;
	}

}
