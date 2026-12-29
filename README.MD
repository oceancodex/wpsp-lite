# WPSP Framework - WordPress Starter Plugin - Lite
### A great framework that makes WordPress plugin development easier!

---
> [!NOTE]
> This is the lite version of the WPSP Framework.

Before creating your first **WPSP** project, make sure you have the following applications installed on your local computer:

- PHP: **^8.3**
- PHP CLI: **^8.3**
- Composer
- Nodejs
- A WordPress website running on version **6.4 or higher**

> [!CAUTION]
> Please pay attention to whether the PHP version and PHP CLI running are suitable for the project WPSP will develop or not?!

After installing the above applications, go to the directory: `/wp-content/plugins` of the WordPress website to initialize a new WPSP project via the following Composer command:

```
composer create-project oceancodex/wpsp-lite my-new-plugin
```

The plugin project with the folder name `my-new-plugin` will be initialized and the dependencies will be downloaded.

Then, run the commands below to install the complete project:

```
cd my-new-plugin
```

```
php bin/install
```

The installer will ask you for some project information, fill in that information like the following example:

- **Project name:** Project name `(eg: My New Plugin)`
- **Project short name:** Short project name `(eg: mnp)`
- **Root namespace:** Namespace of the project `(eg: MyNewPlugin)`
- **Prefix for environment key:** Prefix for variables in the .env file `(eg: MNP_)`
- **Text domain:** Text domain used for translation according to WordPress standards `(eg: my-new-plugin)`

> [!IMPORTANT]
> The above information must be declared correctly in writing style, uppercase and lowercase as in the example for the project to work best.\
> Declare the above information to limit plugin conflicts and create an independent operating environment for each project using WPSP running on the same website.

The installer will automatically set up the project, installing dependencies.

If not, you can manually run the following commands to complete project setup:

```
composer update
```

```
npm install
```

```
npm run mix-production
```

That's it, you've completed setting up a new plugin project based on WPSP.

Go to the Plugins menu in `/wp-admin` to activate your: `My New Plugin` plugin.

### Return values from your actions

An action can return its result instead of printing it:

| You return | Rewrite and front pages, Ajax | REST API | Admin pages |
|---|---|---|---|
| A view or a string | Printed as HTML | A view is sent as HTML, a string as JSON | Printed inside `/wp-admin` |
| An array | JSON | JSON | Ignored |
| `new \WP_REST_Response($data, 201)` | Sent as JSON with its own status and headers | Same | Same, instead of the admin page |
| Nothing | What you printed is kept | Same | Same |

### Protect your forms (CSRF)

> [!IMPORTANT]
> Routes in `routes/RewriteFrontPages.php`, `FrontPages.php`, `Ajaxs.php`, `Apis.php` and `AdminPages.php` are **not** checked for CSRF unless you attach the check yourself.

Without this check, another website can make the browser of a logged-in user send a request to your route. Attach `PreventRequestForgery` to every route that changes data:

```php
use MyNewPlugin\App\Http\Middleware\PreventRequestForgery;

Route::get('contact\/?$', [contact::class, 'index']);
Route::post('contact\/?$', [contact::class, 'store'])->middleware(PreventRequestForgery::class);
```

The middleware checks every request it receives, GET included. Attach it to the route that receives the data, not to the page that shows the form.

Then send the WordPress nonce `wp_rest` with the request. A request without a valid nonce receives a `403` error:

- **Form:** put `<?php wp_nonce_field('wp_rest'); ?>` inside the `<form>`.
- **JavaScript:** send `wp_create_nonce('wp_rest')` in the `X-WP-Nonce` header or in the `_wpnonce` field.

| Middleware or method | What it checks | Use it for |
|---|---|---|
| `PreventRequestForgery` | The nonce, and that the request comes from your own site | Forms on rewrite and front pages, Ajax, REST API |
| `PreventRequestForgeryWithoutOrigin` | The nonce only | Same, when the request is sent from another domain of yours |
| `$this->verifyAdminAction('save_settings')` | The nonce of `wp_nonce_field('save_settings')` and the capability of the user | The first line of an admin page action |

