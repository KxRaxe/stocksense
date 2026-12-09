<?php
// One purchase order: items, status actions, receiving, supplier invoice, and status history.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/po.php';
$me = require_role('Inventory Staff');

$id = (int) ($_GET['id'] ?? 0);
$po = row('SELECT po.*, s.supplier_name, s.contact_person, s.phone, s.email, s.address, c.full_name AS created_name, a.full_name AS approved_name
           FROM purchase_orders po JOIN suppliers s ON s.supplier_id = po.supplier_id
           JOIN users c ON c.user_id = po.created_by LEFT JOIN users a ON a.user_id = po.approved_by
           WHERE po.po_id = ?', [$id]);
if (!$po) {
    flash('Purchase order not found.', 'error');
    redirect('purchase_orders.php');
}

// Who may press each status button. Partially/Fully Received are set by receiving only.
$button_role = ['Approved' => 'Owner', 'Rejected' => 'Owner'];
$labels = ['Pending Approval' => 'Submit for Approval', 'Approved' => 'Approve', 'Rejected' => 'Reject',
           'Sent to Supplier' => 'Mark as Sent to Supplier', 'Confirmed' => 'Mark as Confirmed by Supplier',
           'Closed' => 'Close PO', 'Cancelled' => 'Cancel PO'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    try {
        db()->beginTransaction();
        if ($action === 'status') {
            $to = post('to');
            if (in_array($to, PO_AUTO_STATUSES, true)) {
                throw new RuntimeException('That status is set by recording a delivery.');
            }
            require_role($button_role[$to] ?? 'Manager');
            change_status($id, $to, $me['user_id'], post('remarks'));
            $msg = "Purchase order is now $to.";
        } elseif ($action === 'receive') {
            $lines = [];
            foreach ((array) post('received', []) as $item_id => $qty) {
                $lines[(int) $item_id] = [(int) $qty, (int) ($_POST['defective'][$item_id] ?? 0), (string) ($_POST['reason'][$item_id] ?? '')];
            }
            $date = post('received_date');
            if (!strtotime($date) || $date > date('Y-m-d')) {
                throw new RuntimeException('Enter a valid delivery date that is not in the future.');
            }
            receive_po($id, $lines, $me['user_id'], $date, post('remarks'));
            $msg = 'Delivery recorded and stock updated.';
        } elseif ($action === 'invoice') {
            require_role('Manager');
            $ok = record_invoice($id, post('invoice_number'), post('invoice_date'), (float) post('invoice_amount'), $me['user_id'], post('remarks'));
            $msg = $ok ? 'Invoice recorded. It matches the received amount (compliant).' : 'Invoice recorded but flagged NON-COMPLIANT: it does not match the received amount.';
        } else {
            throw new RuntimeException('Unknown action.');
        }
        db()->commit();
        flash($msg);
    } catch (RuntimeException $ex) {
        db()->rollBack();
        flash($ex->getMessage(), 'error');
    }
    redirect("po_view.php?id=$id");
}

$items = rows('SELECT i.*, p.sku, p.product_name, p.unit FROM purchase_order_items i JOIN products p ON p.product_id = i.product_id WHERE i.po_id = ?', [$id]);
$history = rows('SELECT h.*, u.full_name FROM po_status_history h JOIN users u ON u.user_id = h.changed_by WHERE h.po_id = ? ORDER BY h.history_id', [$id]);
$receipts = rows('SELECT r.received_date, r.remarks, u.full_name, p.sku, ri.qty_received, ri.qty_defective, ri.defect_reason
                  FROM receivings r JOIN receiving_items ri ON ri.receiving_id = r.receiving_id
                  JOIN purchase_order_items i ON i.po_item_id = ri.po_item_id JOIN products p ON p.product_id = i.product_id
                  JOIN users u ON u.user_id = r.received_by WHERE r.po_id = ? ORDER BY r.receiving_id, p.sku', [$id]);
$invoice = row('SELECT * FROM supplier_invoices WHERE po_id = ?', [$id]);

$buttons = [];
foreach (PO_TRANSITIONS[$po['status']] as $to) {
    if (!in_array($to, PO_AUTO_STATUSES, true) && has_role($button_role[$to] ?? 'Manager')) {
        $buttons[] = $to;
    }
}
$can_receive = in_array($po['status'], ['Confirmed', 'Partially Received'], true);
$can_invoice = !$invoice && in_array($po['status'], PO_AUTO_STATUSES, true) && has_role('Manager');

$title = 'Purchase Order ' . $po['po_number'];
require __DIR__ . '/includes/header.php';
?>
<div class="no-print mb-4 flex gap-2">
  <a class="btn btn-light" href="purchase_orders.php">Back to list</a>
  <button type="button" class="btn btn-light" onclick="window.print()">Print</button>
</div>

<div class="grid gap-4 lg:grid-cols-3">
  <div class="card overflow-x-auto lg:col-span-2">
    <div class="mb-4 flex flex-wrap justify-between gap-4 text-sm">
      <div>
        <div class="label">Supplier</div>
        <div class="font-medium"><?= e($po['supplier_name']) ?></div>
        <div class="text-slate-600"><?= e($po['contact_person']) ?> <?= e($po['phone']) ?> <?= e($po['email']) ?></div>
        <div class="text-slate-600"><?= e($po['address']) ?></div>
      </div>
      <div class="text-right">
        <div><?= badge($po['status']) ?></div>
        <div class="mt-1">Order date: <?= e($po['order_date']) ?></div>
        <div>Expected: <?= e($po['expected_date'] ?? '—') ?></div>
        <div>Created by: <?= e($po['created_name']) ?></div>
        <?php if ($po['approved_name']): ?><div>Approved by: <?= e($po['approved_name']) ?></div><?php endif; ?>
      </div>
    </div>
    <table class="table">
      <tr><th>SKU</th><th>Product</th><th class="text-right">Ordered</th><th class="text-right">Unit cost</th><th class="text-right">Amount</th><th class="text-right">Received</th><th class="text-right">Defective</th></tr>
      <?php foreach ($items as $i): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($i['sku']) ?></td>
        <td><?= e($i['product_name']) ?></td>
        <td class="text-right"><?= (int) $i['qty_ordered'] ?> <?= e($i['unit']) ?></td>
        <td class="text-right"><?= money($i['unit_cost']) ?></td>
        <td class="text-right"><?= money($i['qty_ordered'] * $i['unit_cost']) ?></td>
        <td class="text-right"><?= (int) $i['qty_received'] ?></td>
        <td class="text-right <?= $i['qty_defective'] ? 'text-red-700' : '' ?>"><?= (int) $i['qty_defective'] ?></td>
      </tr>
      <?php endforeach; ?>
      <tr><td colspan="4" class="text-right font-semibold">Total</td><td class="text-right font-semibold"><?= money($po['total_amount']) ?></td><td colspan="2"></td></tr>
    </table>
    <?php if ($po['remarks']): ?><p class="mt-3 text-sm text-slate-600">Remarks: <?= e($po['remarks']) ?></p><?php endif; ?>
  </div>

  <div class="no-print space-y-4">
    <?php if ($buttons): ?>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="action" value="status">
      <h2 class="mb-3 font-semibold">Actions</h2>
      <label class="label">Remarks (required to reject)</label>
      <input class="input mb-3" name="remarks">
      <div class="flex flex-wrap gap-2">
        <?php foreach ($buttons as $to): ?>
          <button name="to" value="<?= e($to) ?>" class="btn <?= in_array($to, ['Rejected', 'Cancelled'], true) ? 'btn-danger' : '' ?>"
            <?= in_array($to, ['Rejected', 'Cancelled'], true) ? 'data-confirm="' . e($labels[$to]) . '? This cannot be undone."' : '' ?>><?= e($labels[$to]) ?></button>
        <?php endforeach; ?>
      </div>
      <?php if ($po['status'] === 'Fully Received' && !$invoice): ?><p class="mt-2 text-xs text-slate-500">Record the supplier invoice before closing.</p><?php endif; ?>
    </form>
    <?php elseif ($po['status'] === 'Pending Approval'): ?>
    <div class="card text-sm text-slate-600">Waiting for the Owner's approval.</div>
    <?php endif; ?>

    <?php if ($invoice): ?>
    <div class="card text-sm">
      <h2 class="mb-2 font-semibold">Supplier invoice</h2>
      <div>Invoice no.: <?= e($invoice['invoice_number']) ?> (<?= e($invoice['invoice_date']) ?>)</div>
      <div>Invoice amount: <?= money($invoice['invoice_amount']) ?></div>
      <div>Expected amount: <?= money($invoice['expected_amount']) ?></div>
      <div class="mt-2"><?= badge($invoice['is_compliant'] ? 'Compliant' : 'Non-Compliant') ?></div>
      <?php if ($invoice['remarks']): ?><div class="mt-1 text-slate-600"><?= e($invoice['remarks']) ?></div><?php endif; ?>
    </div>
    <?php elseif ($can_invoice): ?>
    <form method="post" class="card">
      <?= csrf_field() ?><input type="hidden" name="action" value="invoice">
      <h2 class="mb-3 font-semibold">Record supplier invoice</h2>
      <label class="label">Invoice number</label><input class="input mb-3" name="invoice_number" required>
      <label class="label">Invoice date</label><input class="input mb-3" type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required>
      <label class="label">Invoice amount</label><input class="input mb-3" type="number" step="0.01" min="0" name="invoice_amount" required>
      <label class="label">Remarks</label><input class="input mb-3" name="remarks">
      <p class="mb-3 text-xs text-slate-500">Expected: <?= money(invoice_expected_amount($items)) ?> (received minus defective, times unit cost). Within ₱<?= number_format(config('invoice_tolerance'), 2) ?> counts as compliant.</p>
      <button class="btn">Save invoice</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($can_receive): ?>
  <form method="post" class="no-print card lg:col-span-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="receive">
    <h2 class="mb-3 font-semibold">Receive delivery</h2>
    <table class="table">
      <tr><th>Product</th><th class="text-right">Still to receive</th><th class="w-32">Received now</th><th class="w-32">Defective</th><th class="w-40">Defect reason</th></tr>
      <?php foreach ($items as $i): $left = $i['qty_ordered'] - $i['qty_received']; ?>
      <tr>
        <td><?= e($i['sku'] . ' · ' . $i['product_name']) ?></td>
        <td class="text-right"><?= $left ?></td>
        <td><input class="input" type="number" min="0" max="<?= $left ?>" name="received[<?= $i['po_item_id'] ?>]" value="<?= $left ?>" <?= $left ? '' : 'readonly' ?>></td>
        <td><input class="input" type="number" min="0" name="defective[<?= $i['po_item_id'] ?>]" value="0" <?= $left ? '' : 'readonly' ?>></td>
        <td><select class="input" name="reason[<?= $i['po_item_id'] ?>]"><option value="">None</option><?php foreach (DEFECT_REASONS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div class="mt-3 flex flex-wrap items-end gap-3">
      <div><label class="label">Delivery date</label><input class="input" type="date" name="received_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
      <div class="flex-1"><label class="label">Remarks</label><input class="input" name="remarks" placeholder="e.g. DR number"></div>
      <button class="btn">Record delivery</button>
    </div>
    <p class="mt-2 text-xs text-slate-500">Received minus defective is added to stock. Defective units are not stocked.</p>
  </form>
  <?php endif; ?>

  <?php if ($receipts): ?>
  <div class="card overflow-x-auto lg:col-span-3">
    <h2 class="mb-3 font-semibold">Deliveries</h2>
    <table class="table">
      <tr><th>Date</th><th>SKU</th><th class="text-right">Received</th><th class="text-right">Defective</th><th>Reason</th><th>Received by</th><th>Remarks</th></tr>
      <?php foreach ($receipts as $r): ?>
      <tr><td><?= e($r['received_date']) ?></td><td class="font-mono text-xs"><?= e($r['sku']) ?></td><td class="text-right"><?= (int) $r['qty_received'] ?></td>
          <td class="text-right"><?= (int) $r['qty_defective'] ?></td><td><?= e($r['defect_reason'] ?? '') ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['remarks']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>

  <div class="card overflow-x-auto lg:col-span-3">
    <h2 class="mb-3 font-semibold">Status history</h2>
    <table class="table">
      <tr><th>Date</th><th>From</th><th>To</th><th>By</th><th>Remarks</th></tr>
      <?php foreach ($history as $h): ?>
      <tr><td class="whitespace-nowrap"><?= e(date('M j, Y g:i A', strtotime($h['changed_at']))) ?></td><td><?= $h['old_status'] ? badge($h['old_status']) : '—' ?></td>
          <td><?= badge($h['new_status']) ?></td><td><?= e($h['full_name']) ?></td><td><?= e($h['remarks']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
