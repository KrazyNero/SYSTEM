<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user    = currentUser();
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $method = $_POST['method'] ?? '';

    if ($amount < 50) {
        $error = 'Minimum top-up amount is PHP 50.';
    } elseif (!in_array($method, ['gcash','paypal'])) {
        $error = 'Please select a payment method.';
    } else {
        // In production: initiate actual payment flow here
        // For demo: simulate successful top-up
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")->execute([$amount, $user['id']]);
        addNotification($pdo, $user['id'], "Wallet topped up by PHP ".number_format($amount, 2)." via ".strtoupper($method).".");
        refreshSession($pdo, $user['id']);
        $user = currentUser();
        $success = 'PHP ' . number_format($amount, 2) . ' has been added to your wallet.';
    }
}

include 'includes/header.php';
?>

<div class="container page-content">
    <div style="max-width:520px;margin:0 auto">

        <div class="section-header">
            <h1 class="section-title">Top Up Wallet</h1>
        </div>

        <div class="card" style="margin-bottom:20px">
            <div class="card-body" style="text-align:center">
                <p style="font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Current Balance</p>
                <p style="font-family:var(--font-display);font-size:40px;font-weight:800;color:var(--accent-gold)">
                    PHP <?= number_format($user['balance'], 2) ?>
                </p>
            </div>
        </div>

        <?php if ($error):   ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header"><span class="card-title">Add Funds</span></div>
            <div class="card-body">
                <form method="POST">

                    <div class="form-group">
                        <label class="form-label">Amount (PHP)</label>
                        <input type="number" name="amount" class="form-control"
                               placeholder="Enter amount (min PHP 50)"
                               min="50" step="50" required>
                    </div>

                    <!-- Quick amounts -->
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px">
                        <?php foreach ([100,200,500,1000,2000,5000] as $preset): ?>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=amount]').value=<?= $preset ?>">
                                +<?= number_format($preset) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Payment Method</label>
                        <div class="payment-methods">
                            <label class="payment-option">
                                <input type="radio" name="method" value="gcash" required>
                                <div class="payment-option-icon"><span class="payment-logo-gcash">GCash</span></div>
                                <div class="payment-option-info">
                                    <h4>GCash</h4>
                                    <p>Pay via GCash e-wallet</p>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="method" value="paypal">
                                <div class="payment-option-icon"><span class="payment-logo-paypal">PayPal</span></div>
                                <div class="payment-option-info">
                                    <h4>PayPal</h4>
                                    <p>Pay with PayPal balance or card</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold btn-block btn-lg">Top Up Now</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
