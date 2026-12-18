<?php
declare(strict_types=1);

/** Экранирование вывода в HTML (защита от XSS). Используется во всех шаблонах. */
function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = rtrim(Env::get('APP_URL', ''), '/');
    if ($base === '' && Env::get('RAILWAY_PUBLIC_DOMAIN') !== '') {
        $base = 'https://' . Env::get('RAILWAY_PUBLIC_DOMAIN');
    }
    if ($base === '') {
        $scheme = is_https() ? 'https' : 'http';
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . '/' . ltrim($path, '/');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function price_fmt(int|string|null $v): string
{
    return number_format((int)$v, 0, '', ' ') . ' ₸';
}

function num_fmt(mixed $v): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $s = rtrim(rtrim(number_format((float)$v, 2, ',', ''), '0'), ',');
    return $s;
}

function redirect(string $url, int $code = 302): never
{
    header('Location: ' . $url, true, $code);
    exit;
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Транслитерация для ЧПУ: «Чемодан Travel Pro L» → chemodan-travel-pro-l */
function slugify(string $s): string
{
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
        'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
        'х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        'ә'=>'a','ғ'=>'g','қ'=>'k','ң'=>'n','ө'=>'o','ұ'=>'u','ү'=>'u','һ'=>'h','і'=>'i',
    ];
    $s = mb_strtolower(trim($s));
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-');
}

function client_ip(): string
{
    // По умолчанию доверяем только REMOTE_ADDR (заголовки X-Forwarded-For посетитель может подделать).
    // За прокси хостинга (Railway и т.п.) все запросы приходят с адреса прокси — тогда TRUST_PROXY=1:
    // берём X-Real-IP или ПОСЛЕДНИЙ адрес в X-Forwarded-For — его дописывает сам прокси, подделать нельзя.
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (Env::get('TRUST_PROXY') === '1') {
        $real = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        if ($real === '' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']));
            $real = (string)end($parts);
        }
        if (filter_var($real, FILTER_VALIDATE_IP)) {
            $ip = $real;
        }
    }
    return substr($ip, 0, 45);
}

function str_limit(string $s, int $len): string
{
    $s = trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
    return mb_strlen($s) > $len ? rtrim(mb_substr($s, 0, $len - 1)) . '…' : $s;
}

/** Нормализация казахстанского номера в формат +77XXXXXXXXX. Возвращает null, если номер некорректен. */
function normalize_phone(string $raw): ?string
{
    $d = preg_replace('/\D+/', '', $raw);
    if (strlen($d) === 11 && ($d[0] === '8' || $d[0] === '7')) {
        $d = '7' . substr($d, 1);
    } elseif (strlen($d) === 10) {
        $d = '7' . $d;
    } else {
        return null;
    }
    // Казахстан: +7 7xx (мобильные) и +7 7xx стационарные коды; РФ (+7 9xx, 4xx, 8xx) тоже допускаем
    if (!preg_match('/^7[3-9]\d{9}$/', $d)) {
        return null;
    }
    return '+' . $d;
}

function phone_display(string $p): string
{
    $d = preg_replace('/\D+/', '', $p);
    if (strlen($d) !== 11) {
        return $p;
    }
    return sprintf('+7 (%s) %s-%s-%s', substr($d, 1, 3), substr($d, 4, 3), substr($d, 7, 2), substr($d, 9, 2));
}

function plural(int $n, string $one, string $few, string $many): string
{
    $n10 = $n % 10;
    $n100 = $n % 100;
    if ($n10 === 1 && $n100 !== 11) return $one;
    if ($n10 >= 2 && $n10 <= 4 && ($n100 < 10 || $n100 >= 20)) return $few;
    return $many;
}

