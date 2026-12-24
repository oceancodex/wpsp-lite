<?php

/**
 * Kiểm tra UPGRADE.md: làm đúng các bước trong tài liệu trên một BẢN SAO của wpsp-lite, rồi chạy bộ test.
 *
 *     php tests/Upgrade/check.php ../wpsp-lite-upgrade
 *
 * Danh sách file và bảng đổi tên được đọc thẳng từ UPGRADE.md, nên tài liệu sai thì kiểm tra cũng hỏng.
 * Cần có wpsp và wpsp-core nằm cạnh wpsp-lite. Không sửa gì trong wpsp-lite. Chạy xong thì tự xoá thư mục bản sao.
 * Hãy chạy trước mỗi lần phát hành, hoặc khi thêm / đổi tên class trong core-lite.
 */

$lite   = dirname(__DIR__, 2);
$wpsp   = dirname($lite) . '/wpsp';
$target = $argv[1] ?? '';

if ($target === '' || file_exists($target)) {
	exit("Cách dùng: php tests/Upgrade/check.php <thư mục chưa tồn tại, nằm cạnh wpsp-lite>\n");
}
if (!is_dir($wpsp) || !is_dir(dirname($lite) . '/wpsp-core')) {
	exit("Cần có wpsp và wpsp-core nằm cạnh wpsp-lite.\n");
}

$guide = file_get_contents($lite . '/UPGRADE.md');

/** Các dòng bảng nằm giữa <!-- $name --> và <!-- /$name -->: [[ô 1, ô 2], ...], chỉ lấy phần trong dấu `...`. */
$table = function(string $name) use ($guide): array {
	if (!preg_match("~<!-- $name -->(.*?)<!-- /$name -->~s", $guide, $block)) {
		exit("UPGRADE.md thiếu bảng $name.\n");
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

$edit = function(string $file, array $replace) use ($target): void {
	$content = file_get_contents("$target/$file");
	foreach ($replace as $pattern => $value) {
		$content = preg_replace($pattern, $value, $content, -1, $count);
		$count || exit("Không tìm thấy $pattern trong $file.\n");
	}
	file_put_contents("$target/$file", $content);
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
	is_file("$wpsp/$path") || is_dir("$wpsp/$path") || exit("wpsp không có $path.\n");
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
]);

// Bước 3: file chỉ có ở Lite.
foreach ($table('delete') as [$path]) {
	unlink("$target/$path") || exit("Không xoá được $path.\n");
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
	exit("Còn sót WPSPCORELITE trong:\n" . implode("\n", $left) . "\n");
}

// Bước 6: cài đặt và chạy bộ test của wpsp-lite trên wpsp-core.
putenv('COMPOSER_MIRROR_PATH_REPOS=1');
chdir($target);
passthru('composer update --no-interaction --no-progress --quiet', $code);
$code || passthru('php -d auto_prepend_file=tests/bootstrap.php vendor/bin/phpunit', $code);

exit($code);
