<?php

/**
 * Kiểm tra UPGRADE.md: làm đúng các bước trong tài liệu trên một BẢN SAO của wpsp-lite, rồi chạy bộ test.
 *
 *     php tests/Upgrade/check.php ../wpsp-lite-upgrade
 *
 * Danh sách file và bảng đổi tên được đọc thẳng từ UPGRADE.md, nên tài liệu sai thì kiểm tra cũng hỏng.
 * Cần có wpsp và wpsp-core nằm cạnh wpsp-lite. Không sửa gì trong wpsp-lite.
 * Đạt thì tự xoá thư mục bản sao; hỏng thì giữ lại để xem lỗi, hãy xoá nó trước khi chạy lại.
 * Hãy chạy trước mỗi lần phát hành, hoặc khi thêm / đổi tên class trong core-lite.
 */

$lite   = dirname(__DIR__, 2);
$wpsp   = dirname($lite) . '/wpsp';
$target = $argv[1] ?? '';

/** In lỗi rồi dừng với mã 1. Không dùng exit('...'): nó trả mã 0, kịch bản phát hành sẽ tưởng là đạt. */
$fail = function(string $message): never {
	fwrite(STDERR, $message . "\n");
	exit(1);
};

if ($target === '' || file_exists($target)) {
	$fail("Cách dùng: php tests/Upgrade/check.php <thư mục chưa tồn tại, nằm cạnh wpsp-lite>");
}
if (!is_dir($wpsp) || !is_dir(dirname($lite) . '/wpsp-core')) {
	$fail("Cần có wpsp và wpsp-core nằm cạnh wpsp-lite.");
}

$guide = file_get_contents($lite . '/UPGRADE.md');

/** Các dòng bảng nằm giữa <!-- $name --> và <!-- /$name -->: [[ô 1, ô 2], ...], chỉ lấy phần trong dấu `...`. */
$table = function(string $name) use ($guide, $fail): array {
	if (!preg_match("~<!-- $name -->(.*?)<!-- /$name -->~s", $guide, $block)) {
		$fail("UPGRADE.md thiếu bảng $name.");
	}
	preg_match_all('~^\| `([^`]+)`[^|]*\|(?: `([^`]+)`)?~m', $block[1], $rows, PREG_SET_ORDER);
	return array_map(fn($row) => [$row[1], $row[2] ?? null], $rows);
};

$copy = function(string $from, string $to, ?callable $edit = null, bool $overwrite = true) use (&$copy): void {
	if (is_dir($from)) {
		foreach (array_diff(scandir($from), ['.', '..', 'vendor', 'node_modules', '.git']) as $name) {
			$copy("$from/$name", "$to/$name", $edit, $overwrite);
		}
		return;
	}
	if (!$overwrite && is_file($to)) {
		return;
	}
	is_dir(dirname($to)) || mkdir(dirname($to), 0755, true);
	$edit ? file_put_contents($to, $edit(file_get_contents($from))) : copy($from, $to);
};

$edit = function(string $file, array $replace) use ($target, $fail): void {
	$content = file_get_contents("$target/$file");
	foreach ($replace as $pattern => $value) {
		$content = preg_replace($pattern, $value, $content, -1, $count);
		$count || $fail("Không tìm thấy $pattern trong $file.");
	}
	file_put_contents("$target/$file", $content);
};

$remove = function(string $path) use (&$remove): void {
	// Liên kết (symlink, junction) có đường dẫn thật ở nơi khác: chỉ gỡ liên kết, không xoá thứ nó trỏ tới.
	$isLink = is_link($path) || realpath($path) !== realpath(dirname($path)) . DIRECTORY_SEPARATOR . basename($path);
	if (is_dir($path) && !$isLink) {
		foreach (array_diff(scandir($path), ['.', '..']) as $name) {
			$remove("$path/$name");
		}
	}
	@rmdir($path) || @unlink($path);
};

$copy($lite, $target);
unlink("$target/tests/Upgrade/check.php");

