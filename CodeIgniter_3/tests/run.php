<?php
/**
 * Runs the automated tests:  C:\xampp\php\php.exe tests/run.php [filter ...]
 *
 * Works on a temporary copy of the app with its own private MySQL server, so
 * your real data, uploads and MySQL are never touched. Everything is removed
 * afterwards. Needs XAMPP's MySQL programs; if they are not next to PHP in
 * C:\xampp\mysql\bin, set MYSQL_BIN to their folder.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require __DIR__ . '/Browser.php';

class TestFailure extends Exception {}

/** Give up before the tests start. */
function stop($message) {
    echo $message;
    exit(1);
}

function check($condition, $message) {
    if (!$condition) {
        throw new TestFailure($message);
    }
}

function check_same($expected, $actual, $what) {
    check($expected === $actual, "$what: expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
}

/** Start a program in the background, writing its output to a log file. */
function start_program(array $command, $log, $folder) {
    $output = ['file', $log, 'a'];
    return proc_open($command, [['pipe', 'r'], $output, $output], $pipes, $folder, null, ['bypass_shell' => true]);
}

function free_port() {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    return (int) substr(strrchr($address, ':'), 1);
}

/** Call $ready until it returns something, for up to 20 seconds. */
function wait_for(callable $ready, $what) {
    for ($i = 0; $i < 200; $i++) {
        if ($result = $ready()) {
            return $result;
        }
        usleep(100000);
    }
    stop("$what did not start.\n");
}

function copy_tree($from, $to) {
    mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        is_dir("$from/$name") ? copy_tree("$from/$name", "$to/$name") : copy("$from/$name", "$to/$name");
    }
}

function remove_tree($dir) {
    foreach (array_diff(scandir($dir), ['.', '..']) as $name) {
        is_dir("$dir/$name") ? remove_tree("$dir/$name") : @unlink("$dir/$name");
    }
    @rmdir($dir);
}

// ---- Set up a temporary copy of the app -----------------------------------

$source = dirname(__DIR__);
$app    = str_replace('\\', '/', sys_get_temp_dir()) . '/vividspace_test_' . bin2hex(random_bytes(6));
$programs = []; // running servers

register_shutdown_function(function () use (&$programs, $app) {
    foreach ($programs as $program) {
        proc_terminate($program);
        proc_close($program);
    }
    if (is_dir($app)) {
        remove_tree($app);
    }
});

$mysql = getenv('MYSQL_BIN') ?: dirname(PHP_BINARY, 2) . '/mysql/bin';
if (!is_file("$mysql/mysqld.exe") || !is_file("$mysql/mysql_install_db.exe")) {
    stop("MySQL programs not found in $mysql. Set MYSQL_BIN to their folder.\n");
}

mkdir($app);
$dbport = free_port();
exec('"' . $mysql . '/mysql_install_db.exe" "--datadir=' . $app . '/mysql" 2>&1', $output, $code);
if ($code !== 0) {
    stop("Could not create the test database server:\n" . implode("\n", $output) . "\n");
}
$programs[] = start_program(["$mysql/mysqld.exe", '--no-defaults', "--datadir=$app/mysql", "--port=$dbport",
    '--bind-address=127.0.0.1', '--innodb-use-native-aio=0', '--innodb-flush-log-at-trx-commit=0', '--console'], "$app/mysql.log", $app);
