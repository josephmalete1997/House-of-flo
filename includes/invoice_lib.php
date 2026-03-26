<?php
declare(strict_types=1);

/** Assign INV-000001 style number after insert (invoice_number starts NULL for unique constraint). */
function hof_invoice_assign_number(PDO $pdo, int $invoiceId): string
{
    $num = 'INV-' . str_pad((string) $invoiceId, 6, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE invoices SET invoice_number = ? WHERE id = ?')->execute([$num, $invoiceId]);
    return $num;
}

/**
 * Create invoice from an existing order; copies line items.
 *
 * @throws RuntimeException on missing order
 */
function hof_create_invoice_from_order(PDO $pdo, int $orderId): int
{
    $existing = $pdo->prepare('SELECT id FROM invoices WHERE order_id = ? LIMIT 1');
    $existing->execute([$orderId]);
    $row = $existing->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return (int) $row['id'];
    }

    $o = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $o->execute([$orderId]);
    $order = $o->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $items->execute([$orderId]);
    $lines = $items->fetchAll(PDO::FETCH_ASSOC);
    if ($lines === []) {
        throw new RuntimeException('Order has no line items.');
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO invoices (invoice_number, order_id, customer_id, status, subtotal_cents, tax_cents, total_cents, notes)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, NULL)'
        );
        $st->execute([
            $orderId,
            (int) $order['customer_id'],
            'sent',
            (int) $order['subtotal_cents'],
            0,
            (int) $order['total_cents'],
        ]);
        $invoiceId = (int) $pdo->lastInsertId();
        hof_invoice_assign_number($pdo, $invoiceId);

        $ins = $pdo->prepare(
            'INSERT INTO invoice_lines (invoice_id, product_name, qty, unit_price_cents, line_total_cents) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($lines as $L) {
            $ins->execute([
                $invoiceId,
                (string) $L['product_name'],
                (int) $L['qty'],
                (int) $L['unit_price_cents'],
                (int) $L['line_total_cents'],
            ]);
        }
        $pdo->commit();
        return $invoiceId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Manual invoice (no order). Line items: product_name, qty, unit_price_cents; line total = qty × unit.
 *
 * @param list<array{product_name:string,qty:int,unit_price_cents:int}> $lines
 *
 * @throws RuntimeException on validation failure
 */
function hof_create_manual_invoice(PDO $pdo, int $customerId, array $lines, int $taxCents, ?string $notes, string $status): int
{
    $cust = $pdo->prepare('SELECT id FROM customers WHERE id = ?');
    $cust->execute([$customerId]);
    if (!$cust->fetch()) {
        throw new RuntimeException('Customer not found.');
    }

    $allowed = ['draft', 'sent', 'paid', 'cancelled'];
    if (!in_array($status, $allowed, true)) {
        $status = 'draft';
    }

    $subtotal = 0;
    $normLines = [];
    foreach ($lines as $L) {
        $name = trim((string) ($L['product_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $qty = max(1, min(999, (int) ($L['qty'] ?? 1)));
        $unit = max(0, (int) ($L['unit_price_cents'] ?? 0));
        if ($unit <= 0) {
            throw new RuntimeException('Each line needs a valid unit price.');
        }
        $lineTotal = $qty * $unit;
        $subtotal += $lineTotal;
        $normLines[] = [
            'product_name' => mb_substr($name, 0, 200),
            'qty' => $qty,
            'unit_price_cents' => $unit,
            'line_total_cents' => $lineTotal,
        ];
    }

    if ($normLines === []) {
        throw new RuntimeException('Add at least one line item with description and price.');
    }

    $taxCents = max(0, $taxCents);
    $total = $subtotal + $taxCents;

    $notesVal = ($notes !== null && $notes !== '') ? mb_substr($notes, 0, 8000) : null;

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO invoices (invoice_number, order_id, customer_id, status, subtotal_cents, tax_cents, total_cents, notes)
             VALUES (NULL, NULL, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$customerId, $status, $subtotal, $taxCents, $total, $notesVal]);
        $invoiceId = (int) $pdo->lastInsertId();
        hof_invoice_assign_number($pdo, $invoiceId);

        $ins = $pdo->prepare(
            'INSERT INTO invoice_lines (invoice_id, product_name, qty, unit_price_cents, line_total_cents) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($normLines as $line) {
            $ins->execute([
                $invoiceId,
                $line['product_name'],
                $line['qty'],
                $line['unit_price_cents'],
                $line['line_total_cents'],
            ]);
        }
        $pdo->commit();
        return $invoiceId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
