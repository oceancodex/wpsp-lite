<?php

namespace WPSPLITE\App\WordPress\ListTables;

use WPSPLITE\App\Models\ActivityLogModel;
use WPSPLITE\App\Services\TestService;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\WordPress\ListTables\BaseListTable;

class Users extends BaseListTable {

	use InstancesTrait;

	/*
	 *
	 */

	/**
	 * Khai báo "allowScreenIds" để có thể kích hoạt tính năng "hidden columns" và "items per page" trên những screen (màn hình) cụ thể.
	 *
	 * Ví dụ:
	 * - Admin page có screen id: "wpsp_lite_page_wpsp_lite_tab_roles"
	 * - List table này chỉ khai báo: "wpsp_lite_page_wpsp_lite_tab_list_users"
	 *
	 * Như vậy không khớp, "hidden columns" và "items per page" sẽ không được kích hoạt.\
	 * Mặc định "allowScreenIds" được đăng ký với tham số "page" trong URL.
	 */
	public $allowScreenIds = null;

	/**
	 * Tùy chỉnh "itemsPerPageKey" để lưu giá trị cho tính năng item per pages.
	 */
	public $itemsPerPageKey = null;

	/**
	 * Đặt là true để tự động enqueue JS cho bulk edit.\
	 * Đặt là false để custom enqueue JS cho bulk edit.\
	 * Mặc định "true" sẽ enqueue bulk-edit.js vào Custom List Table.
	 */
	public $bulkEditAssets = true;

	/**
	 * Request parameters.\
	 * Lấy các tham số trong URL thông qua helper Request.
	 */
	private $page         = null;	// Slug admin page hiện tại.
	private $tab          = null;	// Tab hiện tại.

	private $type         = null;	// Lọc theo loại (All | Publish | Trashed).
	private $search       = null;	// Chuỗi từ khóa tìm kiếm.
	private $filters      = null;	// Tất cả các bộ lọc với (name="filters[...]").

	private $paged        = null;	// Số trang hiện tại.
	private $total_items  = 0;		// Tổng số item (sử dụng để phân trang).
	private $orderby      = 'id';	// Sắp xếp theo cột nào.
	private $order        = 'desc';	// Kiểu sắp xếp (asc | desc)

	private $currentURL   = null;	// URL base hiện tại không bao gồm sort/paged
	private $itemsPerPage = 10;		// số dòng hiển thị trên 1 trang

	private TestService $testService;

	/*
	 *
	 */

	/**
	 * Khởi tạo các biến cần thiết để tái sử dụng.
	 */
	public function customProperties(TestService $testService) {
		$this->testService = $testService;

		/**
		 * ---
		 * Tùy chỉnh "allowScreenIds" phức tạp.\
		 * Hỗ trợ khai báo dưới dạng "string" hoặc "array".\
		 * Nếu "string" hoặc "array item" bắt đầu bằng đấu gạch chéo "/", xem như đó là Regex.
		 */
		$this->allowScreenIds = [
			$this->funcs->_getAppShortName() . '_page_wpsp_lite_tab_users',
			$this->funcs->_getAppShortName() . '_page_wpsp_lite_tab_list_users',
		];

		/**
		 * ---
		 * Tùy chỉnh "itemsPerPageKey" phức tạp.
		 */
//		$this->itemsPerPageKey = $this->funcs->_slugParams(['page', 'tab']) . '_items_per_page';

		/**
		 * ---
		 * Lấy các tham số từ URL.
		 */
		$this->page    = $this->request->query('page');             // Slug admin page
		$this->tab     = $this->request->query('tab');              // Tab hiện tại
		$this->paged   = $this->request->query('paged') ?: 1;       // Số trang hiện tại
		$this->type    = $this->request->query('type');             // Lọc theo loại (có thể là "All", "Published", "Trashed")
		$this->search  = is_string($search = $this->request->query('s')) ? trim($search) : null; // Từ khóa tìm kiếm

		// Lấy sort từ URL (nếu không có thì dùng mặc định).
		$this->orderby = $this->request->query('orderby') ?: $this->orderby;
		$this->order   = $this->request->query('order') ?: $this->order;

		// Tất cả các filters.
		$this->filters = $this->request->query('filters');          // Filters

		/**
		 * ---
		 * Build URL base giữ nguyên tất cả query đang dùng, chỉ loại những cái không cần.\
		 * URL này dùng để tạo link trong: phân trang, filters, view…
		 */
		$this->currentURL = Funcs::instance()->_buildUrl($this->request->getBaseUrl(), ['page' => $this->page, 'tab' => $this->tab]);
		$this->currentURL .= $this->search ? '&' . http_build_query(['s' => $this->search]) : '';

		/**
		 * ---
		 * Xử lý Filters.\
		 * Tự động nối các filter dạng multiple và dạng single vào "currentURL".
		 */
		if ($this->filters) {
			foreach ($this->filters as $filter => $value) {
				// Filter select thuộc dạng "multiple".
				if ($filter === 'select_multiple_name_1' || $filter === 'select_multiple_name_2') {
					foreach ($value as $k => $v) {
						$this->currentURL .= '&' . http_build_query(['filter' => [$filter => [$k => $v]]]);
					}
				}
				// Filter select không phải dạng "multiple" hoặc inputs.
				else {
					$this->currentURL .= '&' . http_build_query(['filter' => [$filter => $value]]);
				}
			}
		}

		/**
		 * Lấy items per page từ User meta.
		 */
		$this->itemsPerPage = $this->get_items_per_page($this->itemsPerPageKey);
	}

