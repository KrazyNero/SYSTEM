<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user = currentUser();

// Handle removing from inventory (only if not listed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $invId = (int)($_POST['inventory_id'] ?? 0);

    if ($_POST['action'] === 'remove') {
        // Check not listed
        $check = $pdo->prepare("SELECT id FROM listings WHERE inventory_id=? AND status='active'");
        $check->execute([$invId]);
        if (!$check->fetch()) {
            $pdo->prepare("DELETE FROM inventory WHERE id=? AND user_id=?")->execute([$invId, $user['id']]);
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Item removed from inventory.'];
        } else {
            $_SESSION['flash'] = ['type'=>'error','msg'=>'Cannot remove an actively listed item. Cancel the listing first.'];
        }
    }
    header('Location: inventory.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT inv.id as inv_id, i.*, inv.acquired_at,
           (SELECT id FROM listings WHERE inventory_id=inv.id AND status='active' LIMIT 1) as listing_id
    FROM inventory inv
    JOIN items i ON inv.item_id = i.id
    WHERE inv.user_id = ?
    ORDER BY inv.acquired_at DESC
");
$stmt->execute([$user['id']]);
$inventory = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

include 'includes/header.php';
?>

<div class="container page-content">

    <div class="section-header">
        <h1 class="section-title">My Inventory</h1>
        <span style="color:var(--text-muted);font-size:14px"><?= count($inventory) ?> items</span>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>" data-auto-dismiss>
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($inventory)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"></div>
            <h3>Your Inventory is Empty</h3>
            <p>Purchase items from the Night Market to fill your inventory.</p>
            <a href="market.php" class="btn btn-primary">Browse Market</a>
        </div>
    <?php else: ?>
        <div class="inventory-grid">
            <?php foreach ($inventory as $item): ?>
                <div class="inventory-card">
                    <img src="<?= htmlspecialchars($item['image']) ?>"
                         alt="<?= htmlspecialchars($item['name']) ?>"
                         class="inventory-card-img"
                         onerror="this.src='images/placeholder/item_default.jpg'">

                    <div style="position:relative">
                        <div class="rarity-bar <?= $item['rarity'] ?>" style="height:2px"></div>
                    </div>

                    <div class="inventory-card-info">
                        <p class="inventory-card-name"><?= htmlspecialchars($item['name']) ?></p>
                        <p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">
                            <?= ucfirst($item['category']) ?>
                        </p>
                        <p style="font-size:11px;color:var(--text-muted);margin-top:4px">
                            Acquired <?= date('M j, Y', strtotime($item['acquired_at'])) ?>
                        </p>
                    </div>

                    <div class="inventory-card-actions">
                        <?php if ($item['listing_id']): ?>
                            <span class="status-badge status-active" style="flex:1;justify-content:center">Listed</span>
                            <a href="listing.php" class="btn btn-ghost btn-sm">View</a>
                        <?php else: ?>
                            <a href="listing.php?inv=<?= $item['inv_id'] ?>" class="btn btn-primary btn-sm">Sell</a>
                            <form method="POST" style="flex:1">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="inventory_id" value="<?= $item['inv_id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-sm btn-block"
                                        data-confirm="Remove this item from your inventory?">
                                    Remove
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
