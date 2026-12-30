<?php

namespace WPSPLITE\App\WordPress\ListTables;

use WPSPLITE\App\Services\TestService;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\App\Widen\Support\Facades\WPRoles;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPCORELITE\App\WordPress\ListTables\BaseListTable;

class Roles extends BaseListTable {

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
	public $bulkEditAssets = false;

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
	private $orderby      = 'name';	// Sắp xếp theo cột nào.
	private $order        = 'asc';	// Kiểu sắp xếp (asc | desc)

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
			$this->funcs->_getAppShortName() . '_page_wpsp_lite_tab_roles',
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
			'delete' => 'Delete',
		];
	}

	/**
	 * Xử lý bulk action khi user bấm Apply.
	 */
	public function process_bulk_action() {
		$action = $this->verifiedBulkAction('manage_options');

		if ($action === 'delete') {
			$errors = [];
			foreach ($this->selectedNames() as $name) {
				try {
					WPRoles::roles()->deleteRole($name);
				}
				catch (\InvalidArgumentException $e) {
					$errors[] = $e->getMessage();
				}
			}
			$this->redirectBulkActions(['items'], $errors ? ['error' => rawurlencode(implode(' ', $errors))] : ['deleted' => 'true']);
		}
	}


	/**
	 * ---
	 * Columns.
	 * ---
	 * Khai báo các cột hiển thị trong bảng.
	 */
	public function get_columns() {
		return [
			'cb'         => '<input type="checkbox" />',
			'name'         => 'Name',
			'display_name' => 'Display name',
			'users'        => 'Users',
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
			'name'         => ['name', false],
			'display_name' => ['display_name', false],
			'users'        => ['users', false],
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
			case 'display_name':
			case 'users':
			default:
				return esc_html($item[$column_name] ?? '');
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
	/** Tên các mục được chọn (ID của bảng này là tên, không phải số). */
	private function selectedNames(): array {
		$items = $this->request->query('items');
		return array_unique(array_filter(is_array($items) ? $items : [], 'is_string'));
	}

	public function column_name($item) {
		$actions = [];
		if ($item['custom']) {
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
		[$items, $this->total_items] = $this->paginateRows(WPRoles::roles()->roles(), [
			'search'         => $this->search,
			'search_columns' => ['name', 'display_name'],
			'orderby'        => $this->orderby,
			'order'          => $this->order,
			'paged'          => $this->paged,
			'per_page'       => $this->itemsPerPage,
		]);

		return $items;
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
