<?php

namespace WPSPLITE\Routes;

use WPSPLITE\App\Http\Middleware\PreventRequestForgery;
use WPSPLITE\App\Http\Middleware\PreventRequestForgeryWithoutOrigin;
use WPSPLITE\App\Widen\Routes\Apis\Apis as Route;
use WPSPLITE\App\Http\Controllers\ApisController;
use WPSPLITE\App\Http\Middleware\ApiTokenAuthentication;
use WPSPLITE\App\Http\Middleware\AuthenticationMiddleware;
use WPSPCORELITE\App\Routes\Apis\ApisRouteTrait;

class Apis {

	use ApisRouteTrait;

	/*
	 *
	 */

	public function apis() {
		Route::namespace('wpsp_lite')->version('v1')->group(function() {
			Route::name('users.')->prefix('users')->group(function() {
				Route::get('\/?', [ApisController::class, 'wpsp_lite']);
				Route::middleware(AuthenticationMiddleware::class)->group(function() {
//					Route::post('(?P<id>\w+)/update', [ApisController::class, 'usersUpdate'])->name('update');
					Route::post('{id}/update', [ApisController::class, 'usersUpdate'])->name('update');
				});
			});
			Route::name('auth.')->prefix('auth')->group(function() {
				Route::get('nonce', [ApisController::class, 'wpRestNonce'])->name('nonce');

				// Form gửi từ website: bắt buộc có nonce, giới hạn số lần thử theo IP / user.
				Route::post('login', [ApisController::class, 'login'])->middleware([PreventRequestForgery::class, 'throttle:10,1,wpsp-lite-login'])->name('login');
				Route::post('register', [ApisController::class, 'register'])->middleware([PreventRequestForgery::class, 'throttle:5,1,wpsp-lite-register'])->name('register');
				Route::post('forgot-password', [ApisController::class, 'forgotPassword'])->middleware([PreventRequestForgery::class, 'throttle:5,10,wpsp-lite-forgot'])->name('forgot_password');
				Route::post('reset-password', [ApisController::class, 'resetPassword'])->middleware([PreventRequestForgery::class, 'throttle:10,10,wpsp-lite-reset'])->name('reset_password');
				Route::post('logout', [ApisController::class, 'logout'])->middleware(PreventRequestForgery::class)->name('logout');

				// Client bên ngoài: lấy token rồi gọi API với header "Authorization: Bearer {token}".
				Route::post('api-token', [ApisController::class, 'getApiToken'])->middleware('throttle:10,1,wpsp-lite-token')->name('api_token');
				Route::get('me', [ApisController::class, 'me'])->middleware(['relation' => 'OR', ApiTokenAuthentication::class, AuthenticationMiddleware::class])->name('me');
			});
			Route::get('test-rate-limit', [ApisController::class, 'wpsp_lite'])->name('test-rate-limit');
			Route::middleware(PreventRequestForgeryWithoutOrigin::class)->post('test-rate-limit-token', [ApisController::class, 'wpsp_lite'])->name('test-rate-limit-token');
		});
	}

	/*
	 *
	 */

	public function actions() {
//		Route::action('admin_init', function() { echo 'Hello world!'; })->middleware(AdministratorCapability::class)->name('action_init');
	}

	public function filters() {
		/**
		 * Xóa hết các Rest API khỏi /wp-json.
		 * Khi truy cập /wp-json sẽ không hiển thị ra bất cứ Rest API nào cả.
		 * Tuy nhiên các Rest API đã đăng ký vẫn sẽ hoạt động.
		 */
//		Route::filter('rest_index', function(\WP_REST_Response $response) {
//			$response->data = null;
//			return $response;
//		}, 10, 1);

		/**
		 * Đổi prefix "wp-json" mặc định của Rest API thành "api".
		 */
//		Route::filter('rest_url_prefix', function($prefix) {
//			return 'api';
//		}, 10, 1);
	}

}