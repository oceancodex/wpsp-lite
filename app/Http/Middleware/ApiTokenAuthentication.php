<?php

namespace WPSPLITE\App\Http\Middleware;

use Closure;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\App\Widen\Support\Facades\Auth;
use WPSPLITE\Funcs;

/**
 * Xác thực bằng header "Authorization: Bearer {token}". Token lấy từ API auth.api_token.
 * Token đúng → request chạy với quyền của user sở hữu token.
 */
class ApiTokenAuthentication {

	public function handle(Request $request, Closure $next, $args = []) {
		$user = Auth::apiToken()->find(Funcs::getBearerToken());

		if (!$user) {
			return false;
		}

		wp_set_current_user($user->ID);

		return $next($request);
	}

}
