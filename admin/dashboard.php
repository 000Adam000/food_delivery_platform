<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_customers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")->fetch_assoc()['count'];
$total_chefs = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'chef'")->fetch_assoc()['count'];
$total_delivery = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'delivery'")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$orders_today = $conn->query("SELECT COUNT(*) as count FROM orders WHERE order_date = CURDATE()")->fetch_assoc()['count'];
$revenue_today = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE order_date = CURDATE() AND status = 'delivered'")->fetch_assoc()['total'] ?? 0;
$active_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status NOT IN ('delivered', 'cancelled')")->fetch_assoc()['count'];

// Get recent orders
$recent_orders = $conn->query("
    SELECT o.*, u.full_name as customer_name 
    FROM orders o 
    JOIN users u ON o.customer_id = u.user_id 
    ORDER BY o.order_date DESC, o.order_time DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; transition: all 0.3s; }
        nav li a:hover, nav li a.active { background: #3498db; color: white; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 40px; color: #3498db; margin-bottom: 10px; }
        .stat-card p { color: #666; }
        .section { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-badge { padding: 5px 12px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .status-placed { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #cce5ff; color: #004085; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-out_for_delivery { background: #cfe2ff; color: #084298; }
        .status-delivered { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👔 Admin Dashboard</h1>
            <div>
                <span><?php echo getUserName(); ?></span> | 
                <a href="../auth/logout.php" style="color: white;">Logout</a>
            </div>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="users.php">User Management</a></li>
            <li><a href="menu_management.php">Menu Management</a></li>
            <li><a href="orders.php">All Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <h2 style="margin-bottom: 20px;">System Overview</h2>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_users; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_customers; ?></h3>
                <p>Customers</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_chefs; ?></h3>
                <p>Chefs</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_delivery; ?></h3>
                <p>Delivery Personnel</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $orders_today; ?></h3>
                <p>Orders Today</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $active_orders; ?></h3>
                <p>Active Orders</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($revenue_today, 2); ?></h3>
                <p>Revenue Today</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
        </div>

        <div class="section">
            <h2 style="margin-bottom: 20px;">Recent Orders</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($order = $recent_orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo $order['order_date']; ?></td>
                            <td><?php echo date('h:i A', strtotime($order['order_time'])); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>