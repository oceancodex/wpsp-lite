<?php

namespace WPSPLITE\App\Widen\Support\Facades;

use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\Support\Facades\Auth as AuthCore;

class Auth extends AuthCore {

	use InstancesTrait;

	/** @var AuthCore|null */
	public static $instance = null;

	/**
	 * @return AuthCore|null
	 */
	public static function wpspInstance() {
		if (!static::$instance) {
			$funcs = Funcs::instance();

			static::$instance = new static(
				$funcs->_getMainPath(),
				$funcs->_getRootNamespace(),
				$funcs->_getPrefixEnv(),
				[]
			);

			static::$instance->setFacade();
		}

		return static::$instance;
	}

	/*
	 *
	 */

	public static function apiToken(): \WPSPCORELITE\App\Auth\ApiToken {
		return new \WPSPCORELITE\App\Auth\ApiToken(Funcs::instance()->_getAppShortName());
	}

	/** Xác thực email của user WordPress. */
	public static function emailVerification(): \WPSPCORELITE\App\Auth\EmailVerification {
		return (new \WPSPCORELITE\App\Auth\EmailVerification(
			Funcs::instance()->_getAppShortName(),
			fn($id, $hash, $expires) => add_query_arg('expires', $expires, Funcs::route('RewriteFrontPages', 'wpsp_lite_verification.verify', ['id' => $id, 'hash' => $hash], true))
		))->translateUsing(fn($text, $replaces) => Funcs::trans($text, $replaces, true));
	}

	/** Đặt lại mật khẩu qua trang reset-password của plugin. */
	public static function passwords(): \WPSPCORELITE\App\Auth\PasswordBroker {
		return (new \WPSPCORELITE\App\Auth\PasswordBroker(
			fn($key, $email) => add_query_arg('email', rawurlencode($email), Funcs::route('RewriteFrontPages', 'wpsp_lite_auth.reset_password', ['token' => $key], true))
		))->translateUsing(fn($text, $replaces) => Funcs::trans($text, $replaces, true));
	}

}