<?php

namespace WPSPLITE\App\Http\Middleware;

use Closure;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Widen\Support\Facades\Auth;
use WPSPLITE\Funcs;

/**
 * Chỉ cho user đã xác thực email đi tiếp. Chưa xác thực → chuyển tới trang thông báo (hoặc JSON 403).
 */
class EnsureEmailIsVerified {

	public function handle(Request $request, Closure $next, $args = []) {
		if (Auth::emailVerification()->isVerified($request->user())) {
			return $next($request);
		}

		/**
		 * Route luôn được đăng ký ở mọi request, nên chỉ chuyển hướng khi URL hiện tại đúng là route này.
		 * Không khớp vẫn trả false (chặn), không bao giờ cho qua khi chưa xác thực.
		 */
		if (!$this->isCurrentRoute($request, $args['route'] ?? null)) {
			return false;
		}

		return $this->unverified($request);
	}

	protected function unverified(Request $request) {
		if ($request->wantsJson()) {
			wp_send_json(Funcs::response(false, null, 'Your email address is not verified.'), 403);
		}

		wp_safe_redirect($request->user()
			? Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.notice', true)
			: wp_login_url($request->getUri()));
		exit;
	}

	protected function isCurrentRoute(Request $request, $route): bool {
		if (!$route) {
			return false;
		}

		$regex = Funcs::instance()->_regexPath($route->fullPath);

		if (is_admin()) {
			return (bool)@preg_match('/[?&]page=' . $regex . '(&|$)/iu', $request->getRequestUri());
		}

		$path = trim(explode('?', $request->getRequestUri(), 2)[0], '/');
		return (bool)@preg_match('/^\/?' . $regex . '$/iu', $path) || (bool)@preg_match('/^\/?' . $regex . '$/iu', '/' . $path);
	}

}
