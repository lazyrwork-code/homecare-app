<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * This file is the entry point for the PHP built-in development server
 * used by the "php artisan serve" command. It proxies all requests
 * to the public/index.php front controller.
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri)) {
    return false;
}

require_once __DIR__.'/public/index.php';

