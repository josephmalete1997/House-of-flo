<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/format.php';
require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/admin_routes.php';
require_once __DIR__ . '/site_settings.php';
require_once __DIR__ . '/order_tracking.php';

function hof_absolute_url_from_site_path(string $path): string
{
    $path = (string) $path;
    if ($path === '' || $path === '/') {
        return hof_site_request_origin() . '/';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }

    return hof_site_request_origin() . $path;
}

function hof_order_track_page_absolute_url(string $orderNumber): string
{
    return hof_absolute_url_from_site_path(hof_url('track_order', ['n' => $orderNumber]));
}

function hof_admin_order_absolute_url(int $orderId): string
{
    return hof_absolute_url_from_site_path(hof_admin_url('order', ['id' => $orderId]));
}

/**
 * @param array<string, string> $siteSettings
 */
function hof_mail_send_multipart(string $to, string $subject, string $htmlBody, string $plainBody, string $fromEmail, string $fromName, ?string $replyTo = null): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $fromName = $fromName !== '' ? $fromName : HOF_SITE_NAME;
    $boundary = 'hof-' . bin2hex(random_bytes(12));
    $reply = $fromEmail;
    if ($replyTo !== null && $replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $reply = $replyTo;
    }
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8', 'B', "\r\n") . ' <' . $fromEmail . '>',
        'Reply-To: ' . $reply,
    ];
    $plainBody = str_replace(["\r\n", "\r"], "\n", $plainBody);
    $htmlBody = str_replace(["\r\n", "\r"], "\n", $htmlBody);
    $body = '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $plainBody . "\r\n";
    $body .= '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $htmlBody . "\r\n";
    $body .= '--' . $boundary . "--\r\n";
    $subjectEnc = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");

    return @mail($to, $subjectEnc, $body, implode("\r\n", $headers));
}

/**
 * Email customer about a new or updated order. $kind: "placed" | "updated".
 *
 * @param array<string, string> $siteSettings
 */
