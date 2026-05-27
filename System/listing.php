<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user = currentUser();
$error   = '';
$success = '';

// Pre-selected inventory item from query string
$preselect = (int)($_GET['inv'] ?? 0);

// Handle new listing form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $invId    = (int)($_POST['inventory_id'] ?? 0);
    $price    = (float)($_POST['price'] ?? 0);
    $discount = (int)($_POST['discount'] ?? 0);
    $discount = max(0, min(90, $discount));

    if (!$invId || $price <= 0) {
        $error = 'Please select an item and set a valid price.';
    } else {
        // Verify ownership
        $check = $pdo->prepare("SELECT inv.*, i.id as item_id FROM inventory inv JOIN items i ON inv.item_id=i.id WHERE inv.id=? AND inv.user_id=?");
        $check->execute([$invId, $user['id']]);
        $invItem = $check->fetch();

        if (!$invItem) {
            $error = 'Item not found in your inventory.';
        } else {
            // Check already listed
            $dup = $pdo->prepare("SELECT id FROM listings WHERE inventory_id=? AND status='active'");
            $dup->execute([$invId]);
            if ($dup->fetch()) {
                $error = 'This item is already listed.';
            } else {
                $originalPrice = $price;
                $finalPrice    = $price * (1 - $discount / 100);

                $stmt = $pdo->prepare("
                    INSERT INTO listings (seller_id, inventory_id, item_id, price, original_price, discount_percent)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user['id'], $invId, $invItem['item_id'], $finalPrice, $originalPrice, $discount]);

                addNotification($pdo, $user['id'], "Your item has been listed on the Night Market for PHP " . number_format($finalPrice, 2) . ".");
                $success = 'Item listed successfully!';
            }
        }
    }
}

// Handle cancel listing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $listingId = (int)($_POST['listing_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE listings SET status='cancelled' WHERE id=? AND seller_id=?");
    $stmt->execute([$listingId, $user['id']]);
    $success = 'Listing cancelled.';
}

