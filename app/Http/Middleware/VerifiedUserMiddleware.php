<?php

namespace WPSPLITE\App\Http\Middleware;

use WP_HTTP_Response;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\Funcs;

/**
 * Giống EnsureEmailIsVerified nhưng báo lỗi 403 kèm liên kết gửi lại email, thay vì chuyển trang.
 */
class VerifiedUserMiddleware extends EnsureEmailIsVerified {

	protected function unverified(Request $request) {
		$url = Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.resend', true);

		return new WP_HTTP_Response('Tài khoản của bạn chưa xác thực! Vui lòng xác thực tài khoản <a href="' . esc_url($url) . '">tại đây</a>.', 403);
	}

}
