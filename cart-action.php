<?php

require_once 'includes/db.php';

header('Content-Type: application/json');


if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in first.']);
    exit();
}

$action     = $_POST['action'] ?? '';
$listing_id = intval($_POST['listing_id'] ?? 0);
$user_id    = $_SESSION['user_id'];

if ($action === 'add' && $listing_id) {

  
    $check = $conn->query("SELECT seller_id FROM listings WHERE listing_id = $listing_id AND status = 'active'");
    if ($check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Listing not found.']);
        exit();
    }

    $seller = $check->fetch_assoc();
    if ($seller['seller_id'] == $user_id) {
        echo json_encode(['success' => false, 'message' => 'You cannot buy your own listing.']);
        exit();
    }

    $exists = $conn->query("SELECT cart_id FROM cart_items WHERE user_id = $user_id AND listing_id = $listing_id");
    if ($exists->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Already in your cart.']);
        exit();
    }

    $conn->query("INSERT INTO cart_items (user_id, listing_id) VALUES ($user_id, $listing_id)");

    $count = $conn->query("SELECT COUNT(*) AS cnt FROM cart_items WHERE user_id = $user_id")->fetch_assoc()['cnt'];

    echo json_encode(['success' => true, 'cartCount' => $count]);
}
?>