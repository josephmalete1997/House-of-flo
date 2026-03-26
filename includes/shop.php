<?php
declare(strict_types=1);

require_once __DIR__ . '/cart.php';

/**
 * @return list<array{product: array, qty: int, line_total_cents: int}>
 */
function hof_cart_lines(PDO $pdo): array
{
    $cart = hof_cart_get();
    if ($cart === []) {
        return [];
    }
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = array_map('intval', $ids);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND active = 1");
    $stmt->execute($types);
    $byId = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $byId[(int) $row['id']] = $row;
    }
    $out = [];
    foreach ($cart as $pid => $qty) {
        if (!isset($byId[$pid])) {
            continue;
        }
        $p = $byId[$pid];
        $price = (int) $p['price_cents'];
        $line = $qty * $price;
        $out[] = ['product' => $p, 'qty' => $qty, 'line_total_cents' => $line];
    }
    return $out;
}

function hof_cart_subtotal_cents(PDO $pdo): int
{
    $sum = 0;
    foreach (hof_cart_lines($pdo) as $line) {
        $sum += $line['line_total_cents'];
    }
    return $sum;
}
