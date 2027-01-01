<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Validation\ValidationException;
use WPSPLITE\Funcs;

class ValidatorTest extends TestCase {

	public static function cases(): array {
		return [
			'required thiếu'            => [[], 'required', false],
			'required chuỗi trắng'      => [['f' => '  '], 'required', false],
			'required số 0'             => [['f' => '0'], 'required', true],
			'nullable bỏ qua rule khác' => [['f' => ''], 'nullable|integer', true],
			'null có nullable'          => [['f' => null], 'nullable|string', true],
			'null thiếu nullable'       => [['f' => null], 'string', false],
			'null không phải số'        => [['f' => null], 'integer', false],
			'null với sometimes'        => [['f' => null], 'sometimes|string', false],
			'email đúng'                => [['f' => 'a@example.com'], 'email', true],
			'email sai'                 => [['f' => 'a@'], 'email', false],
			'min theo độ dài chuỗi'     => [['f' => '12345'], 'min:6', false],
			'min theo giá trị số'       => [['f' => '12345'], 'integer|min:6', true],
			'max unicode'               => [['f' => 'tiếng'], 'max:5', true],
			'between'                   => [['f' => '11'], 'integer|between:1,10', false],
			'in'                        => [['f' => 'b'], 'in:a,b', true],
			'in không ép kiểu'          => [['f' => '0'], 'in:a,b', false],
			'in với mảng'               => [['f' => ['a']], 'in:a,b', false],
			'in với mảng rỗng'          => [['f' => []], 'in:a,b', false],
			'in có rule array'          => [['f' => ['a', 'b']], 'array|in:a,b', true],
			'in có rule array, sai'     => [['f' => ['a', 'c']], 'array|in:a,b', false],
			'integer strict'            => [['f' => 5], 'integer:strict', true],
			'integer strict với chuỗi'  => [['f' => '5'], 'integer:strict', false],
			'numeric strict'            => [['f' => 1.5], 'numeric:strict', true],
			'numeric strict với chuỗi'  => [['f' => '1.5'], 'numeric:strict', false],
			'boolean strict'            => [['f' => false], 'boolean:strict', true],
			'boolean strict với số'     => [['f' => 1], 'boolean:strict', false],
			'boolean'                   => [['f' => 'yes'], 'boolean', false],
			'confirmed đúng'            => [['f' => 'x', 'f_confirmation' => 'x'], 'confirmed', true],
			'confirmed thiếu'           => [['f' => 'x'], 'confirmed', false],
			'regex có dấu phẩy'         => [['f' => 'aaa'], 'regex:/^a{2,3}$/', true],
			'mảng thay vì chuỗi'        => [['f' => ['a']], 'string', false],
			'chuỗi nhiều ngôn ngữ'      => [['f' => 'tiếng Việt 日本 😀'], 'string', true],
			'mảng thay vì email'        => [['f' => ['a@example.com']], 'email', false],
			'url javascript'            => [['f' => 'javascript://x/%0aalert(1)'], 'url', false],
			'required_if'               => [['type' => 'a'], 'required_if:type,a', false],
			'required_if không áp dụng' => [['type' => 'b'], 'required_if:type,a', true],
			'sometimes không gửi'       => [[], 'sometimes|required', true],
			'sometimes gửi rỗng'        => [['f' => ''], 'sometimes|required', false],
		];
	}

	#[DataProvider('cases')]
	public function test_rules(array $data, string $rules, bool $passes): void {
		$this->assertSame($passes, Funcs::validation()->make($data, ['f' => $rules])->passes());
	}

	public function test_validate_returns_only_declared_fields(): void {
		$data = Funcs::validation()->validate(['name' => 'An', 'role' => 'administrator'], ['name' => 'required']);
		$this->assertSame(['name' => 'An'], $data);
	}

	/** Khách gửi thêm "is_admin" vào mảng cha: không được lọt vào dữ liệu hợp lệ. */
	public function test_validate_drops_undeclared_nested_keys(): void {
		$data = ['user' => ['name' => 'An', 'is_admin' => 1], 'items' => [['id' => 1, 'x' => 2]]];

		$this->assertSame(['user' => ['name' => 'An']], Funcs::validation()->validate($data, ['user' => 'array', 'user.name' => 'required']));
		$this->assertSame(['items' => [['id' => 1]]], Funcs::validation()->validate($data, ['items' => 'array', 'items.*.id' => 'integer']));

		// Không khai báo trường con: giữ nguyên cả mảng.
		$this->assertSame(['user' => $data['user']], Funcs::validation()->validate($data, ['user' => 'array']));
	}

	public function test_nested_and_wildcard(): void {
		$data      = ['items' => [['name' => 'a'], ['name' => '']]];
		$validator = Funcs::validation()->make($data, ['items.*.name' => 'required']);
		$this->assertSame(['items.1.name'], $validator->errors()->keys());
	}

	public function test_closure_custom_message_and_extension(): void {
		$factory = Funcs::validation();
		$factory->extend('even', fn($attribute, $value) => $value % 2 === 0, ':attribute phải là số chẵn.');

		$errors = $factory->make(['a' => 3, 'b' => 'x', 'c' => ''], [
			'a' => 'even',
			'b' => fn($attribute, $value, $fail) => $fail('Sai rồi'),
			'c' => 'required',
		], ['c.required' => 'Hãy nhập c.'])->errors();

		$this->assertSame(['a' => ['a phải là số chẵn.'], 'b' => ['Sai rồi'], 'c' => ['Hãy nhập c.']], $errors->toArray());
		$this->assertSame('Sai rồi', $errors->first('b'));
		$this->assertTrue($errors->has('a'));
		$this->assertFalse($errors->has('z'));
	}

	/** Giống Laravel: $errors->first('email', '<b>:message</b>'). */
	public function test_error_messages_accept_a_format(): void {
		$errors = new \WPSPCORELITE\App\Support\MessageBag(['a' => ['Một', 'Hai'], 'b.1' => ['Ba']]);

		$this->assertSame('<b>Một</b>', $errors->first('a', '<b>:message</b>'));
		$this->assertSame('<b>Một</b>', $errors->first(null, '<b>:message</b>'));
		$this->assertSame('', $errors->first('z', '<b>:message</b>'));
		$this->assertSame(['a: Một', 'a: Hai'], $errors->get('a', ':key: :message'));
		$this->assertSame(['b.1' => ['b.1: Ba']], $errors->get('b.*', ':key: :message'));
		$this->assertSame('b.1: Ba', $errors->first('b.*', ':key: :message'));
		$this->assertSame(['-Một', '-Hai', '-Ba'], $errors->all('-:message'));
		$this->assertSame(['Một', 'Hai', 'Ba'], $errors->all());
		$this->assertSame(['Một', 'Hai'], $errors->get('a'));
	}

	public function test_exception_and_unknown_rule(): void {
		try {
			Funcs::validation()->validate([], ['f' => 'required']);
			$this->fail();
		}
		catch (ValidationException $e) {
			$this->assertSame(422, $e->status);
			$this->assertArrayHasKey('f', $e->errors());
		}

		$this->expectException(\BadMethodCallException::class);
		Funcs::validation()->validate(['f' => 'x'], ['f' => 'khong_ton_tai']);
	}

}
