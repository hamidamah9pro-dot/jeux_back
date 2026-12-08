<?php
require_once __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    throw new RuntimeException('Autoload introuvable au chemin : ' . $autoloadPath);
}

require_once $autoloadPath;

use Illuminate\Database\Capsule\Manager as Capsule;

$local = file_exists(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];

$cfg = array_merge([
    'driver'   => 'pgsql',
    'host'     => getenv('DB_HOST') ?: '',
    'port'     => getenv('DB_PORT') ?: '5432',
    'database' => getenv('DB_NAME') ?: 'postgres',
    'username' => getenv('DB_USER') ?: 'postgres',
    'password' => getenv('DB_PASS') ?: '',
    'charset'  => 'utf8',
    'sslmode'  => 'require',
], $local);

$capsule = new Capsule;

$capsule->addConnection([
    'driver'   => $cfg['driver'],
    'host'     => $cfg['host'],
    'port'     => $cfg['port'],
    'database' => $cfg['database'],
    'username' => $cfg['username'],
    'password' => $cfg['password'],
    'charset'  => $cfg['charset'],
    'prefix'   => '',
    'schema'   => 'public',
    'sslmode'  => $cfg['sslmode'],
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();