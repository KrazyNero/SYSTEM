<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: market.php');
    exit;
}

$user      = currentUser();
$listingId = (int)($_POST['listing_id'] ?? 0);
$method    = $_POST['method'] ?? '';

if (!in_array($method, ['gcash','paypal','wallet']) || !$listingId) {
    header('Location: market.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT l.*, i.name, i.image, u.id as seller_id, u.username as seller, inv.id as inv_id
    FROM listings l
    JOIN items i   ON l.item_id = i.id
    JOIN users u   ON l.seller_id = u.id
    JOIN inventory inv ON l.inventory_id = inv.id
    WHERE l.id = ? AND l.status = 'active' AND l.expires_at > NOW()
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing || $listing['seller_id'] == $user['id']) {
    header('Location: market.php');
    exit;
}

$fee   = $listing['price'] * 0.05;
$total = $listing['price'] + $fee;

// ── Wallet Payment ──────────────────────────────────────────────────
if ($method === 'wallet') {
    refreshSession($pdo, $user['id']);
    $buyer = $pdo->prepare("SELECT balance FROM users WHERE id=?")->execute([$user['id']]);
    $balStmt = $pdo->prepare("SELECT balance FROM users WHERE id=?");
    $balStmt->execute([$user['id']]);
    $currentBal = (float)$balStmt->fetchColumn();

    if ($currentBal < $total) {
        $_SESSION['flash'] = ['type'=>'error','msg'=>'Insufficient wallet balance.'];
        header('Location: checkout.php?id='.$listingId);
        exit;
    }

    // Process in transaction
    $pdo->beginTransaction();
    try {
        // Deduct buyer
        $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id=?")->execute([$total, $user['id']]);

        // Credit seller (minus fee)
        $sellerReceives = $listing['price'] * 0.95;
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")->execute([$sellerReceives, $listing['seller_id']]);

        // Mark listing sold
        $pdo->prepare("UPDATE listings SET status='sold' WHERE id=?")->execute([$listingId]);

        // Transfer inventory
        $pdo->prepare("UPDATE inventory SET user_id=? WHERE id=?")->execute([$user['id'], $listing['inv_id']]);

        // Record transaction
        $pdo->prepare("
            INSERT INTO transactions (buyer_id, seller_id, listing_id, amount, payment_method, payment_reference, status)
            VALUES (?, ?, ?, ?, 'wallet', ?, 'completed')
        ")->execute([$user['id'], $listing['seller_id'], $listingId, $total, 'WALLET-'.time()]);

        // Notifications
        addNotification($pdo, $user['id'],         "You bought \"{$listing['name']}\" for PHP ".number_format($listing['price'],2).".");
        addNotification($pdo, $listing['seller_id'], "Your \"{$listing['name']}\" was sold for PHP ".number_format($sellerReceives,2)." (after fee).");

        $pdo->commit();
        refreshSession($pdo, $user['id']);

        header('Location: payment_success.php?listing_id='.$listingId.'&method=wallet');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash'] = ['type'=>'error','msg'=>'Payment failed. Please try again.'];
        header('Location: checkout.php?id='.$listingId);
        exit;
    }
}

// ── PayPal Payment ──────────────────────────────────────────────────
if ($method === 'paypal') {
    include 'includes/header.php';
    ?>
    <div class="container page-content">
        <div class="section-header">
            <h1 class="section-title">PayPal Checkout</h1>
        </div>

        <div style="max-width:520px;margin:0 auto">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">Pay with PayPal</span>
                </div>
                <div class="card-body">
                    <div class="order-summary-item" style="margin-bottom:20px;padding:16px;background:var(--bg-elevated);border-radius:var(--radius-md)">
                        <img src="<?= htmlspecialchars($listing['image']) ?>"
                             alt="" class="order-summary-img">
                        <div class="order-summary-details">
                            <p class="order-summary-name"><?= htmlspecialchars($listing['name']) ?></p>
                            <p style="font-family:var(--font-display);font-size:18px;font-weight:800;color:var(--accent-gold)">
                                PHP <?= number_format($total, 2) ?>
                            </p>
                        </div>
                    </div>

                    <div id="paypal-button-container"></div>

                    <form id="paypal-complete-form" method="POST" action="payment_success.php" style="display:none">
                        <input type="hidden" name="listing_id" value="<?= $listingId ?>">
                        <input type="hidden" name="order_id" id="paypal-order-id">
                        <input type="hidden" name="method" value="paypal">
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="[paypal.com](https://www.paypal.com/sdk/js?client-id=)<?= PAYPAL_CLIENT_ID ?>&currency=PHP"></script>
    <script>
    renderPayPalButton(
        'paypal-button-container',
        <?= $total ?>,
        <?= $listingId ?>
    );
    </script>
    <?php
    include 'includes/footer.php';
    exit;
}

// ── GCash via PayMongo ──────────────────────────────────────────────
if ($method === 'gcash') {
    $amountCentavos = (int)round($total * 100);

    $payload = json_encode([
        'data' => [
            'attributes' => [
                'amount'      => $amountCentavos,
                'currency'    => 'PHP',
                'description' => 'NightMarket: ' . $listing['name'],
                'remarks'     => 'listing_' . $listingId . '_buyer_' . $user['id'],
                'redirect'    => [
                    'success' => SITE_URL . '/payment_success.php?method=gcash&listing_id=' . $listingId,
                    'failed'  => SITE_URL . '/payment_cancel.php?listing_id=' . $listingId,
                ],
                'type'        => 'gcash',
            ]
        ]
    ]);

    $ch = curl_init('[api.paymongo.com](https://api.paymongo.com/v1/sources)');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(PAYMONGO_SECRET . ':'),
        ],
    ]);

    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);

    if (isset($data['data']['attributes']['redirect']['checkout_url'])) {
        // Store pending transaction
        $pdo->prepare("
            INSERT INTO transactions (buyer_id, seller_id, listing_id, amount, payment_method, payment_reference, status)
            VALUES (?, ?, ?, ?, 'gcash', ?, 'pending')
        ")->execute([$user['id'], $listing['seller_id'], $listingId, $total, $data['data']['id']]);

        header('Location: ' . $data['data']['attributes']['redirect']['checkout_url']);
        exit;
    } else {
        $_SESSION['flash'] = ['type'=>'error','msg'=>'GCash payment could not be initiated. Try another method.'];
        header('Location: checkout.php?id='.$listingId);
        exit;
    }
}
?>