/** Встроенные SVG-иконки (без внешних библиотек). */
function icon(string $name, int $size = 20): string
{
    $p = [
        'phone' => '<path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/>',
        'whatsapp' => '<path fill="currentColor" d="M12 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.2-1.4A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.25-.12-1.47-.72-1.7-.8s-.4-.13-.56.12-.64.8-.79.96-.29.19-.54.06a6.7 6.7 0 0 1-3.3-2.9c-.25-.43.25-.4.71-1.33a.45.45 0 0 0-.02-.42c-.06-.12-.56-1.34-.76-1.84s-.4-.42-.56-.43h-.48a.92.92 0 0 0-.66.31 2.8 2.8 0 0 0-.87 2.07 4.8 4.8 0 0 0 1 2.56 11 11 0 0 0 4.2 3.7c1.56.68 2.17.73 2.95.62a2.5 2.5 0 0 0 1.66-1.17 2 2 0 0 0 .14-1.17c-.06-.1-.23-.17-.48-.29z"/>',
        'telegram' => '<path fill="currentColor" d="M21.9 4.4 18.8 19c-.23 1.03-.84 1.29-1.7.8l-4.7-3.46-2.27 2.18c-.25.25-.46.46-.94.46l.34-4.8 8.73-7.9c.38-.34-.08-.53-.59-.19L6.88 12.9 2.24 11.45c-1-.32-1.03-1.01.21-1.5l18.15-7c.84-.31 1.58.2 1.3 1.45z"/>',
        'instagram' => '<path fill="currentColor" d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8.2a3.2 3.2 0 1 1 0-6.4 3.2 3.2 0 0 1 0 6.4zM17.2 5.6a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4zM21.9 8.1c-.1-1.6-.4-3-1.6-4.2S17.6 2.2 16 2.1C14.3 2 9.7 2 8 2.1c-1.6.1-3 .4-4.2 1.6S2.2 6.4 2.1 8C2 9.7 2 14.3 2.1 16c.1 1.6.4 3 1.6 4.2s2.6 1.5 4.2 1.6c1.7.1 6.3.1 8 0 1.6-.1 3-.4 4.2-1.6s1.5-2.6 1.6-4.2c.1-1.7.1-6.3 0-8zm-2 9.8a3.3 3.3 0 0 1-1.8 1.8c-1.3.5-4.3.4-5.7.4s-4.4.1-5.7-.4a3.3 3.3 0 0 1-1.8-1.8c-.5-1.3-.4-4.3-.4-5.7s-.1-4.4.4-5.7A3.3 3.3 0 0 1 6.3 4.3c1.3-.5 4.3-.4 5.7-.4s4.4-.1 5.7.4a3.3 3.3 0 0 1 1.8 1.8c.5 1.3.4 4.3.4 5.7s.1 4.4-.4 5.7z"/>',
        'facebook' => '<path fill="currentColor" d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z"/>',
        'mail' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M3 5h18v14H3zM3 6l9 7 9-7"/>',
        'pin' => '<path fill="none" stroke="currentColor" stroke-width="2" d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/>',
        'clock' => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 7v5l3 2"/>',
        'chevron' => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>',
        'arrow' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>',
    ][$name] ?? '';
    return '<svg class="ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

/**
 * Ссылки на соцсети и мессенджеры из настроек. В админке можно указать и username, и полную ссылку.
 * @return array<string, array{url:string, label:string, handle:string}>
 */
function social_links(array $s): array
{
    $out = [];
    $wa = preg_replace('/\D/', '', $s['whatsapp'] ?? '');
    if (strlen($wa) >= 10) {
        $out['whatsapp'] = ['url' => 'https://wa.me/' . $wa, 'label' => 'WhatsApp', 'handle' => phone_display('+' . $wa)];
    }
    $map = ['telegram' => ['https://t.me/', 'Telegram', '~^(https?://)?(www\.)?(t\.me|telegram\.me)/~i'],
            'instagram' => ['https://instagram.com/', 'Instagram', '~^(https?://)?(www\.)?instagram\.com/~i'],
            'facebook' => ['https://facebook.com/', 'Facebook', '~^(https?://)?(www\.|m\.)?(facebook|fb)\.com/~i']];
    foreach ($map as $k => [$base, $label, $re]) {
        $v = trim((string)($s[$k] ?? ''));
        if ($v === '') continue;
        $handle = trim(preg_replace($re, '', $v), "/@ \t");
        $handle = (string)preg_replace('~[?#].*$~', '', $handle);
        if ($handle === '' || !preg_match('~^[\w.\-/]+$~u', $handle)) continue;
        $out[$k] = ['url' => $base . $handle, 'label' => $label, 'handle' => '@' . $handle];
    }
    return $out;
}

/** Адрес статического файла с отпечатком содержимого: при изменении файла меняется адрес и браузер не берёт старую копию из кэша. */
function asset(string $path): string
{
    static $cache = [];
    if (!isset($cache[$path])) {
        $f = PUB . $path;
        $cache[$path] = $path . (is_file($f) ? '?v=' . substr(md5_file($f), 0, 10) : '');
    }
    return $cache[$path];
}

/** Название бренда для логотипа: заглавная только первая буква (SADE-bag.kz → Sade-bag.kz), первая буква — отдельным span. */
function brand_html(string $name): string
{
    $name = trim($name);
    if ($name === '') return '';
    $first = mb_strtoupper(mb_substr($name, 0, 1));
    $rest = mb_strtolower(mb_substr($name, 1));
    return '<span class="logo__first">' . e($first) . '</span>' . e($rest);
}

/** Файл логотипа компании (картинка целиком: знак + название). Положите brand-logo.svg/.png/.webp в public/assets/img/. */
function brand_logo(bool $light = false): ?string
{
    foreach (($light ? ['brand-logo-light', 'brand-logo'] : ['brand-logo']) as $name) {
        foreach (['svg', 'webp', 'png'] as $ext) {
            if (is_file(PUB . "/assets/img/$name.$ext")) {
                return asset("/assets/img/$name.$ext");
            }
        }
    }
    return null;
}
