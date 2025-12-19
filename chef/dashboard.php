<?php
include '../config/database.php';
include '../config/session.php';
requireRole('chef');

$chef_id = getUserId();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];
    
    // Update order status
    $stmt = $conn->prepare("UPDATE orders SET status = ?, chef_id = ?, updated_at = NOW() WHERE order_id = ?");
    $stmt->bind_param("sii", $new_status, $chef_id, $order_id);
    $stmt->execute();
    
    // Log status change
    $stmt = $conn->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by) SELECT ?, status, ?, ? FROM orders WHERE order_id = ?");
    $stmt->bind_param("isii", $order_id, $new_status, $chef_id, $order_id);
    $stmt->execute();
    
    // Get customer_id for notification
    $customer_id = $conn->query("SELECT customer_id FROM orders WHERE order_id = $order_id")->fetch_assoc()['customer_id'];
    
    // Create notification for customer
    $status_messages = [
        'confirmed' => 'Your order has been confirmed and will be prepared soon.',
        'preparing' => 'Chef has started preparing your order.',
        'ready' => 'Your order is ready for pickup!'
    ];
    
    $notif_message = $status_messages[$new_status] ?? 'Order status updated';
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message, type) VALUES (?, ?, 'Order Update', ?, 'order')");
    $stmt->bind_param("iis", $customer_id, $order_id, $notif_message);
    $stmt->execute();
    
    header('Location: dashboard.php?updated=1');
    exit;
}

// Get statistics
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status IN ('placed', 'confirmed')")->fetch_assoc()['count'];
$preparing_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'preparing'")->fetch_assoc()['count'];
$completed_today = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'ready' AND order_date = CURDATE()")->fetch_assoc()['count'];

// Get active orders
$orders = $conn->query("
    SELECT o.*, u.full_name as customer_name, u.phone_number 
    FROM orders o 
    JOIN users u ON o.customer_id = u.user_id 
    WHERE o.status IN ('placed', 'confirmed', 'preparing')
    ORDER BY o.order_date ASC, o.order_time ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chef Dashboard - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #FF6B6B 0%, #EE5A6F 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 40px; color: #FF6B6B; margin-bottom: 10px; }
        .stat-card p { color: #666; }
        .order-card { background: white; padding: 25px; border-radius: 15px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .order-id { font-size: 20px; font-weight: bold; color: #FF6B6B; }
        .order-time { color: #666; font-size: 14px; }
        .urgent { background: #fff3cd; padding: 5px 12px; border-radius: 12px; color: #856404; font-weight: bold; font-size: 12px; }
        .order-items { margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 10px; }
        .item-row { display: flex; justify-content: space-between; margin-bottom: 8px; }
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-confirm { background: #4CAF50; color: white; }
        .btn-start { background: #FF9800; color: white; }
        .btn-ready { background: #2196F3; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
    <script>
        setInterval(function() { location.reload(); }, 15000); // Refresh every 15 seconds
    </script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👨‍🍳 Chef Dashboard</h1>
            <div>
                <span><?php echo getUserName(); ?></span> | 
                <a href="../auth/logout.php" style="color: white;">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="success-msg">✓ Order status updated successfully!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $pending_orders; ?></h3>
                <p>Pending Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $preparing_orders; ?></h3>
                <p>Currently Preparing</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $completed_today; ?></h3>
                <p>Completed Today</p>
            </div>
        </div>

        <h2 style="margin-bottom: 20px;">Active Orders</h2>
        <?php if ($orders->num_rows > 0): ?>
            <?php while($order = $orders->fetch_assoc()): 
                // Get order items
                $items = $conn->query("SELECT od.*, m.item_name FROM order_details od JOIN menu m ON od.item_id = m.item_id WHERE od.order_id = {$order['order_id']}");
                
                // Check if order is urgent (more than 30 minutes old)
                $order_timestamp = strtotime($order['order_date'].' '.$order['order_time']);
                $is_urgent = (time() - $order_timestamp) > 1800; // 30 minutes
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #<?php echo $order['order_id']; ?></span>
                            <?php if ($is_urgent): ?>
                                <span class="urgent">⚠️ URGENT</span>
                            <?php endif; ?>
                        </div>
                        <div class="order-time">
                            <?php echo date('h:i A', strtotime($order['order_time'])); ?> - 
                            <?php echo htmlspecialchars($order['customer_name']); ?>
                        </div>
                    </div>

                    <div class="order-items">
                        <strong>Items:</strong>
                        <?php while($item = $items->fetch_assoc()): ?>
                            <div class="item-row">
                                <span><?php echo $item['quantity']; ?>x <?php echo htmlspecialchars($item['item_name']); ?></span>
                                <span>$<?php echo number_format($item['subtotal'], 2); ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <p><strong>Current Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                    <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>

                    <div class="action-buttons">
                        <?php if ($order['status'] == 'placed'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <input type="hidden" name="new_status" value="confirmed">
                                <button type="submit" class="btn btn-confirm">✓ Confirm Order</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($order['status'] == 'confirmed'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <input type="hidden" name="new_status" value="preparing">
                                <button type="submit" class="btn btn-start">🍳 Start Preparing</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($order['status'] == 'preparing'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <input type="hidden" name="new_status" value="ready">
                                <button type="submit" class="btn btn-ready">✓ Mark as Ready</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="background: white; padding: 60px; text-align: center; border-radius: 15px;">
                <h3 style="color: #999;">No active orders</h3>
                <p style="color: #666;">New orders will appear here</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>