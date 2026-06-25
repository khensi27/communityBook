<?php

require_once 'includes/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$buyer_id = $_SESSION['user_id'];

// ── FETCH CART ITEMS (same query style as cart.php) ──────────
$sql = "SELECT ci.cart_id, l.listing_id, l.title, l.price, l.seller_id
        FROM cart_items ci
        JOIN listings l ON ci.listing_id = l.listing_id
        WHERE ci.user_id = $buyer_id
        AND l.status = 'active'";
$result = $conn->query($sql);

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

if (empty($items)) {
    redirect('cart.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_checkout'])) {

    $bySeller = [];
    foreach ($items as $item) {
        $bySeller[$item['seller_id']][] = $item;
    }

    $orderIds = [];

    foreach ($bySeller as $seller_id => $sellerItems) {

        $total = 0;
        foreach ($sellerItems as $i) $total += $i['price'];

        $stmt = $conn->prepare(
            "INSERT INTO orders (buyer_id, seller_id, total_amount, status)
             VALUES (?, ?, ?, 'pending')"
        );
        $stmt->bind_param("iid", $buyer_id, $seller_id, $total);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();
        $orderIds[] = $order_id;

        foreach ($sellerItems as $i) {
            $itemStmt = $conn->prepare(
                "INSERT INTO order_items (order_id, listing_id, price_at_sale)
                 VALUES (?, ?, ?)"
            );
            $itemStmt->bind_param("iid", $order_id, $i['listing_id'], $i['price']);
            $itemStmt->execute();
            $itemStmt->close();

            $conn->query("UPDATE listings SET status = 'sold' WHERE listing_id = " . intval($i['listing_id']));
        }
    }

    $conn->query("DELETE FROM cart_items WHERE user_id = $buyer_id");

    redirect('order-confirmation.php?ids=' . implode(',', $orderIds));
}

$total = 0;
foreach ($items as $i) $total += $i['price'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <a href="cart.php">🛒 Cart</a>
            <a href="logout.php" class="btn-login">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper">
        <h2 class="page-title">✅ Confirm Your Order</h2>

        <div class="cart-layout">

            <div class="cart-items">
                <?php foreach ($items as $item): ?>
                    <div class="cart-item">
                        <div class="item-image">📖</div>
                        <div class="item-details">
                            <div class="item-title"><?= htmlspecialchars($item['title']) ?></div>
                        </div>
                        <div class="item-right">
                            <div class="item-price">R<?= number_format($item['price'], 2) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="order-summary">
                <div class="summary-header">Order Total</div>
                <div class="summary-body">
                    <div class="summary-row total-row">
                        <span>Total</span>
                        <span>R<?= number_format($total, 2) ?></span>
                    </div>
                </div>
                
                <form method="POST" action="checkout.php">
                    <input type="hidden" name="confirm_checkout" value="1">
                    <button type="submit" class="btn-checkout">Place Order</button>
                </form>

                <a href="cart.php" class="btn-continue">← Back to Cart</a>
            </div>

        </div>
    </div>

    <footer class="footer">
         © Copyrights: 2026 </> Coded by Khensy
    </footer>

</body>
</html>