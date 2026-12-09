<?php
// Page top: <head>, sidebar, and flash message. Set $title before including this file.
$user = current_user();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? '') ?> | <?= e(config('app_name')) ?></title>
<link rel="stylesheet" href="assets/css/app.css">
<link rel="icon" href="assets/img/logo.svg">
</head>
<body class="bg-slate-100 text-slate-800">
<?php if ($user): ?>
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="ml-60 min-h-screen p-6">
  <div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-slate-900"><?= e($title ?? '') ?></h1>
    <span class="no-print text-sm text-slate-500"><?= e($user['full_name']) ?> &middot; <?= e($user['role']) ?></span>
  </div>
<?php else: ?>
<main class="flex min-h-screen items-center justify-center p-6">
<?php endif; ?>
<?php if ($flash): ?>
  <div class="no-print mb-4 rounded border px-4 py-2 text-sm <?= $flash[0] === 'error' ? 'border-red-300 bg-red-50 text-red-800' : 'border-green-300 bg-green-50 text-green-800' ?>"><?= e($flash[1]) ?></div>
<?php endif; ?>
