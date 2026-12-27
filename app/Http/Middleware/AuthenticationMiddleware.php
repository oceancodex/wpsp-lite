<?php

namespace WPSPLITE\App\Http\Middleware;

use Closure;
use WPSPCORELITE\App\Routes\RouteTrait;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\Funcs;

class AuthenticationMiddleware {

	use RouteTrait;

	public function handle(Request $request, Closure $next, $args = []) {
		if (!is_user_logged_in()) {
			$requestPath = ltrim($request->getRequestUri(), '/\\');

			/**
			 * Kiểm tra xem request hiện tại có khớp với path đã được đăng ký trong route hay không.\
			 * Các route sẽ luôn được đăng ký và hoạt động.\
			 * Ví dụ với AdminPages thì route sẽ luôn được đăng ký.\
			 * Nếu không kiểm tra path thì sẽ luôn bị redirect về trang login với bất cứ request nào.
			 */
			if (
				(is_admin()
					&& (
						Funcs::instance()->_pregMatch('/page=' . Funcs::instance()->_regexPath($args['route']->path) . '$/iu', $requestPath)
						|| Funcs::instance()->_pregMatch('/page=' . Funcs::instance()->_regexPath($args['route']->fullPathRegex) . '$/iu', $requestPath)
					)
				)
				|| Funcs::instance()->_pregMatch('/^' . Funcs::instance()->_regexPath($args['route']->path) . '$/iu', $requestPath)
				|| Funcs::instance()->_pregMatch('/' . Funcs::instance()->_regexPath($args['route']->fullPathRegex) . '/iu', $requestPath)
				|| Funcs::instance()->_pregMatch(Funcs::instance()->_regexPath($args['route']->fullPathRegex), $requestPath)
			) {
				$currentBlockMiddleware = $args['current_block_middleware'] ?? [];
				$relation               = $currentBlockMiddleware['relation'] ?? 'and';
				$relation               = strtolower($relation);

				/**
				 * Nếu relation là "OR" thì chỉ redirect khi middleware này là middleware cuối cùng trong middleware group.
				 * Vì "OR" là điều kiện "hoặc", nếu middleware này không phải là middleware cuối cùng thì sẽ redirect trước khi các middleware khác được thực thi.
				 */
				if ($relation == 'or') {
					$isLastMiddleware = $this->isLastMiddleware(static::class, $currentBlockMiddleware);
					if ($isLastMiddleware) {
						if (Funcs::wantsJson()) {
							wp_send_json(Funcs::response(false, null, 'Authentication false'), 403);
						}
						else {
							// Dùng nguyên URL trình duyệt đã gửi: getUri() thêm "/" sau tên tệp ("/wp-admin/admin.php/?page=..."), quay lại đó thì các link tương đối của wp-admin bị sai.
							// Phải exit: wp_redirect() trả về true, return true nghĩa là middleware cho qua.
							wp_redirect(wp_login_url($request->getSchemeAndHttpHost() . $request->getRequestUri()));
							exit;
						}
					}
				}

				/**
				 * Nếu relation là "AND" thì sẽ redirect ngay khi middleware này được thực thi.
				 */
				else {
					if (Funcs::wantsJson()) {
						wp_send_json(Funcs::response(false, null, 'Authentication false'), 403);
					}
					else {
						// Dùng nguyên URL trình duyệt đã gửi: getUri() thêm "/" sau tên tệp ("/wp-admin/admin.php/?page=..."), quay lại đó thì các link tương đối của wp-admin bị sai.
						// Phải exit: wp_redirect() trả về true, return true nghĩa là middleware cho qua.
						wp_redirect(wp_login_url($request->getSchemeAndHttpHost() . $request->getRequestUri()));
						exit;
					}
				}
			}

			// Return false tại đây để chạy middleware phía sau.
			return false;
		}

		return $next($request);
	}

}
