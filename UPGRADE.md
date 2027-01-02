# Chuyển plugin từ `wpsp-core-lite` sang `wpsp-core`

`wpsp-core-lite` không dùng Illuminate. Khi plugin cần queue, event, Eloquent, mail, session... hãy chuyển sang `wpsp-core` để có toàn bộ Laravel.

Việc chuyển đổi do bạn thực hiện trên code của plugin. Hai core có cùng cấu trúc, tên class và cách dùng, nên phần lớn công việc là thay tên hàng loạt.

> [!IMPORTANT]
> - Commit toàn bộ plugin trước khi bắt đầu, để xem lại được từng thay đổi.
> - Khi thay tên hàng loạt, **loại thư mục `vendor`**. Nếu `vendor/oceancodex/...` là liên kết tới thư mục khác, lệnh thay sẽ sửa luôn thư mục đó.

Trong tài liệu này, `MP_` là tiền tố biến môi trường của plugin bạn.

## Bước 1. Đổi `composer.json`

Thay `oceancodex/wpsp-core-lite` bằng `oceancodex/wpsp-core`:

```json
"require": {
	"oceancodex/wpsp-core": "^13.0"
}
```

Nếu dùng `repositories` kiểu `path` trỏ tới `../wpsp-core-lite` thì đổi thành `../wpsp-core`. Chưa cần chạy Composer, việc đó ở bước 6.

## Bước 2. Lấy file khung của `wpsp`

Tạo một dự án `wpsp` tạm **bên ngoài** plugin, cùng phiên bản:

```
composer create-project oceancodex/wpsp khung-tam
cd khung-tam
php bin/install
```

Nhập đúng tên, namespace và tiền tố của plugin bạn, trình cài đặt sẽ đổi tên trong các file.

Chép đè những file sau sang plugin:

<!-- copy -->
| Chép | Ghi chú |
|---|---|
| `artisan` | |
| `.env.example` | Chép thêm một bản tên `.env` |
| `bootstrap/app.php` | |
| `bootstrap/middlewares.php` | Thêm lại middleware riêng của bạn |
| `config/app.php` | Thêm lại các mục riêng của bạn |
| `config/database.php` | Kết nối `wp` là bảng của WordPress |
| `config/filesystems.php` | |
| `config/hashing.php` | |
| `config/logging.php` | |
| `config/mail.php` | |
| `config/queue.php` | |
| `config/services.php` | |
| `config/session.php` | |
| `app/Exceptions` | Các exception mà Handler dùng |
| `app/Widen/Exceptions` | Trang lỗi và JSON lỗi cho `abort()`, validate, phân quyền |
<!-- /copy -->

Chép những file plugin **chưa có**, giữ nguyên file đã có:

<!-- copy-missing -->
| Chép | Ghi chú |
|---|---|
| `app/Widen/Support/Facades` | `DB`, `Queue`, `Mail`, `Event`, `Session`... |
<!-- /copy-missing -->

`database/`, `routes/original/`, `app/Jobs`, `app/Mail`, `app/Events` và các file config khác: chép khi cần dùng.

Trong `.env`, để chạy được ngay khi chưa có bảng của Laravel:

```
MP_SESSION_DRIVER="file"
MP_QUEUE_CONNECTION="sync"
```

Chạy migration xong thì có thể đổi sang `database`.

## Bước 3. Xoá file chỉ dành cho Lite

<!-- delete -->
| Xoá | Thay bằng |
|---|---|
| `app/Widen/Cache/Cache.php` | Facade `App\Widen\Support\Facades\Cache` |
| `app/Widen/Cache/RateLimiter.php` | Facade `App\Widen\Support\Facades\RateLimiter` |
| `app/Widen/Config/Config.php` | `Funcs::config()` |
| `app/Widen/View/BladeOne.php` | Blade của Laravel |
| `app/Widen/View/BladeOneEngine.php` | Blade của Laravel |
| `app/Widen/View/Component.php` | Blade của Laravel |
| `app/Widen/View/ComponentAttributeBag.php` | Blade của Laravel |
| `app/Widen/View/HtmlString.php` | Blade của Laravel |
| `app/Widen/View/View.php` | Blade của Laravel |
| `tests/Unit/LiteOnlyTest.php` | |
<!-- /delete -->

Nếu một view có cả `ten.php` và `ten.blade.php`, Lite dùng bản `.php` còn `wpsp-core` dùng bản Blade. Hãy xoá bản bạn không dùng:

- Trong `resources/views/errors`: giữ bản Blade, xoá bản `.php`.
- Các thư mục khác: plugin đang dùng bản `.php` thì xoá bản `.blade.php` cùng tên.

## Bước 4. Đổi tên class

