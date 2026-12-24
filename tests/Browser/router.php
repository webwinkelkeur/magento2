<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$_SERVER['SCRIPT_NAME'] = '/index.php';
if (str_starts_with($path, '/static/')) {
    if (is_file('pub' . $path)) return false;
    $_GET['resource'] = preg_replace('#^/static/(version\d+/)?#', '', $path);
    require 'pub/static.php';
} elseif (str_starts_with($path, '/media/')) {
    return false;
} else {
    require 'pub/index.php';
}