	/**
	 * Thực hiện các hành động cần thiết sau khi class được khởi tạo.
	 *
	 * @return void
	 */
	public function afterInstanceConstruct() {
		/**
		 * Xử lý bulk actions.
		 */
		$this->process_bulk_action();
	}

	/*
	 *
	 */

	/**
	 * ---
	 * View links.
	 * ---
	 * Tạo các link filter phía trên bảng (All, Published…)
	 */
	public function get_views() {
		return [
			'all'       => '<a href="' . esc_url($this->currentURL) . '" class="' . (($this->type == 'all' || !$this->type) ? 'current' : '') . '">All <span class="count">(' . $this->total_items . ')</span></a>',
//			'published' => '<a href="' . esc_url($this->currentURL . '&type=published') . '" class="' . ($this->type == 'published' ? 'current' : '') . '">Published <span class="count">(' . $this->total_items . ')</span></a>',
		];
	}

	/**
	 * ---
	 * Bulk actions.
	 * ---
	 * Khai báo danh sách bulk actions.
	 */
	public function get_bulk_actions() {
		return [
			'bulk_edit' => 'Bulk Edit',
			'delete'    => 'Delete',
		];
	}

	/**
	 * Xử lý bulk action khi user bấm Apply.
	 */
	public function process_bulk_action() {
		// "bulk_edit" do wpsp_lite_tab_users::bulkUpdate() xử lý.
		$action = $this->verifiedBulkAction('delete_users');

		if ($action === 'delete') {
			$errors = [];

			foreach ($this->selectedItems() as $id) {
				if ($id === get_current_user_id() || !current_user_can('delete_user', $id)) {
					$errors[] = 'Bạn không thể xóa user #' . $id . '.';
					continue;
				}

				// Bài viết của user bị xóa được chuyển cho người đang thao tác, không bị xóa theo.
				$user = UsersModel::find($id);
				if ($user?->delete(get_current_user_id())) {
					ActivityLogModel::record('users', 'Xóa user: ' . $user->login);
				}
			}

			$this->redirectBulkActions(['items', 'bulk_edit'], $errors ? ['error' => rawurlencode(implode(' ', $errors))] : ['deleted' => 'true']);
		}
	}

	/**
	 * Bulk edit form.
	 */
	public function bulk_edit_form() {
//		echo Funcs::view('admin-pages.wpsp_lite.users.bulk-edit')->with(['testService' => $this->testService]);
		$testService = $this->testService;
		require Funcs::getResourcesPath('/views/admin-pages/wpsp_lite/users/bulk-edit.php');
	}


	/**
	 * ---
	 * Columns.
	 * ---
	 * Khai báo các cột hiển thị trong bảng.
	 */
	public function get_columns() {
		return [
			'cb'    => '<input type="checkbox" />',
			'id'    => 'ID',
			'name'  => 'Name',
			'email' => 'Email',
		];
	}

