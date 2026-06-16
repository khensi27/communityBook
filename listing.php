
<?php

require_once 'includes/db.php';

/
$id = intval($_GET['id'] ?? 0);

if (!$id) {
    redirect('browser.php');
}

$stmt = $conn->prepare(
    "SELECT l.*, u.name AS seller_name, u.user_id AS seller_id,
            u.email AS seller_email, u.created_at AS seller_joined,
            c.name AS category_name
     FROM listings l
     JOIN users u ON l.seller_id = u.user_id
     JOIN categories c ON l.category_id = c.category_id
     WHERE l.listing_id = ? AND l.status = 'active'"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$listing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$listing) {
    redirect('browser.php');
}

$images = [];
$imgResult = $conn->query(
    "SELECT * FROM listing_images
     WHERE listing_id = $id
     ORDER BY is_primary DESC"
);
while ($img = $imgResult->fetch_assoc()) {
    $images[] = $img;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($listing['title']) ?> | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/listing.css">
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

    <div class="breadcrumb">
        <a href="index.php">Home</a>
        <span>›</span>
        <a href="browser.php">Browse</a>
        <span>›</span>
        <span class="current"><?= htmlspecialchars(substr($listing['title'], 0, 40)) ?>...</span>
    </div>

    <div class="listing-layout">
 
        <div class="gallery">

            <?php if (!empty($images)): ?>
                <img id="main-image"
                     src="<?= htmlspecialchars($images[0]['image_path']) ?>"
                     class="main-image"
                     style="width:100%;height:300px;object-fit:cover;border-radius:10px;border:1px solid #d0dae8;"
                     alt="<?= htmlspecialchars($listing['title']) ?>">

                <?php if (count($images) > 1): ?>
                    <div class="thumbnails" style="margin-top:12px;">
                        <?php foreach ($images as $i => $img): ?>
                            <img src="<?= htmlspecialchars($img['image_path']) ?>"
                                 class="thumb <?= $i === 0 ? 'active' : '' ?>"
                                 onclick="switchImageSrc(this, '<?= htmlspecialchars($img['image_path']) ?>')"
                                 style="width:70px;height:70px;object-fit:cover;"
                                 alt="Thumbnail">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="main-image">📖</div>
            <?php endif; ?>

        </div>

        <div class="listing-details">

            <h1 class="listing-title"><?= htmlspecialchars($listing['title']) ?></h1>

            <div class="price-row">
                <span class="listing-price">R<?= number_format($listing['price'], 2) ?></span>
                <span class="badge badge-green">
                    <?= ucfirst(str_replace('_', ' ', $listing['condition'])) ?>
                </span>
            </div>

            <table class="details-table">
                <tr><th>Category</th><td><?= htmlspecialchars($listing['category_name']) ?></td></tr>
                <?php if ($listing['institution']): ?>
                    <tr><th>Institution</th><td><?= htmlspecialchars($listing['institution']) ?></td></tr>
                <?php endif; ?>
                <?php if ($listing['module_code']): ?>
                    <tr><th>Module Code</th><td><?= htmlspecialchars($listing['module_code']) ?></td></tr>
                <?php endif; ?>
                <?php if ($listing['edition']): ?>
                    <tr><th>Edition</th><td><?= htmlspecialchars($listing['edition']) ?></td></tr>
                <?php endif; ?>
                <tr><th>Seller</th><td><?= htmlspecialchars($listing['seller_name']) ?></td></tr>
                <tr><th>Listed</th><td><?= date('d M Y', strtotime($listing['created_at'])) ?></td></tr>
            </table>

            <?php if ($listing['description']): ?>
                <div class="description">
                    <h3>Description</h3>
                    <p><?= nl2br(htmlspecialchars($listing['description'])) ?></p>
                </div>
            <?php endif; ?>

            <div class="action-buttons">

                <?php if (!isLoggedIn()): ?>
                    <a href="login.php" class="btn-add-cart">Login to Buy</a>
                    <a href="login.php" class="btn-message">Login to Message</a>

                <?php elseif ($_SESSION['user_id'] == $listing['seller_id']): ?>
                    <a href="edit-listing.php?id=<?= $listing['listing_id'] ?>"
                       class="btn-add-cart" style="background:#1a3c5e;">
                        ✏️ Edit Listing
                    </a>

                <?php else: ?>
                    <button class="btn-add-cart" id="cart-btn"
                            data-listing="<?= $listing['listing_id'] ?>">
                        🛒 Add to Cart
                    </button>
                    <a href="message.php?to=<?= $listing['seller_id'] ?>&listing=<?= $listing['listing_id'] ?>"
                       class="btn-message">
                        💬 Message Seller
                    </a>
                <?php endif; ?>

            </div>

            
            <div class="seller-box">
               
                <div class="seller-avatar">
                    <?= strtoupper(substr($listing['seller_name'], 0, 1)) ?>
                </div>
                <div class="seller-info">
                    <div class="seller-name"><?= htmlspecialchars($listing['seller_name']) ?></div>
                    <div class="seller-meta">
                        Member since <?= date('F Y', strtotime($listing['seller_joined'])) ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <footer class="footer">
        © 2026 Community Book &amp; Learning Resources | Secure C2C Student Marketplace
    </footer>

    <script>
    
    function switchImageSrc(thumb, src) {
        document.getElementById('main-image').src = src;
        document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
        thumb.classList.add('active');
    }

    const cartBtn = document.getElementById('cart-btn');
    if (cartBtn) {
        cartBtn.addEventListener('click', function () {
            const listingId = this.dataset.listing;
            this.disabled = true;
            this.textContent = 'Adding...';

            fetch('cart_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=add&listing_id=' + listingId
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    cartBtn.textContent = '✅ Added to Cart';
                    cartBtn.style.backgroundColor = '#1a3c5e';
                } else {
                    cartBtn.textContent = data.message || 'Error';
                    cartBtn.disabled = false;
                }
            });
        });
    }
    </script>

</body>
</html>
