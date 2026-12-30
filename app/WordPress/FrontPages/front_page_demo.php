<?php

namespace WPSPLITE\App\WordPress\FrontPages;

use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\WordPress\FrontPages\BaseFrontPage;
use WPSPLITE\App\Widen\Traits\InstancesTrait;

class front_page_demo extends BaseFrontPage {

	use InstancesTrait;

	public $path = 'wpsp-lite-front-page-demo';

	/*
	 *
	 */

	public function customProperties() {
//		$this->path = 'front-page\/([^\/]+)\/?$';
	}

	/*
	 *
	 */

	public function index(Request $request, $endpoint = null) {
		global $post, $wp_query;
		echo 'REST API Nonce: <strong>' . wp_create_nonce('wp_rest') . '</strong>';
		echo '<pre style="background:white;z-index:9999;position:relative">'; echo esc_html(print_r($request->route('n'), true)); echo '</pre>';
		echo '<pre style="background:white;z-index:9999;position:relative">'; echo esc_html(print_r($request->route('queries'), true)); echo '</pre>';
		echo '<pre style="background:white;z-index:9999;position:relative">'; echo esc_html(print_r($endpoint, true)); echo '</pre>';
		echo '<pre style="background:white;z-index:9999;position:relative">'; echo esc_html(print_r($post, true)); echo '</pre>';
		echo '<hr/>';
		echo '<pre style="background:white;z-index:9999;position:relative">'; echo esc_html(print_r($wp_query, true)); echo '</pre>';
		die();
//		echo $endpoint;
	}

	public function update(Request $request) {
		echo esc_html(print_r($request->all(), true));
		die();
	}

}