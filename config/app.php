<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

	'name' => 'WPSP Framework - WordPress Starter Plugin',

	/*
	|--------------------------------------------------------------------------
	| Application Short Name
	|--------------------------------------------------------------------------
	*/

	'short_name' => 'wpsp_lite',

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

	'env' => 'production',

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => false,

    'debug_handler' => null,

    'debug_monitor' => false,

    'debug_type' => 'simple',

    'debug_live_reload' => false,

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

	'url' => function_exists('home_url') ? home_url() : 'https://localhost',

	/*
	|--------------------------------------------------------------------------
	| Application Assets URL
	|--------------------------------------------------------------------------
	*/

	'asset_url' => '/wp-content/plugins/' . \WPSPLITE\Funcs::getPluginDirName() . '/public',

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | The timezone of the dates shown to users, for example the ones passed to
    | Funcs::dateDiffForHumans(). By default it is the timezone chosen in
    | WordPress settings. PHP itself always stays in UTC, as WordPress needs.
    |
    */

    'timezone' => function_exists('wp_timezone_string') ? wp_timezone_string() : 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by WPSP's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

	'locale' => \WPSPLITE\Funcs::locale() ?? 'en',

	'fallback_locale' => 'en',

	'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by WPSP's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

	'cipher' => 'AES-256-CBC',

	'key' => null,

	'previous_keys' => [
		...array_filter(
			explode(',', '')
		),
	],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage WPSP's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

	/*
	|--------------------------------------------------------------------------
	| License server
	|--------------------------------------------------------------------------
	|
	| Địa chỉ API kiểm tra license key (xem app/WordPress/License/License.php).
	| Để trống: không gửi license key đi đâu cả.
	|
	*/

	'license_check_url' => '',

	'maintenance' => [
		'driver' => 'file',
		'store' => 'database',
	],

];