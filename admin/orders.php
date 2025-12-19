<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

// Filter by status
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT o.*, u.full_name as customer_name, 
        c.full_name as chef_name, 
        d.full_name as delivery_name
        FROM orders o
        JOIN users u ON o.customer_id = u.user_id
        LEFT JOIN users c ON o.chef_id = c.user_id
        LEFT JOIN users d ON o.delivery_person_id = d.user_id
        WHERE 1=1";

if ($status_filter) {
    $sql .= " AND o.status = '$status_filter'";
}

if ($search) {
    $sql .= " AND (o.order_id = '$search' OR u.full_name LIKE '%$search%')";
}

$sql .= " ORDER BY o.order_date DESC, o.order_time DESC";

$orders = $conn->query($sql);

// Get statistics
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$active_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status NOT IN ('delivered', 'cancelled')")->fetch_assoc()['count'];
$revenue_today = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE order_date = CURDATE() AND status = 'delivered'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Orders - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; }
        nav li a:hover, nav li a.active { background: #3498db; color: white; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 40px; color: #3498db; margin-bottom: 10px; }
        .filters { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        .filter-btn { padding: 10px 20px; border: 2px solid #3498db; border-radius: 20px; background: white; color: #3498db; text-decoration: none; }
        .filter-btn:hover, .filter-btn.active { background: #3498db; color: white; }
        .search-box { flex: 1; min-width: 250px; }
        .search-box input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; }
        table { width: 100%; background: white; border-collapse: collapse; border-radius: 15px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-badge { padding: 5px 12px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .status-placed { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #cce5ff; color: #004085; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-out_for_delivery { background: #cfe2ff; color: #084298; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .btn-small { padding: 6px 12px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📦 All Orders</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="users.php">User Management</a></li>
            <li><a href="menu_management.php">Menu Management</a></li>
            <li><a href="orders.php" class="active">All Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $active_orders; ?></h3>
                <p>Active Orders</p>
            </div>
            <div class="stat-card">
                <h3>$<?php echo number_format($revenue_today, 2); ?></h3>
                <p>Revenue Today</p>
            </div>
        </div>

        <div class="filters">
            <strong>Filter by Status:</strong>
            <a href="orders.php" class="filter-btn <?php echo !$status_filter ? 'active' : ''; ?>">All</a>
            <a href="orders.php?status=placed" class="filter-btn <?php echo $status_filter=='placed' ? 'active' : ''; ?>">Placed</a>
            <a href="orders.php?status=confirmed" class="filter-btn <?php echo $status_filter=='confirmed' ? 'active' : ''; ?>">Confirmed</a>
            <a href="orders.php?status=preparing" class="filter-btn <?php echo $status_filter=='preparing' ? 'active' : ''; ?>">Preparing</a>
            <a href="orders.php?status=ready" class="filter-btn <?php echo $status_filter=='ready' ? 'active' : ''; ?>">Ready</a>
            <a href="orders.php?status=out_for_delivery" class="filter-btn <?php echo $status_filter=='out_for_delivery' ? 'active' : ''; ?>">Out for Delivery</a>
            <a href="orders.php?status=delivered" class="filter-btn <?php echo $status_filter=='delivered' ? 'active' : ''; ?>">Delivered</a>
            
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px;">
                    <input type="text" name="search" placeholder="Search by Order ID or Customer Name..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" style="padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 8px; cursor: pointer;">Search</button>
                </form>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date & Time</th>
                    <th>Total</th>
                    <th>Chef</th>
                    <th>Delivery</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders->num_rows > 0): ?>
                    <?php while($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>
                                <?php echo date('M d, Y', strtotime($order['order_date'])); ?><br>
                                <small style="color: #666;"><?php echo date('h:i A', strtotime($order['order_time'])); ?></small>
                            </td>
                            <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            <td><?php echo $order['chef_name'] ? htmlspecialchars($order['chef_name']) : '-'; ?></td>
                            <td><?php echo $order['delivery_name'] ? htmlspecialchars($order['delivery_name']) : '-'; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst($order['payment_method']); ?></td>
                            <td>
                                <a href="order_details.php?id=<?php echo $order['order_id']; ?>" class="btn-small">View Details</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                            No orders found matching your criteria
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>