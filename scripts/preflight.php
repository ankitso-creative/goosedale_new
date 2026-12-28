<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Safe CLI-only deployment check. Prints no credentials or environment secrets.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$errors = [];
if (PHP_VERSION_ID < 80513 || PHP_VERSION_ID >= 80600) {
    $errors[] = 'PHP 8.5.13 or a later stable 8.5 patch is required.';
}
foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'iconv', 'json', 'mbstring', 'openssl', 'pcre', 'pdo', 'pdo_mysql', 'session', 'tokenizer', 'xml', 'xmlwriter'] as $extension) {
    if (! extension_loaded($extension)) {
        $errors[] = 'Missing extension: '.$extension;
    }
}
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

foreach (['storage', 'bootstrap/cache'] as $directory) {
    if (! is_writable(base_path($directory))) {
        $errors[] = $directory.' must be writable by the application user.';
    }
}
if (! config('app.key')) {
    $errors[] = 'Application key is missing. Generate once for a NEW installation only.';
}
if (config('database.default') !== 'mysql') {
    $errors[] = 'Use the MySQL connection for this project.';
}
if (app()->isProduction()) {
    if (config('app.debug') || ! str_starts_with(config('app.url'), 'https://') || ! config('session.secure')) {
        $errors[] = 'Production requires debug=false, an HTTPS app URL and secure session cookies.';
    }
    if (file_exists(public_path('hot'))) {
        $errors[] = 'Remove the development public/hot file from the release.';
    }
}
if (! file_exists(public_path('build/manifest.json'))) {
    $errors[] = 'Vite production manifest is missing. Run npm ci and npm run build locally.';
}
try {
    $version = DB::selectOne('SELECT VERSION() AS version')->version;
    $minimum = stripos($version, 'mariadb') !== false ? '10.3.0' : '5.7.0';
    if (version_compare($version, $minimum, '<')) {
        $errors[] = 'The database server is below the Laravel supported minimum.';
    }
    echo 'Database connection OK; server '.$version.PHP_EOL;
} catch (Throwable $exception) {
    $errors[] = 'Database connection failed. Check private configuration and server access.';
}
foreach ($errors as $error) {
    fwrite(STDERR, $error.PHP_EOL);
}
echo $errors ? 'Preflight failed.'.PHP_EOL : 'Preflight passed (PHP '.PHP_VERSION.').'.PHP_EOL;
exit($errors ? 1 : 0);
