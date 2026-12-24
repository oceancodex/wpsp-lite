<?php

namespace WPSPLITE\Routes;

use WPSPLITE\App\Widen\Routes\UserColumns\UserColumns as Route;
use WPSPLITE\App\WordPress\UserColumns\custom_column;
use WPSPLITE\App\WordPress\UserColumns\custom_column_view;
use WPSPCORELITE\App\Routes\UserColumns\UserColumnsRouteTrait;

class UserColumns {

	use UserColumnsRouteTrait;

	/*
	 *
	 */

	public function user_columns() {
//		Route::name('wpsp_lite_user_columns.')->prefix('wpsp-lite-user-columns')->group(function() {
			Route::column('wpsp_lite_custom_column', [custom_column::class, 'index']);
			Route::column('wpsp_lite_custom_column_view', [custom_column_view::class, 'index']);
//		});
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}