Thay trong mọi file `.php`, trừ thư mục `vendor`, theo **đúng thứ tự** sau.

**4a.** Những class Laravel đã có sẵn:

<!-- names -->
| Lite | Đổi thành |
|---|---|
| `WPSPCORELITE\App\Auth\Access\AuthorizesRequests` | `Illuminate\Foundation\Auth\Access\AuthorizesRequests` |
| `WPSPCORELITE\App\Auth\Access\Gate` | `Illuminate\Contracts\Auth\Access\Gate` |
| `WPSPCORELITE\App\Auth\Access\HandlesAuthorization` | `Illuminate\Auth\Access\HandlesAuthorization` |
| `WPSPCORELITE\App\Auth\Access\Response` | `Illuminate\Auth\Access\Response` |
| `WPSPCORELITE\App\Cache\Cache` | `Illuminate\Cache\CacheManager` |
| `WPSPCORELITE\App\Cache\RateLimiter` | `Illuminate\Cache\RateLimiter` |
| `WPSPCORELITE\App\Cache\RateLimiting\Limit` | `Illuminate\Cache\RateLimiting\Limit` |
| `WPSPCORELITE\App\Console\Command` | `Illuminate\Console\Command` |
| `WPSPCORELITE\App\Http\Request` | `Illuminate\Http\Request` |
| `WPSPCORELITE\App\ServiceProvider` | `Illuminate\Support\ServiceProvider` |
| `WPSPCORELITE\App\Validation\ValidationException` | `Illuminate\Validation\ValidationException` |
| `WPSPCORELITE\App\View\Factory` | `Illuminate\View\Factory` |

<details>
<summary>Các class ít gặp hơn</summary>

