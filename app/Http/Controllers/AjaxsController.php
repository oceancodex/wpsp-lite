<?php

namespace WPSPLITE\App\Http\Controllers;

use WPSPLITE\App\Widen\Support\Facades\RateLimiter;
use WPSPLITE\App\Widen\Support\Facades\Request;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\Http\Controllers\BaseController;

class AjaxsController extends BaseController {

	use InstancesTrait;

	/*
	 *
	 */

	public function ajaxDemoGet(Request $request, $path, $fullPath) {
//		check_ajax_referer(Funcs::config('app.short_name'), 'nonce');

		// Rate limit for 10 requests per 60 seconds based on the user display name or request IP address.
		try {
			$key                = 'ajax_demo_get_' . (get_current_user_id() ?: $this->request->getClientIp());
			$maxAttempts        = 10;
			$rateLimit          = RateLimiter::attempt($key, $maxAttempts, function() {});
			$rateLimitRemaining = RateLimiter::remaining($key, $maxAttempts);
			$rateLimitAccepted  = $rateLimit;
		}
		catch (\Throwable $e) {
			$rateLimitAccepted  = true;
			$rateLimitRemaining = null;
		}

		if (false === $rateLimitAccepted) {
			wp_send_json(Funcs::response(
				false,
				[
					'rate_limit_remaining' => $rateLimitRemaining,
					'current_user_name'    => null,
				],
				'Rate limit exceeded. Please try again later.',
			), 429);
			exit;
		}

		wp_send_json(Funcs::response(
			true,
			[
				'rate_limit_remaining' => $rateLimitRemaining,
				'current_user_name'    => wp_get_current_user()->display_name,
			],
			'Demo ajax get!',
		));

	}

	public function ajaxUsersList(Request $request, $path, $fullPath) {
		// Không trả nguyên WP_User: đối tượng này chứa user_pass (hash), user_activation_key, email...
		$users = array_map(function(\WP_User $user) {
			return [
				'id'           => $user->ID,
				'login'        => $user->user_login,
				'display_name' => $user->display_name,
			];
		}, get_users(['fields' => 'all']));
		wp_send_json([
			'success' => true,
			'data'    => $users,
			'message' => 'Users list retrieved',
		]);
	}

}