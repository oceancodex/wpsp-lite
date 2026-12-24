<?php

namespace WPSPLITE\Routes;

use WPSPLITE\App\Widen\Routes\Schedules\Schedules as Route;
use WPSPLITE\App\WordPress\Schedules\CheckLicenseSchedule;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\Routes\Schedules\SchedulesRouteTrait;

class Schedules {

	use SchedulesRouteTrait;

	/*
	 *
	 */

	public function schedules() {
		// WordPress schedule system.
		Route::schedule('wpsp_lite_check_license', [CheckLicenseSchedule::class, 'handle'], ['interval' => 'daily']);
	}

	/*
	 *
	 */

	public function intervals() {
		Route::interval('wpsp_lite_every_minute', 60, 'Every minute');
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}