| Lite | Đổi thành |
|---|---|
| `WPSPCORELITE\App\Application` | `Illuminate\Foundation\Application` |
| `WPSPCORELITE\App\Auth\Access\AuthorizationException` | `Illuminate\Auth\Access\AuthorizationException` |
| `WPSPCORELITE\App\Auth\AuthManager` | `Illuminate\Auth\AuthManager` |
| `WPSPCORELITE\App\Cache\CacheManager` | `Illuminate\Cache\CacheManager` |
| `WPSPCORELITE\App\Cache\Concerns\Macroable` | `Illuminate\Support\Traits\Macroable` |
| `WPSPCORELITE\App\Cache\Concerns\RetrievesMultipleKeys` | `Illuminate\Cache\RetrievesMultipleKeys` |
| `WPSPCORELITE\App\Cache\Contracts\Factory` | `Illuminate\Contracts\Cache\Factory` |
| `WPSPCORELITE\App\Cache\Contracts\Lock` | `Illuminate\Contracts\Cache\Lock` |
| `WPSPCORELITE\App\Cache\Contracts\LockProvider` | `Illuminate\Contracts\Cache\LockProvider` |
| `WPSPCORELITE\App\Cache\Contracts\Repository` | `Illuminate\Contracts\Cache\Repository` |
| `WPSPCORELITE\App\Cache\Contracts\Store` | `Illuminate\Contracts\Cache\Store` |
| `WPSPCORELITE\App\Cache\Events\CacheEvent` | `Illuminate\Cache\Events\CacheEvent` |
| `WPSPCORELITE\App\Cache\Events\CacheFailedOver` | `Illuminate\Cache\Events\CacheFailedOver` |
| `WPSPCORELITE\App\Cache\Events\CacheFlushFailed` | `Illuminate\Cache\Events\CacheFlushFailed` |
| `WPSPCORELITE\App\Cache\Events\CacheFlushed` | `Illuminate\Cache\Events\CacheFlushed` |
| `WPSPCORELITE\App\Cache\Events\CacheFlushing` | `Illuminate\Cache\Events\CacheFlushing` |
| `WPSPCORELITE\App\Cache\Events\CacheHit` | `Illuminate\Cache\Events\CacheHit` |
| `WPSPCORELITE\App\Cache\Events\CacheMissed` | `Illuminate\Cache\Events\CacheMissed` |
| `WPSPCORELITE\App\Cache\Events\Dispatcher` | `Illuminate\Events\Dispatcher` |
| `WPSPCORELITE\App\Cache\Events\ForgettingKey` | `Illuminate\Cache\Events\ForgettingKey` |
| `WPSPCORELITE\App\Cache\Events\KeyForgetFailed` | `Illuminate\Cache\Events\KeyForgetFailed` |
| `WPSPCORELITE\App\Cache\Events\KeyForgotten` | `Illuminate\Cache\Events\KeyForgotten` |
| `WPSPCORELITE\App\Cache\Events\KeyWriteFailed` | `Illuminate\Cache\Events\KeyWriteFailed` |
| `WPSPCORELITE\App\Cache\Events\KeyWritten` | `Illuminate\Cache\Events\KeyWritten` |
| `WPSPCORELITE\App\Cache\Events\RetrievingKey` | `Illuminate\Cache\Events\RetrievingKey` |
| `WPSPCORELITE\App\Cache\Events\RetrievingManyKeys` | `Illuminate\Cache\Events\RetrievingManyKeys` |
| `WPSPCORELITE\App\Cache\Events\WritingKey` | `Illuminate\Cache\Events\WritingKey` |
| `WPSPCORELITE\App\Cache\Events\WritingManyKeys` | `Illuminate\Cache\Events\WritingManyKeys` |
| `WPSPCORELITE\App\Cache\Exceptions\InvalidArgumentException` | `InvalidArgumentException` |
| `WPSPCORELITE\App\Cache\Exceptions\LockTimeoutException` | `Illuminate\Contracts\Cache\LockTimeoutException` |
| `WPSPCORELITE\App\Cache\Locks\ArrayLock` | `Illuminate\Cache\ArrayLock` |
| `WPSPCORELITE\App\Cache\Locks\CacheLock` | `Illuminate\Cache\CacheLock` |
| `WPSPCORELITE\App\Cache\Locks\FileLock` | `Illuminate\Cache\FileLock` |
| `WPSPCORELITE\App\Cache\Locks\Lock` | `Illuminate\Cache\Lock` |
| `WPSPCORELITE\App\Cache\Locks\NoLock` | `Illuminate\Cache\NoLock` |
| `WPSPCORELITE\App\Cache\RateLimiting\GlobalLimit` | `Illuminate\Cache\RateLimiting\GlobalLimit` |
| `WPSPCORELITE\App\Cache\RateLimiting\Unlimited` | `Illuminate\Cache\RateLimiting\Unlimited` |
| `WPSPCORELITE\App\Cache\Repository` | `Illuminate\Cache\Repository` |
| `WPSPCORELITE\App\Cache\Stores\ArrayStore` | `Illuminate\Cache\ArrayStore` |
| `WPSPCORELITE\App\Cache\Stores\FailoverStore` | `Illuminate\Cache\FailoverStore` |
| `WPSPCORELITE\App\Cache\Stores\FileStore` | `Illuminate\Cache\FileStore` |
| `WPSPCORELITE\App\Cache\Stores\MemoizedStore` | `Illuminate\Cache\MemoizedStore` |
| `WPSPCORELITE\App\Cache\Stores\NullStore` | `Illuminate\Cache\NullStore` |
| `WPSPCORELITE\App\Cache\Stores\TaggableStore` | `Illuminate\Cache\TaggableStore` |
| `WPSPCORELITE\App\Cache\TagSet` | `Illuminate\Cache\TagSet` |
| `WPSPCORELITE\App\Cache\TaggedCache` | `Illuminate\Cache\TaggedCache` |
| `WPSPCORELITE\App\Commands` | `Illuminate\Foundation\Console\Kernel` |
| `WPSPCORELITE\App\Config\LoadConfiguration` | `Illuminate\Foundation\Bootstrap\LoadConfiguration` |
| `WPSPCORELITE\App\Config\Repository` | `Illuminate\Config\Repository` |
| `WPSPCORELITE\App\Container` | `Illuminate\Container\Container` |
| `WPSPCORELITE\App\ContainerException` | `Illuminate\Contracts\Container\BindingResolutionException` |
| `WPSPCORELITE\App\Database\ModelNotFoundException` | `Illuminate\Database\Eloquent\ModelNotFoundException` |
| `WPSPCORELITE\App\DefaultProviders` | `Illuminate\Support\DefaultProviders` |
| `WPSPCORELITE\App\DeferrableProvider` | `Illuminate\Contracts\Support\DeferrableProvider` |
| `WPSPCORELITE\App\Filesystem\FileNotFoundException` | `Illuminate\Contracts\Filesystem\FileNotFoundException` |
| `WPSPCORELITE\App\Filesystem\Filesystem` | `Illuminate\Filesystem\Filesystem` |
| `WPSPCORELITE\App\Filesystem\LockTimeoutException` | `Illuminate\Contracts\Filesystem\LockTimeoutException` |
| `WPSPCORELITE\App\Filesystem\LockableFile` | `Illuminate\Filesystem\LockableFile` |
| `WPSPCORELITE\App\Filesystem\Macroable` | `Illuminate\Support\Traits\Macroable` |
| `WPSPCORELITE\App\Filesystem\SplFileInfo` | `Symfony\Component\Finder\SplFileInfo` |
| `WPSPCORELITE\App\Http\Arr` | `Illuminate\Support\Arr` |
| `WPSPCORELITE\App\Http\Exceptions\ThrottleRequestsException` | `Illuminate\Http\Exceptions\ThrottleRequestsException` |
| `WPSPCORELITE\App\Http\FileBag` | `Symfony\Component\HttpFoundation\FileBag` |
| `WPSPCORELITE\App\Http\FormRequest` | `Illuminate\Foundation\Http\FormRequest` |
| `WPSPCORELITE\App\Http\HeaderBag` | `Symfony\Component\HttpFoundation\HeaderBag` |
| `WPSPCORELITE\App\Http\IpUtils` | `Symfony\Component\HttpFoundation\IpUtils` |
| `WPSPCORELITE\App\Http\ParameterBag` | `Symfony\Component\HttpFoundation\ParameterBag` |
| `WPSPCORELITE\App\Http\SuspiciousOperationException` | `Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException` |
| `WPSPCORELITE\App\Http\UploadedFile` | `Illuminate\Http\UploadedFile` |
| `WPSPCORELITE\App\Http\Uri` | `Illuminate\Support\Uri` |
| `WPSPCORELITE\App\Http\UriQueryString` | `Illuminate\Support\UriQueryString` |
| `WPSPCORELITE\App\Support\Facades\Facade` | `Illuminate\Support\Facades\Facade` |
| `WPSPCORELITE\App\Support\MessageBag` | `Illuminate\Support\MessageBag` |
| `WPSPCORELITE\App\Validation\Factory` | `Illuminate\Validation\Factory` |
| `WPSPCORELITE\App\Validation\ValidatedInput` | `Illuminate\Support\ValidatedInput` |
| `WPSPCORELITE\App\Validation\Validator` | `Illuminate\Validation\Validator` |
| `WPSPCORELITE\App\View\View` | `Illuminate\View\View` |

