<?php
// Shared helpers used by every page: database access, output escaping, flash messages.
date_default_timezone_set('Asia/Manila');
session_start();

function config(string $key)
{
    static $app = null;
    if ($app === null) {
        $app = require __DIR__ . '/../config/app.php';
    }
    return $app[$key];
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config/db.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec("SET time_zone = '+08:00'"); // same clock as PHP, so CURDATE() matches date()
    }
    return $pdo;
}

// Run a prepared statement. Every query in the app goes through here.
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r ?: null;
}

function val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

// Escape text for HTML output.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = [$type, $message];
}

function money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function post(string $key, $default = '')
{
    return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default;
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? 'selected' : '';
}

// Colored label for a status. Full class names are written out so Tailwind keeps them.
function badge(string $status): string
{
    $colors = [
        'Active' => 'bg-green-100 text-green-800', 'Inactive' => 'bg-slate-200 text-slate-600',
        'Draft' => 'bg-slate-200 text-slate-700', 'Pending Approval' => 'bg-amber-100 text-amber-800',
        'Approved' => 'bg-sky-100 text-sky-800', 'Sent to Supplier' => 'bg-indigo-100 text-indigo-800',
        'Confirmed' => 'bg-blue-100 text-blue-800', 'Partially Received' => 'bg-orange-100 text-orange-800',
        'Fully Received' => 'bg-teal-100 text-teal-800', 'Closed' => 'bg-green-100 text-green-800',
        'Rejected' => 'bg-red-100 text-red-800', 'Cancelled' => 'bg-red-100 text-red-800',
        'High' => 'bg-red-100 text-red-800', 'Medium' => 'bg-amber-100 text-amber-800', 'Low' => 'bg-green-100 text-green-800',
        'Compliant' => 'bg-green-100 text-green-800', 'Non-Compliant' => 'bg-red-100 text-red-800',
    ];
    return '<span class="badge ' . ($colors[$status] ?? 'bg-slate-100 text-slate-700') . '">' . e($status) . '</span>';
}
