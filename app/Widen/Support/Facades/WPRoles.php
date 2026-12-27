<?php

namespace WPSPLITE\App\Widen\Support\Facades;

use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\WordPress\WPRoles\WPRoles as WPRolesCore;

class WPRoles extends WPRolesCore {

	use InstancesTrait;

	/** @var WPRolesCore|null */
	public static $instance  = null;

	/**
	 * @return WPRolesCore|null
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

	/** Quản lý vai trò / quyền do người dùng tạo trong tab Roles và Permissions. */
	public static function roles(): \WPSPCORELITE\App\WordPress\WPRoles\RoleManager {
		return (new \WPSPCORELITE\App\WordPress\WPRoles\RoleManager(Funcs::instance()->_getAppShortName()))
			->translateUsing(fn($text, $replaces) => Funcs::trans($text, $replaces, true));
	}

}