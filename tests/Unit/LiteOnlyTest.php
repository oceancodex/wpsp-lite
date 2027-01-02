<?php

namespace WPSPLITE\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPSPCORELITE\App\Auth\Access\AuthorizationException;
use WPSPCORELITE\App\Commands;
use WPSPCORELITE\App\Console\Command;
use WPSPCORELITE\App\Database\ModelNotFoundException;
use WPSPCORELITE\App\Http\UploadedFile;
use WPSPLITE\App\Exceptions\AuthenticationException;
use WPSPLITE\App\Exceptions\HttpException;
use WPSPLITE\App\Widen\Config\Config;
use WPSPLITE\App\Widen\Routes\Apis\Apis;
use WPSPLITE\App\Widen\Support\Facades\Cache;
use WPSPLITE\Funcs;

/**
 * Tính năng chỉ có ở Lite, liệt kê trong UPGRADE.md. Xoá file này khi chuyển sang wpsp-core.
 */
class LiteOnlyTest extends TestCase {

	public function test_file_store_supports_tags(): void {
		$cache = Cache::store('file');
		$cache->tags(['compat'])->put('k', 1, 60);
		$this->assertSame(1, $cache->tags(['compat'])->get('k'));
		$cache->tags(['compat'])->flush();
		$this->assertNull($cache->tags(['compat'])->get('k'));
	}

	/** Rule "string" của Laravel chấp nhận chuỗi sai UTF-8. */
	public function test_string_rule_rejects_invalid_utf8(): void {
		$this->assertTrue(Funcs::validation()->make(['f' => "a\xff\xfe"], ['f' => 'string'])->fails());
	}

	public function test_config_works_without_extra_packages(): void {
		$this->assertTrue(Config::instance()->has('app.name'));
	}

	/** Tên tự đặt không được lấy đuôi do người gửi: route quên validate sẽ lưu tệp .php vào thư mục web. */
	public function test_uploaded_files_never_keep_the_client_extension(): void {
		foreach (['s.php' => '<?php echo 1;', 's.phtml' => '<?php echo 1;', 's.phar' => "\x00\x01\x02\x03", 's.php5' => "GIF\x00<?php", 's.xyz' => "\x00\x01\x02\x03"] as $name => $content) {
			$file = UploadedFile::fake($name, $content);

			try {
				$this->assertMatchesRegularExpression('~^\w+(\.(bin|txt))?$~', $file->hashName(), $name);
			}
			finally {
				unlink($file->getPathname());
			}
		}

		$image = UploadedFile::fake('a.php', base64_decode('R0lGODlhAQABAAAAACw='));
		$this->assertStringEndsWith('.gif', $image->hashName());
		unlink($image->getPathname());
	}

	/** Plugin khác có thể khai báo env() của Laravel mà thiếu phpdotenv: gọi vào sẽ làm sập website. */
	public function test_env_does_not_use_the_function_of_another_plugin(): void {
		if (!function_exists('env')) {
			eval('function env($key, $default = null) { throw new \Error("env() of another plugin"); }');
		}

		putenv('WPSP_LITE_TEST_ENV=abc');
		$this->assertSame('abc', Funcs::env('WPSP_LITE_TEST_ENV'));
		$this->assertSame('x', Funcs::env('WPSP_LITE_TEST_MISSING', false, 'x'));
		putenv('WPSP_LITE_TEST_ENV');
	}

	/*
	 * Lệnh artisan.
	 */

	/** Chạy một lệnh, trả về [argument, option] mà handle() nhận được, hoặc thông báo lỗi. */
	private function runCommand(string $signature, array $parameters): array|string {
		$command = new class('lite-test:run ' . $signature) extends Command {

			public array $received = [];

			public function __construct(string $signature) {
				$this->signature = $signature;
				parent::__construct();
			}

			public function handle(): void {
				$this->received = [$this->arguments(), array_diff_key($this->options(), ['help' => 1, 'no-interaction' => 1])];
			}

		};

		$commands = new Commands(Funcs::app());
		$commands->register($command); // Một object, không nằm trong mảng.

		return $commands->call('lite-test:run', $parameters) === 0 ? $command->received : trim($commands->output());
	}

	/** [khai báo, tham số, argument, option] */
	public static function commands(): array {
		return [
			'theo tên, khác thứ tự'      => ['{user} {role}', ['role' => 'editor', 'user' => 'bob'], ['user' => 'bob', 'role' => 'editor'], []],
			'bỏ qua argument đầu'        => ['{a=1} {b=2}', ['b' => '9'], ['a' => '1', 'b' => '9'], []],
			'giá trị giống option'       => ['{user} {--force}', ['user' => '--force'], ['user' => '--force'], ['force' => false]],
			'danh sách và option'        => ['{ids*} {--limit=5} {--force}', ['ids' => ['1', '2'], '--limit' => '9', '--force' => true], ['ids' => ['1', '2']], ['limit' => '9', 'force' => true]],
			'option viết tắt'            => ['{--l|limit=5}', ['-l' => '7'], [], ['limit' => '7']],
			'như trên terminal'          => ['{user} {--force}', ['bob', '--force'], ['user' => 'bob'], ['force' => true]],
			'nhiều cờ viết liền'         => ['{--f|force} {--l|limit=5}', ['-fl3'], [], ['force' => true, 'limit' => '3']],
			'argument mặc định nhiều'    => ['{ids=*a,b}', [], ['ids' => ['a', 'b']], []],
			'option mặc định nhiều'      => ['{--ids=*1,2}', [], [], ['ids' => ['1', '2']]],
			'thay danh sách mặc định'    => ['{--ids=*1,2}', ['--ids=7', '--ids=8'], [], ['ids' => ['7', '8']]],
		];
	}

