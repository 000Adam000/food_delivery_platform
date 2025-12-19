<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = getUserId();
    $item_id = $_POST['item_id'];
    
    // Check if item already in cart
    $check = $conn->prepare("SELECT cart_id, quantity FROM cart WHERE customer_id = ? AND item_id = ?");
    $check->bind_param("ii", $customer_id, $item_id);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        // Item exists, increment quantity
        $cart = $result->fetch_assoc();
        $new_quantity = $cart['quantity'] + 1;
        $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
        $update->bind_param("ii", $new_quantity, $cart['cart_id']);
        $update->execute();
    } else {
        // Add new item to cart
        $insert = $conn->prepare("INSERT INTO cart (customer_id, item_id, quantity) VALUES (?, ?, 1)");
        $insert->bind_param("ii", $customer_id, $item_id);
        $insert->execute();
    }
    
    header('Location: menu.php?added=1');
    exit;
}
?>