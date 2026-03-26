<?php
declare(strict_types=1);

/**
 * Run once: creates MariaDB/MySQL database (if missing), tables, default admin, seed products.
 * Configure credentials in config.php (or env HOF_DB_*). Default XAMPP: root / no password.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/product_seed.php';

header('Content-Type: text/html; charset=utf-8');

if (!preg_match('/^[a-zA-Z0-9_]+$/', HOF_DB_NAME)) {
    echo '<p>Invalid HOF_DB_NAME in config.php</p>';
    exit(1);
}

$pdoOpts = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$dsnNoDb = sprintf('mysql:host=%s;charset=%s', HOF_DB_HOST, HOF_DB_CHARSET);
$pdoBootstrap = new PDO($dsnNoDb, HOF_DB_USER, HOF_DB_PASS, $pdoOpts);
$dbQuoted = '`' . str_replace('`', '``', HOF_DB_NAME) . '`';
$pdoBootstrap->exec(
    'CREATE DATABASE IF NOT EXISTS ' . $dbQuoted . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
);

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    HOF_DB_HOST,
    HOF_DB_NAME,
    HOF_DB_CHARSET
);
$pdo = new PDO($dsn, HOF_DB_USER, HOF_DB_PASS, $pdoOpts);
$pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

$tables = [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS site_pages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    body MEDIUMTEXT,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS enquiries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL,
    phone VARCHAR(40),
    message MEDIUMTEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description MEDIUMTEXT,
    price_cents INT NOT NULL DEFAULT 0,
    image_path VARCHAR(500),
    room_category VARCHAR(40) NOT NULL DEFAULT 'living_room',
    sort_order INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    available_in_store TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(180),
    phone VARCHAR(40),
    address_line VARCHAR(500),
    city VARCHAR(120),
    notes MEDIUMTEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    order_number CHAR(8) NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    expected_delivery_date DATE NULL,
    expected_delivery_note VARCHAR(500) NULL,
    subtotal_cents INT NOT NULL DEFAULT 0,
    total_cents INT NOT NULL DEFAULT 0,
    notes MEDIUMTEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_order_number (order_number),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED,
    product_name VARCHAR(200) NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    unit_price_cents INT NOT NULL,
    line_total_cents INT NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS invoices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(40) UNIQUE,
    order_id INT UNSIGNED,
    customer_id INT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'draft',
    subtotal_cents INT NOT NULL DEFAULT 0,
    tax_cents INT NOT NULL DEFAULT 0,
    total_cents INT NOT NULL DEFAULT 0,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_at DATETIME,
    paid_at DATETIME,
    notes MEDIUMTEXT,
    CONSTRAINT fk_invoices_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS invoice_lines (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    unit_price_cents INT NOT NULL,
    line_total_cents INT NOT NULL,
    CONSTRAINT fk_invoice_lines_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
    setting_value MEDIUMTEXT,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS company_assets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asset_tag VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(120),
    location VARCHAR(200),
    purchase_price_cents INT,
    current_value_cents INT,
    acquired_date VARCHAR(40),
    status VARCHAR(40) NOT NULL DEFAULT 'active',
    notes MEDIUMTEXT,
    image_path VARCHAR(500),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    ,
];

foreach ($tables as $sql) {
    $pdo->exec($sql);
}

// Existing installs: add column if missing (CREATE TABLE IF NOT EXISTS does not alter old tables).
try {
    $pdo->exec('ALTER TABLE products ADD COLUMN available_in_store TINYINT(1) NOT NULL DEFAULT 1');
} catch (Throwable $e) {
    // Duplicate column name on fresh installs that already have the column.
}

try {
    $pdo->exec("ALTER TABLE products ADD COLUMN room_category VARCHAR(40) NOT NULL DEFAULT 'living_room'");
} catch (Throwable $e) {
    // Column already exists.
}

try {
    $pdo->exec('ALTER TABLE orders ADD COLUMN order_number CHAR(8) NULL');
} catch (Throwable $e) {
    // Column already exists.
}

try {
    $pdo->exec('ALTER TABLE orders ADD UNIQUE KEY uq_orders_order_number (order_number)');
} catch (Throwable $e) {
    // Index already exists.
}

try {
    $pdo->exec("UPDATE orders SET order_number = LPAD(id, 8, '0') WHERE order_number IS NULL");
} catch (Throwable $e) {
    // Best-effort backfill.
}

try {
    $pdo->exec('ALTER TABLE orders ADD COLUMN expected_delivery_date DATE NULL');
} catch (Throwable $e) {
    // Column already exists.
}

try {
    $pdo->exec('ALTER TABLE orders ADD COLUMN expected_delivery_note VARCHAR(500) NULL');
} catch (Throwable $e) {
    // Column already exists.
}

$stmt = $pdo->query('SELECT COUNT(*) FROM admins');
$count = (int) $stmt->fetchColumn();
if ($count === 0) {
    $hash = password_hash('changeme', PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
    $ins->execute(['admin', $hash]);
}

$stmt = $pdo->query("SELECT COUNT(*) FROM site_pages WHERE slug = 'home'");
if ((int) $stmt->fetchColumn() === 0) {
    $pdo->prepare(
        'INSERT INTO site_pages (slug, title, body) VALUES (?, ?, ?)'
    )->execute([
        'home',
        'Welcome',
        "Premium furniture crafted with care. Visit our showroom and workshop — or book a private appointment.",
    ]);
}

$stmt = $pdo->query('SELECT COUNT(*) FROM products');
if ($stmt && (int) $stmt->fetchColumn() === 0) {
    $ins = $pdo->prepare(
        'INSERT INTO products (name, slug, description, price_cents, image_path, room_category, sort_order, active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    foreach (hof_default_products() as $row) {
        $slug = hof_slug($row['name']);
        $base = $slug;
        $n = 0;
        while (true) {
            $chk = $pdo->prepare('SELECT 1 FROM products WHERE slug = ? LIMIT 1');
            $chk->execute([$slug]);
            if (!$chk->fetch()) {
                break;
            }
            $n++;
            $slug = $base . '-' . $n;
        }
        $roomCat = $row['room_category'] ?? 'living_room';
        $ins->execute([
            $row['name'],
            $slug,
            '',
            hof_parse_rand_to_cents($row['price_label']),
            $row['image_path'],
            $roomCat,
            $row['sort_order'],
        ]);
    }
}

$defaultSettings = [
    'contact_address' => '4 Kretchmar avenue Bela Bela',
    'contact_phones' => '082 589 8728 / 073 294 0080',
    'contact_email' => 'lesego@houseofflo.co.za',
    'orders_store_email' => 'lesego@houseofflo.co.za',
    'orders_whatsapp_phone' => '0818198122',
    'facebook_url' => 'https://www.facebook.com/profile.php?id=100068374916873',
];
$chkSet = $pdo->prepare('SELECT 1 FROM site_settings WHERE setting_key = ? LIMIT 1');
$insSet = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)');
foreach ($defaultSettings as $key => $value) {
    $chkSet->execute([$key]);
    if (!$chkSet->fetch()) {
        $insSet->execute([$key, $value]);
    }
}

require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/admin_routes.php';

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no"><title>Install</title></head><body style="font-family:sans-serif;padding:2rem;background:#f6f3ed;color:#3d3a36;">';
echo '<h1 style="color:#9a7324;">House of Flo — database ready</h1>';
echo '<p>MariaDB/MySQL database: <code>' . htmlspecialchars(HOF_DB_NAME) . '</code> on <code>' . htmlspecialchars(HOF_DB_HOST) . '</code></p>';
echo '<p>Manage in <strong>phpMyAdmin</strong> (XAMPP: <a href="http://localhost/phpmyadmin">localhost/phpmyadmin</a>).</p>';
echo '<p>Default admin: <strong>admin</strong> / <strong>changeme</strong> — change this immediately.</p>';
echo '<p><a href="' . htmlspecialchars(hof_url('home')) . '" style="color:#9a7324;">Go to site</a> · <a href="' . htmlspecialchars(hof_admin_url('login')) . '" style="color:#9a7324;">Admin login</a></p>';
echo '</body></html>';
