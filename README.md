# RPG Framework

A lightweight and high-performance PHP framework designed for simplicity and flexibility.

**English** | [Türkçe](#türkçe)

## What's New

- PHP 8.1+ with native parameter and return types across all classes; PHPStan `level: max` clean (`phpstan.neon`)
- Multi-driver PDO (MySQL / PostgreSQL / SQLite): dialect-aware DSN, identifier quoting, portable `LIMIT/OFFSET`, `upsert()`, `RETURNING id` and `transaction()`
- Model results: `all()->select()->rows` array, `null` for a missing single row; `get`, `first`, `find`, `where_in`, `or_where`, `offset`
- Composer project support (`composer.json`, `composer.lock`); `composer serve`, `composer lint`, `composer test` (SQLite in-memory suite)
- Explicit routes in `app/root/routes.php` and `request` / `response` / `app` helpers for CodeIgniter / Laravel conventions
- Bilingual JSON language files (`app/lang/`), one-line `settings::$lang_code` switch and `lang` buttons (`?lang=en`)
- Styled default 404/500 templates; JSON errors for API requests; HTTP 404 for unknown routes
- Prepared statements, identifier validation, safe request accessors (`get/post/file/cookie`) and HTML-escaped `{{key}}` / raw `{{{key}}}` view output
- `$debug` / `$logs` switches and line-delimited JSON access/error logs

## Requirements

- PHP 8.1+
- Composer 2+
- PDO extension (`pdo_mysql`, `pdo_pgsql` or `pdo_sqlite`)

## Quick Start (Composer)

```bash
composer install
composer dump-autoload
composer serve
```

Open:

- `http://127.0.0.1:8000`

## Project Structure

- `public/` → web root and entrypoint (`public/index.php`)
- `app/controllers/` → route controllers
- `app/models/` → application models
- `app/views/` → view files (`.html` with `{{key}}` / `{{{key}}}`, or `.php`)
- `app/lang/` → JSON language files (`tr.json`, `en.json`)
- `app/root/controller.php` → base controller (`$this->data`, shared helpers, `lang()`)
- `app/root/config.php` → application and database configuration
- `app/root/routes.php` → explicit route definitions
- `system/` → framework core (routing, logging, security, compatibility layer, database driver, modules)
- `system/templates/` → default index, 404 and 500 pages
- `database/mysql/`, `database/pgsql/`, `system/database/tables/` → example schemas
- `tests/run.php` → SQLite in-memory test suite

## Configuration

Application and database configuration:

- `app/root/config.php` — `driver` (`mysql`/`pgsql`/`sqlite`), `db_host`, `db_port`, `db_user`, `db_pass`, `db_name`, `db_charset`, `dsn`, `options`; override via `RPG_DB_*` environment variables
- `system/settings.php` — `$debug` (1 = development, 0 = production), `$logs`, `$lang_code` (`tr`/`en`), `$index`, `$not_found`

## Routing

Routes are mapped by controller filename/classname in `app/controllers`.

For example, URL:

- `/contact`

maps to:

- `app/controllers/contact.php`

Example:

```php
<?php

class contact extends controller
{
    public function main() : void
    {
        $this->data->title = "Hello World!";
        $this->view("contact", $this->data);
    }
}
```

`app/views/contact.html`:

```html
<h1>{{title}}</h1>
```

Path parameters are read with `rpg::segment(2)` and query strings with `rpg::get("key")`. Unknown routes return HTTP 404.

Explicit Laravel-style routes can be defined in `app/root/routes.php`:

```php
routes::get("/hello/{name}", "hello@main");
routes::post("/save", function () { response::json(["ok" => true]); });
```

Set `settings::$lang_code = "en"` in one line to change the site language, or use `?lang=en` / the `lang` buttons for a quick preview. For views: `{{key}}` is HTML-escaped, `{{{key}}}` or `{{ key|raw }}` prints raw HTML.

## Model

```php
$user = $this->model("user");

$row  = $user->where("email", "=", "ada@example.com")->select("users"); // stdClass or null
$rows = $user->where("status", "=", "active")->order_by("id DESC")->limit(0, 10)->all()->select("users"); // stdClass { ->rows: array }
```

All queries use prepared statements; table and column names are validated by `driver::quote_identifier()`. `$this->data` remains a single `stdClass` passed to views.

## Development Server

Run local development server:

```bash
composer serve
```

Equivalent command:

```bash
php -S 127.0.0.1:8000 -t public
```

## Web Server Setup

### Apache

An `.htaccess` file is included in `public/`.

### Nginx

```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html/rpg/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_hide_header X-Powered-By;
        include fastcgi_params;
        fastcgi_pass unix:/run/php-fpm/www.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## Defaults

Default system settings are in `system/settings.php`.

- `$index`: default controller for `/`
- `$not_found`: fallback controller for unknown routes
- `$debug`: error detail level (set to `0` in production)
- `$logs`: enable/disable JSON log files

## Logs

Framework logs are stored under:

- `system/logs/access/`
- `system/logs/error/`

One JSON object per line:

```json
{"status":200,"time":"01:20:30","date":"2026-12-24","ip":"127.0.0.1","host":"http://rpg.framework","request":"GET / 1.1","useragent":"..."}
```

```php
log::access_logs(10);       // prints the last 10 records as JSON
log::access_logs(10, 1);    // returns stdClass (_0, _1, ...)
log::error_logs(10);
```

Composer install/update scripts ensure these directories exist. Access logs are written on shutdown so the final HTTP status is recorded.

## Checks

```bash
composer lint
composer test
phpstan analyse -c phpstan.neon
```

## License

MIT

---

## Türkçe

# RPG Framework

Basitlik ve esneklik için tasarlanmış, hafif ve yüksek performanslı bir PHP framework.

[English](#rpg-framework) | **Türkçe**

## Yenilikler

- Tüm sınıflarda PHP 8.1+ yerel parametre/dönüş tipleri; PHPStan `level: max` temiz (`phpstan.neon`)
- Çoklu PDO sürücüsü (MySQL / PostgreSQL / SQLite): diyalekt bazlı DSN, tanımlayıcı tırnaklama, taşınabilir `LIMIT/OFFSET`, `upsert()`, `RETURNING id` ve `transaction()`
- Model sonuçları: `all()->select()->rows` dizisi, tek satır yoksa `null`; `get`, `first`, `find`, `where_in`, `or_where`, `offset`
- Composer proje desteği; `composer serve`, `composer lint`, `composer test` (SQLite in-memory test paketi)
- `app/root/routes.php` içinde açık rota tanımları ve CI / Laravel için `request` / `response` / `app` yardımcıları
- `app/lang/` JSON dil dosyaları, tek satırda `settings::$lang_code` değişimi ve `lang` butonları (`?lang=en`)
- Stilli varsayılan 404/500 şablonları; API isteklerinde JSON hata; bilinmeyen rotalarda HTTP 404
- Prepared statement, tanımlayıcı doğrulama, güvenli istek yardımcıları ve HTML-kaçışlı `{{key}}` / ham `{{{key}}}` view çıktısı
- `$debug` / `$logs` anahtarları ve satır bazlı JSON erişim/hata logları

## Gereksinimler

- PHP 8.1+
- Composer 2+
- PDO eklentisi (`pdo_mysql`, `pdo_pgsql` veya `pdo_sqlite`)

## Hızlı Başlangıç (Composer)

```bash
composer install
composer dump-autoload
composer serve
```

Açın:

- `http://127.0.0.1:8000`

## Dizin Yapısı

- `public/` → web kökü ve giriş noktası (`public/index.php`)
- `app/controllers/` → rota controller'ları
- `app/models/` → uygulama modelleri
- `app/views/` → görünüm dosyaları (`{{key}}` / `{{{key}}}` içeren `.html` veya `.php`)
- `app/lang/` → JSON dil dosyaları (`tr.json`, `en.json`)
- `app/root/controller.php` → temel controller (`$this->data`, ortak fonksiyonlar, `lang()`)
- `app/root/config.php` → uygulama ve veritabanı ayarları
- `app/root/routes.php` → açık rota tanımları
- `system/` → framework çekirdeği (rota, log, güvenlik, uyum katmanı, veritabanı sürücüsü, modüller)
- `system/templates/` → varsayılan index, 404 ve 500 sayfaları
- `database/mysql/`, `database/pgsql/`, `system/database/tables/` → örnek tablo şemaları
- `tests/run.php` → SQLite in-memory test paketi

## Yapılandırma

- `app/root/config.php` — `driver` (`mysql`/`pgsql`/`sqlite`), `db_host`, `db_port`, `db_user`, `db_pass`, `db_name`, `db_charset`, `dsn`, `options`; `RPG_DB_*` ortam değişkenleriyle geçersiz kılınabilir
- `system/settings.php` — `$debug` (1 = geliştirme, 0 = üretim), `$logs`, `$lang_code` (`tr`/`en`), `$index`, `$not_found`

## Rota

Rotalar `app/controllers/` altındaki dosya/sınıf adından eşleştirilir. `/contact` → `app/controllers/contact.php`.

```php
<?php

class contact extends controller
{
    public function main() : void
    {
        $this->data->title = "Merhaba Dünya!";
        $this->view("contact", $this->data);
    }
}
```

`app/views/contact.html`:

```html
<h1>{{title}}</h1>
```

Yol parametreleri `rpg::segment(2)`, sorgu parametreleri `rpg::get("key")` ile okunur. Bilinmeyen rotalar HTTP 404 döner.

`app/root/routes.php` içinde Laravel tarzı açık rotalar tanımlanabilir:

```php
routes::get("/hello/{name}", "hello@main");
routes::post("/save", function () { response::json(["ok" => true]); });
```

Site dilini kalıcı olarak tek satırda değiştirmek için `settings::$lang_code = "en"`; hızlı önizleme için `?lang=en` veya `lang` butonları kullanılır. Görünümlerde `{{key}}` HTML-kaçışlı, `{{{key}}}` / `{{ key|raw }}` ham çıktı basar.

## Model

```php
$user = $this->model("user");

$row  = $user->where("email", "=", "ada@example.com")->select("users"); // stdClass veya null
$rows = $user->where("status", "=", "active")->order_by("id DESC")->limit(0, 10)->all()->select("users"); // stdClass { ->rows: array }
```

Tüm sorgular prepared statement ile çalışır; tablo/sütun adları `driver::quote_identifier()` ile doğrulanır. `$this->data` görünümlere aktarılan tek `stdClass` olarak kalır.

## Geliştirme Sunucusu

```bash
composer serve
```

Eşdeğer komut:

```bash
php -S 127.0.0.1:8000 -t public
```

## Web Sunucusu Kurulumu

### Apache

`public/` içinde `.htaccess` dosyası bulunur.

### Nginx

```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html/rpg/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_hide_header X-Powered-By;
        include fastcgi_params;
        fastcgi_pass unix:/run/php-fpm/www.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## Varsayılanlar

`system/settings.php`:

- `$index`: `/` için varsayılan controller
- `$not_found`: bilinmeyen rotalar için yedek controller
- `$debug`: hata detay düzeyi (üretimde `0`)
- `$logs`: JSON log dosyalarını aç/kapat

## Loglar

- `system/logs/access/`
- `system/logs/error/`

Her satır tek bir JSON nesnesidir:

```json
{"status":200,"time":"01:20:30","date":"2026-12-24","ip":"127.0.0.1","host":"http://rpg.framework","request":"GET / 1.1","useragent":"..."}
```

```php
log::access_logs(10);       // son 10 kaydı JSON olarak basar
log::access_logs(10, 1);    // stdClass (_0, _1, ...) döner
log::error_logs(10);
```

Composer install/update script'leri bu dizinleri oluşturur. Erişim logu shutdown'da yazıldığı için gerçek HTTP status kaydedilir.

## Kontroller

```bash
composer lint
composer test
phpstan analyse -c phpstan.neon
```

## Lisans

MIT
