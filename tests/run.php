<?php

/**
 * Minimal test suite for RPG Framework.
 */

ob_start();

$_SERVER["REQUEST_URI"] = "/";
$_SERVER["HTTP_HOST"] = "localhost";

require_once __DIR__ . "/../system/boot.php";

$passed = 0;
$failed = 0;

function ok(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
        return;
    }
    $failed++;
    echo "[FAIL] {$label}\n";
}

function same(mixed $expected, mixed $actual, string $label): void
{
    ok($expected === $actual, $label . " (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")");
}

// Security
same('&lt;b&gt;x&lt;/b&gt;', security::xss_protection('<b>x</b>'), 'security::xss_protection escapes html');
same(1, security::xss_detection('<script>alert(1)</script>'), 'security::xss_detection detects script');
same(1, security::shell_detection('<?php echo 1;'), 'security::shell_detection detects php tag');
same('user123', security::fix_username('Us-er!123'), 'security::fix_username');
$hash = security::create_password('secret');
same(1, security::verify_password('secret', $hash), 'security::verify_password success');
same(0, security::verify_password('wrong', $hash), 'security::verify_password fail');

// Route
route::get('/hello/{name}', static function (string $name): void {
    echo "HELLO:" . $name;
});
ob_start();
$matched = route::dispatch('GET', '/hello/ada');
$out = ob_get_clean();
ok($matched === true, 'route::dispatch matched');
same('HELLO:ada', $out, 'route handler output');
same('ada', route::param('name'), 'route::param');

// RPG helpers
$_GET['q'] = 'hello';
$_POST['p'] = 'world';
same('hello', rpg::get('q'), 'rpg::get');
same('world', rpg::post('p'), 'rpg::post');
same(null, rpg::get('missing'), 'rpg::get missing');

// DB (sqlite temp file)
config::$driver = 'sqlite';
$tmpDb = tempnam(sys_get_temp_dir(), 'rpgtest_') . '.sqlite';
config::$db_path = $tmpDb;
config::$db_name = '';
$db = new driver();
ok($db instanceof driver, 'driver sqlite constructed');
$db->query("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT, email TEXT)");
$ins = $db->prepare("INSERT INTO users (username,email) VALUES (:u,:e)");
$db->bind($ins, ':u', 'ada');
$db->bind($ins, ':e', 'ada@example.com');
ok($db->execute($ins) === true, 'driver insert execute');
same('1', $db->lastInsertId(), 'driver lastInsertId');
$q = $db->prepare("SELECT username FROM users WHERE email=:e");
$db->bind($q, ':e', 'ada@example.com');
$db->execute($q);
$row = $db->fetch($q);
same('ada', $row->username ?? null, 'driver fetch');

// Model (same DB file, new connection after releasing previous one)
unset($q, $ins, $row, $db);
$model = new class extends model {};
$created = $model->insert('users', ['username' => 'bob', 'email' => 'bob@example.com']);
ok($created === true, 'model insert');
$found = $model->where('email', '=', 'bob@example.com')->select('users');
ok(is_object($found) && ($found->username ?? null) === 'bob', 'model where/select');
$all = $model->all()->select('users');
$allRows = is_object($all) ? array_values((array) $all) : [];
ok(count($allRows) === 2, 'model all/select rows');
$upd = $model->update('users', ['username' => 'bobby'], ['email' => 'bob@example.com']);
ok($upd === true, 'model update');
$found2 = $model->where('email', '=', 'bob@example.com')->select('users');
same('bobby', $found2->username ?? null, 'model update persisted');
$del = $model->delete('users', ['email' => 'bob@example.com']);
ok($del === true, 'model delete');

unset($model);
@unlink($tmpDb);

// app_model
ok(is_file(settings::$root . '/system/modules/app_model.php'), 'app_model file exists');
require_once settings::$root . '/system/modules/app_model.php';
ok(class_exists('app_model'), 'app_model class exists');

ob_end_flush();

echo "== RESULT ==\n";
echo "PASS: {$passed}\n";
echo "FAIL: {$failed}\n";
exit($failed > 0 ? 1 : 0);
