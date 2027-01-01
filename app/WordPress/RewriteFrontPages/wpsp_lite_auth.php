<?php

namespace WPSPLITE\App\WordPress\RewriteFrontPages;

use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\WordPress\RewriteFrontPages\BaseRewriteFrontPage;
use WPSPLITE\App\Widen\Support\Facades\Auth;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

class wpsp_lite_auth extends BaseRewriteFrontPage {

	use InstancesTrait;

//	public $path                     = null;
	public $rewriteIdent             = 'auth';
	public $useTemplate              = false;
//	public $rewriteFrontPageSlug     = 'rewrite-front-pages'; // Bạn cần tạo một "Page" với slug như đã khai báo ở đây.
//	public $rewriteFrontPagePostType = 'page';

	/**
	 * Private properties.
	 */

	private $currentURL     = null;
	private $queryVarGroup1 = null;

	/*
	 *
	 */

	public function customProperties() {
//		$this->path = 'auth\/([^\/]+)\/?$';
	}

	/*
	 *
	 */

	public function login(Request $request) {
		@http_response_code(200);
		echo Funcs::view('auth.login');
		exit;
	}

	public function register(Request $request) {
		echo Funcs::view('auth.register');
		exit;
	}

	public function resend(Request $request) {
		$user = $request->user();

		if (!$user) {
			wp_safe_redirect(Funcs::route('RewriteFrontPages', 'wpsp_lite_auth.login', true));
			exit;
		}

		$verification = Auth::emailVerification();
		$notice       = Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.notice', true);

		if ($verification->isVerified($user)) {
			wp_safe_redirect($notice);
			exit;
		}

		$sent = $verification->send($user);
		wp_safe_redirect(add_query_arg($sent ? ['resend' => 1] : ['auth' => 'verify-send-failed'], $notice));
		exit;
	}

	public function notice(Request $request) {
		@http_response_code(200);
		echo Funcs::view('auth.verify-email', [
			'resend'   => $request->boolean('resend'),
			'verified' => Auth::emailVerification()->isVerified($request->user()),
		]);
		exit;
	}

	/**
	 * Liên kết trong email có chữ ký và hạn dùng, nên không bắt buộc phải đăng nhập (mở email trên thiết bị khác vẫn được).
	 */
	public function verify(Request $request, $id, $hash) {
		$user     = get_userdata(absint($id));
		$verified = $user && Auth::emailVerification()->verify($user, (string)$hash, $request->integer('expires'));

		if (!$verified) {
			wp_safe_redirect(add_query_arg('auth', 'verify-failed', Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.notice', true)));
			exit;
		}

		@http_response_code(200);
		echo Funcs::view('auth.verify-email', ['verified' => true]);
		exit;
	}

	public function forgotPassword(Request $request) {
		echo Funcs::view('auth.forgot-password');
		exit;
	}

	public function resetPassword(Request $request, $token = null) {
		// Không để trình duyệt gửi URL chứa token sang website khác qua header Referer.
		// Không dùng "no-referrer": trình duyệt sẽ gửi form với "Origin: null" và bị PreventRequestForgery từ chối.
		header('Referrer-Policy: same-origin');

		$email = $request->query('email');

		echo Funcs::view('auth.reset-password', [
			'email' => is_string($email) ? $email : '',
			'token' => (string)$token,
		]);
		exit;
	}

	public function update($path = null) {
//		global $wp_query, $post;
//		echo '<pre>'; print_r($wp_query); echo '</pre>';
		echo '<pre>'; echo esc_html(print_r($this->request->request->all(), true)); echo '</pre>';
	}

	/*
	 *
	 */

	public function seo() {
//		global $wp_query, $post;
//		echo '<pre>'; print_r($wp_query); echo '</pre>';

//		echo '<pre>'; print_r($this->request->query->all()); echo '</pre>';

//		$post->post_title = $this->rewriteIdent;
//		$post->post_content = 'Rewrite front page for path: ' . $this->path;

//		add_filter('yoast_seo_development_mode', '__return_true');
	}

}