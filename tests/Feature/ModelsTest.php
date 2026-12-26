<?php

namespace WPSPLITE\Tests\Feature;

use WPSPLITE\App\Models\SettingsModel;
use WPSPLITE\App\Models\UsersModel;
use WPSPLITE\App\Widen\Support\Facades\WPRoles;
use WPSPLITE\Funcs;
use WPSPLITE\Tests\TestCase;

class ModelsTest extends TestCase {

	public function test_settings_crud(): void {
		$first  = SettingsModel::create(['key' => 'crud-test-a', 'value' => 'C:\\path "x"']);
		$second = SettingsModel::create(['key' => 'crud-test-b', 'value' => '2', 'id' => 999]);

		$this->assertNotSame(999, $second->id);
		$this->assertSame('C:\\path "x"', SettingsModel::find($first->id)->value);
		$this->assertSame(2, SettingsModel::where('key', 'like', 'crud-test-%')->count());

		SettingsModel::updateOrCreate(['key' => 'crud-test-a'], ['value' => 'mới']);
		$this->assertSame('mới', SettingsModel::value('crud-test-a'));

		$this->assertSame(1, SettingsModel::query()->whereIn('id', [$first->id])->delete());
		$this->assertNull(SettingsModel::find($first->id));
		$this->assertNotNull(SettingsModel::find($second->id));
	}

	public function test_save_settings_merges(): void {
		SettingsModel::saveSettings(['license_key' => 'abc', 'x' => 'tiếng Việt']);
		SettingsModel::saveSettings(['x' => '2']);

		$this->assertSame('abc', SettingsModel::settings()['license_key']);
		$this->assertSame('2', SettingsModel::settings()['x']);
	}

	public function test_user_create_update_delete(): void {
		$user = $this->makeUser();
		$user->update(['name' => 'Tên "mới"', 'login' => 'khong_doi']);

		$fresh = UsersModel::find($user->id);
		$this->assertSame('Tên "mới"', $fresh->name);
		$this->assertSame($user->login, $fresh->login);
		$this->assertStringNotContainsString('pass', json_encode($fresh));

		$this->expectException(\RuntimeException::class);
		UsersModel::create(['login' => $user->login, 'email' => 'khac@example.com', 'password' => 'x12345678']);
	}

	public function test_unique_rule(): void {
		// User có sẵn: Laravel hỏi database bằng kết nối riêng, không thấy dữ liệu trong transaction của test.
		$user  = UsersModel::find(get_users(['number' => 1, 'fields' => 'ID'])[0]);
		$check = fn(string $rule) => Funcs::validation()->make(['email' => $user->email], ['email' => $rule])->passes();

		$this->assertFalse($check('unique:wp.users,user_email'));
		$this->assertTrue($check('unique:wp.users,user_email,' . $user->id . ',ID'));
	}

	public function test_custom_roles_and_capabilities(): void {
		$roles = WPRoles::roles();
		$roles->createRole('wpsp_test_role', 'Test');
		$roles->createCapability('wpsp_test_cap', 'wpsp_test_role');

		$user = $this->makeUser('wpsp_test_role');
		$this->assertTrue(user_can($user->id, 'wpsp_test_cap'));

		$rejected = [
			fn() => $roles->createRole('administrator', 'x'),
			fn() => $roles->createRole('Tên sai', 'x'),
			fn() => $roles->createCapability('manage_options', 'wpsp_test_role'),
			fn() => $roles->deleteRole('subscriber'),
			fn() => $roles->deleteRole('wpsp_test_role'), // còn người dùng
			fn() => $roles->deleteCapability('manage_options'),
		];
		foreach ($rejected as $i => $callback) {
			try {
				$callback();
				$this->fail('Phải bị từ chối: #' . $i);
			}
			catch (\InvalidArgumentException) {
				$this->addToAssertionCount(1);
			}
		}

		$roles->deleteCapability('wpsp_test_cap');
		$user->wpUser()->set_role('subscriber');
		$roles->deleteRole('wpsp_test_role');
		$this->assertNull(get_role('wpsp_test_role'));
		$this->assertTrue(get_role('administrator')->has_cap('manage_options'));
	}

}
