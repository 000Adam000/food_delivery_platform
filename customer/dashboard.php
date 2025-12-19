<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Get statistics
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id")->fetch_assoc()['count'];
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id AND status NOT IN ('delivered', 'cancelled')")->fetch_assoc()['count'];
$cart_items = $conn->query("SELECT COUNT(*) as count FROM cart WHERE customer_id = $customer_id")->fetch_assoc()['count'];

// Get recent orders
$recent_orders = $conn->query("SELECT * FROM orders WHERE customer_id = $customer_id ORDER BY order_date DESC, order_time DESC LIMIT 5");

// Get unread notifications count
$unread_notif = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $customer_id AND is_read = FALSE")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - FoodHub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo h1 {
            font-size: 28px;
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .notif-badge {
            position: relative;
            cursor: pointer;
            font-size: 24px;
        }
        .notif-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        nav {
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        nav ul {
            list-style: none;
            display: flex;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        nav li a {
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        nav li a:hover, nav li a.active {
            background: #667eea;
            color: white;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .welcome {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .welcome h2 {
            color: #333;
            margin-bottom: 10px;
        }
        .welcome p {
            color: #666;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            font-size: 42px;
            margin-bottom: 10px;
        }
        .stat-card p {
            font-size: 16px;
            opacity: 0.9;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .action-btn {
            display: block;
            padding: 20px;
            background: white;
            border-radius: 15px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .action-btn .icon {
            font-size: 36px;
            margin-bottom: 10px;
        }
        .recent-orders {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .recent-orders h3 {
            margin-bottom: 20px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #666;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-placed { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #cce5ff; color: #004085; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-out_for_delivery { background: #cfe2ff; color: #084298; }
        .status-delivered { background: #d4edda; color: #155724; }
        .btn-view {
            padding: 6px 12px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <h1>🍽️ FoodHub</h1>
            </div>
            <div class="user-menu">
                <a href="notifications.php" class="notif-badge">
                    🔔
                    <?php if ($unread_notif > 0): ?>
                        <span class="notif-count"><?php echo $unread_notif; ?></span>
                    <?php endif; ?>
                </a>
                <span style="color: white;">👤 <?php echo getUserName(); ?></span>
                <a href="../auth/logout.php" style="color: white;">Logout</a>
            </div>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="menu.php">Browse Menu</a></li>
            <li><a href="cart.php">My Cart (<?php echo $cart_items; ?>)</a></li>
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="profile.php">Profile</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="welcome">
            <h2>Welcome back, <?php echo getUserName(); ?>! 👋</h2>
            <p>Ready to order some delicious food?</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $pending_orders; ?></h3>
                <p>Active Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $cart_items; ?></h3>
                <p>Items in Cart</p>
            </div>
        </div>

        <div class="quick-actions">
            <a href="menu.php" class="action-btn">
                <div class="icon">🍕</div>
                <strong>Browse Menu</strong>
            </a>
            <a href="cart.php" class="action-btn">
                <div class="icon">🛒</div>
                <strong>View Cart</strong>
            </a>
            <a href="my_orders.php" class="action-btn">
                <div class="icon">📦</div>
                <strong>My Orders</strong>
            </a>
            <a href="profile.php" class="action-btn">
                <div class="icon">👤</div>
                <strong>My Profile</strong>
            </a>
        </div>

        <div class="recent-orders">
            <h3>Recent Orders</h3>
            <?php if ($recent_orders->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($order = $recent_orders->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td><?php echo $order['order_date']; ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="track_order.php?id=<?php echo $order['order_id']; ?>" class="btn-view">Track</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #666; text-align: center; padding: 20px;">
                    No orders yet. <a href="menu.php" style="color: #667eea;">Start ordering!</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh notifications every 10 seconds
        setInterval(function() {
            fetch('../api/get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.unread_count > 0) {
                        document.querySelector('.notif-count').textContent = data.unread_count;
                        document.querySelector('.notif-count').style.display = 'flex';
                    } else {
                        const badge = document.querySelector('.notif-count');
                        if (badge) badge.style.display = 'none';
                    }
                });
        }, 10000);
    </script>
</body>
</html>