<?php

namespace WPSPLITE\Routes;

use WPSPLITE\App\Widen\Routes\CommentColumns\CommentColumns as Route;
use WPSPLITE\App\WordPress\CommentColumns\custom_column;
use WPSPLITE\App\WordPress\CommentColumns\custom_column_view;
use WPSPCORELITE\App\Routes\CommentColumns\CommentColumnsRouteTrait;

class CommentColumns {

	use CommentColumnsRouteTrait;

	/*
	 *
	 */

	public function comment_columns() {
//		Route::name('wpsp_lite_comment_columns.')->prefix('wpsp-lite-comment-columns')->group(function() {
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