// Get user inventory (unlisted items)
$availableItems = $pdo->prepare("
    SELECT inv.id as inv_id, i.name, i.image, i.rarity, i.category
    FROM inventory inv
    JOIN items i ON inv.item_id = i.id
    WHERE inv.user_id = ?
    AND inv.id NOT IN (SELECT inventory_id FROM listings WHERE status='active')
    ORDER BY i.name
");
$availableItems->execute([$user['id']]);
$availableItems = $availableItems->fetchAll();

// Get user's active listings
$activeListings = $pdo->prepare("
    SELECT l.*, i.name, i.image, i.rarity, i.category
    FROM listings l
    JOIN items i ON l.item_id = i.id
    WHERE l.seller_id = ?
    ORDER BY l.created_at DESC
");
$activeListings->execute([$user['id']]);
$activeListings = $activeListings->fetchAll();

include 'includes/header.php';
?>

<div class="container page-content">

    <div class="section-header">
        <h1 class="section-title">My Listings</h1>
    </div>

    <?php if ($error):   ?><div class="alert alert-error" data-auto-dismiss><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <!-- New Listing Form -->
    <div class="card" style="margin-bottom:40px">
        <div class="card-header">
            <span class="card-title">Create New Listing</span>
        </div>
        <div class="card-body">
            <?php if (empty($availableItems)): ?>
                <div class="empty-state" style="padding:32px">
                    <h3>No Items Available to List</h3>
                    <p>All your inventory items are either listed or your inventory is empty.</p>
                    <a href="market.php" class="btn btn-primary">Buy Items</a>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="listing-form-grid">

                        <div>
                            <!-- Item Select -->
                            <div class="form-group">
                                <label class="form-label">Select Item from Inventory</label>
                                <select name="inventory_id" id="inventory-select" class="form-control" required>
                                    <option value="">-- Choose an item --</option>
                                    <?php foreach ($availableItems as $inv): ?>
                                        <option value="<?= $inv['inv_id'] ?>"
                                                data-image="<?= htmlspecialchars($inv['image']) ?>"
                                                data-name="<?= htmlspecialchars($inv['name']) ?>"
                                                <?= $preselect == $inv['inv_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($inv['name']) ?> (<?= ucfirst($inv['category']) ?> / <?= ucfirst($inv['rarity']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Base Price -->
                            <div class="form-group">
                                <label class="form-label">Your Asking Price (PHP)</label>
                                <input type="number" name="price" id="listing-price" class="form-control"
                                       placeholder="e.g. 1500.00" min="1" step="0.01" required>
                                <span class="form-hint">This is the price before any discount.</span>
                            </div>

                            <!-- Discount Slider -->
                            <div class="form-group">
                                <label class="form-label">
                                    Night Market Discount: <span id="discount-value">0%</span>
                                </label>
                                <input type="range" name="discount" id="discount-slider"
                                       min="0" max="90" step="5" value="0"
                                       style="width:100%;accent-color:var(--accent-red)">
                                <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-muted);margin-top:4px">
                                    <span>0% (No discount)</span>
                                    <span>90% (Max discount)</span>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg">
                                List on Night Market
                            </button>
                        </div>

                        <!-- Preview Panel -->
                        <div class="price-preview">
                            <img id="preview-item-img"
                                 src="images/placeholder/item_default.jpg"
                                 alt="Item Preview" class="preview-item-image">
                            <h3 id="preview-item-name" style="font-family:var(--font-display);font-size:16px;font-weight:700;margin-bottom:4px">
                                Select an item
                            </h3>
                            <p style="font-size:12px;color:var(--text-muted);margin-bottom:16px">Night Market Preview</p>

                            <div class="price-breakdown">
                                <div class="price-row">
                                    <span>Base Price</span>
                                    <span id="original-price-display" style="display:none;text-decoration:line-through;color:var(--text-muted)"></span>
                                </div>
                                <div class="price-row total">
                                    <span>Buyer Pays</span>
                                    <span id="final-price">PHP 0.00</span>
                                </div>
                            </div>

                            <div class="alert alert-info" style="font-size:12px;margin-top:8px">
                                Listings expire after 7 days. A 5% platform fee applies on successful sales.
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- All Listings -->
    <div class="section-header">
        <h2 class="section-title">All My Listings</h2>
    </div>

    <?php if (empty($activeListings)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"></div>
            <h3>No Listings Yet</h3>
            <p>Create your first listing above.</p>
        </div>
    <?php else: ?>
        <div style="overflow-x:auto" class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Original</th>
                        <th>Discount</th>
                        <th>Final Price</th>
                        <th>Status</th>
                        <th>Expires</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeListings as $listing): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:12px">
                                    <img src="<?= htmlspecialchars($listing['image']) ?>"
                                         alt="" style="width:48px;height:36px;object-fit:cover;border-radius:4px;background:var(--bg-elevated)"
                                         onerror="this.src='images/placeholder/item_default.jpg'">
                                    <div>
                                        <p style="font-weight:700;font-size:14px"><?= htmlspecialchars($listing['name']) ?></p>
                                        <span class="rarity-badge <?= $listing['rarity'] ?>"><?= ucfirst($listing['rarity']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td style="text-transform:capitalize"><?= $listing['category'] ?></td>
                            <td style="text-decoration:line-through;color:var(--text-muted)">
                                PHP <?= number_format($listing['original_price'], 2) ?>
                            </td>
                            <td>
                                <?php if ($listing['discount_percent'] > 0): ?>
                                    <span class="discount-tag">-<?= $listing['discount_percent'] ?>%</span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted)">None</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--accent-gold);font-family:var(--font-display);font-weight:700">
                                PHP <?= number_format($listing['price'], 2) ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $listing['status'] ?>">
                                    <?= ucfirst($listing['status']) ?>
                                </span>
                            </td>
                            <td style="color:var(--accent-red);font-size:13px">
                                <?= date('M j, Y', strtotime($listing['expires_at'])) ?>
                            </td>
                            <td>
                                <?php if ($listing['status'] === 'active'): ?>
                                    <div style="display:flex;gap:8px">
                                        <a href="item_detail.php?id=<?= $listing['id'] ?>" class="btn btn-ghost btn-sm">View</a>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="listing_id" value="<?= $listing['id'] ?>">
                                            <button type="submit" class="btn btn-ghost btn-sm"
                                                    data-confirm="Cancel this listing? The item will return to your inventory."
                                                    style="color:var(--accent-red)">
                                                Cancel
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:13px">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
