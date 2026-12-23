<?php

namespace WPSPLITE\App\WordPress\Schedules;

use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\App\WordPress\License\License;
use WPSPCORELITE\App\WordPress\Schedules\BaseSchedule;

class CheckLicenseSchedule extends BaseSchedule {

	use InstancesTrait;

//	public $hook     = 'custom_schedule';
//	public $interval = 'hourly';

	public function handle() {
		License::checkLicense(true);
	}

}