$db = wait_for(function () use ($dbport) {
    try {
        return @new mysqli('127.0.0.1', 'root', '', '', $dbport);
    } catch (mysqli_sql_exception $e) {
        return null;
    }
}, 'The test MySQL server');
$db->set_charset('utf8mb4');
$db->query('CREATE DATABASE vividspace_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
$db->select_db('vividspace_test');
$db->multi_query(file_get_contents($source . '/db/schema.sql'));
while ($db->more_results()) {
    $db->next_result();
}

foreach (['application', 'system', 'assets'] as $dir) {
    copy_tree("$source/$dir", "$app/$dir");
}
copy("$source/index.php", "$app/index.php");
foreach (['uploads', 'profile_pics', 'sessions'] as $dir) {
    mkdir("$app/$dir");
}

$address = '127.0.0.1:' . free_port();

// CodeIgniter reads these on top of the normal config.
$config = "$app/application/config/development";
is_dir($config) || mkdir($config);
file_put_contents("$config/config.php", '<?php' . "\n"
    . '$config["base_url"] = ' . var_export("http://$address/", true) . ";\n"
    . '$config["sess_save_path"] = ' . var_export("$app/sessions", true) . ";\n");
file_put_contents("$config/database.php", '<?php' . "\n"
    . 'require APPPATH . "config/database.php";' . "\n"
    . '$db["default"] = array_merge($db["default"], '
    . var_export(['hostname' => '127.0.0.1', 'port' => $dbport, 'username' => 'root', 'password' => '', 'database' => 'vividspace_test'], true) . ");\n");

// A second server runs the same copy as a live site.
$live_address = '127.0.0.1:' . free_port();
$mail_port = free_port();
$programs[] = start_program([PHP_BINARY, __DIR__ . '/smtp.php', $mail_port, "$app/sent.txt"], "$app/smtp.log", $app);
file_put_contents("$app/application/config/production/live.php", '<?php return ' . var_export([
    'base_url' => 'https://www.example.com/', 'db_host' => "127.0.0.1:$dbport", 'db_name' => 'vividspace_test',
    'db_user' => 'root', 'db_password' => '',
    'mail' => ['from' => 'hello@example.com', 'host' => '127.0.0.1', 'port' => $mail_port, 'encryption' => '', 'user' => '', 'password' => ''],
], true) . ';');

foreach (['development' => $address, 'production' => $live_address] as $environment => $listen) {
    putenv("CI_ENV=$environment");
    $programs[] = start_program([PHP_BINARY, '-S', $listen, '-t', $app], "$app/server.log", $app);
    fclose(wait_for(function () use ($listen) {
        return @fsockopen('tcp://' . $listen);
    }, 'The test web server'));
}
putenv('CI_ENV');

// ---- Helpers for the tests ------------------------------------------------

const PASSWORD = 'correct horse'; // only ever used in the temporary database

function browser() {
    return new Browser("http://{$GLOBALS['address']}/");
}

/** Load a page from the live copy as if over HTTPS. Returns [status, headers, body]. */
function live_page($path, $post = null) {
    $context = stream_context_create(['http' => [
        'method' => $post ? 'POST' : 'GET',
        'header' => "X-Forwarded-Proto: https\r\nContent-Type: application/x-www-form-urlencoded\r\nCookie: csrf_cookie_name=" . str_repeat('a', 32),
        'content' => $post ? http_build_query($post + ['csrf_test_name' => str_repeat('a', 32)]) : '', 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15,
    ]]);
    $body = file_get_contents("http://{$GLOBALS['live_address']}/index.php/$path", false, $context);
    return [(int) substr($http_response_header[0], 9, 3), $http_response_header, $body];
}

function insert($table, array $row) {
    $db = $GLOBALS['db'];
    $values = array_map(function ($v) use ($db) {
        return "'" . $db->real_escape_string((string) $v) . "'";
    }, $row);
    $db->query("INSERT INTO $table (" . implode(',', array_keys($row)) . ') VALUES (' . implode(',', $values) . ')');
    return (int) $db->insert_id;
}

/** First column of the first row. */
function value($sql) {
    $row = $GLOBALS['db']->query($sql)->fetch_row();
    return $row ? $row[0] : null;
}

function count_rows($table, $where) {
    return (int) value("SELECT COUNT(*) FROM $table WHERE $where");
}

function new_user() {
    static $n = 0, $hash = null;
    $hash = $hash ?: password_hash(PASSWORD, PASSWORD_DEFAULT);
    $name = 'user_' . ++$n;
    $id = insert('users', ['username' => $name, 'email' => "$name@example.com", 'password_hash' => $hash, 'email_verified' => 1]);
    return (object) ['id' => $id, 'name' => $name, 'email' => "$name@example.com"];
}

function log_in($user) {
    $browser = browser();
    $result = $browser->post('login/process', ['username' => $user->name, 'password' => PASSWORD])->json();
    check_same('success', $result['status'], 'login');
    return $browser;
}

function new_post($user, $caption = 'A photo') {
    $image = 'uploads/' . bin2hex(random_bytes(8)) . '.png';
    file_put_contents($GLOBALS['app'] . "/$image", 'image');
    $id = insert('posts', ['user_id' => $user->id, 'caption' => $caption, 'image_path' => $image, 'hashtags' => '#sunset']);
    return (object) ['id' => $id, 'image' => $image];
}

/** Page paths of the links emailed to an address, oldest first. */
function emailed_links($email) {
    $links = [];
    foreach (glob($GLOBALS['app'] . '/application/cache/emails/*.txt') as $file) {
        $text = file_get_contents($file);
        if (strpos($text, "To: $email\n") === 0 && preg_match('#index\.php/(\S+)#', $text, $found)) {
            $links[] = $found[1];
        }
    }
    return $links;
}

function file_there($path) {
    clearstatcache();
    return is_file($GLOBALS['app'] . "/$path");
}

function png() {
    $file = $GLOBALS['app'] . '/upload.png';
    if (!is_file($file)) {
        imagepng(imagecreatetruecolor(20, 20), $file);
    }
    return new CURLFile($file, 'image/png', 'photo.png');
}

/** Upload a photo as a new post. Returns the saved file, or null if it was refused. */
function upload_photo($browser, $bytes, $type) {
    $file = $GLOBALS['app'] . '/photo_' . bin2hex(random_bytes(4));
    file_put_contents($file, $bytes);
    $before = (int) value('SELECT MAX(id) FROM posts');
    $browser->post('profile/save_post', ['post_image' => new CURLFile($file, "image/$type", "photo.$type")]);
    $path = value("SELECT image_path FROM posts WHERE id > $before");
    return $path ? $GLOBALS['app'] . "/$path" : null;
}

function image_bytes($image, $type) {
    ob_start();
    $type === 'jpeg' ? imagejpeg($image, null, 100) : ($type === 'gif' ? imagegif($image) : imagepng($image));
    return ob_get_clean();
}

/** Add camera data to a JPEG: how the phone was held, and a GPS position. */
function add_camera_data($jpeg, $orientation) {
    $data = "Exif\0\0II*\0" . pack('V', 8)
        . pack('v', 2) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('vvVV', 0x8825, 4, 1, 38) . pack('V', 0)
        . pack('v', 2) . pack('vvV', 1, 2, 2) . "N\0\0\0" . pack('vvVV', 2, 5, 3, 68) . pack('V', 0)
        . pack('V6', 51, 1, 30, 1, 0, 1);
    return substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($data) + 2) . $data . substr($jpeg, 2);
}

// ---- Run ------------------------------------------------------------------

$tests  = require __DIR__ . '/cases.php';
$filters = array_slice($argv, 1);
$passed = $failed = 0;

foreach ($tests as $name => $test) {
    $matches = array_filter($filters, function ($filter) use ($name) {
        return stripos($name, $filter) !== false;
    });
    if ($filters && !$matches) {
        continue;
    }
    // Every test comes from the same address, so start each with a clean login limit.
    array_map('unlink', glob("$app/application/cache/login_*"));
    try {
        $test();
        $passed++;
        echo "PASS  $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL  $name\n      " . $e->getMessage() . "\n";
    }
}

echo "\n$passed passed, $failed failed\n";
exit($failed > 0 || $passed === 0 ? 1 : 0);
