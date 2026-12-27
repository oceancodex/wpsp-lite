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

		return new WP_HTTP_Response(
			Funcs::trans('Your account is not verified.', null, true) . ' <a href="' . esc_url($url) . '">' . Funcs::trans('Verify it now', null, true) . '</a>.',
			403
		);
	}

}
