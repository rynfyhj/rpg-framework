<?php

/**
 * SQLite in-memory test suite; harici veritabanı gerektirmez.
 * SQLite in-memory test suite; requires no external database.
 */

ob_start();

$_SERVER["REQUEST_URI"] = "/";
$_SERVER["HTTP_HOST"]   = "localhost";

require_once __DIR__."/../system/boot.php";

$passed = 0;
$failed = 0;

function ok(bool $condition, string $label) : void
{
    global $passed, $failed;

    if ($condition)
    {
        $passed++;
        return;
    }

    $failed++;
    fwrite(STDERR, "FAIL: ".$label."\n");
}

function same(mixed $expected, mixed $actual, string $label) : void
{
    ok($expected === $actual, $label." (expected ".var_export($expected, true).", got ".var_export($actual, true).")");
}

$sqlite = new PDO("sqlite::memory:");
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sqlite->exec("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, email TEXT NOT NULL UNIQUE, status TEXT, age INTEGER, register_date TEXT)");
$sqlite->exec("CREATE TABLE sessions (session TEXT PRIMARY KEY, user TEXT NOT NULL, ip TEXT, timestamp TEXT, browser TEXT)");

$db = new driver($sqlite, "sqlite");
driver::set_instance($db);

same("sqlite", $db->dialect(), "sqlite dialect");
same('"users"."email"', $db->quote_identifier("users.email"), "sqlite identifier quoting");

$mysql = new driver($sqlite, "mysql");
same("`users`.`email`", $mysql->quote_identifier("users.email"), "mysql identifier quoting");
same(" LIMIT 10", $mysql->limit_sql("0,10"), "mysql limit parsing");
same(" LIMIT 10 OFFSET 5", $mysql->limit_sql("10", 5), "mysql offset");

$pgsql = new driver($sqlite, "pgsql");
same('"users"."email"', $pgsql->quote_identifier("users.email"), "pgsql identifier quoting");
same(" LIMIT 10", $pgsql->limit_sql("0,10"), "pgsql portable limit");
same(" LIMIT -1 OFFSET 5", $pgsql->limit_sql(null, 5), "pgsql offset without limit");

try
{
    $db->quote_identifier("users; DROP TABLE users");
    ok(false, "invalid identifier rejected");
}
catch (InvalidArgumentException $e)
{
    ok(true, "invalid identifier rejected");
}

$user = new class extends model {};

same(1, $user->insert_get_id("users", ["username" => "ada", "email" => "ada@example.com", "status" => "active", "age" => 30]), "insert_get_id sqlite RETURNING");
$user->insert("users", ["username" => "bob", "email" => "bob@example.com", "status" => "active", "age" => 22]);
$user->insert("users", ["username" => "cid", "email" => "cid@example.com", "status" => "passive", "age" => 17]);

$row = $user->where("email", "=", "ada@example.com")->select("users");
ok($row instanceof stdClass && $row->username === "ada", "single row select");
same(null, $user->where("email", "=", "missing@example.com")->select("users"), "missing single row returns null");

$result = $user->all()->select("users");
ok($result instanceof stdClass && is_array($result->rows) && count($result->rows) === 3, "all()->select()->rows is array");
same(["ada", "bob", "cid"], array_map(static fn($r) : string => $r->username, $result->rows), "rows order");

$limited = $user->order_by("id DESC")->limit("1,2")->all()->select("users", ["username"]);
same(["bob", "ada"], array_map(static fn($r) : string => $r->username, $limited->rows), "limit offset with order_by");

$chained = $user->where("status", "=", "active")->where("age", ">=", 18)->all()->select("users");
same(["ada", "bob"], array_map(static fn($r) : string => $r->username, $chained->rows), "chained AND where");

$or = $user->where("username", "=", "ada")->or_where("username", "=", "cid")->all()->select("users");
same(["ada", "cid"], array_map(static fn($r) : string => $r->username, $or->rows), "or_where");

$in = $user->where_in("username", ["ada", "cid"])->all()->select("users");
same(["ada", "cid"], array_map(static fn($r) : string => $r->username, $in->rows), "where_in");
same(0, count($user->where_in("username", [])->all()->select("users")->rows), "empty where_in");

