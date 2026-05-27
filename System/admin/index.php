<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category    = $_POST['category'] ?? 'other';
        $rarity      = $_POST['rarity'] ?? 'common';
        $image       = trim($_POST['image'] ?? 'images/placeholder/item_default.jpg');

        if ($name) {
            $pdo->prepare("INSERT INTO items (name, description, category, rarity, image) VALUES (?,?,?,?,?)")
                ->execute([$name, $description, $category, $rarity, $image]);
            $success = 'Item added.';
        }
    }

    if ($action === 'grant_item') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $itemId = (int)($_POST['item_id'] ?? 0);
        if ($userId && $itemId) {
            $pdo->prepare("INSERT INTO inventory (user_id, item_id) VALUES (?,?)")->execute([$userId, $itemId]);
            addNotification($pdo, $userId, "An item has been added to your inventory by an administrator.");
            $success = 'Item granted to user.';
        }
    }

    if ($action === 'delete_listing') {
        $lid = (int)($_POST['listing_id'] ?? 0);
        $pdo->prepare("UPDATE listings SET status='cancelled' WHERE id=?")->execute([$lid]);
        $success = 'Listing removed.';
    }
}

$stats = [
    'users'        => $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
    'items'        => $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn(),
    'listings'     => $pdo->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn(),
    'transactions' => $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='completed'")->fetchColumn(),
    'revenue'      => $pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='completed'")->fetchColumn(),
];

$users    = $pdo->query("SELECT id, username, email, balance, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
$items    = $pdo->query("SELECT * FROM items ORDER BY created_at DESC")->fetchAll();
$listings = $pdo->query("
    SELECT l.*, i.name as item_name, u.username as seller
    FROM listings l JOIN items i ON l.item_id=i.id JOIN users u ON l.seller_id=u.id
    ORDER BY l.created_at DESC LIMIT 50
")->fetchAll();

// Override SITE_URL for admin subfolder
define('IN_ADMIN', true);

include '../includes/header.php';
?>

<div class="container page-content">

    <div class="section-header">
        <h1 class="section-title">Admin Panel</h1>
        <span class="status-badge status-active">Administrator</span>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="dashboard-grid" style="margin-bottom:40px">
        <div class="stat-card gold">
            <div class="stat-card-label">Total Revenue</div>
            <div class="stat-card-value gold">PHP <?= number_format($stats['revenue'], 2) ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-card-label">Registered Users</div>
            <div class="stat-card-value red"><?= $stats['users'] ?></div>
        </div>
        <div class="stat-card blue">
            <div class="stat-card-label">Active Listings</div>
            <div class="stat-card-value blue"><?= $stats['listings'] ?></div>
        </div>
        <div class="stat-card purple">
            <div class="stat-card-label">Completed Deals</div>
            <div class="stat-card-value" style="color:var(--accent-purple)"><?= $stats['transactions'] ?></div>
        </div>
    </div>

    <!-- Add Item -->
    <div class="card" style="margin-bottom:32px">
        <div class="card-header"><span class="card-title">Add New Item to Catalog</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add_item">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Item Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Vandal | Reaver" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Image Path</label>
                        <input type="text" name="image" class="form-control" placeholder="images/items/your_image.jpg">
                        <span class="form-hint">Place your image in the /images/items/ folder and enter the path here.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-control">
                            <?php foreach (['weapon','agent','card','spray','buddy','other'] as $c): ?>
                                <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rarity</label>
                        <select name="rarity" class="form-control">
                            <?php foreach (['common','uncommon','rare','epic','legendary','immortal'] as $r): ?>
                                <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Item description..."></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Add Item to Catalog</button>
            </form>
        </div>
    </div>

    <!-- Grant Item to User -->
    <div class="card" style="margin-bottom:32px">
        <div class="card-header"><span class="card-title">Grant Item to User</span></div>
        <div class="card-body">
            <form method="POST" style="display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap">
                <input type="hidden" name="action" value="grant_item">
                <div class="form-group" style="flex:1;margin:0">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">Select user</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="flex:1;margin:0">
                    <label class="form-label">Item</label>
                    <select name="item_id" class="form-control" required>
                        <option value="">Select item</option>
                        <?php foreach ($items as $item): ?>
                            <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['name']) ?> (<?= ucfirst($item['rarity']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-gold">Grant Item</button>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card" style="margin-bottom:32px">
        <div class="card-header"><span class="card-title">All Users</span></div>
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Username</th><th>Email</th><th>Balance</th><th>Role</th><th>Registered</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td style="color:var(--text-muted)">#<?= $u['id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                            <td style="color:var(--text-secondary)"><?= htmlspecialchars($u['email']) ?></td>
                            <td style="color:var(--accent-gold)">PHP <?= number_format($u['balance'], 2) ?></td>
                            <td><span class="status-badge <?= $u['role']==='admin'?'status-completed':'status-active' ?>"><?= $u['role'] ?></span></td>
                            <td style="color:var(--text-muted);font-size:13px"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Listings -->
    <div class="card">
        <div class="card-header"><span class="card-title">Recent Listings</span></div>
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr><th>Item</th><th>Seller</th><th>Price</th><th>Discount</th><th>Status</th><th>Expires</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($listings as $l): ?>
                        <tr>
                            <td><?= htmlspecialchars($l['item_name']) ?></td>
                            <td><?= htmlspecialchars($l['seller']) ?></td>
                            <td style="color:var(--accent-gold)">PHP <?= number_format($l['price'], 2) ?></td>
                            <td><?= $l['discount_percent'] ?>%</td>
                            <td><span class="status-badge status-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                            <td style="font-size:13px;color:var(--text-muted)"><?= date('M j, Y', strtotime($l['expires_at'])) ?></td>
                            <td>
                                <?php if ($l['status'] === 'active'): ?>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="action" value="delete_listing">
                                        <input type="hidden" name="listing_id" value="<?= $l['id'] ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm"
                                                data-confirm="Remove this listing?"
                                                style="color:var(--accent-red)">Remove</button>
                                    </form>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
