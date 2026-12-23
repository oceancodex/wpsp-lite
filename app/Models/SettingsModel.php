<?php

namespace WPSPLITE\App\Models;

use WPSPCORELITE\App\Database\OptionModel;

/**
 * Các cặp key / value của plugin, lưu trong option "wpsp_lite_settings".
 *
 * @property string $key
 * @property mixed  $value
 */
class SettingsModel extends OptionModel {

	protected static string $option   = 'wpsp_lite_settings';
	protected static array  $fillable = ['key', 'value'];

	/** Giá trị của 1 key, vd: SettingsModel::value('test'). */
	public static function value(string $key, $default = null) {
		return static::where('key', $key)->first()?->value ?? $default;
	}

	/** Cài đặt ở tab Settings và License (key "settings", dạng JSON). */
	public static function settings(): array {
		$settings = json_decode((string)static::value('settings', ''), true);
		return is_array($settings) ? $settings : [];
	}

	/** Gộp vào cài đặt hiện có. Phát action "wpsp_lite_settings_updated". */
	public static function saveSettings(array $settings): array {
		$settings = array_merge(static::settings(), $settings);

		static::updateOrCreate(['key' => 'settings'], ['value' => wp_json_encode($settings)]);
		do_action('wpsp_lite_settings_updated', $settings);

		return $settings;
	}

}
