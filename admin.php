<?php


require_once 'includes/db.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $target = intval($_POST['target_id'] ?? 0);

    switch ($action) {

        case 'verify_user':
            $conn->query("UPDATE users SET is_verified = 1 WHERE user_id = $target");
            break;

        case 'unverify_user':
            $conn->query("UPDATE users SET is_verified = 0 WHERE user_id = $target");
            break;

        case 'delete_user':
            $conn->query("DELETE FROM users WHERE user_id = $target AND role != 'admin'");
            break;

        case 'remove_listing':
            $conn->query("UPDATE listings SET status = 'removed' WHERE listing_id = $target");
            break;

        case 'restore_listing':
            $conn->query("UPDATE listings SET status = 'active' WHERE listing_id = $target");
            break;

        case 'delete_category':
            $conn->query("DELETE FROM categories WHERE category_id = $target");
            break;

        case 'add_category':
            $name = sanitize($conn, $_POST['category_name'] ?? '');
            $desc = sanitize($conn, $_POST['category_desc'] ?? '');
            if ($name) {
                $conn->query("INSERT INTO categories (name, description) VALUES ('$name', '$desc')");
            }
            break;

        case 'create_admin':
            $adminName  = sanitize($conn, $_POST['admin_name']     ?? '');
            $adminEmail = sanitize($conn, $_POST['admin_email']    ?? '');
            $adminPass  = $_POST['admin_password'] ?? '';

            if ($adminName && $adminEmail && strlen($adminPass) >= 8) {

            
                $check = $conn->query("SELECT user_id FROM users WHERE email = '$adminEmail'");

                if ($check->num_rows === 0) 
                {
                
                    $hash = password_hash($adminPass, PASSWORD_BCRYPT);

                    $stmt = $conn->prepare(
                        "INSERT INTO users (name, email, password_hash, role, is_verified)
                         VALUES (?, ?, ?, 'admin', 1)"
                    );
                    $stmt->bind_param("sss", $adminName, $adminEmail, $hash);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            break;

        case 'delete_admin':
          
            if ($target != $_SESSION['user_id']) {
                $conn->query("DELETE FROM users WHERE user_id = $target AND role = 'admin'");
            }
            break;
    }

    redirect('admin.php');
}

$totalUsers     = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role != 'admin'")->fetch_assoc()['c'];
$activeListings = $conn->query("SELECT COUNT(*) AS c FROM listings WHERE status = 'active'")->fetch_assoc()['c'];
$totalOrders    = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];
$pendingOrders  = $conn->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'")->fetch_assoc()['c'];

$users      = $conn->query("SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC");
$listings   = $conn->query("SELECT l.*, u.name AS seller_name FROM listings l JOIN users u ON l.seller_id = u.user_id ORDER BY l.created_at DESC");
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$orders     = $conn->query("SELECT o.*, b.name AS buyer_name, s.name AS seller_name FROM orders o JOIN users b ON o.buyer_id = b.user_id JOIN users s ON o.seller_id = s.user_id ORDER BY o.created_at DESC");

