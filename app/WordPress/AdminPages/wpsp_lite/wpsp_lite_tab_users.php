<?php

namespace WPSPLITE\App\WordPress\AdminPages\wpsp_lite;

use WPSPCORELITE\App\Auth\Access\AuthorizesRequests;
use WPSPCORELITE\App\Http\Request;
use WPSPCORELITE\App\WordPress\AdminPages\BaseAdminPage;
use WPSPLITE\App\Models\ActivityLogModel;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

class wpsp_lite_tab_users extends BaseAdminPage {

	use InstancesTrait;
	use AuthorizesRequests {
		resourceAbilityMap as baseResourceAbilityMap;
		resourceMethodsWithoutModels as baseResourceMethodsWithoutModels;
	}

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'Tab: Users';
//	public $page_title             = 'Tab: Users';
	public $capability             = 'manage_options';
	public $menu_slug              = 'wpsp_lite&tab=users'; // [1] Khớp với URL có params và callback "index", ép admin menu page có slug như này để tránh URL chứa Regex ở Route.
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

	public function __instanceConstruct() {
		$this->authorizeResource(UsersModel::class, 'user');
// 		$this->middleware('can:update,user')->only('edit', 'update');

		/**
		 * Thêm policy forceDelete và restore (Cách 2)
		 * Action → ability của Policy.
		 */
//		$this->middleware('can:forceDelete,' . User::class . ',user')->only('forceDestroy');
//		$this->middleware('can:restore,' . User::class . ',user')->only('restore');
	}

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
			'admin.php?page=wpsp_lite&tab=users',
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
			'/admin\.php\?page=wpsp_lite&tab=users/iu',
		];

		/**
		 * Định nghĩa các metaboxes sẽ được hiển thị trong admin page.
		 */
		$this->adminPageMetaBoxes = [];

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
		$this->currentTab  = $this->request->get('tab');
		$this->currentPage = $this->request->get('page');
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.users')) . ' - ' . Funcs::config('app.name');
	}

	/**
	 * Thêm policy forceDelete và restore (Cách 1)
	 * Action → ability của Policy.
	 */
//	protected function resourceAbilityMap(): array {
//		return array_merge($this->baseResourceAbilityMap(), [
//			'forceDestroy' => 'forceDelete',
//			'restore'      => 'restore',
//			'bulkUpdate'   => 'update',
//		]);
//	}

	/**
	 * Thêm policy forceDelete và restore (Cách 1)
	 * Action không gắn với 1 user cụ thể → chỉ truyền tên class.
	 */
//	protected function resourceMethodsWithoutModels(): array {
//		return array_merge($this->baseResourceMethodsWithoutModels(), ['bulkUpdate']);
//	}

	/*
	 *
	 */

//	public function init($path = null) {
//		// You must call to parent method "init" if you want to custom it.
//		parent::init();
//
//      // Your code here...
//	}

//	public function beforeInit() {
//		try {
//			if (!Auth::guard('web')->check() && $this->currentTab == 'users') {
//			// Test AuthenticationException.
//			throw new AuthenticationException('Vui lòng đăng nhập để xem users', ['web'], admin_url('admin.php?page=wpsp'));
//
//			// Test QueryException.
//			global $wpdb;
//			$data = ['title' => 'Test'];
//			$result = $wpdb->update($wpdb->posts, $data, ['ID' => 1]);
//			throw new \WPSPLITE\App\Exceptions\QueryException($wpdb->last_query, $data, 'Failed to update post');
//			}
//		}
//		catch (\Throwable $e) {
//			Funcs::notice($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'error', true);
//		}
//	}

//	public function afterAddAdminPage($adminPage) {}

//	public function beforeLoadAdminPage($adminPage) {}

//	public function beforeInLoadAdminPage($adminPage) {}

//	public function afterInLoadAdminPage($adminPage) {}

//	public function afterLoadAdminPage($adminPage) {}

	public function matchedCurrentAccess() {
		/**
		 * Xác định xem URL hiện tại có phải là trang danh sách hay không.\
		 * Bằng cách kiểm tra params trong URL.
		 */
		$isListPage = !Funcs::hasQueryParams($this->request->getQueryString(), [
			['doaction' => 'show'],
			['doaction' => 'create'],
			['doaction' => 'edit'],
		]);

		if ($isListPage) {
			add_action('current_screen', function($screen) {
				$this->table = new \WPSPLITE\App\WordPress\ListTables\Users();
				Funcs::viewInject('admin-pages.wpsp_lite.users', function($view) {
					$view->with('table', $this->table);
				});
			});
		}

		// Test gọi method "index" với DependencyInjection và Model binding.
//		$this->callAdminPageMethod('index');
	}

