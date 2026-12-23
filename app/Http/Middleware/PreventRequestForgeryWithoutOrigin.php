<?php

namespace WPSPLITE\App\Http\Middleware;

/**
 * Giống PreventRequestForgery nhưng chỉ kiểm tra nonce, dùng cho request hợp lệ đến từ domain khác.
 */
class PreventRequestForgeryWithoutOrigin extends PreventRequestForgery {

	protected bool $checkOrigin = false;

}
