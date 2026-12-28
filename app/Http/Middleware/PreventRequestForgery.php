<?php

namespace WPSPLITE\App\Http\Middleware;

use Closure;
use WP_HTTP_Response;
use WPSPCORELITE\App\Http\Request;
use WPSPLITE\Funcs;

/**
 * Chống giả mạo request (CSRF): cần nonce "wp_rest" trong field _wpnonce hoặc header X-WP-Nonce,
 * và request phải xuất phát từ chính website này (header Origin, nếu trình duyệt có gửi).
 */
class PreventRequestForgery {

	protected bool $checkOrigin = true;

	public function handle(Request $request, Closure $next, $args = []) {
		$nonce = $request->input('_wpnonce') ?? $request->header('X-WP-Nonce');

		if (!is_string($nonce) || !wp_verify_nonce($nonce, 'wp_rest')) {
			return new WP_HTTP_Response(Funcs::trans('Your session has expired. Reload the page and try again.', null, true), 403);
		}

		$origin = $request->header('Origin');

		if ($this->checkOrigin && is_string($origin) && $origin !== '' && !$this->isOwnOrigin($origin)) {
			return new WP_HTTP_Response(Funcs::trans('The request did not come from this website.', null, true), 403);
		}

		return $next($request);
	}

	/**
	 * Origin có phải chính website này không.
	 *
	 * is_allowed_http_origin() của WordPress bỏ mất cổng, nên website có cổng trong địa chỉ (Docker, wp-env, localhost:8080...)
	 * sẽ bị từ chối ngay cả khi gửi form từ chính nó. Vì vậy so thêm host và cổng của website.
	 */
	protected function isOwnOrigin(string $origin): bool {
		if (is_allowed_http_origin($origin)) {
			return true;
		}

		$host = fn(string $url) => strtolower((parse_url($url, PHP_URL_HOST) ?: '') . ':' . parse_url($url, PHP_URL_PORT));

		return in_array($host($origin), [$host(home_url()), $host(site_url())], true);
	}

}
