<?php

declare(strict_types=1);

/**
 * تست‌های واحد برای Core Components
 *
 * این فایل بدون PHPUnit اجرا می‌شود (.zero-dependency).
 * اجرا: php tests/run.php
 *
 * @package App\Tests
 */

require __DIR__ . '/../app/Core/Autoloader.php';
$loader = new \App\Core\Autoloader();
$loader->addNamespace('App\\', __DIR__ . '/../app/');
$loader->register();

use App\Core\Config;
use App\Core\Database;
use App\Core\Router;
use App\Core\Validator;
use App\Core\View;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\App;

// رنگ‌ها برای خروجی
$GREEN = "\033[32m";
$RED = "\033[31m";
$RESET = "\033[0m";
$YELLOW = "\033[33m";

$passed = 0;
$failed = 0;
$tests = [];

function assert_true(bool $condition, string $message): void
{
    global $passed, $failed, $tests;
    if ($condition) {
        $passed++;
        $tests[] = ['status' => 'pass', 'message' => $message];
    } else {
        $failed++;
        $tests[] = ['status' => 'fail', 'message' => $message];
    }
}

function assert_equals(mixed $expected, mixed $actual, string $message): void
{
    assert_true($expected === $actual, $message . " (expected: " . var_export($expected, true) . ", got: " . var_export($actual, true) . ")");
}

// === Test 1: Autoloader ===
echo $YELLOW . "Testing Autoloader..." . $RESET . "\n";
assert_true(class_exists(\App\Core\Autoloader::class), "Autoloader class loaded");
assert_true(class_exists(\App\Core\Router::class), "Router class loaded via autoloader");
assert_true(class_exists(\App\Core\Database::class), "Database class loaded via autoloader");
assert_true(class_exists(\App\Models\User::class), "User model loaded via autoloader");

// === Test 2: Config ===
echo $YELLOW . "Testing Config..." . $RESET . "\n";
Config::load(__DIR__ . '/../.env');
assert_true(Config::get('APP_NAME') !== null, "APP_NAME loaded from .env");
assert_true(Config::get('NONEXISTENT_KEY', 'default') === 'default', "Config returns default for missing key");
assert_true(is_int(Config::getInt('POSTS_PER_PAGE', 10)), "getInt returns int");
assert_true(is_bool(Config::getBool('APP_DEBUG', false)), "getBool returns bool");

// === Test 3: Validator ===
echo $YELLOW . "Testing Validator..." . $RESET . "\n";
$v = new Validator(['email' => 'not-an-email', 'name' => '']);
$v->required('name');
$v->email('email');
assert_true($v->fails(), "Validator fails on invalid email and empty name");
assert_true(isset($v->errors()['name']), "Required field error set");
assert_true(isset($v->errors()['email']), "Email field error set");

$v2 = new Validator(['email' => 'valid@example.com', 'name' => 'John']);
$v2->required('name')->length('name', 2, 100);
$v2->required('email')->email('email');
assert_true($v2->passes(), "Validator passes on valid data");

// === Test 4: Validator password ===
$v3 = new Validator(['password' => 'weak']);
$v3->password('password', 8);
assert_true($v3->fails(), "Weak password fails validation");

$v4 = new Validator(['password' => 'Strong123']);
$v4->password('password', 8);
assert_true($v4->passes(), "Strong password passes validation");

// === Test 5: Validator slug ===
$v5 = new Validator(['slug' => 'invalid slug with spaces']);
$v5->slug('slug');
assert_true($v5->fails(), "Slug with spaces fails");

$v6 = new Validator(['slug' => 'valid-slug-123']);
$v6->slug('slug');
assert_true($v6->passes(), "Valid slug passes");

// === Test 6: Router URL generation ===
echo $YELLOW . "Testing Router..." . $RESET . "\n";
$router = new Router();
$router->get('/post/{slug}', function () {}, 'posts.show');
$router->get('/category/{slug}', function () {}, 'category.show');
$url = $router->url('posts.show', ['slug' => 'hello-world']);
assert_equals('/post/hello-world', $url, "Router generates correct URL for named route");

$url2 = $router->url('category.show', ['slug' => 'tech']);
assert_equals('/category/tech', $url2, "Router generates correct URL for second named route");

// === Test 7: Router URL with encoded chars ===
$url3 = $router->url('posts.show', ['slug' => 'hello world']);
assert_equals('/post/hello%20world', $url3, "Router URL-encodes parameter values");

// === Test 8: Database SQLite in-memory ===
echo $YELLOW . "Testing Database..." . $RESET . "\n";
$db = new Database('sqlite::memory:');
assert_true($db->isSqlite(), "Database detects SQLite driver");
assert_true(!$db->isMysql(), "Database correctly identifies non-MySQL");

$db->execute('CREATE TABLE test_users (id INTEGER PRIMARY KEY, name TEXT)');
$db->execute('INSERT INTO test_users (name) VALUES (?)', ['Alice']);
$db->execute('INSERT INTO test_users (name) VALUES (?)', ['Bob']);
$rows = $db->query('SELECT * FROM test_users ORDER BY id');
assert_equals(2, count($rows), "Database query returns 2 rows");
assert_equals('Alice', $rows[0]['name'], "First user is Alice");

