<?php

namespace WPSPLITE\App\WordPress\Shortcodes;

use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\WordPress\Shortcodes\BaseShortcode;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

class rewrite_front_page_content extends BaseShortcode {

	use InstancesTrait;

//	public $shortcode = null;

	/*
	 *
	 */

	public function customProperties() {
//		$this->shortcode = 'wpsp_lite_custom_shortcode';
	}

	/*
	 *
	 */

	public function index($atts, $content, $tag, Request $request) {
//		global $wp_query;
//		echo '<pre>'; print_r($wp_query->query_vars); echo '</pre>';
		$rewriteIdent = get_query_var(Funcs::config('app.short_name') . '_rewrite_ident');
		if ($rewriteIdent) {
			$page = str_replace('_', '-', $rewriteIdent);
			return Funcs::view('rewrite-front-pages.' . $page, ['request' => $this->request]);
		}

		return 'Rewrite front page content...';
	}

}