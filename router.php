<?php
// Router for the PHP development server. Apache uses storage/.htaccess instead.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if (preg_match('~(?:^|/)(?:storage|tests|\.git|\.qa)(?:/|$)~i', str_replace('\\', '/', $path))) {

    http_response_code(404);
    exit;

}

if ($path === '/style.css') return false;

if (preg_match('~^/uploads/news/[a-f0-9]{32}\.(?:jpg|png|webp)$~i', $path) && is_file(__DIR__ . $path)) return false;

if (preg_match('~^/uploads/gallery/[a-f0-9]{32}\.(?:jpg|png|webp|mp4|webm|pdf)$~i', $path) && is_file(__DIR__ . $path)) return false;

if ($path === '/teste-ligacao.php') {
    require __DIR__ . '/teste-ligacao.php';
    return true;
}

require __DIR__ . '/index.php';
