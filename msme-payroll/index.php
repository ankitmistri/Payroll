<?php
require_once __DIR__ . '/includes/helpers.php';
$error = flash('error');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <section class="login-form">
            <div class="auth-card">
                <div class="login-brand login-brand-card">
                    <div class="login-brand-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <div class="login-brand-text">
                        <small>TANGY</small>
                        <strong>PAY</strong>
                    </div>
                </div>
                <div class="auth-progress" aria-hidden="true">
                    <span class="active"></span>
                    <span></span>
                </div>
                <h2>Login to Dashboard</h2>
                <p class="kpi-note">Hello there, Let's get started.</p>
                <?php if ($error): ?>
                    <div class="alert danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form action="auth/login.php" method="post" class="grid login-auth-form">
                    <div>
                        <label>Email ID Or Mobile Number</label>
                        <input type="text" name="username" placeholder="Enter Email ID Or Mobile Number" required>
                    </div>
                    <div>
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Enter Password" required>
                    </div>
                    <button type="submit">Next</button>
                </form>
                
                <div class="login-policy-links">
                    <a href="#">Terms &amp; Condition</a>
                    <span>|</span>
                    <a href="#">Privacy Policy</a>
                </div>
                <div class="login-note">
                    Demo admin: <b>admin</b> / <b>admin123</b><br>
                    Demo employee: <b>emp001</b> / <b>employee123</b>
                </div>
            </div>
        </section>
    </div>
</div>
</body>
</html>
