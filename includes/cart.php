<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const HOF_CART_KEY = 'hof_cart';

function hof_cart_bootstrap(): void
{
    hof_session_start();
}

/** @return array<int, int> product_id => qty */
function hof_cart_get(): array
{
    if (!isset($_SESSION[HOF_CART_KEY]) || !is_array($_SESSION[HOF_CART_KEY])) {
        return [];
    }
    $out = [];
    foreach ($_SESSION[HOF_CART_KEY] as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($pid > 0 && $qty > 0) {
            $out[$pid] = $qty;
        }
    }
    return $out;
}

function hof_cart_count(): int
{
    $n = 0;
    foreach (hof_cart_get() as $qty) {
        $n += $qty;
    }
    return $n;
}

function hof_cart_set(int $productId, int $qty): void
{
    if ($productId <= 0) {
        return;
    }
    if (!isset($_SESSION[HOF_CART_KEY]) || !is_array($_SESSION[HOF_CART_KEY])) {
        $_SESSION[HOF_CART_KEY] = [];
    }
    if ($qty <= 0) {
        unset($_SESSION[HOF_CART_KEY][$productId]);
        return;
    }
    $_SESSION[HOF_CART_KEY][$productId] = min(999, $qty);
}

function hof_cart_add(int $productId, int $qty = 1): void
{
    $cur = hof_cart_get();
    $q = ($cur[$productId] ?? 0) + $qty;
    hof_cart_set($productId, $q);
}

function hof_cart_clear(): void
{
    $_SESSION[HOF_CART_KEY] = [];
}
