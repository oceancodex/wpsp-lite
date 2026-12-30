<?php

namespace WPSPLITE\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use WPSPCORELITE\App\Console\Traits\CommandsTrait;
use WPSPCORELITE\App\WordPress\AdminPages\BaseAdminPage;
use WPSPCORELITE\App\WordPress\ListTables\BaseListTable;
use WPSPCORELITE\App\WordPress\NavigationMenus\Menus\BaseNavigationMenu;
use WPSPCORELITE\App\WordPress\PostTypeColumns\BasePostTypeColumn;
use WPSPCORELITE\App\WordPress\UserColumns\BaseUserColumn;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPLITE\Tests\TestCase;

class ComponentsTest extends TestCase {

	/** Route trang quản trị mới phải đứng sau trang cha, và không nhầm dấu ngoặc trong chuỗi, chú thích, closure. */
	#[DataProvider('lineEndings')]
	public function test_route_is_appended_to_the_end_of_function(string $eol): void {
		$content = str_replace(["\r\n", "\n"], ["\n", $eol], <<<'PHP'
<?php
class AdminPages {
	// public function admin_pages() { ví dụ }
	public function admin_pages() {
		Route::prefix('a{b}')->group(function() { // }
			Route::get("x{$this->y}}", [parent_page::class, 'index']);
		});
	}

	public function actions() {}
}
PHP);

		$command = new class {
			use CommandsTrait;
		};
		$append  = fn(string $function) => (new \ReflectionMethod($command, 'appendToFunction'))->invoke($command, $content, $function, "\t\tNEW;");

		$this->assertSame(str_replace("\t\t});{$eol}\t}", "\t\t});{$eol}\t\tNEW;{$eol}\t}", $content), $append('admin_pages'));
		$this->assertStringContainsString("actions() {{$eol}\t\tNEW;{$eol}\t}", $append('actions'));
		$this->assertNull($append('khong_co'));
	}

	public static function lineEndings(): array {
		return ['LF' => ["\n"], 'CRLF' => ["\r\n"]];
	}

	/** Tên trùng với class mà tệp mẫu của lệnh đã import tạo ra tệp làm sập cả site: phải từ chối trước khi ghi. */
	#[DataProvider('commandNames')]
	public function test_names_used_by_the_stub_are_refused(string $name, string $value, bool $allowed): void {
		$command = $this->command($name);

		if (!$allowed) {
			$this->expectExceptionMessage('already imports a class named');
		}

		$command->validateSlug($value);
		$this->assertTrue($allowed);
	}

	public static function commandNames(): array {
		return [
			['make:shortcode', 'request', false],
			['make:shortcode', 'FUNCS', false],
			['make:admin-page', 'baseadminpage', false],
			['make:nav-menu', 'request', false],
			['make:customize', 'ExampleControl', false],
			['make:shortcode', 'request-list', true],
			['make:wp-role', 'request', true], // Tệp mẫu của lệnh này không dùng Request.
		];
	}

	public function test_names_longer_than_wordpress_allows_are_refused(): void {
		$command = $this->command('make:post-type');
		$command->validateLength(str_repeat('a', 20), 20);

		$this->expectExceptionMessage('at most 20 characters, this one has 21');
		$command->validateLength(str_repeat('a', 21), 20);
	}

	/** Đăng ký lại một tên WordPress đang dùng thì bài viết cũ, trang tác giả hoặc trình soạn thảo ngừng hoạt động. */
	public function test_names_used_by_wordpress_are_refused(): void {
		$command = $this->command('make:post-type');
		$refused = function(string $name) use ($command): bool {
			try {
				$command->ensureNotUsedByWordPress($name);
				return false;
			}
			catch (\RuntimeException $e) {
				return str_contains($e->getMessage(), 'already used by WordPress');
			}
		};

		// Gồm cả những loại mà phiên bản WordPress đang chạy mới thêm.
		foreach ([...get_post_types(['_builtin' => true]), ...get_taxonomies(['_builtin' => true]), 'Post', 'author', 'year', 'categories', 'block-types'] as $name) {
			$this->assertTrue($refused($name), $name);
		}

		foreach (['event', 'posts-list', 'author_book', 'product', 'calendar', 'status'] as $name) {
			$this->assertFalse($refused($name), $name);
		}
	}

