
<?php


require_once 'includes/db.php';


$q         = sanitize($conn, $_GET['q'] ?? '');
$category  = intval($_GET['category'] ?? 0);
$condition = sanitize($conn, $_GET['condition'] ?? '');
$max_price = floatval($_GET['max_price'] ?? 5000);
$sort      = sanitize($conn, $_GET['sort'] ?? 'newest');


$where = ["l.status = 'active'"];


if ($q) {
    $where[] = "(l.title LIKE '%$q%'
                 OR l.description LIKE '%$q%'
                 OR l.module_code LIKE '%$q%'
                 OR l.institution LIKE '%$q%')";
}
if ($category) {
    $where[] = "l.category_id = $category";
}
if ($condition) {
    $where[] = "l.condition = '$condition'";
}
$where[] = "l.price <= $max_price";

$whereStr = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_asc'  => 'l.price ASC',
    'price_desc' => 'l.price DESC',
    default      => 'l.created_at DESC'
};

$sql = "SELECT l.*, u.name AS seller_name, c.name AS category_name,
               (SELECT image_path FROM listing_images li
                WHERE li.listing_id = l.listing_id
                AND li.is_primary = 1 LIMIT 1) AS image
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        JOIN categories c ON l.category_id = c.category_id
        WHERE $whereStr
        ORDER BY $orderBy";

$result     = $conn->query($sql);
$totalCount = $result ? $result->num_rows : 0;

$catResult = $conn->query("SELECT * FROM categories ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Listings | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/browser.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <?php if (isLoggedIn()): ?>
                <a href="create-list.php">Sell</a>
                <a href="cart.php">🛒 Cart</a>
                <a href="logout.php" class="btn-login">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn-login">Login</a>
                <a href="register.php" class="btn-register">Register</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="browse-layout">

     
        <aside class="filter-sidebar">
            <div class="sidebar-header">Filter Listings</div>

        
            <form class="filter-form" action="browser.php" method="GET">

                <div class="filter-group">
                    <label>Search</label>
                    <!-- value="<?= htmlspecialchars($q) ?>" keeps the search term -->
                    <input type="text" name="q"
                           value="<?= htmlspecialchars($q) ?>"
                           placeholder="Title, module, institution...">
                </div>

                <div class="filter-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php while ($cat = $catResult->fetch_assoc()): ?>
                            <option value="<?= $cat['category_id'] ?>"
                                <?= $category == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Condition</label>
                    <select name="condition">
                        <option value="">Any Condition</option>
                        <?php
                        $conditions = ['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'];
                        foreach ($conditions as $val => $label):
                        ?>
                            <option value="<?= $val ?>"
                                <?= $condition === $val ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Max Price: <strong>R<span id="price-label"><?= $max_price ?></span></strong></label>
                    <input type="range" name="max_price" id="max_price"
                           min="10" max="5000" step="10"
                           value="<?= $max_price ?>">
                </div>

                <div class="filter-group">
                    <label>Sort By</label>
                    <select name="sort">
                        <option value="newest"     <?= $sort==='newest'     ? 'selected':'' ?>>Newest First</option>
                        <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected':'' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort==='price_desc' ? 'selected':'' ?>>Price: High to Low</option>
                    </select>
                </div>

                <button type="submit" class="btn-filter">Apply Filters</button>
                <a href="browser.php" class="btn-clear">Clear All</a>

            </form>
        </aside>

       
        <main class="listings-main">

            <div class="results-bar">
                <span class="results-count">
                    <?= $totalCount ?> listing<?= $totalCount !== 1 ? 's' : '' ?> found
                </span>
            </div>

            <?php if ($totalCount > 0): ?>
                <div class="listings-grid">
                    <?php while ($listing = $result->fetch_assoc()): ?>
                        <div class="card">
                            <?php if ($listing['image']): ?>
                                <img src="<?= htmlspecialchars($listing['image']) ?>"
                                     class="card-image" style="object-fit:cover;"
                                     alt="<?= htmlspecialchars($listing['title']) ?>">
                            <?php else: ?>
                                <div class="card-image">📖</div>
                            <?php endif; ?>

                            <div class="card-body">
                                <div class="card-title"><?= htmlspecialchars($listing['title']) ?></div>
                                <div class="card-price">R<?= number_format($listing['price'], 2) ?></div>
                                <div class="badges">
                                    <span class="badge badge-green">
                                        <?= ucfirst(str_replace('_',' ',$listing['condition'])) ?>
                                    </span>
                                    <?php if ($listing['institution']): ?>
                                        <span class="badge badge-blue">
                                            <?= htmlspecialchars($listing['institution']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($listing['module_code']): ?>
                                    <div class="card-meta"><?= htmlspecialchars($listing['module_code']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="card-footer">
                                <a href="listing.php?id=<?= $listing['listing_id'] ?>" class="btn-view">View</a>
                                <?php if (isLoggedIn()): ?>
                                    <button class="btn-cart" data-listing="<?= $listing['listing_id'] ?>">+ Cart</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

            <?php else: ?>
                <div style="text-align:center;padding:60px 20px;background:white;border-radius:10px;border:1px solid #d0dae8;">
                    <div style="font-size:48px;margin-bottom:16px;">📭</div>
                    <h3 style="color:#1a3c5e;margin-bottom:8px;">No listings found</h3>
                    <p style="color:#6b7a99;">Try adjusting your filters or <a href="browser.php">clear all</a>.</p>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <footer class="footer">
       © Copyrights: 2026 </> Coded by Khensy
    </footer>

    <script src="js/browser.js"></script>
</body>
</html>
