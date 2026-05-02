<?php
session_start();
require_once __DIR__ . '/config/auth.php';

// Redirect ke index jika sudah login
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $result = login($username, $password);
    
    if ($result['success']) {
        header('Location: index.php');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - Manajemen Keuangan</title>
    <link rel="stylesheet" href="assets/styles.css" />
</head>
<body class="page-login">
    <div class="auth-shell">
        <div class="auth-card">
            <h1>Masuk</h1>
            <p>Masuk dengan akun Anda untuk mengakses aplikasi.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" class="auth-form" id="loginForm">
                <label>Username</label>
                <input type="text" name="username" required />

                <label>Password</label>
                <input type="password" name="password" required />

                <button type="submit" class="btn btn-primary">Login</button>
            </form>

            <div style="margin-top: 20px; padding: 15px; background: #f0f0f0; border-radius: 5px; font-size: 12px;">
                <p><strong>Demo Account:</strong></p>
                <p>Admin - Username: <code>admin</code>, Password: <code>admin123</code></p>
                <p>User - Username: <code>user1</code>, Password: <code>user123</code></p>
            </div>
        </div>
    </div>
</body>
</html>
