<?php

namespace WPSPLITE\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use WPSPCORELITE\App\Database\OptionModel;
use WPSPCORELITE\App\WordPress\Schedules\BaseSchedule;
use WPSPCORELITE\App\WordPress\WPRoles\BaseWPRole;
use WPSPLITE\App\Widen\Integrations\Integration;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;
use WPSPLITE\Tests\TestCase;

/** Vai trò, lịch chạy, tích hợp, OptionModel và các hàm phụ của core. */
class CoreComponentsTest extends TestCase {

	/** Nhận cả danh sách tên và cách khai báo của WordPress: tên => có cấp hay không. */
	public function test_role_capabilities_accept_both_formats(): void {
		add_role('wpsp_test_role', 'Test', ['upload_files' => true]);

		(new RoleWithCapabilities())->init('wpsp_test_role');

		$capabilities = get_role('wpsp_test_role')->capabilities;
		unset($capabilities['_role_bookmark_' . Funcs::instance()->_getAppShortName()]);
		ksort($capabilities);

		$this->assertSame(['edit_pages' => true, 'edit_posts' => false, 'read' => true, 'upload_files' => false], $capabilities);
	}

	public function test_deactivation_clears_the_schedule_of_this_site(): void {
		$deactivate = $this->schedule();
		$this->assertNotFalse(wp_next_scheduled('wpsp_lite_test_schedule'));

		$deactivate(false);
		$this->assertFalse(wp_next_scheduled('wpsp_lite_test_schedule'));
	}

	/** Mỗi site con có lịch riêng: hủy kích hoạt toàn mạng phải xóa ở mọi site, hủy ở một site thì giữ các site khác. */
	public function test_network_deactivation_clears_the_schedule_of_every_site(): void {
		$other = is_multisite() ? (get_sites(['fields' => 'ids', 'number' => 1, 'site__not_in' => [get_current_blog_id()]])[0] ?? null) : null;
		if (!$other) {
			$this->markTestSkipped('Cần multisite có ít nhất hai site.');
		}

		$onOther = function(callable $callback) use ($other) {
			switch_to_blog($other);
			try {
				return $callback();
			}
			finally {
				restore_current_blog();
			}
		};

		$deactivate = $this->schedule();
		$onOther(fn() => wp_schedule_event(time(), 'daily', 'wpsp_lite_test_schedule'));

		$deactivate(false);
		$this->assertNotFalse($onOther(fn() => wp_next_scheduled('wpsp_lite_test_schedule')));

		wp_schedule_event(time(), 'daily', 'wpsp_lite_test_schedule');
		$site = get_current_blog_id();
		$deactivate(true);

		$this->assertSame($site, get_current_blog_id());
		$this->assertFalse(wp_next_scheduled('wpsp_lite_test_schedule'));
		$this->assertFalse($onOther(fn() => wp_next_scheduled('wpsp_lite_test_schedule')));
	}

	/** Đăng ký một lịch, trả về hàm chạy đúng callback hủy kích hoạt của nó (không chạy của các lịch khác). */
	private function schedule(): \Closure {
		global $wp_filter;

		$hook   = 'deactivate_' . plugin_basename(Funcs::instance()->_getMainFilePath());
		$backup = $wp_filter[$hook] ?? null;
		unset($wp_filter[$hook]);

		try {
			(new ScheduleForTest())->init();
			$callbacks = $wp_filter[$hook]->callbacks[10];
		}
		finally {
			unset($wp_filter[$hook]);
			if ($backup) {
				$wp_filter[$hook] = $backup;
			}
		}

		$this->assertCount(1, $callbacks);
		return current($callbacks)['function'];
	}

	/** Lỗi kiểu \Error cũng chỉ bỏ gói đó, các gói sau vẫn chạy. */
	public function test_a_broken_integration_does_not_stop_the_site(): void {
		$log = ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');
		WorkingIntegration::$ran = 0;

		try {
			Integration::instance()->registerSpecificIntegrationPackages([BrokenIntegration::class, WorkingIntegration::class]);
		}
		finally {
			ini_set('error_log', (string)$log);
		}

		$this->assertSame(1, WorkingIntegration::$ran);
	}

	/** Kết quả phải giống SQL: cột không có giá trị không lớn hay nhỏ hơn gì cả, true / false là 1 / 0. */
	#[DataProvider('conditions')]
	public function test_option_query_compares_like_a_database(array $where, array $names): void {
		OptionModelForTest::create(['name' => 'a', 'price' => 5, 'active' => 1]);
		OptionModelForTest::create(['name' => 'b', 'price' => 0, 'active' => 0]);
		OptionModelForTest::create(['name' => 'c', 'active' => false]);
		OptionModelForTest::create(['name' => 'd', 'price' => null, 'active' => true]);
		OptionModelForTest::create(['name' => 'e', 'price' => 20]);

		$this->assertSame($names, OptionModelForTest::where(...$where)->pluck('name'));
	}

