<?php
// Login session, role checks, and CSRF protection. Every page requires this file first.
require_once __DIR__ . '/functions.php';

// Two roles, as in a typical SME: the Owner runs the store and can do everything; Inventory Staff handle stock and sales.
const ROLE_LEVELS = ['Inventory Staff' => 1, 'Owner' => 2];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Every POST must carry the session's CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Your session expired. Go back, refresh the page, and try again.');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

// The logged-in user, reloaded on each request so a deactivated account is logged out at once.
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = empty($_SESSION['user_id']) ? null
            : row("SELECT * FROM users WHERE user_id = ? AND status = 'Active'", [$_SESSION['user_id']]);
    }
    return $user;
}

function has_role(string $role): bool
{
    $u = current_user();
    return $u !== null && ROLE_LEVELS[$u['role']] >= ROLE_LEVELS[$role];
}

// Put at the top of every page: sends guests to the login page and wrong roles to a 403 page.
function require_role(string $role): array
{
    $u = current_user();
    if ($u === null) {
        redirect('login.php');
    }
    if (!has_role($role)) {
        http_response_code(403);
        $title = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<div class="card max-w-lg"><h2 class="text-lg font-semibold">403: Access denied</h2>'
            . '<p class="mt-2 text-sm text-slate-600">Your role (' . e($u['role']) . ') cannot open this page.</p>'
            . '<a class="btn mt-4" href="dashboard.php">Back to Dashboard</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $u;
}
