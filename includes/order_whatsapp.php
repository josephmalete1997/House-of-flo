<?php
declare(strict_types=1);

require_once __DIR__ . '/format.php';
require_once __DIR__ . '/site_settings.php';

/**
 * Plain-text summary for WhatsApp when a customer places a web order.
 */
function hof_order_whatsapp_message_text(PDO $pdo, int $orderId, string $orderNumber): string
{
    $st = $pdo->prepare(
        'SELECT o.total_cents, c.name, c.phone, c.email, c.address_line, c.city
         FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = ? LIMIT 1'
    );
    $st->execute([$orderId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return 'New House of Flo web order — Order ID: ' . $orderNumber;
    }

    $lines = $pdo->prepare('SELECT product_name, qty, line_total_cents FROM order_items WHERE order_id = ? ORDER BY id');
    $lines->execute([$orderId]);
    $items = $lines->fetchAll(PDO::FETCH_ASSOC);

    $parts = [
        'New web order — House of Flo',
        'Order ID: ' . $orderNumber,
        'Total: ' . hof_format_rand((int) $row['total_cents']),
        '',
        'Customer',
        'Name: ' . (string) $row['name'],
        'Phone: ' . (string) ($row['phone'] ?? ''),
    ];
    $email = trim((string) ($row['email'] ?? ''));
    if ($email !== '') {
        $parts[] = 'Email: ' . $email;
    }
    $addr = trim(trim((string) ($row['address_line'] ?? '')) . ', ' . trim((string) ($row['city'] ?? '')), ' ,');
    if ($addr !== '') {
        $parts[] = 'Address: ' . $addr;
    }
    $parts[] = '';
    $parts[] = 'Items';
    foreach ($items as $it) {
        $parts[] = (int) $it['qty'] . '× ' . (string) $it['product_name'] . ' — ' . hof_format_rand((int) $it['line_total_cents']);
    }

    $msg = implode("\n", $parts);
    if (strlen($msg) > 3500) {
        $msg = mb_substr($msg, 0, 3490) . "\n…";
    }

    return $msg;
}

/**
 * Opens a chat to the shop WhatsApp with the order pre-filled (customer taps Send).
 * Uses site setting orders_whatsapp_phone; defaults to 0818198122 if unset.
 */
function hof_order_whatsapp_notify_url(PDO $pdo, array $siteSettings, int $orderId, string $orderNumber): ?string
{
    $raw = trim(hof_site_setting($siteSettings, 'orders_whatsapp_phone'));
    if ($raw === '') {
        $raw = '0818198122';
    }
    $digits = hof_whatsapp_wa_me_digits($raw);
    if ($digits === '') {
        return null;
    }
    $text = hof_order_whatsapp_message_text($pdo, $orderId, $orderNumber);

    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
}
