<?php
declare(strict_types=1);

const HOF_POS_CART_KEY = 'hof_pos_cart';

/** @return array<int, int> product_id => qty */
function hof_pos_cart_get(): array
{
    if (!isset($_SESSION[HOF_POS_CART_KEY]) || !is_array($_SESSION[HOF_POS_CART_KEY])) {
        return [];
    }
    $out = [];
    foreach ($_SESSION[HOF_POS_CART_KEY] as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($pid > 0 && $qty > 0) {
            $out[$pid] = $qty;
        }
    }

    return $out;
}

function hof_pos_cart_set(int $productId, int $qty): void
{
    if ($productId <= 0) {
        return;
    }
    if (!isset($_SESSION[HOF_POS_CART_KEY]) || !is_array($_SESSION[HOF_POS_CART_KEY])) {
        $_SESSION[HOF_POS_CART_KEY] = [];
    }
    if ($qty <= 0) {
        unset($_SESSION[HOF_POS_CART_KEY][$productId]);

        return;
    }
    $_SESSION[HOF_POS_CART_KEY][$productId] = min(999, $qty);
}

function hof_pos_cart_add(int $productId, int $qty = 1): void
{
    $cur = hof_pos_cart_get();
    $q = ($cur[$productId] ?? 0) + $qty;
    hof_pos_cart_set($productId, $q);
}

function hof_pos_cart_clear(): void
{
    $_SESSION[HOF_POS_CART_KEY] = [];
}

/**
 * @return list<array{product: array<string, mixed>, qty: int, line_total_cents: int}>
 */
function hof_pos_cart_lines(PDO $pdo): array
{
    $cart = hof_pos_cart_get();
    if ($cart === []) {
        return [];
    }
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND active = 1");
    $stmt->execute(array_map('intval', $ids));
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

function hof_pos_cart_subtotal_cents(PDO $pdo): int
{
    $sum = 0;
    foreach (hof_pos_cart_lines($pdo) as $line) {
        $sum += $line['line_total_cents'];
    }

    return $sum;
}
