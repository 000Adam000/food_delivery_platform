<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Get all orders
$orders = $conn->query("SELECT * FROM orders WHERE customer_id = $customer_id ORDER BY order_date DESC, order_time DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .order-card { background: white; padding: 25px; border-radius: 15px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .order-id { font-size: 20px; font-weight: bold; color: #667eea; }
        .status-badge { padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: bold; }
        .status-placed { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #cce5ff; color: #004085; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-out_for_delivery { background: #cfe2ff; color: #084298; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .order-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .info-item { }
        .info-label { font-size: 12px; color: #666; margin-bottom: 5px; }
        .info-value { font-weight: 600; color: #333; }
        .track-btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📦 My Orders</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="menu.php">Browse Menu</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="my_orders.php" style="background: #667eea; color: white;">My Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <h2 style="margin-bottom: 20px;">Order History</h2>
        <?php if ($orders->num_rows > 0): ?>
            <?php while($order = $orders->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-id">Order #<?php echo $order['order_id']; ?></span>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                        </span>
                    </div>
                    <div class="order-info">
                        <div class="info-item">
                            <div class="info-label">Order Date</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Time</div>
                            <div class="info-value"><?php echo date('h:i A', strtotime($order['order_time'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Total Amount</div>
                            <div class="info-value" style="color: #667eea; font-size: 20px;">$<?php echo number_format($order['total_amount'], 2); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Payment Method</div>
                            <div class="info-value"><?php echo ucfirst($order['payment_method']); ?> on Delivery</div>
                        </div>
                    </div>
                    <a href="track_order.php?id=<?php echo $order['order_id']; ?>" class="track-btn">Track Order →</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="background: white; padding: 60px; text-align: center; border-radius: 15px;">
                <h3 style="color: #999;">No orders yet</h3>
                <p style="color: #666; margin: 15px 0;">Start ordering delicious food!</p>
                <a href="menu.php" style="display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px;">Browse Menu</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>