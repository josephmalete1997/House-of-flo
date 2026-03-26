<?php
declare(strict_types=1);

/** Normalize user input to exactly 8 digits (leading zeros), or null if invalid. */
function hof_normalize_order_number_input(string $raw): ?string
{
    $d = preg_replace('/\D/', '', trim($raw));
    if ($d === '') {
        return null;
    }
    if (strlen($d) > 8) {
        return null;
    }

    return str_pad($d, 8, '0', STR_PAD_LEFT);
}

/** Public 8-digit order reference from internal id (after row exists). */
function hof_order_number_from_id(int $id): string
{
    if ($id <= 0) {
        return '00000000';
    }

    return str_pad((string) min($id, 99999999), 8, '0', STR_PAD_LEFT);
}

function hof_order_track_digits(string $s): string
{
    return preg_replace('/\D+/', '', $s) ?? '';
}

/** @return array<string, string> */
function hof_order_status_public_labels(): array
{
    return [
        'pending' => 'Received — we will contact you soon',
        'confirmed' => 'Confirmed',
        'paid' => 'Paid',
        'shipped' => 'Shipped / ready for collection',
        'cancelled' => 'Cancelled',
    ];
}

function hof_order_status_public_label(string $status): string
{
    $map = hof_order_status_public_labels();

    return $map[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

/** Human-readable date from orders.expected_delivery_date (Y-m-d). */
function hof_order_format_delivery_date(?string $ymd): string
{
    if ($ymd === null || $ymd === '') {
        return '';
    }
    $t = strtotime((string) $ymd);
    if ($t === false) {
        return (string) $ymd;
    }

    return date('l, j F Y', $t);
}

/**
 * @param array{email: ?string, phone: ?string} $customer
 */
function hof_order_track_verify(array $customer, string $emailIn, string $phoneIn): bool
{
    $emailIn = trim($emailIn);
    $phoneIn = trim($phoneIn);
    $custEmail = isset($customer['email']) && $customer['email'] !== null && $customer['email'] !== ''
        ? trim((string) $customer['email'])
        : '';
    $custPhone = isset($customer['phone']) && $customer['phone'] !== null
        ? trim((string) $customer['phone'])
        : '';

    if ($emailIn !== '' && $custEmail !== '' && strcasecmp($emailIn, $custEmail) === 0) {
        return true;
    }

    if ($phoneIn !== '' && $custPhone !== '') {
        $a = hof_order_track_digits($phoneIn);
        $b = hof_order_track_digits($custPhone);

        return $a !== '' && $a === $b;
    }

    return false;
}
