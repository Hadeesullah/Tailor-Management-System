<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = post('email');
    $password = post('password');

    if ($email === '' || $password === '') {
        set_flash('error', 'Email and password are required.');
    } elseif (attempt_login($email, $password)) {
        set_flash('success', 'Welcome back!');
        redirect('dashboard.php');
    } else {
        set_flash('error', 'Invalid credentials. Please try again.');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &middot; <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="login-page">
    <form class="login-card" method="post" action="<?= e(url('login.php')) ?>">
        <div class="brand"><span class="brand-icon">&#9986;</span> <span class="brand-text">Tailor<strong>MS</strong></span></div>
        <h1>Admin Login</h1>
        <p class="sub">Sign in to manage your tailoring business</p>

        <?php foreach (get_flashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="admin@tailor.test" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn">Sign In</button>

        <div class="login-hint">
            Demo login &mdash; <strong>admin@tailor.test</strong> / <strong>admin123</strong>
        </div>
    </form>
</div>
</body>
</html>