//	public function afterInit() {}

	/*
	 *
	 */

	public function index(Request $request) {
//		dd($this->request->route('user_id'));
	}

	public function create(Request $request) {}

	public function store(Request $request) {
		$this->verifyAdminAction('wpsp_lite_create_user', 'create_users');

		$data = $request->validate([
			'name'     => ['required', 'string', 'max:60', 'unique:wp.users,user_login', function($attribute, $value, $fail) {
				if (!validate_username($value)) {
					$fail('Tên chứa ký tự không hợp lệ.');
				}
			}],
			'email'    => 'required|email|max:100|unique:wp.users,user_email',
			'password' => 'required|string|min:8',
		]);

		$url = Funcs::route('AdminPages', 'wpsp_lite.users.list', true);

		try {
			$user = UsersModel::create(['login' => $data['name']] + $data);
		}
		catch (\RuntimeException $e) {
			$this->redirectWith($url, ['error' => $e->getMessage()]);
		}

		ActivityLogModel::record('users', 'Thêm user: ' . $user->login);
		$this->redirectWith($url, ['saved' => 'true']);
	}

	/**
	 * Quyền xem do UsersModelPolicy::view() kiểm tra trước khi vào đây, xem authorizeResource() ở trên.
	 */
	public function show(Request $request, ?UsersModel $user) {
		if (!$user) {
			Funcs::notice(Funcs::trans('User not found.', null, true), 'error');
			return;
		}

		Funcs::viewInject('admin-pages.wpsp_lite.users', ['selected_user' => $user->wpUser()]);
	}

	public function edit(Request $request, ?UsersModel $user) {
		if (!$user || !current_user_can('edit_user', $user->id)) {
			Funcs::notice(Funcs::trans('You do not have permission to edit this user!', null, true), 'error');
			return;
		}

		Funcs::viewInject('admin-pages.wpsp_lite.users', ['selected_user' => $user->wpUser()]);
	}

	public function update(Request $request, UsersModel $user) {
		$this->verifyAdminAction('wpsp_lite_update_user', 'edit_users');

		if (!current_user_can('edit_user', $user->id)) {
			wp_die('You do not have permission to edit this user!', '', ['response' => 403, 'back_link' => true]);
		}

		$data = $request->validate([
			'name'  => 'required|string|max:250',
			'email' => 'required|email|max:100|unique:wp.users,user_email,' . $user->id . ',ID',
		]);

		$url = Funcs::route('AdminPages', 'wpsp_lite.users.edit', ['user' => $user->id], true);

		try {
			$user->update(['name' => sanitize_text_field($data['name']), 'email' => $data['email']]);
		}
		catch (\RuntimeException $e) {
			$this->redirectWith($url, ['error' => $e->getMessage()]);
		}

		ActivityLogModel::record('users', 'Cập nhật user: ' . $user->login);
		$this->redirectWith($url, ['updated' => 'true']);
	}

	public function destroy(Request $request, $userId) {}

	public function forceDestroy(Request $request, $userId) {}

	public function bulkUpdate(Request $request) {
		// Route này chạy cho mọi URL tab=users, kể cả khi bấm thao tác "Delete" → chỉ xử lý đúng thao tác "bulk_edit".
		$isBulkEdit = in_array('bulk_edit', [$request->query('action'), $request->query('action2')], true);
		$items      = $request->query('items');
		$bulkEdit   = $request->query('bulk_edit');

		if (!$isBulkEdit || !is_array($items) || !is_array($bulkEdit)) {
			return;
		}

		$this->verifyAdminAction('wpsp_lite_bulk_edit_users', 'edit_users', '_wpsp_lite_bulk_nonce');

		// Chỉ cho phép cập nhật các cột có trong form bulk edit (không cho ghi password, role...), bỏ qua ô để trống.
		$values = array_intersect_key($bulkEdit, array_flip(['name', 'email']));
		$values = array_map('sanitize_text_field', array_filter($values, fn($value) => is_string($value) && trim($value) !== ''));
		$url    = Funcs::route('AdminPages', 'wpsp_lite.users.list', true);

		if (!$values) {
			$this->redirectWith($url, ['error' => 'Chưa nhập giá trị cần cập nhật.']);
		}

		$errors = [];
		foreach (array_unique(array_filter(array_map('absint', $items))) as $id) {
			$user = UsersModel::find($id);

			if (!$user || !current_user_can('edit_user', $id)) {
				$errors[] = 'Bạn không thể sửa user #' . $id . '.';
				continue;
			}

			try {
				$user->update($values);
				ActivityLogModel::record('users', 'Cập nhật user: ' . $user->login);
			}
			catch (\RuntimeException $e) {
				$errors[] = '#' . $id . ': ' . $e->getMessage();
			}
		}

		$this->redirectWith($url, $errors ? ['error' => implode(' ', $errors)] : ['updated' => 'true']);
	}

	/*
	 *
	 */

//	public function styles() {}

//	public function scripts() {}

//	public function localizeScripts() {}

}