function hof_order_notify_customer_by_email(PDO $pdo, int $orderId, array $siteSettings, string $kind): bool
{
    hof_db_ensure_orders_schema($pdo);
    $st = $pdo->prepare(
        'SELECT o.id, o.order_number, o.status, o.total_cents, o.expected_delivery_date, o.expected_delivery_note,
                c.name AS customer_name, c.email AS customer_email
         FROM orders o
         JOIN customers c ON c.id = o.customer_id
         WHERE o.id = ? LIMIT 1'
    );
    $st->execute([$orderId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return false;
    }
    $to = trim((string) ($row['customer_email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $fromEmail = trim(hof_site_setting($siteSettings, 'contact_email'));
    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('House of Flo order email: set a valid contact email in Admin → Contact so customer emails can be sent.');

        return false;
    }

    $orderNum = trim((string) ($row['order_number'] ?? ''));
    if ($orderNum === '') {
        $orderNum = hof_order_number_from_id($orderId);
    }
    $status = (string) ($row['status'] ?? 'pending');
    $statusLabel = hof_order_status_public_label($status);
    $name = (string) ($row['customer_name'] ?? '');
    $total = hof_format_rand((int) $row['total_cents']);
    $dateRaw = $row['expected_delivery_date'] ?? null;
    $dateStr = ($dateRaw !== null && $dateRaw !== '') ? (string) $dateRaw : '';
    $deliveryDateFormatted = hof_order_format_delivery_date($dateStr !== '' ? $dateStr : null);
    $deliveryNote = trim((string) ($row['expected_delivery_note'] ?? ''));

    $trackUrl = hof_order_track_page_absolute_url($orderNum);
    $siteName = HOF_SITE_NAME;

    if ($kind === 'placed') {
        $subject = $siteName . ' — Order #' . $orderNum . ' received';
    } else {
        $subject = $siteName . ' — Order #' . $orderNum . ' update';
    }

    $plainLines = [
        'Hello ' . ($name !== '' ? $name : 'there') . ',',
        '',
    ];
    if ($kind === 'placed') {
        $plainLines[] = 'Thank you for your order. We have received it and will contact you about payment and delivery.';
    } else {
        $plainLines[] = 'Your order has been updated.';
    }
    $plainLines[] = '';
    $plainLines[] = 'Order #' . $orderNum;
    $plainLines[] = 'Status: ' . $statusLabel;
    $plainLines[] = 'Order total: ' . $total;
    if ($deliveryDateFormatted !== '') {
        $plainLines[] = 'Expected delivery date: ' . $deliveryDateFormatted;
    }
    if ($deliveryNote !== '') {
        $plainLines[] = 'Delivery note: ' . $deliveryNote;
    }
    $plainLines[] = '';
    $plainLines[] = 'Track your order: ' . $trackUrl;
    $plainLines[] = '';
    $plainLines[] = '— ' . $siteName;

    $plain = implode("\n", $plainLines);

    $html = '<p>Hello ' . htmlspecialchars($name !== '' ? $name : 'there', ENT_QUOTES, 'UTF-8') . ',</p>';
    if ($kind === 'placed') {
        $html .= '<p>Thank you for your order. We have received it and will contact you about payment and delivery.</p>';
    } else {
        $html .= '<p>Your order has been updated.</p>';
    }
    $html .= '<p><strong>Order #' . htmlspecialchars($orderNum, ENT_QUOTES, 'UTF-8') . '</strong><br>';
    $html .= 'Status: ' . htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') . '<br>';
    $html .= 'Order total: ' . htmlspecialchars($total, ENT_QUOTES, 'UTF-8') . '</p>';
    if ($deliveryDateFormatted !== '') {
        $html .= '<p><strong>Expected delivery date</strong><br>' . htmlspecialchars($deliveryDateFormatted, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    if ($deliveryNote !== '') {
        $html .= '<p><strong>Note</strong><br>' . nl2br(htmlspecialchars($deliveryNote, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    $html .= '<p><a href="' . htmlspecialchars($trackUrl, ENT_QUOTES, 'UTF-8') . '">Track your order</a></p>';
    $html .= '<p style="color:#666;font-size:0.9em;">— ' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</p>';

    return hof_mail_send_multipart($to, $subject, $html, $plain, $fromEmail, $siteName);
}

/**
 * Notify the store when a new web order is placed. Recipient is {@see orders_store_email} (Admin → Contact only).
 * Uses contact_email as From. Reply-To is the customer when they left an email.
 *
 * @param array<string, string> $siteSettings
 */
function hof_order_notify_store_new_order(PDO $pdo, int $orderId, array $siteSettings): bool
{
    hof_db_ensure_orders_schema($pdo);
    $storeTo = trim(hof_site_setting($siteSettings, 'orders_store_email'));
    if ($storeTo === '' || !filter_var($storeTo, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $fromEmail = trim(hof_site_setting($siteSettings, 'contact_email'));
    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('House of Flo store order email: set a valid contact email in Admin → Contact (used as From).');

        return false;
    }

    $st = $pdo->prepare(
        'SELECT o.id, o.order_number, o.status, o.total_cents, o.created_at,
                c.name AS customer_name, c.email AS customer_email, c.phone, c.address_line, c.city, c.notes AS customer_notes
         FROM orders o
         JOIN customers c ON c.id = o.customer_id
         WHERE o.id = ? LIMIT 1'
    );
    $st->execute([$orderId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return false;
    }

    $items = $pdo->prepare('SELECT product_name, qty, unit_price_cents, line_total_cents FROM order_items WHERE order_id = ? ORDER BY id');
    $items->execute([$orderId]);
    $lines = $items->fetchAll(PDO::FETCH_ASSOC);

    $orderNum = trim((string) ($row['order_number'] ?? ''));
    if ($orderNum === '') {
        $orderNum = hof_order_number_from_id($orderId);
    }
    $siteName = HOF_SITE_NAME;
    $subject = '[' . $siteName . '] New web order #' . $orderNum;

    $custEmail = trim((string) ($row['customer_email'] ?? ''));
    $plain = [];
    $plain[] = 'A new order was placed on the website.';
    $plain[] = '';
    $plain[] = 'Order #' . $orderNum . ' · Status: ' . (string) ($row['status'] ?? 'pending');
    $plain[] = 'Total: ' . hof_format_rand((int) $row['total_cents']);
    $plain[] = 'Placed: ' . (string) ($row['created_at'] ?? '');
    $plain[] = '';
    $plain[] = 'Customer';
    $plain[] = 'Name: ' . (string) ($row['customer_name'] ?? '');
    $plain[] = 'Phone: ' . (string) ($row['phone'] ?? '');
    if ($custEmail !== '') {
        $plain[] = 'Email: ' . $custEmail;
    }
    $addr = trim(trim((string) ($row['address_line'] ?? '')) . ', ' . trim((string) ($row['city'] ?? '')), ' ,');
    if ($addr !== '') {
        $plain[] = 'Address: ' . $addr;
    }
    $cn = trim((string) ($row['customer_notes'] ?? ''));
    if ($cn !== '') {
        $plain[] = 'Order notes: ' . $cn;
    }
    $plain[] = '';
    $plain[] = 'Line items';
    foreach ($lines as $L) {
        $plain[] = (int) $L['qty'] . '× ' . (string) $L['product_name'] . ' @ ' . hof_format_rand((int) $L['unit_price_cents']) . ' = ' . hof_format_rand((int) $L['line_total_cents']);
    }
    $plain[] = '';
    $adminUrl = hof_admin_order_absolute_url($orderId);
    $plain[] = 'Open in admin: ' . $adminUrl;

    $plainBody = implode("\n", $plain);

    $html = '<p><strong>New web order</strong> — ' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</p>';
    $html .= '<p>Order <strong>#' . htmlspecialchars($orderNum, ENT_QUOTES, 'UTF-8') . '</strong><br>';
    $html .= 'Status: ' . htmlspecialchars((string) ($row['status'] ?? 'pending'), ENT_QUOTES, 'UTF-8') . '<br>';
    $html .= 'Total: ' . htmlspecialchars(hof_format_rand((int) $row['total_cents']), ENT_QUOTES, 'UTF-8') . '<br>';
    $html .= 'Placed: ' . htmlspecialchars((string) ($row['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>';
    $html .= '<p><strong>Customer</strong><br>';
    $html .= htmlspecialchars((string) ($row['customer_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>';
    $html .= htmlspecialchars((string) ($row['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
    if ($custEmail !== '') {
        $html .= '<br>' . htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8');
    }
    if ($addr !== '') {
        $html .= '<br>' . htmlspecialchars($addr, ENT_QUOTES, 'UTF-8');
    }
    $html .= '</p>';
    if ($cn !== '') {
        $html .= '<p><strong>Order notes</strong><br>' . nl2br(htmlspecialchars($cn, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    $html .= '<table border="1" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:0.9rem;"><thead><tr><th>Product</th><th>Qty</th><th>Line</th></tr></thead><tbody>';
    foreach ($lines as $L) {
        $html .= '<tr><td>' . htmlspecialchars((string) $L['product_name'], ENT_QUOTES, 'UTF-8') . '</td><td>' . (int) $L['qty'] . '</td><td>' . htmlspecialchars(hof_format_rand((int) $L['line_total_cents']), ENT_QUOTES, 'UTF-8') . '</td></tr>';
    }
    $html .= '</tbody></table>';
    $html .= '<p style="margin-top:16px;"><a href="' . htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8') . '">Open order in admin</a></p>';

    $replyTo = $custEmail !== '' && filter_var($custEmail, FILTER_VALIDATE_EMAIL) ? $custEmail : null;

    return hof_mail_send_multipart($storeTo, $subject, $html, $plainBody, $fromEmail, $siteName, $replyTo);
}
