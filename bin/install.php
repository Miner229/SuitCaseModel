<?php
declare(strict_types=1);
/**
 * Установка: создаёт таблицы, наполняет демо-данными, создаёт администратора.
 *   php bin/install.php                     — таблицы + демо-данные + админ (пароль сгенерируется)
 *   php bin/install.php --admin=login --password=Secret12345
 *   php bin/install.php --no-demo           — без демо-товаров
 *   php bin/install.php --reset             — УДАЛИТЬ все данные и установить заново (только для тестового стенда)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/demo_data.php';
require __DIR__ . '/demo_images.php';

$opt = getopt('', ['admin::', 'password::', 'no-demo', 'reset']);
$pdo = Db::pdo();

if (isset($opt['reset'])) {
    echo "Удаление таблиц...\n";
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['leads', 'product_images', 'products', 'categories', 'cities', 'settings', 'admins', 'rate_limits', 'redirects', 'pages', 'articles'] as $t) {
        $pdo->exec("DROP TABLE IF EXISTS $t");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    foreach (glob(UPLOADS . '/*.webp') as $f) {
        unlink($f);
    }
}

echo "Создание таблиц...\n";
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(ROOT . '/database/schema.sql')))) as $sql) {
    if (!str_starts_with($sql, '--') || str_contains($sql, 'CREATE')) {
        $pdo->exec($sql);
    }
}
// Миграции для уже работающей базы: добавляем новые колонки, если их нет (данные не трогаются)
$addColumn = function (string $table, string $col, string $ddl): void {
    $exists = Db::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $col]);
    if (!$exists) {
        Db::pdo()->exec("ALTER TABLE $table ADD COLUMN $col $ddl");
        echo "Миграция: $table.$col\n";
    }
};
$addColumn('categories', 'seo_text', 'MEDIUMTEXT NULL AFTER intro');
$addColumn('cities', 'seo_text', 'MEDIUMTEXT NULL AFTER intro');
$addColumn('products', 'noindex', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured');

@mkdir(ROOT . '/storage/logs', 0750, true);
@mkdir(UPLOADS, 0755, true);

// Демо-данные наполняются один раз: если заказчик потом удалит все товары/города, они не вернутся
$seeded = Settings::get('demo_seeded') === '1';
if (!$seeded && !Db::value('SELECT COUNT(*) FROM categories')) {
    foreach (DEMO_CATEGORIES as $i => $c) {
        Db::run('INSERT INTO categories (slug, name, h1, meta_title, meta_description, intro, sort) VALUES (?, ?, ?, ?, ?, ?, ?)', [...$c, $i]);
    }
    echo "Категории: " . count(DEMO_CATEGORIES) . "\n";
}
if (!$seeded && !Db::value('SELECT COUNT(*) FROM cities')) {
    foreach (DEMO_CITIES as $i => [$slug, $name, $in, $days, $intro]) {
        Db::run('INSERT INTO cities (slug, name, name_in, delivery_days, intro, sort) VALUES (?, ?, ?, ?, ?, ?)', [$slug, $name, $in, $days, $intro, $i]);
    }
    echo "Города: " . count(DEMO_CITIES) . "\n";
}

if (!$seeded && !isset($opt['no-demo']) && !Db::value('SELECT COUNT(*) FROM products')) {
    $catIds = array_column(Db::all('SELECT id, slug FROM categories'), 'id', 'slug');
    foreach (DEMO_PRODUCTS as $i => $p) {
        Db::run('INSERT INTO products (slug, name, category_id, brand, sku, price, old_price, size_label, material, color, color_hex,
            height_cm, width_cm, depth_cm, volume_l, weight_kg, wheels, lock_type, expandable, warranty_months, short_desc, description,
            in_stock, is_featured, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            slugify($p['name']), $p['name'], $catIds[$p['cat']], $p['brand'], $p['sku'], $p['price'], $p['old'] ?? null, $p['size'],
            $p['material'], $p['color'], $p['hex'], $p['dims'][0] ?? null, $p['dims'][1] ?? null, $p['dims'][2] ?? null,
            $p['vol'], $p['kg'], $p['wheels'] ?? 4, $p['lock'] ?? 'Кодовый TSA', (int)($p['exp'] ?? 0), $p['warranty'] ?? 36,
            $p['short'], $p['desc'], (int)($p['stock'] ?? 1), (int)($p['top'] ?? 0), $i * 10,
        ]);
        $pid = Db::lastId();
        foreach (DEMO_VIEWS as $k => [$view, $label]) {
            $img = demo_store_photo($p, $k);
            Db::run('INSERT INTO product_images (product_id, file, width, height, alt, sort) VALUES (?, ?, ?, ?, ?, ?)',
                [$pid, $img['file'], $img['width'], $img['height'], $p['name'] . ' — ' . $label, $k]);
        }
        echo "  товар: {$p['name']}\n";
    }
}

Settings::set('demo_seeded', '1');

// Миграция 2026-12: «Наборы» → «Комплекты» (тексты, адреса со 301-редиректами), новое название сайта
if (Settings::get('migr_komplekty') !== '1') {
    $ru = fn(?string $t) => $t === null ? null : str_replace(['Наборы', 'наборы', 'Набор', 'набор', '/catalog/nabory/'], ['Комплекты', 'комплекты', 'Комплект', 'комплект', '/catalog/komplekty/'], $t);
    $fix = function (string $table, string $key, array $cols) use ($ru): void {
        foreach (Db::all("SELECT $key, " . implode(', ', $cols) . " FROM $table") as $r) {
            $new = array_map($ru, array_intersect_key($r, array_flip($cols)));
            if ($new != array_intersect_key($r, array_flip($cols))) {
                Db::run("UPDATE $table SET " . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . " WHERE $key = ?", [...array_values($new), $r[$key]]);
            }
        }
    };
    $fix('categories', 'id', ['name', 'h1', 'meta_title', 'meta_description', 'intro', 'seo_text']);
    $fix('products', 'id', ['name', 'short_desc', 'description', 'meta_title', 'meta_description']);
    $fix('product_images', 'id', ['alt']);
    $fix('cities', 'id', ['intro', 'seo_text', 'delivery_text']);
    $fix('articles', 'id', ['title', 'excerpt', 'body', 'meta_title', 'meta_description']);
    $fix('pages', 'slug', ['meta_title', 'meta_description', 'h1', 'body']);
    if (Db::value("SELECT id FROM categories WHERE slug = 'nabory'") && !Db::value("SELECT id FROM categories WHERE slug = 'komplekty'")) {
        Db::run("UPDATE categories SET slug = 'komplekty' WHERE slug = 'nabory'");
        Redirects::add('/catalog/nabory/', '/catalog/komplekty/', 'Наборы → Комплекты');
    }
    foreach (Db::all("SELECT id, slug FROM products WHERE slug LIKE 'nabor-%'") as $p) {
        $ns = 'komplekt-' . substr($p['slug'], 6);
        if (!Db::value('SELECT id FROM products WHERE slug = ?', [$ns])) {
            Db::run('UPDATE products SET slug = ? WHERE id = ?', [$ns, $p['id']]);
            Redirects::add('/product/' . $p['slug'] . '/', '/product/' . $ns . '/', 'Наборы → Комплекты');
        }
    }
    if (in_array(Settings::get('site_name'), ['Чемодан.kz', ''], true)) {
        Settings::set('site_name', 'Sade-bag.kz');
    }
    Settings::set('migr_komplekty', '1');
    echo "Миграция: наборы → комплекты, название сайта\n";
}

if (Settings::get('demo_articles_seeded') !== '1') {
    if (!isset($opt['no-demo']) && !Db::value('SELECT COUNT(*) FROM articles')) {
        foreach (DEMO_ARTICLES as $i => $a) {
            Db::run('INSERT INTO articles (slug, title, meta_title, meta_description, excerpt, body, is_published, published_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW() - INTERVAL ? DAY)',
                [$a['slug'], $a['title'], $a['meta_title'], $a['meta_description'], $a['excerpt'], $a['body'], ($i + 1) * 3]);
        }
        echo 'Статьи блога: ' . count(DEMO_ARTICLES) . "\n";
    }
    Settings::set('demo_articles_seeded', '1');
}

// Адрес магазина (однократно; дальше меняется в Админке → Настройки)
if (Settings::get('migr_address_qaratau') !== '1') {
    Settings::set('address', Settings::DEFAULTS['address']);
    Settings::set('city_default', 'Алматы');
    Settings::set('migr_address_qaratau', '1');
    echo "Адрес магазина обновлён\n";
}

// Название бренда: заглавная только первая буква (например «SADE-bag.kz» → «Sade-bag.kz»)
$sn = Settings::get('site_name');
if ($sn !== '' && preg_match('/^sade-bag\.kz$/iu', $sn) && $sn !== 'Sade-bag.kz') {
    Settings::set('site_name', 'Sade-bag.kz');
    echo "Название сайта: Sade-bag.kz\n";
}

foreach (Settings::DEFAULTS as $k => $v) {
    Db::run('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
}

$login = (string)($opt['admin'] ?? 'admin');
if (!Db::value('SELECT id FROM admins WHERE login = ?', [$login])) {
    $pass = (string)($opt['password'] ?? '');
    if ($pass === '') {
        $pass = substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . random_int(10, 99);
    }
    Db::run('INSERT INTO admins (login, password_hash) VALUES (?, ?)', [$login, password_hash($pass, PASSWORD_DEFAULT)]);
    echo "\nАдминистратор создан:\n  логин:  $login\n  пароль: $pass\n  вход:   " . base_url('/admin/') . "\nСохраните пароль и смените его после первого входа.\n";
}
echo "\nГотово.\n";

