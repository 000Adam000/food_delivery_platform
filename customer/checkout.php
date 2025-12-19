<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Get cart items
$cart_items = $conn->query("
    SELECT c.*, m.item_name, m.price, (m.price * c.quantity) as subtotal
    FROM cart c
    JOIN menu m ON c.item_id = m.item_id
    WHERE c.customer_id = $customer_id
");

$items = [];
$total = 0;
while ($item = $cart_items->fetch_assoc()) {
    $items[] = $item;
    $total += $item['subtotal'];
}

if (empty($items)) {
    header('Location: cart.php');
    exit;
}

// Get customer info
$customer = $conn->query("SELECT * FROM users WHERE user_id = $customer_id")->fetch_assoc();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $delivery_address = trim($_POST['delivery_address']);
    $delivery_instructions = trim($_POST['delivery_instructions']);
    $payment_method = $_POST['payment_method'];
    
    if (empty($delivery_address)) {
        $error = "Delivery address is required!";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create order
            $order_date = date('Y-m-d');
            $order_time = date('H:i:s');
            $status = 'placed';
            
            $stmt = $conn->prepare("INSERT INTO orders (customer_id, order_date, order_time, status, total_amount, delivery_address, delivery_instructions, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdssss", $customer_id, $order_date, $order_time, $status, $total, $delivery_address, $delivery_instructions, $payment_method);
            $stmt->execute();
            
            $order_id = $conn->insert_id;
            
            // Insert order details from cart
            $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, item_id, quantity, price_at_order, subtotal) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($items as $item) {
                $stmt_detail->bind_param("iiidd", $order_id, $item['item_id'], $item['quantity'], $item['price'], $item['subtotal']);
                $stmt_detail->execute();
            }
            
            // Clear cart
            $conn->query("DELETE FROM cart WHERE customer_id = $customer_id");
            
            // Create notification for customer
            $notif_title = "Order Placed Successfully";
            $notif_message = "Your order #$order_id has been placed and is waiting for confirmation.";
            $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message, type) VALUES (?, ?, ?, ?, 'order')");
            $stmt_notif->bind_param("iiss", $customer_id, $order_id, $notif_title, $notif_message);
            $stmt_notif->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to order confirmation
            header("Location: track_order.php?id=$order_id&placed=1");
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error placing order. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        .checkout-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; }
        .section { background: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .section h2 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; }
        .order-item { display: flex; justify-content: space-between; padding: 15px 0; border-bottom: 1px solid #e0e0e0; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .total-row { font-size: 24px; font-weight: bold; color: #667eea; padding-top: 15px; border-top: 2px solid #667eea; }
        .place-order-btn { width: 100%; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-size: 18px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>✓ Checkout</h1>
        </div>
    </div>

    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="checkout-grid">
            <div>
                <form method="POST">
                    <div class="section">
                        <h2>Delivery Information</h2>
                        <div class="form-group">
                            <label>Full Name:</label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['full_name']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Phone Number:</label>
                            <input type="text" value="<?php echo htmlspecialchars($customer['phone_number']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Delivery Address: *</label>
                            <textarea name="delivery_address" rows="3" required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Delivery Instructions (Optional):</label>
                            <textarea name="delivery_instructions" rows="2" placeholder="e.g., Ring the doorbell twice"></textarea>
                        </div>
                    </div>

                    <div class="section">
                        <h2>Payment Method</h2>
                        <div class="form-group">
                            <label>
                                <input type="radio" name="payment_method" value="cash" checked> 💵 Cash on Delivery
                            </label>
                            <label style="margin-top: 10px;">
                                <input type="radio" name="payment_method" value="card"> 💳 Card on Delivery
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="place-order-btn">Place Order 🎉</button>
                </form>
            </div>

            <div class="section">
                <h2>Order Summary</h2>
                <?php foreach ($items as $item): ?>
                    <div class="order-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            <p style="color: #666; font-size: 14px;">Qty: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></p>
                        </div>
                        <strong>$<?php echo number_format($item['subtotal'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="summary-row total-row">
                    <span>Total:</span>
                    <span>$<?php echo number_format($total, 2); ?></span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>