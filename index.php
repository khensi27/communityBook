<?php

require_once 'includes/db.php';

$sql = "SELECT l.*, u.name AS seller_name, c.name AS category_name,
               (SELECT image_path FROM listing_images li
                WHERE li.listing_id = l.listing_id
                AND li.is_primary = 1 LIMIT 1) AS image
        FROM listings l
        JOIN users u ON l.seller_id = u.user_id
        JOIN categories c ON l.category_id = c.category_id
        WHERE l.status = 'active'
        ORDER BY l.created_at DESC
        LIMIT 8";

$result = $conn->query($sql);

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Books</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>

            <?php if (isLoggedIn()): ?>
                <a href="create-list.php">Sell</a>
                <a href="cart.php"> Cart</a>
                <a href="logout.php" class="btn-login">Logout</a>
                <?php if (hasRole('admin')): ?>
                    <a href="admin.php" class="btn-register">Admin</a>
                <?php endif; ?>
            <?php else: ?>
              
                <a href="login.php" class="btn-login">Login</a>
                <a href="register.php" class="btn-register">Register</a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="hero">
        <h1>Buy, Sell &amp; Swap Student Books</h1>
        <form class="search-bar" action="browser.php" method="GET">
            <input type="text" name="q" placeholder="Search by title, module code, institution...">
            <button type="submit"> Search</button>
        </form>
    </section>

    <div class="filter-bar">
        <a href="browser.php" class="filter-pill active">All</a>
        <?php while ($cat = $categories->fetch_assoc()): ?>
            <a href="browser.php?category=<?= $cat['category_id'] ?>"
               class="filter-pill">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endwhile; ?>
    </div>

    <section class="listings-section">
        <h2>Recent Listings</h2>

        <div class="listings-grid">

            <?php if ($result && $result->num_rows > 0): ?>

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
                            <div class="card-title">
                                <?= htmlspecialchars($listing['title']) ?>
                            </div>
                            <div class="card-price">
                                R<?= number_format($listing['price'], 2) ?>
                            </div>
                            <div class="badges">
                                <span class="badge badge-green">
                                    <?= ucfirst(str_replace('_', ' ', $listing['condition'])) ?>
                                </span>
                                <?php if ($listing['institution']): ?>
                                    <span class="badge badge-blue">
                                        <?= htmlspecialchars($listing['institution']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-footer">
                            <a href="listing.php?id=<?= $listing['listing_id'] ?>"
                               class="btn-view">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php else: ?>
              
                <p class="no-listings">
                    No listings yet.
                    <a href="register.php">Register</a> to be the first to sell!
                </p>
            <?php endif; ?>

        </div>
    </section>

    <footer class="footer">
       © Copyrights: 2026 </> Coded by Khensy
    </footer>

</body>
</html>