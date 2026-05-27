<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // Validation
    if (strlen($username) < 3 || strlen($username) > 20)
        $errors[] = 'Username must be 3–20 characters.';

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username))
        $errors[] = 'Username can only contain letters, numbers, and underscores.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Please enter a valid email address.';

    if (strlen($password) < 8)
        $errors[] = 'Password must be at least 8 characters.';

    if ($password !== $confirm)
        $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        // Check duplicates
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Username or email is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);

            $userId = $pdo->lastInsertId();
            addNotification($pdo, $userId, 'Welcome to NightMarket! Your account is ready. Start by browsing the market or listing an item.');

            $success = 'Account created! You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — <?= SITE_NAME ?></title>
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
            <p class="auth-subtitle">Create your trader account</p>
        </div>

        <div class="auth-body">
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" data-auto-dismiss>
                    <?= htmlspecialchars($success) ?>
                    <br><a href="<?= SITE_URL ?>/login.php">Click here to log in</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="/SYSTEM/register.php">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control"
                           placeholder="Choose a username (3–20 chars)"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    <span class="form-hint">Letters, numbers, and underscores only.</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="your@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="At least 8 characters" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control"
                           placeholder="Repeat your password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Create Account
                </button>
            </form>
        </div>

        <div class="auth-footer">
            Already have an account? <a href="<?= SITE_URL ?>/login.php">Sign in</a>
        </div>
    </div>
</div>

<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
