<?php

namespace WPSPLITE\App\Models;

use WPSPCORELITE\App\Database\OptionModel;

/**
 * Nhật ký thao tác trong các tab quản trị của plugin, giữ 500 dòng mới nhất.
 */
class ActivityLogModel extends OptionModel {

	protected static string $option   = 'wpsp_lite_activity_log';
	protected static array  $fillable = ['log_name', 'description', 'user_id'];
	protected static int    $maxRows  = 500;

	public static function record(string $logName, string $description): void {
		static::create([
			'log_name'    => $logName,
			'description' => $description,
			'user_id'     => get_current_user_id(),
		]);
	}

}
