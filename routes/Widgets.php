<?php
namespace WPSPLITE\Routes;

use WPSPLITE\App\Widen\Routes\Widgets\Widgets as Route;
use WPSPLITE\App\WordPress\Widgets\widget_demo;
use WPSPLITE\App\WordPress\Widgets\widget_demo_view;
use WPSPCORELITE\App\Routes\Widgets\WidgetsRouteTrait;

class Widgets {

	use WidgetsRouteTrait;

	/*
	 *
	 */

	public function widgets() {
		Route::widget('wpsp_lite_widget_demo', [widget_demo::class]);
		Route::widget('wpsp_lite_widget_demo_view', [widget_demo_view::class]);
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}