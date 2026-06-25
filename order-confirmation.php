<?php

require_once 'includes/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}


$idsParam = $_GET['ids'] ?? '';
$ids = array_filter(array_map('intval', explode(',', $idsParam)));

if (empty($ids)) {
    redirect('index.php');
}

$idList = implode(',', $ids);
$orders = $conn->query(
    "SELECT * FROM orders WHERE order_id IN ($idList) AND buyer_id = " . intval($_SESSION['user_id'])
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <a href="logout.php" class="btn-login">Logout</a>
        </div>
    </nav>

    <div style="max-width:600px;margin:60px auto;text-align:center;padding:0 20px;">
        <div style="font-size:60px;margin-bottom:16px;">✅</div>
        <h1 style="color:#1a3c5e;margin-bottom:10px;">Order Placed Successfully!</h1>
        <p style="color:#6b7a99;margin-bottom:30px;">
            Thank you for your purchase. The seller will be notified and your order is now pending confirmation.
        </p>

        <div style="text-align:left;background:white;border:1px solid #d0dae8;border-radius:10px;padding:20px;margin-bottom:24px;">
            <?php while ($o = $orders->fetch_assoc()): ?>
                <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f4f8;">
                    <span>Order #<?= $o['order_id'] ?></span>
                    <span style="color:#2e7d52;font-weight:bold;">R<?= number_format($o['total_amount'], 2) ?></span>
                </div>
            <?php endwhile; ?>
        </div>

        <a href="browser.php" style="display:inline-block;background:#1a3c5e;color:white;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:bold;">
            Continue Shopping
        </a>
    </div>

    <footer class="footer">
        © Copyrights: 2026 </> Coded by Khensy
    </footer>

</body>
</html>