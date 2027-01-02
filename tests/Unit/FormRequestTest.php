<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Auth\Access\AuthorizationException;
use WPSPCORELITE\App\Http\FormRequest;
use WPSPCORELITE\App\Validation\ValidationException;
use WPSPLITE\Funcs;

/** FormRequest phải chạy giống Laravel: bộ test này chạy trên cả wpsp-core (xem tests/Upgrade/check.php). */
class FormRequestTest extends TestCase {

	private function request(array $data): SampleFormRequest {
		$request = SampleFormRequest::create('/x', 'POST', $data);

		// Laravel tự gán hai đối tượng này khi route gọi tới.
		if (method_exists($request, 'setContainer')) {
			$request->setContainer(Funcs::app())->setRedirector(Funcs::app('redirect'));
		}

		return $request;
	}

	/** [dữ liệu, các hàm được gọi theo thứ tự, lỗi] */
	public static function cases(): array {
		return [
			'hợp lệ'                         => [['name' => 'An', 'age' => '5'], 'prepare authorize rules withValidator after afterCallback passed', null],
			'sai rule'                       => [['age' => 'x'], 'prepare authorize rules withValidator after afterCallback failed', ['name', 'age']],
			'after() báo lỗi'                => [['name' => 'cam'], 'prepare authorize rules withValidator after afterCallback failed', ['name']],
			'không có quyền'                 => [['name' => 'An', 'role' => 'guest'], 'prepare authorize failedAuthorization', AuthorizationException::class],
			'prepareForValidation() đổi quyền' => [['name' => 'An', 'make_guest' => 1], 'prepare authorize failedAuthorization', AuthorizationException::class],
		];
	}

	#[DataProvider('cases')]
	public function test_hooks_run_in_the_order_of_laravel(array $data, string $calls, array|string|null $errors): void {
		$request = $this->request($data);
		$result  = null;

		try {
			$request->validateResolved();
		}
		catch (ValidationException $e) {
			$result = array_keys($e->errors());
		}
		catch (AuthorizationException) {
			$result = AuthorizationException::class;
		}

		$this->assertSame($errors, $result);
		$this->assertSame($calls, implode(' ', $request->calls));
	}

	public function test_validated_and_safe_only_return_declared_fields(): void {
		$request = $this->request(['name' => 'An', 'age' => '5', 'is_admin' => '1']);
		$request->validateResolved();

		$this->assertSame(['name' => 'An', 'age' => '5'], $request->validated());
		$this->assertSame('An', $request->validated('name'));
		$this->assertSame(['name' => 'An', 'age' => '5'], $request->safe()->all());
		$this->assertSame(['name' => 'An'], $request->safe()->only(['name']));
		$this->assertSame(['age' => '5'], $request->safe()->except('name'));
		$this->assertSame(['name' => 'An'], $request->safe(['name']));
		$this->assertSame(['name' => 'An', 'age' => '5', 'id' => 1], $request->safe()->merge(['id' => 1])->all());
		$this->assertSame('An', $request->safe()['name']);
		$this->assertFalse(isset($request->safe()->is_admin));
	}

	public function test_data_rejected_by_after_cannot_be_read(): void {
		$request = $this->request(['name' => 'cam']);

		try {
			$request->validateResolved();
			$this->fail('Phải ném ValidationException.');
		}
		catch (ValidationException) {}

		$this->expectException(ValidationException::class);
		$request->validated();
	}

	public function test_validator_accepts_checks_after_the_rules(): void {
		$validator = Funcs::app('validator')->make(['a' => '1'], ['a' => 'required']);
		$this->assertTrue($validator->passes());

		$validator->after([
			fn($validator) => $validator->errors()->add('a', 'một'),
			new class {

				public function __invoke($validator) {
					$validator->errors()->add('b', 'hai');
				}

			},
		]);

		$this->assertTrue($validator->fails());
		$this->assertSame(['a' => ['một'], 'b' => ['hai']], $validator->errors()->toArray());
	}

}

class SampleFormRequest extends FormRequest {

	public array $calls = [];

	protected function prepareForValidation(): void {
		$this->calls[] = 'prepare';

		if ($this->input('make_guest')) {
			$this->merge(['role' => 'guest']);
		}
	}

	public function authorize(): bool {
		$this->calls[] = 'authorize';

		return $this->input('role') !== 'guest';
	}

	public function rules(): array {
		$this->calls[] = 'rules';

		return ['name' => 'required|string', 'age' => 'integer'];
	}

	public function withValidator($validator): void {
		$this->calls[] = 'withValidator';
	}

	public function after(): array {
		$this->calls[] = 'after';

		return [
			function($validator) {
				$this->calls[] = 'afterCallback';

				if ($this->input('name') === 'cam') {
					$validator->errors()->add('name', 'Tên bị cấm.');
				}
			},
		];
	}

	protected function passedValidation() {
		$this->calls[] = 'passed';
	}

	protected function failedValidation($validator) {
		$this->calls[] = 'failed';
		parent::failedValidation($validator);
	}

	protected function failedAuthorization() {
		$this->calls[] = 'failedAuthorization';
		parent::failedAuthorization();
	}

}