$admins = $conn->query("SELECT * FROM users WHERE role = 'admin' ORDER BY created_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Community Books</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<div class="admin-layout">

   
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">⚙️</div>
            <div class="brand-text">
                <div class="brand-name">Admin Panel</div>
                <div class="brand-sub">Community Books</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" onclick="showSection('dashboard', this)">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
            <a href="#" class="nav-item" onclick="showSection('users', this)">
                <span class="nav-icon">👥</span>
                <span class="nav-label">Manage Users</span>
            </a>
            <a href="#" class="nav-item" onclick="showSection('listings', this)">
                <span class="nav-icon">📚</span>
                <span class="nav-label">Manage Listings</span>
            </a>
            <a href="#" class="nav-item" onclick="showSection('categories', this)">
                <span class="nav-icon">🏷️</span>
                <span class="nav-label">Categories</span>
            </a>
            <a href="#" class="nav-item" onclick="showSection('orders', this)">
                <span class="nav-icon">🛒</span>
                <span class="nav-label">Orders</span>
            </a>
        
            <a href="#" class="nav-item" onclick="showSection('admins', this)">
                <span class="nav-icon">🔐</span>
                <span class="nav-label">Admins</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </aside>

    <main class="admin-main">
        <div class="topbar">
            <button class="hamburger" id="hamburger" onclick="toggleSidebar()">☰</button>
            <div class="topbar-title" id="topbar-title">Dashboard</div>
            <div class="admin-user">👤 <?= htmlspecialchars($_SESSION['name']) ?></div>
        </div>

        <div class="section" id="section-dashboard">
            <div class="stats-grid">
                <div class="stat-card" style="border-top-color:#1a3c5e;">
                    
                    <div class="stat-value"><?= $totalUsers ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card" style="border-top-color:#2e7d52;">
                   
                    <div class="stat-value"><?= $activeListings ?></div>
                    <div class="stat-label">Active Listings</div>
                </div>
                <div class="stat-card" style="border-top-color:#e67e22;">
                    
                    <div class="stat-value"><?= $totalOrders ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card" style="border-top-color:#c0392b;">
                    
                    <div class="stat-value"><?= $pendingOrders ?></div>
                    <div class="stat-label">Pending Orders</div>
                </div>
            </div>

            <div class="tables-row">
                <div class="table-card">
                    <div class="table-card-header">
                        <span>Recent Users</span>
                        <a href="#" onclick="showSection('users', document.querySelector('[onclick*=users]'))">View All</a>
                    </div>
                    <table class="data-table">
                        <thead><tr><th>Name</th><th>Role</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php $users->data_seek(0); $c=0; while ($u = $users->fetch_assoc() and $c < 5): $c++; ?>
                            <tr>
                                <td><?= htmlspecialchars($u['name']) ?></td>
                                <td><span class="tag tag-gray"><?= $u['role'] ?></span></td>
                                <td><span class="tag <?= $u['is_verified'] ? 'tag-green':'tag-yellow' ?>"><?= $u['is_verified'] ? 'Verified':'Pending' ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-card">
                    <div class="table-card-header">
                        <span>Recent Listings</span>
                        <a href="#" onclick="showSection('listings', document.querySelector('[onclick*=listings]'))">View All</a>
                    </div>
                    <table class="data-table">
                        <thead><tr><th>Title</th><th>Price</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php $listings->data_seek(0); $c=0; while ($l = $listings->fetch_assoc() and $c < 5): $c++; ?>
                            <tr>
                                <td><?= htmlspecialchars(substr($l['title'],0,28)) ?>...</td>
                                <td class="price">R<?= number_format($l['price'],2) ?></td>
                                <td><span class="tag <?= $l['status']==='active'?'tag-green':($l['status']==='sold'?'tag-gray':'tag-red') ?>"><?= ucfirst($l['status']) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="section hidden" id="section-users">
            <div class="section-header"><h2>Manage Users</h2></div>
            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php $users->data_seek(0); while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td class="muted"><?= $u['user_id'] ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td class="muted"><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="tag tag-gray"><?= $u['role'] ?></span></td>
                            <td><span class="tag <?= $u['is_verified']?'tag-green':'tag-yellow' ?>"><?= $u['is_verified']?'Verified':'Pending' ?></span></td>
                            <td class="actions">
                                <?php if ($u['is_verified']): ?>
                                    <form method="POST" action="admin.php" style="display:inline;">
                                        <input type="hidden" name="action" value="unverify_user">
                                        <input type="hidden" name="target_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit" class="btn-action btn-warn">Unverify</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="admin.php" style="display:inline;">
                                        <input type="hidden" name="action" value="verify_user">
                                        <input type="hidden" name="target_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit" class="btn-action btn-success">Verify</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Delete this user?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="target_id" value="<?= $u['user_id'] ?>">
                                    <button type="submit" class="btn-action btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section hidden" id="section-listings">
            <div class="section-header"><h2>Manage Listings</h2></div>
            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Title</th><th>Seller</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php $listings->data_seek(0); while ($l = $listings->fetch_assoc()): ?>
                        <tr>
                            <td class="muted"><?= $l['listing_id'] ?></td>
                            <td><a href="listing.php?id=<?= $l['listing_id'] ?>" target="_blank" style="color:#1a3c5e;text-decoration:none;"><?= htmlspecialchars(substr($l['title'],0,35)) ?>...</a></td>
                            <td class="muted"><?= htmlspecialchars($l['seller_name']) ?></td>
                            <td class="price">R<?= number_format($l['price'],2) ?></td>
                            <td><span class="tag <?= $l['status']==='active'?'tag-green':($l['status']==='sold'?'tag-gray':'tag-red') ?>"><?= ucfirst($l['status']) ?></span></td>
                            <td>
                                <?php if ($l['status'] === 'active'): ?>
                                    <form method="POST" action="admin.php" style="display:inline;">
                                        <input type="hidden" name="action" value="remove_listing">
                                        <input type="hidden" name="target_id" value="<?= $l['listing_id'] ?>">
                                        <button type="submit" class="btn-action btn-danger">Remove</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="admin.php" style="display:inline;">
                                        <input type="hidden" name="action" value="restore_listing">
                                        <input type="hidden" name="target_id" value="<?= $l['listing_id'] ?>">
                                        <button type="submit" class="btn-action btn-success">Restore</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section hidden" id="section-categories">
            <div class="section-header"><h2>Categories</h2></div>
            <div class="table-card" style="padding:16px;margin-bottom:16px;">
                <form method="POST" action="admin.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <input type="hidden" name="action" value="add_category">
                    <div>
                        <label style="font-size:12px;font-weight:bold;display:block;margin-bottom:4px;">Category Name</label>
                        <input type="text" name="category_name" placeholder="e.g. Past Papers" style="padding:8px 12px;border:1px solid #d0dae8;border-radius:6px;font-size:13px;" required>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:bold;display:block;margin-bottom:4px;">Description</label>
                        <input type="text" name="category_desc" placeholder="Short description" style="padding:8px 12px;border:1px solid #d0dae8;border-radius:6px;font-size:13px;width:240px;">
                    </div>
                    <button type="submit" class="btn-add">+ Add Category</button>
                </form>
            </div>
            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                        <tr>
                            <td class="muted"><?= $cat['category_id'] ?></td>
                            <td><?= htmlspecialchars($cat['name']) ?></td>
                            <td class="muted"><?= htmlspecialchars($cat['description']) ?></td>
                            <td>
                                <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Delete this category?')">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="target_id" value="<?= $cat['category_id'] ?>">
                                    <button type="submit" class="btn-action btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section hidden" id="section-orders">
            <div class="section-header"><h2>Orders</h2></div>
            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>Order ID</th><th>Buyer</th><th>Seller</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php while ($o = $orders->fetch_assoc()): ?>
                        <tr>
                            <td class="muted">#<?= $o['order_id'] ?></td>
                            <td><?= htmlspecialchars($o['buyer_name']) ?></td>
                            <td><?= htmlspecialchars($o['seller_name']) ?></td>
                            <td class="price">R<?= number_format($o['total_amount'],2) ?></td>
                            <td><span class="tag <?= $o['status']==='completed'?'tag-green':($o['status']==='pending'?'tag-yellow':'tag-gray') ?>"><?= ucfirst($o['status']) ?></span></td>
                            <td class="muted"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="section hidden" id="section-admins">
            <div class="section-header"><h2>🔐 Admin Accounts</h2></div>

            <div class="table-card" style="padding:20px;margin-bottom:20px;">
                <div style="font-size:14px;font-weight:bold;color:#1a3c5e;margin-bottom:14px;padding-bottom:8px;border-bottom:2px solid #f0f4f8;">
                    Create New Admin Account
                </div>

                <form method="POST" action="admin.php">
                    <input type="hidden" name="action" value="create_admin">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

                        <div>
                            <label style="font-size:12px;font-weight:bold;display:block;margin-bottom:4px;">Full Name *</label>
                            <input type="text" name="admin_name"
                                   placeholder="e.g. Jane Smith"
                                   style="width:100%;padding:9px 12px;border:1px solid #d0dae8;border-radius:6px;font-size:13px;"
                                   required>
                        </div>

                        <div>
                            <label style="font-size:12px;font-weight:bold;display:block;margin-bottom:4px;">Email Address *</label>
                            <input type="email" name="admin_email"
                                   placeholder="e.g. jane@communitybooks.co.za"
                                   style="width:100%;padding:9px 12px;border:1px solid #d0dae8;border-radius:6px;font-size:13px;"
                                   required>
                        </div>

                        <div>
                            <label style="font-size:12px;font-weight:bold;display:block;margin-bottom:4px;">Password * (min 8 characters)</label>
                            <input type="password" name="admin_password"
                                   placeholder="Minimum 8 characters"
                                   minlength="8"
                                   style="width:100%;padding:9px 12px;border:1px solid #d0dae8;border-radius:6px;font-size:13px;"
                                   required>
                        </div>

                    </div>

                    <button type="submit" class="btn-add">+ Create Admin</button>
                </form>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <span>All Admin Accounts</span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($admin = $admins->fetch_assoc()): ?>
                        <tr>
                            <td class="muted"><?= $admin['user_id'] ?></td>
                            <td>
                                <?= htmlspecialchars($admin['name']) ?>
                               
                                <?php if ($admin['user_id'] == $_SESSION['user_id']): ?>
                                    <span class="tag tag-green" style="margin-left:6px;">You</span>
                                <?php endif; ?>
                            </td>
                            <td class="muted"><?= htmlspecialchars($admin['email']) ?></td>
                            <td class="muted"><?= date('d M Y', strtotime($admin['created_at'])) ?></td>
                            <td>
                                <?php if ($admin['user_id'] != $_SESSION['user_id']): ?>

                                    <form method="POST" style="display:inline;"
                                          onsubmit="return confirm('Delete this admin account?')">
                                        <input type="hidden" name="action" value="delete_admin">
                                        <input type="hidden" name="target_id" value="<?= $admin['user_id'] ?>">
                                        <button type="submit" class="btn-action btn-danger">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size:12px;">Cannot delete yourself</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </main>
</div>

<script src="js/admin.js"></script>
</body>
</html>