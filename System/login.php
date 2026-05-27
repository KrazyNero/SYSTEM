<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['user_role']    = $user['role'];
            $_SESSION['user_balance'] = $user['balance'];

            $redirect = $_GET['redirect'] ?? ($user['role'] === 'admin' ? 'admin/' : 'dashboard.php');
            header('Location: ' . SITE_URL . '/' . $redirect);
            exit;
        } else {
            $error = 'Invalid credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="/SYSTEM/assets/css/style.css">
    <link href="[fonts.googleapis.com](https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Oxanium:wght@400;600;700;800&display=swap)" rel="stylesheet">
</head>
<body>
<div class="scanlines"></div>
<div class="noise"></div>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">NIGHT<span style="color:var(--accent-red)">MARKET</span></div>
            <p class="auth-subtitle">Sign in to your trader account</p>
        </div>

        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert alert-error" data-auto-dismiss><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/SYSTEM/login.php">
                <div class="form-group">
                    <label class="form-label">Username or Email</label>
                    <input type="text" name="identifier" class="form-control"
                           placeholder="Enter username or email"
                           value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Sign In
                </button>
            </form>
        </div>

        <div class="auth-footer">
            Don't have an account? <a href="/SYSTEM/register.php">Create one</a>
        </div>
    </div>
</div>

<script src="/SYSTEM/assets/js/main.js"></script>
</body>
</html>
