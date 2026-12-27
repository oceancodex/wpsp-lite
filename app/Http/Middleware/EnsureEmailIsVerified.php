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
		if (Funcs::wantsJson()) {
			wp_send_json(Funcs::response(false, null, 'Your email address is not verified.'), 403);
		}

		// Dùng nguyên URL trình duyệt đã gửi: getUri() thêm "/" sau tên tệp ("/wp-admin/admin.php/?page=..."), quay lại đó thì các link tương đối của wp-admin bị sai.
		wp_safe_redirect($request->user()
			? Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.notice', true)
			: wp_login_url($request->getSchemeAndHttpHost() . $request->getRequestUri()));
		exit;
	}

	protected function isCurrentRoute(Request $request, $route): bool {
		if (!$route) {
			return false;
		}

		if (is_admin()) {
			return Funcs::instance()->_matchRoutePath($route->fullPath, $request->getRequestUri());
		}

		$regex = Funcs::instance()->_regexPath($route->fullPath);
		$path  = trim(explode('?', $request->getRequestUri(), 2)[0], '/');
		return Funcs::instance()->_pregMatch('/^\/?' . $regex . '$/iu', $path) || Funcs::instance()->_pregMatch('/^\/?' . $regex . '$/iu', '/' . $path);
	}

}
