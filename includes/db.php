<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

function hof_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        HOF_DB_HOST,
        HOF_DB_NAME,
        HOF_DB_CHARSET
    );

    $pdo = new PDO($dsn, HOF_DB_USER, HOF_DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES ' . HOF_DB_CHARSET . ' COLLATE utf8mb4_unicode_ci',
    ]);

    return $pdo;
}

/**
 * Ensure orders table has order_number (older installs before install.php was re-run).
 */
function hof_db_ensure_orders_schema(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo->exec('ALTER TABLE orders ADD COLUMN order_number CHAR(8) NULL');
    } catch (Throwable $e) {
        // Column already exists
    }
    try {
        $pdo->exec('ALTER TABLE orders ADD UNIQUE KEY uq_orders_order_number (order_number)');
    } catch (Throwable $e) {
        // Index already exists
    }
    try {
        $pdo->exec("UPDATE orders SET order_number = LPAD(id, 8, '0') WHERE order_number IS NULL OR order_number = ''");
    } catch (Throwable $e) {
        // Best-effort backfill
    }
    try {
        $pdo->exec('ALTER TABLE orders ADD COLUMN expected_delivery_date DATE NULL');
    } catch (Throwable $e) {
        // Column already exists
    }
    try {
        $pdo->exec('ALTER TABLE orders ADD COLUMN expected_delivery_note VARCHAR(500) NULL');
    } catch (Throwable $e) {
        // Column already exists
    }
}
