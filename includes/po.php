<?php
// Purchase order rules: the status workflow, receiving, and invoice compliance.
// Every status change goes through change_status(), which also writes po_status_history.
// The functions marked "pure" use no database, so tests/run.php can check them directly.

const PO_STATUSES = ['Draft', 'Pending Approval', 'Approved', 'Sent to Supplier', 'Confirmed',
                     'Partially Received', 'Fully Received', 'Closed', 'Rejected', 'Cancelled'];

// Which statuses each status may move to. Rejected, Cancelled, and Closed are final.
const PO_TRANSITIONS = [
    'Draft'              => ['Pending Approval', 'Cancelled'],
    'Pending Approval'   => ['Approved', 'Rejected'],                    // Owner only
    'Approved'           => ['Sent to Supplier', 'Cancelled'],
    'Sent to Supplier'   => ['Confirmed', 'Cancelled'],
    'Confirmed'          => ['Partially Received', 'Fully Received'],    // set by receiving
    'Partially Received' => ['Partially Received', 'Fully Received'],    // set by receiving
    'Fully Received'     => ['Closed'],                                  // needs an invoice
    'Closed'             => [],
    'Rejected'           => [],
    'Cancelled'          => [],
];

// Set automatically when a delivery is recorded, never by a button.
const PO_AUTO_STATUSES = ['Partially Received', 'Fully Received'];

// Statuses whose unreceived quantity counts as "on order".
const PO_OPEN_STATUSES = ['Approved', 'Sent to Supplier', 'Confirmed', 'Partially Received'];

const DEFECT_REASONS = ['Damaged', 'Wrong Item', 'Expired', 'Other'];

// Pure.
function po_can_transition(string $from, string $to): bool
{
    return in_array($to, PO_TRANSITIONS[$from] ?? [], true);
}

// Pure. Fully Received once every item's ordered quantity has arrived (defective units included).
function po_status_after_receiving(array $items): string
{
    foreach ($items as $i) {
        if ($i['qty_received'] < $i['qty_ordered']) {
            return 'Partially Received';
        }
    }
    return 'Fully Received';
}

// Pure. What the supplier should bill: accepted units (received minus defective) times unit cost.
function invoice_expected_amount(array $items): float
{
    $sum = 0;
    foreach ($items as $i) {
        $sum += ($i['qty_received'] - $i['qty_defective']) * $i['unit_cost'];
    }
    return round($sum, 2);
}

// Pure. Compliant when the invoice is within the tolerance (default ₱1.00) of the expected amount.
function invoice_is_compliant(float $amount, float $expected, float $tolerance = 1.00): bool
{
    return round(abs($amount - $expected), 2) <= $tolerance;
}

// Move a PO to a new status. Call inside a transaction. Throws RuntimeException if the move is not allowed.
function change_status(int $po_id, string $to, int $user_id, string $remarks = ''): void
{
    $po = row('SELECT status FROM purchase_orders WHERE po_id = ? FOR UPDATE', [$po_id]);
    if (!$po) {
        throw new RuntimeException('Purchase order not found.');
    }
    $from = $po['status'];
    if (!po_can_transition($from, $to)) {
        throw new RuntimeException("A purchase order that is $from cannot be changed to $to.");
    }
    if ($to === 'Rejected' && $remarks === '') {
        throw new RuntimeException('Give a reason for rejecting the purchase order.');
    }
    if ($to === 'Pending Approval' && !val('SELECT COUNT(*) FROM purchase_order_items WHERE po_id = ?', [$po_id])) {
        throw new RuntimeException('Add at least one item before submitting.');
    }
    if ($to === 'Closed' && !val('SELECT COUNT(*) FROM supplier_invoices WHERE po_id = ?', [$po_id])) {
        throw new RuntimeException('Record the supplier invoice before closing the purchase order.');
    }
    if ($from === $to) {
        return; // another partial delivery: status stays the same
    }

    $set = 'status = ?';
    $params = [$to];
    if ($to === 'Approved') {
        $set .= ', approved_by = ?, approved_at = NOW()';
        $params[] = $user_id;
    } elseif ($to === 'Fully Received') {
        $set .= ', fully_received_at = NOW()';
    } elseif ($to === 'Closed') {
        $set .= ', closed_at = NOW()';
    }
    $params[] = $po_id;
    q("UPDATE purchase_orders SET $set WHERE po_id = ?", $params);
    q('INSERT INTO po_status_history (po_id, old_status, new_status, changed_by, remarks) VALUES (?, ?, ?, ?, ?)',
        [$po_id, $from, $to, $user_id, $remarks]);
}