	/**
	 * Khai báo cột chính, để hiển thị trên mobile.
	 */
	protected function get_primary_column_name() {
		return 'name';
	}

	/**
	 * Cho phép sort các cột.\
	 * false -> không sort theo default.
	 */
	public function get_sortable_columns() {
		return [
			'id'    => ['id', false],
			'name'  => ['name', false],
			'email' => ['email', false],
		];
	}

	/**
	 * Danh sách các cột bị ẩn mặc định.\
	 * Trả về mảng rỗng để cho phép WP hiển thị tất cả checkbox ở Screen Options.
	 */
	public function get_hidden_columns() {
		return [];
	}

	/**
	 * Hiển thị dữ liệu cho mỗi cell (trừ cột tùy biến)
	 */
	public function column_default($item, $column_name) {
		switch ($column_name) {
			case 'id':
			case 'name':
			case 'email':
			default:
				return esc_html($item[$column_name] ?? $item['model']->{$column_name} ?? '');
		}
	}

	/**
	 * Cột checkbox của WP_List_Table. Dùng cho bulk action.
	 */
	public function column_cb($item) {
		return sprintf(
			'<input type="checkbox" name="items[]" value="%s" />',
			esc_attr($item['_id'] ?? $item['id'])
		);
	}

	/**
	 * Ví dụ mẫu về column có row actions (view/edit/delete)
	 */
	public function column_name($item) {
		$actions = [
			'show' => '<a href="' . esc_url(Funcs::route('AdminPages', 'wpsp_lite.users.show', ['user' => $item['id']], true)) . '">Show</a>',
			'edit' => '<a href="' . esc_url(Funcs::route('AdminPages', 'wpsp_lite.users.edit', ['user' => $item['id']], true)) . '">Edit</a>',
		];

		if ($item['id'] !== get_current_user_id() && current_user_can('delete_user', $item['id'])) {
			$actions['delete'] = '<a href="' . esc_url($this->rowActionUrl('delete', $item['id'])) . '" onclick="return confirm(\'Delete?\')">Delete</a>';
		}

		return esc_html($item['name']) . ' ' . $this->row_actions($actions);
	}


	/**
	 * ---
	 * Data.
	 * ---
	 * Truy vấn database và trả về danh sách dữ liệu cho bảng.
	 */
	public function get_data() {
		$columns = ['id' => 'ID', 'name' => 'display_name', 'email' => 'user_email'];

		$query = new \WP_User_Query([
			'fields'         => ['ID', 'user_email', 'display_name'],
			'search'         => $this->search ? '*' . $this->search . '*' : '',
			'search_columns' => ['user_login', 'user_email', 'display_name'],
			'orderby'        => $columns[is_string($this->orderby) ? $this->orderby : 'id'] ?? 'ID',
			'order'          => is_string($this->order) && strtolower($this->order) === 'asc' ? 'ASC' : 'DESC',
			'number'         => $this->itemsPerPage,
			'paged'          => max(1, (int)$this->paged),
		]);

		$this->total_items = $query->get_total();

		return array_map(fn($user) => [
			'id'    => (int)$user->ID,
			'name'  => $user->display_name,
			'email' => $user->user_email,
		], $query->get_results());
	}


	/**
	 * ---
	 * Prepare items.
	 * ---
	 * Hàm bắt buộc của WP_List_Table.\
	 * Load data, set pagination, register column headers.
	 */
	public function prepare_items() {
		// Lấy data.
		$data = $this->get_data();

		// Đăng ký header, sortable, hidden columns
		$screen   = get_current_screen() ?? $this->screen; // Ngoài wp-admin không có màn hình hiện tại.
		$columns  = $this->get_columns();
		$hidden   = get_hidden_columns($screen);
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = [$columns, $hidden, $sortable];

		// Gửi thông tin phân trang cho WP_List_Table
		$this->set_pagination_args([
			'total_items' => $this->total_items,
			'per_page'    => $this->itemsPerPage,
		]);

		// Đổ dữ liệu vào bảng
		$this->items = $data;
	}

}
