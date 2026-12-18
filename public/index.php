<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$path = rawurldecode((string)parse_url($uri, PHP_URL_PATH));
$query = (string)parse_url($uri, PHP_URL_QUERY);

// Скрытые файлы и папки (.git, .env и т.п.) — всегда 404
if (preg_match('~/\.~', $path)) {
    http_response_code(404);
    exit('Not Found');
}

// ---- Нормализация URL (одна страница = один адрес, важно для SEO) ----
if (Env::get('APP_FORCE_HTTPS') === '1' && !is_https() && PHP_SAPI !== 'cli-server') {
    redirect('https://' . ($_SERVER['HTTP_HOST'] ?? '') . $uri, 301);
}
$mainHost = strtolower((string)parse_url(Env::get('APP_URL'), PHP_URL_HOST));
$reqHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
if ($method === 'GET' && Env::get('APP_ENV') === 'production' && $mainHost !== '' && $reqHost !== '' && $reqHost !== $mainHost
    && !in_array($reqHost, ['localhost', '127.0.0.1'], true)) {
    // sade-bag.kz — единственный адрес сайта: www.sade-bag.kz и *.up.railway.app отдают 301 на него
    redirect(rtrim(Env::get('APP_URL'), '/') . $uri, 301);
}
if ($method === 'GET') {
    $norm = $path;
    if ($norm === '/index.php') {
        $norm = '/';
    }
    $norm = preg_replace('~/{2,}~', '/', $norm);
    if (preg_match('~[A-Z]~', $norm) && !str_starts_with($norm, '/uploads/')) {
        $norm = strtolower($norm);
    }
    if (!str_ends_with($norm, '/') && !preg_match('~\.[a-z0-9]{2,4}$~', $norm)) {
        $norm .= '/';
    }
    if ($norm !== $path) {
        redirect($norm . ($query !== '' ? '?' . $query : ''), 301);
    }
}

require APP . '/routes.php';
dispatch($method, $path);