	#[DataProvider('commands')]
	public function test_command_parameters(string $signature, array $parameters, array $arguments, array $options): void {
		$this->assertSame([$arguments, $options], $this->runCommand($signature, $parameters));
	}

	public function test_unknown_command_parameters_are_rejected(): void {
		$this->assertStringContainsString('"nope" argument does not exist', $this->runCommand('{user}', ['nope' => 'x']));
		$this->assertStringContainsString('"--nope" option does not exist', $this->runCommand('{user}', ['user' => 'x', '--nope' => true]));
		$this->assertStringContainsString('"-x" option does not exist', $this->runCommand('{--f|force}', ['-fx']));
	}

	/*
	 * Trang lỗi của exception ném trong action. Bản CORE dùng Handler của Laravel.
	 */

	/** [exception, mã lỗi, chữ phải có trong trang] */
	public static function exceptions(): array {
		return [
			'Gate::authorize()'         => [new AuthorizationException('Không được sửa <b>.'), 403, 'Không được sửa &lt;b&gt;.'],
			'denyAsNotFound()'          => [(new AuthorizationException('Ẩn.'))->asNotFound(), 404, 'Ẩn.'],
			'findOrFail()'              => [new ModelNotFoundException('Không có.'), 404, 'Không có.'],
			'getStatusCode()'           => [new class('Sai cách gọi.') extends \Exception {
				public function getStatusCode(): int { return 405; }
			}, 405, 'Sai cách gọi.'],
			'WordPress không biết mã'   => [new class('') extends \Exception {
				public function getStatusCode(): int { return 419; }
			}, 419, 'Page Expired'],
			'render() bị lỗi'           => [new class('Trang riêng hỏng.') extends \Exception {
				public int $statusCode = 409;
				public function report(): void {}
				public function render(): string { throw new \LogicException('render'); }
			}, 409, 'Trang riêng hỏng.'],
			'lỗi thật'                  => [new \RuntimeException('Hỏng.'), null, ''],
		];
	}

	#[DataProvider('exceptions')]
	public function test_exceptions_of_an_action_have_their_own_error_page(\Throwable $e, ?int $status, string $text): void {
		$route = new class(Funcs::instance()->_getMainPath(), Funcs::instance()->_getRootNamespace(), Funcs::instance()->_getPrefixEnv(), []) extends Apis {

			protected function canShowErrorPage(): bool {
				return true;
			}

		};
		$die   = fn() => fn($message, $title, $args) => throw new \DomainException($message, $args['response']);
		$log   = ini_set('error_log', tempnam(sys_get_temp_dir(), 'log'));
		add_filter('wp_die_handler', $die);

		try {
			(new \ReflectionMethod($route, 'runAction'))->invoke($route, fn() => throw $e);
			$this->fail('The exception disappeared.');
		}
		catch (\DomainException $page) {
			$this->assertSame($status, $page->getCode());
			$this->assertStringContainsString($text, $page->getMessage());
		}
		catch (\RuntimeException $thrown) {
			$this->assertNull($status);
			$this->assertSame($e, $thrown);
		}
		finally {
			remove_filter('wp_die_handler', $die);
			unlink(ini_get('error_log'));
			ini_set('error_log', (string)$log);
		}
	}

	/** Dòng lệnh và cron không có trang nào để hiện: lỗi ném ra ngoài như bình thường. */
	public function test_exceptions_are_not_rendered_on_the_command_line(): void {
		$this->expectException(AuthorizationException::class);
		(new \ReflectionMethod(Apis::class, 'runAction'))->invoke(Apis::instance(), fn() => throw new AuthorizationException());
	}

	/** rest_do_request(): nơi gọi nhận đúng mã lỗi của exception. */
	public function test_status_of_plugin_exceptions(): void {
		$status = fn(\Throwable $e) => (new \ReflectionMethod(Apis::class, 'getResponseStatusCode'))->invoke(Apis::instance(), $e);

		$this->assertSame(401, $status(new AuthenticationException()));
		$this->assertSame(404, $status(new ModelNotFoundException()));
		$this->assertSame(409, $status(new HttpException(409)));
		$this->assertNull($status(new \RuntimeException()));
	}

	/** Giống wpsp_abort(): dừng ngay, không cần viết "return". */
	public function test_abort_stops_the_code(): void {
		foreach ([400, 401, 403, 404, 405, 422, 500, 503] as $code) {
			try {
				("wpsp_lite_abort_$code")('Dừng.');
				$this->fail("$code did not stop.");
			}
			catch (HttpException $e) {
				$this->assertSame([$code, 'Dừng.'], [$e->getStatusCode(), $e->getMessage()]);
			}
		}
	}

}
