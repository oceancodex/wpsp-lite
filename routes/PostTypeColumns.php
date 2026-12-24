<?php

namespace WPSPLITE\Routes;

use WPSPLITE\App\Widen\Routes\PostTypeColumns\PostTypeColumns as Route;
use WPSPLITE\App\WordPress\PostTypeColumns\custom_column;
use WPSPLITE\App\WordPress\PostTypeColumns\custom_column_view;
use WPSPCORELITE\App\Routes\PostTypeColumns\PostTypeColumnsRouteTrait;

class PostTypeColumns {

	use PostTypeColumnsRouteTrait;

	/*
	 *
	 */

	public function post_type_columns() {
		Route::column('wpsp_lite_custom_column', [custom_column::class, 'index']);
		Route::column('wpsp_lite_custom_column_view', [custom_column_view::class, 'index']);
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}