### Protect private files

The plugin folder contains files that must not be downloadable, such as `.env` and `storage/logs`.

- **Apache / LiteSpeed:** the included `.htaccess` already blocks everything except `public` and the built blocks.
- **Nginx:** `.htaccess` is ignored. Add this to your `server` block, **before** the `location ~ \.php$` block, and replace `my-new-plugin` with your plugin folder name:

```nginx
location ~ ^/wp-content/plugins/my-new-plugin/(?!public/|resources/views/blocks/build/) {
	deny all;
}

location ~ ^/wp-content/uploads/my-new-plugin/(?!app/public/) {
	deny all;
}
```

The second rule protects the storage folder, see below. Its name is the short name of your project (`mnp` in the example above): replace `my-new-plugin` in this rule with it.

### Data on your users' sites

- **Files** are stored in `wp-content/uploads/<short name>` (uploads, logs, cache, sessions), because WordPress deletes the whole plugin folder on every update. To use another folder, change `storagePath()` in `WPSP.php`. On Apache and LiteSpeed the folder is protected by its own `.htaccess`; only `app/public` can be opened in a browser.
- **Configuration:** `.env` belongs to the plugin folder, so an update replaces it with yours. Save the settings of a site in the database, not in `.env`.
- **Updates:** upload `public/plugin.json` (with your own version and download URL) to your server and set `package_url` in `config/updater.php` to its address. WordPress then offers new versions on the Plugins page. If it is empty, the plugin does not check for updates.
- **Uninstall:** files and data are deleted only if the user chose to delete the data when deactivating the plugin. On multisite, a choice made in the network admin applies to every site, and a site that activates the plugin again keeps its data unless it chooses otherwise. Data shared by the whole network, such as uploaded files, is deleted only if the main site chose to delete it and no other site chose to keep it.

### Package your plugin with PHP-Scoper

Two plugins that ship different versions of the same package cannot run on the same site: PHP loads each class only once, so one of them breaks. [PHP-Scoper](https://github.com/humbug/php-scoper) solves this by giving every class in `vendor` a prefix of its own. The included `scoper.inc.php` is ready to use: the prefix list is built from your `vendor` folder, so you do not need to edit it when you add packages. WordPress, WooCommerce and other plugins keep their names.

Install PHP-Scoper once, outside of your plugin:

```
composer global require humbug/php-scoper
```

Then, for every release, run these commands in the plugin folder:

```
composer install --no-dev --optimize-autoloader
```

```
php -d memory_limit=-1 "$(composer global config bin-dir --absolute --quiet)/php-scoper" add-prefix --force
```

```
composer dump-autoload --working-dir=../my-new-plugin-bundled --classmap-authoritative --no-dev --no-scripts
```

The result is in `wp-content/plugins/my-new-plugin-bundled`. Test it (activate it instead of the original plugin, never both), then rename the folder to `my-new-plugin` and zip it. Run `composer install` again to get your development packages back.

- Development files, caches, logs and uploaded files are left out. Check that `config` contains nothing that your users must not see.
- The packaged plugin needs at least the PHP version that Composer chose the packages for. To support PHP 8.3 while you develop on a newer version, run `composer config platform.php 8.3.0` and then `composer update` before you package.
- Always run all three commands. Do not run `composer install` or `composer update` in the packaged folder.
- Queued jobs and cached objects contain class names. Before you switch a website between the original and the packaged plugin, let the queue finish and clear the cache of the plugin.
- In Blade views, write the full name of Laravel classes (`\Illuminate\Support\Str`) or import them with `@use`. Short aliases such as `Str::` are shared by the whole site.
- In strings that are built from pieces, PHP-Scoper cannot always see a class name. If a class is not found in the packaged plugin, use `Example::class` instead of a string.

## Need more features?

When your plugin needs queues, events, Eloquent, mail... you can move it from `wpsp-core-lite` to `wpsp-core`, which includes the whole Laravel framework. See [UPGRADE.md](UPGRADE.md).
___
Docs: https://docs.oceancodex.com/tai-lieu/wpsp-lite-wordpress-starter-plugin

OCEANCODEX.COM