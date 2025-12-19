<?php
include '../config/database.php';
include '../config/session.php';
requireRole('delivery');

$delivery_id = getUserId();

// Handle delivery actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $action = $_POST['action'];
    
    if ($action == 'accept') {
        // Accept delivery
        $stmt = $conn->prepare("UPDATE orders SET delivery_person_id = ?, status = 'out_for_delivery', updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("ii", $delivery_id, $order_id);
        $stmt->execute();
        
        // Notify customer
        $customer_id = $conn->query("SELECT customer_id FROM orders WHERE order_id = $order_id")->fetch_assoc()['customer_id'];
        $delivery_name = getUserName();
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message, type) VALUES (?, ?, 'Driver Assigned', 'Your order is out for delivery with $delivery_name', 'delivery')");
        $stmt->bind_param("ii", $customer_id, $order_id);
        $stmt->execute();
        
    } elseif ($action == 'delivered') {
        // Mark as delivered
        $stmt = $conn->prepare("UPDATE orders SET status = 'delivered', updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        
        // Notify customer
        $customer_id = $conn->query("SELECT customer_id FROM orders WHERE order_id = $order_id")->fetch_assoc()['customer_id'];
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message, type) VALUES (?, ?, 'Order Delivered', 'Your order has been delivered. Enjoy your meal!', 'delivery')");
        $stmt->bind_param("ii", $customer_id, $order_id);
        $stmt->execute();
    }
    
    header('Location: dashboard.php?updated=1');
    exit;
}

// Get statistics
$active_deliveries = $conn->query("SELECT COUNT(*) as count FROM orders WHERE delivery_person_id = $delivery_id AND status = 'out_for_delivery'")->fetch_assoc()['count'];
$completed_today = $conn->query("SELECT COUNT(*) as count FROM orders WHERE delivery_person_id = $delivery_id AND status = 'delivered' AND order_date = CURDATE()")->fetch_assoc()['count'];
$available_deliveries = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'ready' AND delivery_person_id IS NULL")->fetch_assoc()['count'];

// Get my active deliveries
$my_deliveries = $conn->query("
    SELECT o.*, u.full_name as customer_name, u.phone_number, u.address
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    WHERE o.delivery_person_id = $delivery_id AND o.status = 'out_for_delivery'
    ORDER BY o.order_date ASC
");

// Get available deliveries
$available = $conn->query("
    SELECT o.*, u.full_name as customer_name, u.phone_number, u.address
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    WHERE o.status = 'ready' AND o.delivery_person_id IS NULL
    ORDER BY o.order_date ASC, o.order_time ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Dashboard - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 40px; color: #4CAF50; margin-bottom: 10px; }
        .delivery-card { background: white; padding: 25px; border-radius: 15px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .customer-info { background: #f8f9fa; padding: 15px; border-radius: 10px; margin: 15px 0; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-accept { background: #4CAF50; color: white; }
        .btn-delivered { background: #2196F3; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
    <script>
        setInterval(function() { location.reload(); }, 20000); // Refresh every 20 seconds
    </script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🚗 Delivery Dashboard</h1>
            <div>
                <span><?php echo getUserName(); ?></span> | 
                <a href="../auth/logout.php" style="color: white;">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="success-msg">✓ Status updated successfully!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $active_deliveries; ?></h3>
                <p>Active Deliveries</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $available_deliveries; ?></h3>
                <p>Available Deliveries</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $completed_today; ?></h3>
                <p>Completed Today</p>
            </div>
        </div>

        <h2 style="margin-bottom: 20px;">My Active Deliveries</h2>
        <?php if ($my_deliveries->num_rows > 0): ?>
            <?php while($order = $my_deliveries->fetch_assoc()): ?>
                <div class="delivery-card">
                    <h3>Order #<?php echo $order['order_id']; ?> - $<?php echo number_format($order['total_amount'], 2); ?></h3>
                    <div class="customer-info">
                        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                        <p><strong>Phone:</strong> <a href="tel:<?php echo $order['phone_number']; ?>"><?php echo htmlspecialchars($order['phone_number']); ?></a></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                        <?php if ($order['delivery_instructions']): ?>
                            <p><strong>Instructions:</strong> <?php echo htmlspecialchars($order['delivery_instructions']); ?></p>
                        <?php endif; ?>
                    </div>
                    <form method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <input type="hidden" name="action" value="delivered">
                        <button type="submit" class="btn btn-delivered">✓ Mark as Delivered</button>
                    </form>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">No active deliveries</p>
        <?php endif; ?>

        <h2 style="margin: 40px 0 20px;">Available Deliveries</h2>
        <?php if ($available->num_rows > 0): ?>
            <?php while($order = $available->fetch_assoc()): ?>
                <div class="delivery-card">
                    <h3>Order #<?php echo $order['order_id']; ?> - $<?php echo number_format($order['total_amount'], 2); ?></h3>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                    <p><strong>Order Time:</strong> <?php echo date('h:i A', strtotime($order['order_time'])); ?></p>
                    <form method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <input type="hidden" name="action" value="accept">
                        <button type="submit" class="btn btn-accept">Accept Delivery</button>
                    </form>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">No available deliveries</p>
        <?php endif; ?>
    </div>
</body>
</html>