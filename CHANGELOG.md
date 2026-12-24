# Changelog / Değişiklik Günlüğü

**Türkçe** | [English](#english)

Biçim / Format: [Keep a Changelog](https://keepachangelog.com/) · Sürümleme / SemVer: [Semantic Versioning](https://semver.org/)

---

## Türkçe

### [Yol Haritası] — Planlanan

- PostgreSQL ve MySQL canlı veritabanı entegrasyon testleri (`pdo_pgsql`, `pdo_mysql`).
- Site geliştirmesi: bu framework ile üretim sitesi ve yönetim paneli.
- Ek modüller (dosya yükleme, e-posta, doğrulama / validation, CSRF).

### [1.2.0] - 2026-12-24 — Çoklu Veritabanı, Dil ve Uyum Katmanı

#### Eklendi
- `app/root/config.php`: `$driver`, `$db_host`, `$db_port`, `$db_user`, `$db_pass`, `$db_name`, `$db_charset`, `$dsn`, `$options` ve `RPG_DB_*` ortam değişkeni desteği (`config::load()`).
- `system/database/driver.php`: MySQL / PostgreSQL / SQLite DSN üretimi, diyalekt bazlı `quote_identifier()`, taşınabilir `limit_sql()`, `upsert()` (MySQL `ON DUPLICATE KEY UPDATE`, PG/SQLite `ON CONFLICT`), `insert_get_id()` (PG/SQLite `RETURNING id`), `transaction()`, `set_instance()` / `instance()`.
- `system/database/model.php`: `get()`, `first()`, `find()`, `where_in()`, `where_null()`, `or_where()`, `offset()`, `transaction()`; `all()->select()` sonucu `stdClass { ->rows: array }`.
- `system/rpg.php`: `template()` (sistem şablonları için), `language()`, `lang_url()`, `is_api()`; HTML görünümlerde `{{{anahtar}}}` ve `{{ anahtar|raw }}` ham çıktı sözdizimi (varsayılan `{{anahtar}}` escape kalır).
- `app/root/routes.php`: açık rota tanımları (`routes::get/post/any`, `{parametre}`, `controller@method` veya closure), otomatik controller eşlemesinden önce çalışır.
- `system/compat.php`: `request`, `response`, `app` yardımcı sınıfları (CI / Laravel alışkanlıkları).
- `app/lang/tr.json`, `app/lang/en.json`: JSON dil dosyaları; `settings::$lang_code` ile tek satırda kalıcı dil değişimi, `?lang=en` / `lang` butonuyla hızlı önizleme.
- `system/templates/500.html`: stilli 500 hata şablonu; API istekleri (`Accept: application/json`, `/api/...`, `?format=json`) JSON hata döner.
- `database/mysql/*.sql` ve `database/pgsql/*.sql`: InnoDB + utf8mb4 MySQL ve PostgreSQL şemaları; `system/database/tables/*.sql` InnoDB + utf8mb4 güncellendi.
- `tests/run.php` ve `composer test`: SQLite in-memory test paketi (59 doğrulama).

#### Değişti
- `system/modules/session.php`: MySQL'e özel `REPLACE INTO` yerine diyalekt bağımsız `driver::upsert()`.
- `app/views/index.html`, `system/templates/*.html`, `public/assets/css/style.css`: kompakt dil butonları, kapsamlandırılmış kart stili ve sonlanan yazma animasyonu (sonsuz imleç yanıp sönmesi kaldırıldı).
- `model::select()` tek satır bulunamadığında artık boş `stdClass` değil **`null`** döner; çoklu satırda `->rows` dizisi kullanılır.

### [1.1.0] - 2026-12-24 — Geliştirme Öncesi Sağlamlaştırma

#### Eklendi
- `system/settings.php`: `$debug` anahtarı (geliştirmede `E_ALL`, canlıda kapalı), `$path` ve `$query` ayrımı.
- `system/database/driver.php`: `driver::instance()` tekil PDO bağlantısı, `driver::quote_identifier()` ile SQL tanımlayıcı doğrulama ve tırnaklama, `auto_bind()` parametre adı normalizasyonu.
- `system/database/model.php`: zincirlenebilir `where()` (AND), operatör whitelist'i, `IS NULL`, çoklu alan `update()`/`delete()`/`fetchColumn()`, güvenli `limit()`/`order_by()`, `try/finally` ile durum sıfırlama.
- `system/route.php`: `set_from_query()`, erişim logunun shutdown'da gerçek HTTP status ile yazılması.
- `system/rpg.php`: `safe_path()` / `safe_class_path()` ile dosya ve sınıf adı doğrulama, `view()` içinde izole PHP kapsamı ve HTML kaçışı.
- `system/security.php`: `escape_html()`, girdi tipi güvenliği (`xss_detection`, `shell_detection`, `verify_password`, `fix_username`).
- `composer.json`: `composer lint` komutu; `phpstan.neon` (`level: max`) statik analiz yapılandırması.
- Minimum PHP sürümü **8.1**'e yükseltildi; tüm sınıf metotlarına yerel parametre/dönüş tipleri (`: void`, `: never`, `: mixed`, `: int`, `: string`, `: bool`, `: self`, union tipleri) ve tam PHPDoc ekildi.
- İki dilli (TR/EN) `README.md`, `CHANGELOG.md` ve `docs/` dökümantasyonu.

#### Düzeltildi
- `system/settings.php`: tüm hataları gizleyen `error_reporting(E_ERROR)` kaldırıldı; `$_SERVER` anahtarları güvenli erişimle okunuyor; `$root` artık `dirname(__DIR__)` (DOCUMENT_ROOT içindeki `/public` silme hatası giderildi); URI tamamen `urldecode` edilmiyordu.
- `system/boot.php`, `route.php`, `rpg.php`: tekrar yüklemede "Cannot redeclare class" fatal'ına yol açan `require` çağrıları `require_once` yapıldı.
- `system/route.php`: `$_GET` artık `security::xss_protection()` ile karakter silinmeden `parse_str` ile kuruluyor; bilinmeyen rotalar HTTP **404** dönüyor; `?` olan/olmayan dallar birleştirildi; `main()` eksik controller'da güvenli 404.
- `system/rpg.php`: `segment()` artık yalnızca yolu kullanıyor (query string karışmıyor); `get/post/file/cookie()` strict `!== null`; `redirect()` CR/LF temizliği ve `exit`; `html` view'da dizi/nesne uyarısı ve XSS giderildi.
- `system/database/model.php`: `fetch(false)` kaynaklı PHP 8 `foreach()` uyarısı giderildi; tablo/sütun/limit/order alanlarındaki SQL enjeksiyonu kapatıldı.
- `system/modules/session.php`: `session_start()` / `session_write_close()` / `session_destroy()` için `session_status()` kontrolleri; `clean()` zaman sınırı PHP tarafında hesaplanarak DB saat dilimi uyumsuzluğu giderildi; `get()` sütun adı doğrulanıyor; `control()` tek upsert + temizliğe indirgendi.
- `system/log.php`: `obj(null)` ve bozuk satırlarda `foreach` uyarısı; son satır `\n` ile bitmese de en yeni kayıt okunuyor; geçersiz JSON satırları filtreleniyor; `$debug = 0` iken stack trace istemciye sızmıyor.
- `system/init.php`: log dizinleri yoksa otomatik oluşturuluyor; hata yanıtında `headers_sent()` kontrolü.
- `public/index.php`: `ob_start()` en başta; buffer temizliği güvenli.
- `app/controllers/index.php`: `$_SERVER["SERVER_SOFTWARE"] ?? ""` ile tanımsız anahtar uyarısı giderildi.
- `app/models/user.php`: kayıt yokken "Undefined property" uyarıları (`isset`/`??`), `stripos(...) == true` → `strpos(...) !== false`, `rand()` → `random_int()`, e-posta doğrulaması, `register_date` DATE kolonuna tarih yazımı.
- `system/templates/*.html`, `public/assets/css/style.css`: `100wh` → `100vw`.
- `public/.htaccess`: `Options -Indexes`, `DirectoryIndex index.php`.

#### Davranış Değişiklikleri (Geriye Dönük Uyum Notları)
- `{{anahtar}}` değerleri artık HTML-escape edilir. Ham HTML için raw sözdizimi yol haritasındadır.
- `rpg::redirect()` yönlendirme sonrası `exit` eder.
- `route::set()` karakter silmek yerine `parse_str` kullanır; `security::xss_protection()` `@deprecated` olarak bırakıldı.
- `model::select()` tek satır bulunamadığında `null` döner; alan erişiminde `isset`/`??` kullanılmalıdır. `all()->select()` her zaman `stdClass` (`->rows` dizisiyle) döner.

### [1.0.0] - İlk Sürüm / Initial Release

- Composer proje desteği (`composer.json`, `composer.lock`) ve `system/boot.php` içinde autoload entegrasyonu.
- `composer serve` ile yerel geliştirme sunucusu.
- Çekirdek model metodlarında prepared statement geçişi.
- Rota/sorgu ayrıştırma ve eksik anahtarlara karşı güvenli `get/post/file/cookie`.
- JSON tabanlı erişim/hata logları ve oturum temizliği optimizasyonu.
- `public/` izolasyonu, dosya bazlı rota, `controller` / `model` / `rpg` temel sınıfları.

---

## English

### [Roadmap] — Planned

- Live PostgreSQL and MySQL integration tests (`pdo_pgsql`, `pdo_mysql`).
- Building a production site and admin panel on this framework.
- Extra modules (file upload, mail, validation, CSRF).

### [1.2.0] - 2026-12-24 — Multi-database, i18n and Compatibility Layer

#### Added
- `app/root/config.php`: `$driver`, `$db_host`, `$db_port`, `$db_user`, `$db_pass`, `$db_name`, `$db_charset`, `$dsn`, `$options` plus `RPG_DB_*` environment overrides (`config::load()`).
- `system/database/driver.php`: MySQL / PostgreSQL / SQLite DSN generation, dialect-aware `quote_identifier()`, portable `limit_sql()`, `upsert()` (MySQL `ON DUPLICATE KEY UPDATE`, PG/SQLite `ON CONFLICT`), `insert_get_id()` (PG/SQLite `RETURNING id`), `transaction()`, `set_instance()` / `instance()`.
- `system/database/model.php`: `get()`, `first()`, `find()`, `where_in()`, `where_null()`, `or_where()`, `offset()`, `transaction()`; `all()->select()` returns `stdClass { ->rows: array }`.
- `system/rpg.php`: `template()` (system templates), `language()`, `lang_url()`, `is_api()`; raw output syntax `{{{key}}}` / `{{ key|raw }}` for HTML views (default `{{key}}` stays escaped).
- `app/root/routes.php`: explicit route definitions (`routes::get/post/any`, `{parameter}`, `controller@method` or closure), evaluated before automatic controller mapping.
- `system/compat.php`: `request`, `response`, `app` helper classes for CodeIgniter / Laravel conventions.
- `app/lang/tr.json`, `app/lang/en.json`: JSON language files; one-line permanent switch via `settings::$lang_code`, fast preview via `?lang=en` / `lang` button.
- `system/templates/500.html`: styled 500 error template; API requests (`Accept: application/json`, `/api/...`, `?format=json`) receive JSON errors.
- `database/mysql/*.sql` and `database/pgsql/*.sql`: InnoDB + utf8mb4 MySQL and PostgreSQL schemas; `system/database/tables/*.sql` updated to InnoDB + utf8mb4.
- `tests/run.php` and `composer test`: SQLite in-memory test suite (59 assertions).

#### Changed
- `system/modules/session.php`: MySQL-only `REPLACE INTO` replaced with dialect-independent `driver::upsert()`.
- `app/views/index.html`, `system/templates/*.html`, `public/assets/css/style.css`: compact language buttons, scoped card styles and finite typing animation (removed infinite caret blink).
- `model::select()` now returns **`null`** instead of an empty `stdClass` when no single row is found; multi-row results use `->rows`.

### [1.1.0] - 2026-12-24 — Pre-development Hardening

#### Added
- `system/settings.php`: `$debug` switch (`E_ALL` in development, off in production), `$path` / `$query` split.
- `system/database/driver.php`: `driver::instance()` singleton PDO connection, `driver::quote_identifier()` SQL identifier validation/quoting, `auto_bind()` parameter name normalization.
- `system/database/model.php`: chainable `where()` (AND), operator whitelist, `IS NULL`, multi-field `update()`/`delete()`/`fetchColumn()`, safe `limit()`/`order_by()`, `try/finally` state reset.
- `system/route.php`: `set_from_query()`, access logging at shutdown with the real HTTP status.
- `system/rpg.php`: `safe_path()` / `safe_class_path()` validation for file and class names, isolated PHP view scope and HTML escaping.
- `system/security.php`: `escape_html()`, type-safe inputs (`xss_detection`, `shell_detection`, `verify_password`, `fix_username`).
- `composer.json`: `composer lint` command; `phpstan.neon` (`level: max`) static analysis configuration.
- Minimum PHP raised to **8.1**; native parameter/return types (`: void`, `: never`, `: mixed`, `: int`, `: string`, `: bool`, `: self`, union types) and full PHPDoc on all class methods.
- Bilingual (TR/EN) `README.md`, `CHANGELOG.md` and `docs/` documentation.

#### Fixed
- `system/settings.php`: removed `error_reporting(E_ERROR)` that hid every warning; safe `$_SERVER` access; `$root` now uses `dirname(__DIR__)` (fixes `/public` stripping bug); stopped full `urldecode` of the URI.
- `system/boot.php`, `route.php`, `rpg.php`: replaced `require` with `require_once` to prevent "Cannot redeclare class" fatals on repeated loads.
- `system/route.php`: `$_GET` is built via `parse_str` without `security::xss_protection()` character stripping; unknown routes return HTTP **404**; merged duplicated `?` / non-`?` branches; safe 404 when `main()` is missing.
- `system/rpg.php`: `segment()` uses the path only (no query string); strict `!== null` in `get/post/file/cookie()`; `redirect()` CR/LF stripping and `exit`; fixed array/object warning and XSS in HTML views.
- `system/database/model.php`: fixed PHP 8 `foreach()` warning from `fetch(false)`; closed SQL injection via table/column/limit/order fields.
- `system/modules/session.php`: `session_status()` guards around `session_start()` / `session_write_close()` / `session_destroy()`; `clean()` cutoff computed in PHP to avoid DB timezone mismatch; `get()` validates column names; `control()` reduced to a single upsert + cleanup.
- `system/log.php`: fixed `foreach` warnings on `obj(null)` and malformed lines; newest record is read even without a trailing `\n`; invalid JSON lines filtered; stack trace hidden from clients when `$debug = 0`.
- `system/init.php`: creates log directories if missing; `headers_sent()` guard on error response.
- `public/index.php`: `ob_start()` first; safe buffer cleanup.
- `app/controllers/index.php`: `$_SERVER["SERVER_SOFTWARE"] ?? ""` prevents undefined key warning.
- `app/models/user.php`: fixed "Undefined property" warnings (`isset`/`??`), `stripos(...) == true` → `strpos(...) !== false`, `rand()` → `random_int()`, email validation, correct DATE value for `register_date`.
- `system/templates/*.html`, `public/assets/css/style.css`: `100wh` → `100vw`.
- `public/.htaccess`: `Options -Indexes`, `DirectoryIndex index.php`.

#### Behavioral Changes (Backward-compatibility Notes)
- `{{key}}` values are now HTML-escaped. Raw syntax is on the roadmap.
- `rpg::redirect()` calls `exit` after sending the header.
- `route::set()` uses `parse_str` instead of stripping characters; `security::xss_protection()` remains as `@deprecated`.
- `model::select()` returns `null` when no single row is found; use `isset`/`??` when reading fields. `all()->select()` always returns a `stdClass` with a `->rows` array.

### [1.0.0] - Initial Release

- Composer project support (`composer.json`, `composer.lock`) and autoload integration in `system/boot.php`.
- Local development server via `composer serve`.
- Prepared statements in core model methods.
- Routing/query parsing reliability fixes and safer `get/post/file/cookie` accessors.
- JSON-based access and error logs, session cleanup optimization.
- `public/` isolation, file-based routing, `controller` / `model` / `rpg` core classes.