// Create a Draft PO. $items is a list of [product_id, qty, unit_cost]. Returns the new po_id.
function create_po(int $supplier_id, array $items, int $user_id, ?string $expected_date = null, string $remarks = ''): int
{
    if (!$items) {
        throw new RuntimeException('Add at least one item.');
    }
    $total = 0;
    foreach ($items as [$product_id, $qty, $cost]) {
        if ($qty < 1 || $cost < 0) {
            throw new RuntimeException('Each item needs a quantity of at least 1 and a cost of zero or more.');
        }
        $total += $qty * $cost;
    }
    q('INSERT INTO purchase_orders (po_number, supplier_id, order_date, expected_date, total_amount, created_by, remarks) VALUES (?, ?, CURDATE(), ?, ?, ?, ?)',
        [uniqid('NEW'), $supplier_id, $expected_date ?: null, $total, $user_id, $remarks]);
    $po_id = (int) db()->lastInsertId();
    q('UPDATE purchase_orders SET po_number = ? WHERE po_id = ?', [sprintf('PO-%05d', $po_id), $po_id]);
    foreach ($items as [$product_id, $qty, $cost]) {
        q('INSERT INTO purchase_order_items (po_id, product_id, qty_ordered, unit_cost) VALUES (?, ?, ?, ?)', [$po_id, $product_id, $qty, $cost]);
    }
    q("INSERT INTO po_status_history (po_id, old_status, new_status, changed_by, remarks) VALUES (?, NULL, 'Draft', ?, 'Created')", [$po_id, $user_id]);
    return $po_id;
}

// Record a delivery. $lines maps po_item_id => [received, defective, reason].
// Accepted units go into stock; the PO becomes Partially or Fully Received. Call inside a transaction.
function receive_po(int $po_id, array $lines, int $user_id, string $date, string $remarks = ''): void
{
    $po = row('SELECT * FROM purchase_orders WHERE po_id = ? FOR UPDATE', [$po_id]);
    if (!$po || !in_array($po['status'], ['Confirmed', 'Partially Received'], true)) {
        throw new RuntimeException('Only a Confirmed or Partially Received purchase order can receive deliveries.');
    }
    $items = [];
    foreach (rows('SELECT * FROM purchase_order_items WHERE po_id = ?', [$po_id]) as $i) {
        $items[$i['po_item_id']] = $i;
    }
    $any = false;
    foreach ($lines as $item_id => [$received, $defective, $reason]) {
        $i = $items[$item_id] ?? null;
        if (!$i) {
            throw new RuntimeException('Unknown purchase order item.');
        }
        $remaining = $i['qty_ordered'] - $i['qty_received'];
        if ($received < 0 || $received > $remaining) {
            throw new RuntimeException("Received quantity must be between 0 and $remaining for each item.");
        }
        if ($defective < 0 || $defective > $received) {
            throw new RuntimeException('Defective quantity cannot be more than the received quantity.');
        }
        if ($defective > 0 && !in_array($reason, DEFECT_REASONS, true)) {
            throw new RuntimeException('Choose a defect reason for items with defective units.');
        }
        $any = $any || $received > 0;
    }
    if (!$any) {
        throw new RuntimeException('Enter a received quantity for at least one item.');
    }

    q('INSERT INTO receivings (po_id, received_date, received_by, remarks) VALUES (?, ?, ?, ?)', [$po_id, $date, $user_id, $remarks]);
    $receiving_id = db()->lastInsertId();
    foreach ($lines as $item_id => [$received, $defective, $reason]) {
        if ($received === 0) {
            continue;
        }
        $i = $items[$item_id];
        q('INSERT INTO receiving_items (receiving_id, po_item_id, qty_received, qty_defective, defect_reason) VALUES (?, ?, ?, ?, ?)',
            [$receiving_id, $item_id, $received, $defective, $defective > 0 ? $reason : null]);
        q('UPDATE purchase_order_items SET qty_received = qty_received + ?, qty_defective = qty_defective + ? WHERE po_item_id = ?',
            [$received, $defective, $item_id]);
        $accepted = $received - $defective;
        if ($accepted > 0) {
            q('UPDATE products SET stock_on_hand = stock_on_hand + ? WHERE product_id = ?', [$accepted, $i['product_id']]);
            q("INSERT INTO stock_movements (product_id, movement_type, quantity, reference_no, remarks, user_id) VALUES (?, 'Receiving', ?, ?, ?, ?)",
                [$i['product_id'], $accepted, $po['po_number'], $defective ? "$defective defective not stocked" : '', $user_id]);
        }
        $items[$item_id]['qty_received'] += $received;
    }
    change_status($po_id, po_status_after_receiving($items), $user_id, 'Delivery recorded');
}

// Record the supplier's invoice and check it against what was received. Returns true when compliant.
function record_invoice(int $po_id, string $number, string $date, float $amount, int $user_id, string $remarks = ''): bool
{
    $po = row('SELECT status FROM purchase_orders WHERE po_id = ?', [$po_id]);
    if (!$po || !in_array($po['status'], PO_AUTO_STATUSES, true)) {
        throw new RuntimeException('An invoice can be recorded only after items are received.');
    }
    if (val('SELECT COUNT(*) FROM supplier_invoices WHERE po_id = ?', [$po_id])) {
        throw new RuntimeException('This purchase order already has an invoice.');
    }
    if ($number === '' || !strtotime($date) || $amount < 0) {
        throw new RuntimeException('Enter the invoice number, date, and amount.');
    }
    $expected = invoice_expected_amount(rows('SELECT * FROM purchase_order_items WHERE po_id = ?', [$po_id]));
    $ok = invoice_is_compliant($amount, $expected, config('invoice_tolerance'));
    q('INSERT INTO supplier_invoices (po_id, invoice_number, invoice_date, invoice_amount, expected_amount, is_compliant, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$po_id, $number, $date, $amount, $expected, $ok ? 1 : 0, $remarks, $user_id]);
    return $ok;
}