	public static function conditions(): array {
		return [
			'<'        => [['price', '<', 10], ['a', 'b']],
			'<='       => [['price', '<=', 5], ['a', 'b']],
			'>'        => [['price', '>', -1], ['a', 'b', 'e']],
			'>='       => [['price', '>=', 0], ['a', 'b', 'e']],
			'> null'   => [['price', '>', null], []],
			'false'    => [['active', false], ['b', 'c']],
			'0'        => [['active', 0], ['b', 'c']],
			'true'     => [['active', true], ['a', 'd']],
			'"1"'      => [['active', '1'], ['a', 'd']],
			'!= false' => [['active', '!=', false], ['a', 'd', 'e']],
			'null'     => [['price', null], ['c', 'd']],
		];
	}

	public function test_option_query_where_in_accepts_booleans(): void {
		OptionModelForTest::create(['name' => 'a', 'active' => 0]);
		OptionModelForTest::create(['name' => 'b', 'active' => 1]);

		$this->assertSame(['a'], OptionModelForTest::query()->whereIn('active', [false])->pluck('name'));
	}

	/** Giá trị có ký tự đặc biệt phải tới nơi còn nguyên. */
	public function test_build_url_encodes_values(): void {
		$args = ['a' => 'a&b', 'b' => 'c#d', 'c' => 'e+f', 'd' => 'x=1?y', 'e' => 'tiếng Việt', 'f' => ['g' => '50%', 'h' => 'i&j']];
		$url  = Funcs::instance()->_buildUrl('https://example.com/wp-admin/admin.php?page=x', $args);

		$this->assertNull(parse_url($url, PHP_URL_FRAGMENT));
		parse_str(parse_url($url, PHP_URL_QUERY), $query);
		$this->assertSame(['page' => 'x'] + $args, $query);

		$this->assertSame('admin.php?page=x', Funcs::instance()->_buildUrl('admin.php', ['page' => 'x']));
		$this->assertSame('admin.php', Funcs::instance()->_buildUrl('admin.php', null));
	}

	public function test_prefix_is_removed_only_from_the_start_of_keys(): void {
		$funcs = Funcs::instance();

		$this->assertSame(['a' => 1, 'top_b' => 2, 'C' => 3, 'p_d' => 4], $funcs->_removePrefixArrayKeys(['p_a' => 1, 'top_b' => 2, 'P_C' => 3, 'p_p_d' => 4], 'p_'));
		$this->assertSame(['a' => 1, 'xy/b' => 2], $funcs->_removePrefixArrayKeys(['x./a' => 1, 'xy/b' => 2], 'x./'));
		$this->assertSame(['a' => 1], $funcs->_removePrefixArrayKeys(['a' => 1]));
	}

	public function test_array_items_can_be_found_by_zero(): void {
		$funcs = Funcs::instance();
		$items = [['id' => 1, 'n' => 5], ['id' => 2, 'n' => 0], ['id' => 3], ['id' => 4, 'n' => '0']];

		$this->assertSame($items[1], $funcs->_getArrItemByKeyValue($items, 'n', 0));
		$this->assertSame([$items[1], $items[3]], $funcs->_getArrItemByKeyValue($items, 'n', '0', 'equals', false));
		$this->assertSame($items[0], $funcs->_getArrItemByKeyValue($items, 'n'));
	}

	/** Ngày đã qua và chuỗi sai trả về hiện tại, không phát warning. */
	public function test_past_and_invalid_dates_do_not_raise_warnings(): void {
		// Ghi lại chứ không ném exception: hàm cần kiểm tra tự bắt mọi exception.
		$warnings = [];
		set_error_handler(static function($level, $message) use (&$warnings) {
			$warnings[] = $message;
			return true;
		});

		try {
			foreach (['2020-01-01', '2020-01-01 10:00:00', 'khong phai ngay', '-1 day'] as $value) {
				$this->assertEqualsWithDelta(time(), Funcs::instance()->_normalizeDateTime($value)->getTimestamp(), 5, $value);
			}
			$this->assertEqualsWithDelta(time() + 2 * 604800, Funcs::instance()->_normalizeDateTime('2 weeks')->getTimestamp(), 7200);
			$this->assertSame('2999-01-01', Funcs::instance()->_normalizeDateTime('2999-01-01')->format('Y-m-d'));
		}
		finally {
			restore_error_handler();
		}

		$this->assertSame([], $warnings);
	}

}

class RoleWithCapabilities extends BaseWPRole {

	use InstancesTrait;

	public $capabilities = ['edit_pages', 'read' => true, 'edit_posts' => false, 'upload_files' => 0];

}

class ScheduleForTest extends BaseSchedule {

	use InstancesTrait;

	public $hook              = 'wpsp_lite_test_schedule';
	public $interval          = 'daily';
	public $callback_function = 'handle';

	public function handle() {}

}

class OptionModelForTest extends OptionModel {

	protected static string $option   = 'wpsp_lite_test_option_model';
	protected static array  $fillable = ['name', 'price', 'active'];

}

class BrokenIntegration {

	public function getActivate() {
		return true;
	}

	public function init() {
		throw new \TypeError('Lỗi cố ý của bài test.');
	}

}

class WorkingIntegration {

	public static int $ran = 0;

	public function getActivate() {
		return true;
	}

	public function init() {
		self::$ran++;
	}

}
