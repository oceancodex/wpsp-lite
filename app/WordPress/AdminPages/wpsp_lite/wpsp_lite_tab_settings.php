<?php

namespace WPSPLITE\App\WordPress\AdminPages\wpsp_lite;

use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\WordPress\AdminPages\BaseAdminPage;
use WPSPLITE\App\Models\ActivityLogModel;
use WPSPLITE\App\Models\SettingsModel;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

class wpsp_lite_tab_settings extends BaseAdminPage {

	use InstancesTrait;

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'Tab: Settings';
//	public $page_title             = 'Tab: Settings';
	public $capability             = 'manage_options';
//	public $menu_slug              = 'wpsp_lite&tab=settings';
	public $icon_url               = 'dashicons-admin-generic';
//	public $position               = 2;
	public $parent_slug            = 'wpsp_lite';
//	public $priority               = 10;

	/**
	 * Parent properties.
	 */
	public $forceInit              = false;
//	public $forceInitPriority      = 10;
//	public $forceInitIsSubmenuPage = false;
//	public $forceInitParentSlug    = '';
//	public $forceInitPageTitle     = '';
//	public $forceInitMenuTitle     = '';
//	public $forceInitCapability    = null;
//	public $forceInitSlug          = null;
//	public $forceInitCallback      = null;
//	public $forceInitIconUrl       = null;
//	public $forceInitPosition      = null;

//	public $classes                = null;
	public $isSubmenuPage          = true;
//	public $firstSubmenuTitle      = null;
//	public $firstSubmenuClasses    = null;
//	public $removeFirstSubmenu     = true;

	public $showScreenOptions      = true;
//	public $screenBase			   = null;
//	public $screenId			   = null;
//	public $pagenow				   = null;
//	public $itemsPerPageKey		   = null;

//	public $urlsMatchCurrentAccess = [];
//	public $urlsMatchHighlightMenu = [];

//	public $adminPageMetaBoxes     = [];

//	public $callback_function	   = false;

	/**
	 * Custom properties.
	 */
	private $currentTab            = null;
	private $currentPage           = null;
	private $table                 = null;

	/*
	 *
	 */

	/**
	 * Tùy biến những thuộc tính chuyên sâu\
	 * hoặc khởi tạo các thuộc tính để tái sử dụng trong toàn bộ class.
	 */
	public function customProperties() {
		/**
		 * Xác định xem menu này sẽ được highlight khi truy cập bất cứ URL nào hay không.\
		 * Nếu URL hiện tại khớp với một trong các item của mảng thì menu này sẽ được highlight.
		 */
		$this->urlsMatchHighlightMenu = [
			'admin.php?page=wpsp_lite&tab=settings',
		];

		/**
		 * Xác định xem menu này có đang thực sự được truy cập hay không.\
		 * Nếu URL hiện tại khớp với một trong các item của mảng thì menu này xem như\
		 * đang được truy cập thực sự:
		 * - Khi đó các cài đặt liên quan đến screen options sẽ được thực thi.
		 * - Khi đó phương thức "matchedCurrentAccess" tại đây sẽ được thực thi.
		 *
		 * Cần phải làm điều này để thực thi những công việc mà chỉ menu này cần.\
		 * Chấp nhận String hoặc Regex.
		 */
		$this->urlsMatchCurrentAccess = [
			'/admin\.php\?page=wpsp_lite&tab=settings/iu',
		];

		/**
		 * Định nghĩa các metaboxes sẽ được hiển thị trong admin page.
		 */
		$this->adminPageMetaBoxes = $this->adminPageMetaBoxes();

		/**
		 * Định nghĩa screen option key duy nhất dựa theo params trong URL.\
		 * Ví dụ: page=wpsp_lite&tab=list => wpsp_lite_page_wpsp_lite_tab_list\
		 * Như vậy thì screen options sẽ độc lập giữa các page.
		 */
		$this->screenId = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Ghi đè "pagenow" để gửi Ajax sắp xếp lại các metaboxes trong admin page\
		 * và screen layout columns.
		 */
		$this->pagenow = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Lấy các parameters từ URL để tái sử dụng trong Class này.
		 */
		$this->currentTab  = $this->request->query('tab');
		$this->currentPage = $this->request->query('page');
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.settings')) . ' - ' . Funcs::config('app.name');
	}