	private function command(string $name): object {
		return new class($name) {
			use CommandsTrait;

			public function __construct(private string $name) {}

			public function getName(): string {
				return $this->name;
			}

			public function fail(string $message): never {
				throw new \RuntimeException($message);
			}
		};
	}

	/** Bộ test chạy ngoài wp-admin, nơi WordPress không nạp sẵn các hàm về màn hình mà bảng cần. */
	public function test_list_table_works_outside_wp_admin_and_reads_its_defaults_from_funcs(): void {
		$_GET['page'] = 'wpsp-lite-test';

		try {
			$table = ListTableWithDefaults::instance();
			$this->assertSame($table, ListTableWithDefaults::instance());
			$this->assertSame(Funcs::instance()->_slugParams(['page']), $table->allowScreenIds);
			$this->assertSame($table->keyInCustomProperties, $table->itemsPerPageKey);
			$this->assertStringEndsWith('_items_per_page', $table->itemsPerPageKey);
			$this->assertStringStartsNotWith('_', $table->itemsPerPageKey);
		}
		finally {
			unset($_GET['page']);
		}
	}

	/** Vị trí 0 là cột đầu tiên. */
	public function test_column_position_and_priority(): void {
		$column = new class extends BaseUserColumn {
			use InstancesTrait;
			public $column_name = 'wpsp_lite_test';
			public $position    = 0;
		};
		$column->init();
		$this->assertSame('wpsp_lite_test', array_key_first(apply_filters('manage_users_columns', ['cb' => 'cb', 'name' => 'name'])));

		$column = new class(null, null, null, ['priority' => 77]) extends BasePostTypeColumn {
			use InstancesTrait;
			public $column_name = 'wpsp_lite_test';
			public $post_types  = ['wpsp_lite_test_pt'];
		};
		$column->init();
		$this->assertSame([77], array_keys($GLOBALS['wp_filter']['manage_wpsp_lite_test_pt_posts_columns']->callbacks));
	}

	public function test_admin_page_registers_its_assets_once(): void {
		$page  = (new \ReflectionClass(AdminPageWithoutHiddenMetaBoxes::class))->newInstanceWithoutConstructor();
		$count = fn() => count($GLOBALS['wp_filter']['admin_enqueue_scripts']->callbacks[9999999999] ?? []);

		$before = $count();
		$page->assets();
		$page->assets();
		$this->assertSame($before + 1, $count());
	}

	public function test_navigation_menu_fallback_and_theme_location(): void {
		$menu = new class extends BaseNavigationMenu {
			use InstancesTrait;
			public $menu           = 'wpsp-lite-khong-co';
			public $theme_location = 'wpsp_lite_test_location';

			public function customProperties() {
				$this->fallback_cb = function($args) {
					if (empty($args['echo'])) return 'dự phòng';
					echo 'dự phòng';
				};
			}
		};

		// Chưa có menu: chạy fallback, không lấy đại một menu khác của site.
		ob_start();
		$menu->renderNavMenu();
		$this->assertSame('dự phòng', ob_get_clean());

		$menu->args->echo = false;
		$this->assertSame('dự phòng', $menu->renderNavMenu());

		// Menu gán cho vị trí của theme.
		$id = wp_create_nav_menu('wpsp-lite-test-location');
		wp_update_nav_menu_item($id, 0, ['menu-item-title' => 'Mục', 'menu-item-url' => 'https://example.com', 'menu-item-status' => 'publish']);
		$locations = static fn() => ['wpsp_lite_test_location' => $id];
		add_filter('theme_mod_nav_menu_locations', $locations);
		register_nav_menu('wpsp_lite_test_location', 'Test');

		try {
			$this->assertStringContainsString('https://example.com', $menu->renderNavMenu());
		}
		finally {
			remove_filter('theme_mod_nav_menu_locations', $locations);
			unregister_nav_menu('wpsp_lite_test_location');
		}
	}

}

class ListTableWithDefaults extends BaseListTable {

	use InstancesTrait;

	public $keyInCustomProperties = null;

	public function customProperties() {
		$this->keyInCustomProperties = $this->itemsPerPageKey;
	}

}

class AdminPageWithoutHiddenMetaBoxes extends BaseAdminPage {

	use InstancesTrait;

}
