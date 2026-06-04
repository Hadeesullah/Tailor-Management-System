<?php
require_once __DIR__ . '/auth.php';
require_login();

$current = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'dashboard.php'    => ['Dashboard', 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'],
    'customers.php'    => ['Customers', 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z'],
    'measurements.php' => ['Measurements', 'M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zM5 16H3V8h2v3h2V8h2v8H7v-3H5v3zm14 0h-8V8h8v8z'],
    'orders.php'       => ['Orders', 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14H7v-2h5v2zm5-4H7v-2h10v2zm0-4H7V7h10v2z'],
    'staff.php'        => ['Staff / Tailors', 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'],
    'fabrics.php'      => ['Fabrics', 'M12 2C9.24 2 7 4.24 7 7v3H5v12h14V10h-2V7c0-2.76-2.24-5-5-5zm3 8H9V7c0-1.66 1.34-3 3-3s3 1.34 3 3v3z'],
    'reports.php'      => ['Reports', 'M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z'],
];
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-icon">&#9986;</span>
            <span class="brand-text">Tailor<strong>MS</strong></span>
        </div>
        <nav class="nav">
            <?php foreach ($nav as $file => [$label, $icon]): ?>
                <a href="<?= e(url($file)) ?>" class="nav-link <?= $current === $file ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" class="nav-icon"><path d="<?= $icon ?>"/></svg>
                    <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">&#9776;</button>
            <h1 class="page-title"><?= e($pageTitle ?? APP_NAME) ?></h1>
            <div class="user-box">
                <span class="user-name"><?= e($user['name']) ?></span>
                <span class="user-role"><?= e(ucfirst($user['role'])) ?></span>
                <a class="btn btn-sm btn-outline" href="<?= e(url('logout.php')) ?>">Logout</a>
            </div>
        </header>

        <main class="content">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