</details>
<!-- /names -->

**4b.** Tất cả tên còn lại: thay `WPSPCORELITE\` bằng `WPSPCORE\`.

Sau bước này, tìm `WPSPCORELITE` trong plugin (trừ `vendor`) phải không còn kết quả nào.

## Bước 5. Sửa config

**`config/auth.php`**: thêm guard đăng nhập bằng tài khoản WordPress, như ở Lite.

```php
'defaults' => ['guard' => 'wordpress'],
'guards'   => ['wordpress' => ['driver' => 'wordpress']],
```

**`config/cache.php`**: xoá hai dòng `'class'` và `'limiter_class'`. Các store `transient`, `object`, `phpfastcache` vẫn dùng được trên `wpsp-core`.

## Bước 6. Cài đặt và chạy

```
composer update
php artisan key:generate
php artisan route:remap
```

## Những chỗ hoạt động khác Lite

**Giao diện, lỗi và phân quyền**

- Trang lỗi 403, 404, 422... do `app/Widen/Exceptions/Handler.php` và `resources/views/errors` hiển thị.
- `authorizeResource()` truyền model cho Policy. Bản ghi không tồn tại thì bị từ chối (403) trước khi vào action.

**Database**

- Rule `unique` / `exists`: ghi rõ kết nối cho bảng của WordPress, ví dụ `unique:wp.users,user_email`. Thiếu `wp.` thì Laravel tìm trong bảng của plugin. Cách viết có `wp.` chạy được ở cả hai core.
- Laravel dùng kết nối riêng, nên không thấy dữ liệu đang ghi dở trong transaction của `$wpdb`.

**API chỉ có ở Lite**

| Lite | Trên `wpsp-core` |
|---|---|
| `Cache::store('file')->tags()` | Dùng store có hỗ trợ tag: `transient`, `redis`... |
| `config('cache.class')`, `cache.limiter_class`, `auth.gate_class` | `$this->app->extend()` trong provider |
| Rule `string` từ chối chuỗi sai UTF-8 | Laravel chấp nhận. Kiểm tra thêm bằng `mb_check_encoding()` |
| `config('auth.policy_namespaces')` | `Gate::guessPolicyNamesUsing()` |
| `Gate::resolvePoliciesUsing()`, `Gate::explain()`, `Gate::withCapabilityFallback()` | Không có. Bật tắt hỏi capability bằng `config('auth.capability_fallback')` |
| `$file->isImage()`, `exists()`, `delete()`, `rename()`, `copy()`, `hash()` của file upload | `$file->getMimeType()`, `$file->move()`, `hash_file()`, `File::...` |
| `View` factory: `addPath()`, `raw()` | `addLocation()`, `Blade::render()` |
| Provider trong `app/Providers` tự được nạp | Khai báo trong `bootstrap/providers.php` |