// Test queryOne
$one = $db->queryOne('SELECT * FROM test_users WHERE id = ?', [1]);
assert_equals('Alice', $one['name'], "queryOne returns Alice");

$null = $db->queryOne('SELECT * FROM test_users WHERE id = ?', [999]);
assert_true($null === null, "queryOne returns null for missing row");

// Test queryScalar
$count = $db->queryScalar('SELECT COUNT(*) FROM test_users');
assert_equals(2, $count, "queryScalar returns correct count");

// Test transaction commit
$db->transaction(function (Database $db) {
    $db->execute('INSERT INTO test_users (name) VALUES (?)', ['Carol']);
});
$count = $db->queryScalar('SELECT COUNT(*) FROM test_users');
assert_equals(3, $count, "Transaction commits on success");

// Test transaction rollback
try {
    $db->transaction(function (Database $db) {
        $db->execute('INSERT INTO test_users (name) VALUES (?)', ['Dave']);
        throw new \RuntimeException("test rollback");
    });
} catch (\RuntimeException $e) {
    // expected
}
$count = $db->queryScalar('SELECT COUNT(*) FROM test_users');
assert_equals(3, $count, "Transaction rolls back on exception");

// === Test 9: View rendering ===
echo $YELLOW . "Testing View..." . $RESET . "\n";
$view = new View(__DIR__ . '/templates');
// ساخت یک قالب موقت برای تست
@mkdir(__DIR__ . '/templates', 0755, true);
file_put_contents(__DIR__ . '/templates/test.php', '<h1><?= \App\Core\View::e($title) ?></h1><p><?= \App\Core\View::e($body) ?></p>');
$html = $view->render('test', ['title' => '<script>', 'body' => 'Hello & world']);
assert_true(str_contains($html, '&lt;script&gt;'), "View escapes HTML in title");
assert_true(str_contains($html, 'Hello &amp; world'), "View escapes ampersand in body");
assert_true(!str_contains($html, '<script>'), "View does NOT contain unescaped script tag");

// Cleanup test templates
unlink(__DIR__ . '/templates/test.php');
rmdir(__DIR__ . '/templates');

// === Test 10: View excerpt ===
assert_true(strlen(View::excerpt('This is a long text that should be truncated', 10)) <= 30, "View excerpt truncates text");

// === Test 11: Helper slug ===
echo $YELLOW . "Testing Helper..." . $RESET . "\n";
$slug = \App\Helpers\Helper::slug('Hello World');
assert_true(preg_match('/^[a-z0-9\-]+$/', $slug) === 1, "Helper::slug returns valid slug format");

$slug2 = \App\Helpers\Helper::slug('PHP Tutorial 2026');
assert_true(!str_contains($slug2, ' '), "Helper::slug removes spaces");

// === Test 12: Helper word count and reading time ===
$text = "This is a sample text with exactly ten words in it here now.";
$count = \App\Helpers\Helper::wordCount($text);
assert_true($count > 0, "Helper::wordCount returns positive number");

$readingTime = \App\Helpers\Helper::readingTime($text);
assert_true($readingTime >= 1, "Helper::readingTime returns at least 1 minute");

// === Test 13: Post Model (in-memory) ===
echo $YELLOW . "Testing Models..." . $RESET . "\n";
// ساخت App با دیتابیس in-memory
App::init(__DIR__ . '/..');
// Override db service
App::instance()->setInstance('db', $db);
// اما Models از App::instance()->db() استفاده می‌کنند — باید جدول‌ها را بسازیم
$db->execute('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT \'user\', bio TEXT, avatar TEXT, is_active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT (datetime(\'now\')), updated_at TEXT NOT NULL DEFAULT (datetime(\'now\')))');

$user = \App\Models\User::register([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => 'Password123',
    'role' => 'admin',
]);
assert_true($user->id() > 0, "User register creates user with ID");
assert_true($user->isAdmin(), "Admin user isAdmin() returns true");

$loggedIn = \App\Models\User::attemptLogin('test@example.com', 'Password123');
assert_true($loggedIn !== null, "User attemptLogin succeeds with correct password");
assert_equals($user->id(), $loggedIn->id(), "LoggedIn user has same ID");

$wrongLogin = \App\Models\User::attemptLogin('test@example.com', 'WrongPassword');
assert_true($wrongLogin === null, "User attemptLogin fails with wrong password");

// === Summary ===
echo "\n";
foreach ($tests as $test) {
    $icon = $test['status'] === 'pass' ? $GREEN . '✓' . $RESET : $RED . '✗' . $RESET;
    echo "  $icon " . $test['message'] . "\n";
}
echo "\n";
echo $YELLOW . "Total: " . ($passed + $failed) . " tests" . $RESET . "\n";
echo $GREEN . "Passed: $passed" . $RESET . "\n";
if ($failed > 0) {
    echo $RED . "Failed: $failed" . $RESET . "\n";
    exit(1);
}
echo $GREEN . "All tests passed!" . $RESET . "\n";
exit(0);