// Bước 1: composer.json.
$composer = json_decode(file_get_contents("$target/composer.json"), true);
unset($composer['require']['oceancodex/wpsp-core-lite'], $composer['config']['autoloader-suffix']);
$composer['require']['oceancodex/wpsp-core'] = '^13.0';
$composer['repositories']                    = [['type' => 'path', 'url' => '../wpsp-core', 'options' => ['symlink' => false]]];
file_put_contents("$target/composer.json", json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
@unlink("$target/composer.lock");

// Bước 2: file khung lấy từ wpsp, đổi sang tên của plugin.
$rename = fn(string $content) => strtr($content, [
	'namespace WPSP;' => 'namespace WPSPLITE;',
	'WPSP\\'          => 'WPSPLITE\\',
	'WPSP_'           => 'WPSP_LITE_',
	'wp_wpsp'         => 'wp_wpsp_lite',
	'wpsp_'           => 'wpsp_lite_',
	'"wpsp"'          => '"wpsp-lite"',
]);
foreach ($table('copy') as [$path]) {
	is_file("$wpsp/$path") || is_dir("$wpsp/$path") || $fail("wpsp không có $path.");
	$copy("$wpsp/$path", "$target/$path", $rename);
}
foreach ($table('copy-missing') as [$path]) {
	$copy("$wpsp/$path", "$target/$path", $rename, false);
}
copy("$target/.env.example", "$target/.env");
$edit('.env', [
	'~^(WPSP_LITE_APP_SHORT_NAME)=.*$~m'  => '$1="wpsp_lite"',
	'~^(WPSP_LITE_DIR_NAME)=.*$~m'        => '$1="' . basename($target) . '"',
	'~^(WPSP_LITE_SESSION_DRIVER)=.*$~m'  => '$1="file"',
	'~^(WPSP_LITE_QUEUE_CONNECTION)=.*$~m' => '$1="sync"',
	'~^(WPSP_LITE_APP_KEY)=.*$~m'         => '$1=base64:' . base64_encode(random_bytes(32)),
	// Dùng luôn khoá ở trên: nếu không, option "wpsp_lite_app_key" sẽ được tạo và nằm lại trong CSDL của website.
	'~^(WPSP_LITE_APP_KEY_PER_SITE)=\w+~m' => '$1=false',
]);

// Bước 3: file chỉ có ở Lite.
foreach ($table('delete') as [$path]) {
	unlink("$target/$path") || $fail("Không xoá được $path.");
}

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$target/resources/views", FilesystemIterator::SKIP_DOTS)) as $view) {
	$blade = preg_replace('~(?<!\.blade)\.php$~', '.blade.php', $path = strtr($view->getPathname(), '\\', '/'));
	if ($blade !== $path && is_file($blade)) {
		unlink(str_contains($path, '/views/errors/') ? $path : $blade);
	}
}

// Bước 4: đổi tên. Tên dài trước, để "...\Validator" không ăn mất phần đầu của tên khác.
$left  = [];
$names = array_column($table('names'), 1, 0);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
	if ($file->getExtension() !== 'php') {
		continue;
	}
	$content = file_get_contents($file);
	$new     = preg_replace_callback('~WPSPCORELITE((?:\\\\\w+)+)~', fn($m) => $names[$m[0]] ?? 'WPSPCORE' . $m[1], $content);
	$new === $content || file_put_contents($file, $new);
	str_contains($new, 'WPSPCORELITE') && $left[] = $file->getPathname();
}

// Bước 5: config và provider.
$edit('config/auth.php', [
	"~return \\[~" => "return [\n\n\t'defaults' => ['guard' => 'wordpress'],\n\t'guards'   => ['wordpress' => ['driver' => 'wordpress']],\n",
]);
$edit('config/cache.php', ["~^\\t'(class|limiter_class)' => .*\\n~m" => '']);

if ($left) {
	$fail("Còn sót WPSPCORELITE trong:\n" . implode("\n", $left));
}

// Bước 6: cài đặt và chạy bộ test của wpsp-lite trên wpsp-core.
putenv('COMPOSER_MIRROR_PATH_REPOS=1');
chdir($target = realpath($target));
passthru('composer update --no-interaction --no-progress --quiet', $code);
$code || passthru('php -d auto_prepend_file=tests/bootstrap.php vendor/bin/phpunit', $code);

// Đạt: xoá bản sao. Hỏng: giữ lại để xem lỗi.
chdir(dirname($target)); // Windows không cho xoá thư mục đang đứng.
$code || $remove($target);

if (file_exists($target)) {
	echo $code ? "\nBản sao được giữ lại để xem lỗi: $target\n" : "\nChưa xoá hết bản sao, hãy xoá tay: $target\n";
}

exit($code);