	/*
	 *
	 */

//	public function init($path = null) {
//		// You must call to parent method "init" if you want to custom it.
//		parent::init();
//
//      // Your code here...
//	}

//	public function beforeInit() {}

//	public function afterAddAdminPage($adminPage) {}

//	public function beforeLoadAdminPage($adminPage) {}

//	public function beforeInLoadAdminPage($adminPage) {}

//	public function afterInLoadAdminPage($adminPage) {}

//	public function afterLoadAdminPage($adminPage) {}

	public function matchedCurrentAccess() {
//		$this->adminPageMetaBoxes = $this->adminPageMetaBoxes();

		try {
			Funcs::viewInject('admin-pages.wpsp_lite.settings', [
				'admin_page_meta_boxes' => $this->getSortedAdminPageMetaBoxes(),
				'screen_columns' => $this->getScreenColumns(),
			]);
		}
		catch (\Throwable $e) {}
	}

//	public function afterInit() {}

	/*
	 *
	 */

	public function adminPageMetaBoxes() {
		$settings = SettingsModel::settings();

		return [
			'side' => [
				'submitdiv' => [
					'title' => 'Submit',
					'view'  => Funcs::app()->bound('view') ? Funcs::view('admin-pages.wpsp_lite.settings.submit') : Funcs::instance()->_getResourcesPath('/views/admin-pages/wpsp_lite/settings/submit.php'),
				],
			],
			'normal' => [
				'inputsdiv' => [
					'title' => 'Settings',
					'view'  => Funcs::app()->bound('view') ? Funcs::view('admin-pages.wpsp_lite.settings.inputs') : Funcs::instance()->_getResourcesPath('/views/admin-pages/wpsp_lite/settings/inputs.php'),
					'data'  => ['settings' => $settings, 'test' => SettingsModel::value('test', '')],
				],
				'testhiddendiv' => [
					'title' => 'Test hidden',
					'view'  => Funcs::app()->bound('view') ? Funcs::view('admin-pages.wpsp_lite.settings.test-hidden') : Funcs::instance()->_getResourcesPath('/views/admin-pages/wpsp_lite/settings/test-hidden.php'),
				],
			],
			'advanced' => [],
			'closed' => [
				'submitdiv' => true,
			],
			'hidden' => [
				'testhiddendiv' => true,
			],
		];
	}

	/*
	 *
	 */

	public function index(Request $request) {}

	public function create(Request $request) {}

	public function store(Request $request) {}

	public function show(Request $request, $id) {}

	public function edit(Request $request, $id) {}

	public function update(Request $request) {
		$this->verifyAdminAction('wpsp_lite_save_settings');

		// Sai dữ liệu → ValidationException → trang lỗi 422 có nút quay lại (form giữ nguyên nội dung đã nhập).
		$data = $request->validate([
			'settings'                    => 'array',
			'settings.logo'               => 'nullable|url|max:500',
			'settings.logo_attachment_id' => 'nullable|integer|min:1',
			'settings.setting_1'          => 'nullable|string|max:255',
			'settings.setting_2'          => 'nullable|string|max:255',
			'settings.expiry_date'        => 'nullable|string|max:30',
			'settings.repeater_demo'      => 'nullable|array',
			'test'                        => 'nullable|string|min:10|max:255',
		], [
			'test.min' => 'Test phải có ít nhất 10 ký tự.',
		]);

		SettingsModel::saveSettings(map_deep($data['settings'] ?? [], fn($value) => sanitize_text_field((string)$value)));

		if (array_key_exists('test', $data)) {
			SettingsModel::updateOrCreate(['key' => 'test'], ['value' => sanitize_text_field((string)$data['test'])]);
		}

		ActivityLogModel::record('settings', 'Cập nhật cài đặt');
		$this->redirectWith(Funcs::route('AdminPages', 'wpsp_lite.settings.index', true), ['updated' => 'true']);
	}

	public function destroy(Request $request) {}

	public function forceDestroy(Request $request) {}

	/*
	 *
	 */

	public function styles() {
		wp_enqueue_style('jquery-ui-css', Funcs::asset('widen/plugins/jquery-ui/css/jquery-ui.min.css'));
	}

	public function scripts() {
		wp_enqueue_media();
		wp_enqueue_script(Funcs::config('app.short_name') . '-backend-admin', Funcs::asset('/ts/web/admin.min.js'), [
			'jquery', 'jquery-ui-datepicker',
		], Funcs::getVersion(), ['in_footer' => true]);
		wp_enqueue_script(Funcs::config('app.short_name') . '-datepicker-vi', Funcs::asset('widen/plugins/datepicker/datepicker-vi.js'), null, Funcs::getVersion(), ['in_footer' => true]);
	}

//	public function localizeScripts() {}

}