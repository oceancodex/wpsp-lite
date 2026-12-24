<?php

namespace WPSPLITE\App\Http\Middleware;

/**
 * Tên gọi khác của ApiTokenAuthentication: xác thực bằng header "Authorization: Bearer {token}".
 */
class BearerMiddleware extends ApiTokenAuthentication {}