$user->update("users", ["status" => null], ["username" => "bob"]);
same(["bob"], array_map(static fn($r) : string => $r->username, $user->where_null("status")->all()->select("users")->rows), "where_null");
same(["ada", "cid"], array_map(static fn($r) : string => $r->username, $user->where_null("status", true)->all()->select("users")->rows), "where_null not");

same(3, (int)$user->fetchColumn("users"), "fetchColumn count");
same("ada", $user->find("users", 1)->username, "find");
same("ada", $user->first("users")->username, "first");

$committed = $user->transaction(static function (driver $db) : bool
{
    return $db->insert("users", ["username" => "dan", "email" => "dan@example.com", "status" => "active", "age" => 40]);
});
ok($committed === true && (int)$user->fetchColumn("users") === 4, "transaction commit");

try
{
    $user->transaction(static function (driver $db) : void
    {
        $db->insert("users", ["username" => "eve", "email" => "eve@example.com"]);
        throw new RuntimeException("rollback");
    });
    ok(false, "transaction rollback");
}
catch ( RuntimeException $e)
{
    same(4, (int)$user->fetchColumn("users"), "transaction rollback");
}

$db->upsert("users", ["username" => "ada", "email" => "ada@example.com", "age" => 31], ["email"]);
same(31, (int)$user->where("email", "=", "ada@example.com")->select("users")->age, "sqlite upsert");

require_once settings::$root."/system/modules/session.php";

$session = new session;
same(1, $session->write("sess1", 7), "session write (upsert)");
same(1, $session->write("sess1", 9), "session write (upsert duplicate)");
same("9", (string)$session->get("sess1", "user"), "session get");
ok($session->read("sess1") instanceof stdClass && $session->read("sess1")->session === "sess1", "session read");
same(1, $session->count(), "session count");
same(1, $session->online(), "session online");
$session->control("sess1");
same(1, $session->destroy("sess1"), "session destroy");
same(0, $session->count(), "session count after destroy");

same("&lt;b&gt;x&lt;/b&gt;", security::escape_html("<b>x</b>"), "escape_html");
same(1, security::verify_password("secret", security::create_password("secret")), "password hash/verify");
same(0, security::verify_password("wrong", security::create_password("secret")), "wrong password");
same("user123", security::fix_username("Us-er!123"), "fix_username");

// Dil, şablon ve uyum katmanı / Language, templates and compatibility layer
$lang = rpg::language("en");
same("en", $lang->lang_code, "language code");
same("It Works!", $lang->lang->it_works, "language file value");
ok(str_contains($lang->lang_switch, "?lang=en\" class=\"active\""), "active language button");
same("tr", rpg::language("xx")->lang_code, "invalid language fallback");

ob_start();
rpg::template("404", rpg::language("en"));
$page = (string)ob_get_clean();
ok(str_contains($page, "404 Not Found!"), "styled 404 template");
ok(str_contains($page, "class=\"active\">EN</a>"), "404 lang button");

$_GET["q"] = "hello";
$_POST["p"] = "world";
$_SERVER["HTTP_AUTHORIZATION"] = "Bearer abc123";
same("hello", request::input("q"), "request::input GET");
same("world", request::input("p"), "request::input POST");
same("fallback", request::input("missing", "fallback"), "request::input default");
ok(request::has("q") && !request::has("missing"), "request::has");
same("Bearer abc123", request::header("Authorization"), "request::header");
same("abc123", request::bearer(), "request::bearer");
same("mysql", app::config("driver"), "app::config");
same("default", app::config("nonexistent", "default"), "app::config default");
same($db, app::db(), "app::db");

require_once settings::$root."/app/root/routes.php";
$captured = null;
routes::get("/hello/{name}", static function (string $name) use (&$captured) : void
{
    $captured = $name;
});
ok(routes::dispatch("GET", "/hello/ada"), "explicit route matched");
same("ada", $captured, "explicit route parameter");
same("ada", routes::param("name"), "routes::param");
same("ada", rpg::get("name"), "route param bound to GET");
ok(!routes::dispatch("POST", "/hello/ada"), "explicit route method isolation");

$_GET = [];
$_POST = [];
unset($_SERVER["HTTP_AUTHORIZATION"]);

ob_end_clean();

echo "OK: ".$passed." passed, ".$failed." failed\n";

exit($failed > 0 ? 1 : 0);
