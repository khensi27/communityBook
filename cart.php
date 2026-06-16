<?php

require_once 'includes/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $cart_id = intval($_POST['cart_id']);

    $conn->query("DELETE FROM cart_items WHERE cart_id = $cart_id AND user_id = $user_id");
    redirect('cart.php');
}

$sql = "SELECT ci.cart_id, l.listing_id, l.title, l.price,
               l.condition, u.name AS seller_name,
               (SELECT image_path FROM listing_images li
                WHERE li.listing_id = l.listing_id
                AND li.is_primary = 1 LIMIT 1) AS image
        FROM cart_items ci
        JOIN listings l  ON ci.listing_id = l.listing_id
        JOIN users u     ON l.seller_id   = u.user_id
        WHERE ci.user_id = $user_id
        AND l.status = 'active'
        ORDER BY ci.added_at DESC";

$result = $conn->query($sql);
$items  = [];
$total  = 0;

while ($item = $result->fetch_assoc()) {
    $items[] = $item;
    $total  += $item['price'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <a href="create-list.php">Sell</a>
            <a href="cart.php">
                 Cart
                <?php if (count($items) > 0): ?>
                    <span style="background:#e67e22;color:white;border-radius:50%;padding:1px 6px;font-size:11px;">
                        <?= count($items) ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="btn-login">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper">
        <h2 class="page-title">My Cart</h2>

        <?php if (empty($items)): ?>

            <div class="empty-cart visible">
                <div class="empty-icon">🛒</div>
                <h3>Your cart is empty</h3>
                <p>You haven't added any items yet.</p>
                <a href="browser.php" class="btn-browse">Browse Listings</a>
            </div>

        <?php else: ?>

            <div class="cart-layout">

             
                <div class="cart-items">
                    <?php foreach ($items as $item): ?>
                        <div class="cart-item">

                            
                            <?php if ($item['image']): ?>
                                <img src="<?= htmlspecialchars($item['image']) ?>"
                                     class="item-image"
                                     style="object-fit:cover;border-radius:8px;"
                                     alt="<?= htmlspecialchars($item['title']) ?>">
                            <?php else: ?>
                                <div class="item-image">📖</div>
                            <?php endif; ?>

                            
                            <div class="item-details">
                                <div class="item-title">
                                    <a href="listing.php?id=<?= $item['listing_id'] ?>"
                                       style="color:#1a3c5e;text-decoration:none;">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </a>
                                </div>
                                <div class="item-meta">
                                    Condition: <strong><?= ucfirst(str_replace('_',' ',$item['condition'])) ?></strong> ·
                                    Seller: <strong><?= htmlspecialchars($item['seller_name']) ?></strong>
                                </div>
                            </div>

                            
                            <div class="item-right">
                                <div class="item-price">R<?= number_format($item['price'], 2) ?></div>

                               
                                <form method="POST" action="cart.php">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    <button type="submit" name="remove" class="btn-remove">Remove</button>
                                </form>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-summary">
                    <div class="summary-header">Order Summary</div>
                    <div class="summary-body">

                        <?php foreach ($items as $item): ?>
                            <div class="summary-row">
                                <span><?= htmlspecialchars(substr($item['title'], 0, 25)) ?>...</span>
                                <span>R<?= number_format($item['price'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>

                        <div class="summary-divider"></div>

                        <div class="summary-row">
                            <span><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?></span>
                        </div>

                        <div class="summary-row total-row">
                            <span>Total</span>
                            <span>R<?= number_format($total, 2) ?></span>
                        </div>
                    </div>

                    <button class="btn-checkout">Proceed to Checkout</button>
                    <a href="browser.php" class="btn-continue">← Continue Shopping</a>
                </div>

            </div>

        <?php endif; ?>
    </div>

    <footer class="footer">
           © Copyrights: 2026 </> Coded by Khensy
    </footer>

</body>
</html>