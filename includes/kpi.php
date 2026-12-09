<?php
// Procurement KPIs. The pure functions take plain rows so tests/run.php can check them on fixed data.
require_once __DIR__ . '/po.php';

// Pure. Average days from PO creation to Fully Received. Rows: created_at, fully_received_at. Null when no rows.
function kpi_cycle_time(array $pos): ?float
{
    if (!$pos) {
        return null;
    }
    $days = 0;
    foreach ($pos as $p) {
        $days += round((strtotime(substr($p['fully_received_at'], 0, 10)) - strtotime(substr($p['created_at'], 0, 10))) / 86400);
    }
    return round($days / count($pos), 2);
}

// Pure. Compliant invoices ÷ invoices × 100. Rows: is_compliant.
function kpi_compliance_rate(array $invoices): ?float
{
    if (!$invoices) {
        return null;
    }
    $ok = count(array_filter($invoices, fn($i) => (int) $i['is_compliant'] === 1));
    return round($ok / count($invoices) * 100, 2);
}

// Pure. POs with any defective unit ÷ POs with any receipt × 100. Rows: one per PO with a receipt, column defective.
function kpi_defect_rate(array $pos): ?float
{
    if (!$pos) {
        return null;
    }
    $bad = count(array_filter($pos, fn($p) => (int) $p['defective'] > 0));
    return round($bad / count($pos) * 100, 2);
}

// Pure. Count of POs in each of the 10 statuses, zero-filled. Rows: status, n.
function kpi_status_counts(array $rows): array
{
    $counts = array_fill_keys(PO_STATUSES, 0);
    foreach ($rows as $r) {
        $counts[$r['status']] = (int) $r['n'];
    }
    return $counts;
}

// All four KPIs for a date range (Y-m-d) and an optional supplier (0 = all).
function kpi_report(string $from, string $to, int $supplier): array
{
    $f = [$from, $to, $supplier, $supplier];
    return [
        'cycle_time' => kpi_cycle_time(rows('SELECT created_at, fully_received_at FROM purchase_orders
            WHERE fully_received_at IS NOT NULL AND DATE(fully_received_at) BETWEEN ? AND ? AND (? = 0 OR supplier_id = ?)', $f)),
        'compliance' => kpi_compliance_rate(rows('SELECT si.is_compliant FROM supplier_invoices si
            JOIN purchase_orders po ON po.po_id = si.po_id
            WHERE si.invoice_date BETWEEN ? AND ? AND (? = 0 OR po.supplier_id = ?)', $f)),
        'defect_rate' => kpi_defect_rate(rows('SELECT r.po_id, SUM(ri.qty_defective) AS defective FROM receivings r
            JOIN receiving_items ri ON ri.receiving_id = r.receiving_id
            JOIN purchase_orders po ON po.po_id = r.po_id
            WHERE r.received_date BETWEEN ? AND ? AND (? = 0 OR po.supplier_id = ?) GROUP BY r.po_id', $f)),
        'status' => kpi_status_counts(rows('SELECT status, COUNT(*) AS n FROM purchase_orders
            WHERE DATE(created_at) BETWEEN ? AND ? AND (? = 0 OR supplier_id = ?) GROUP BY status', $f)),
    ];
}
