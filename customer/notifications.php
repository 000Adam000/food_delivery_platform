<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Mark notification as read if requested
if (isset($_GET['mark_read'])) {
    $notif_id = $_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $customer_id);
    $stmt->execute();
    header('Location: notifications.php');
    exit;
}

// Get all notifications
$notifications = $conn->query("
    SELECT n.*, o.order_id 
    FROM notifications n 
    LEFT JOIN orders o ON n.order_id = o.order_id 
    WHERE n.user_id = $customer_id 
    ORDER BY n.created_at DESC
");

// Get unread count
$unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $customer_id AND is_read = FALSE")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; }
        nav li a:hover { background: #667eea; color: white; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .notification-card { background: white; padding: 20px; border-radius: 15px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s; }
        .notification-card:hover { transform: translateX(5px); }
        .notification-card.unread { border-left: 4px solid #667eea; background: #f8f9ff; }
        .notif-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .notif-title { font-weight: 600; color: #333; font-size: 16px; }
        .notif-time { font-size: 12px; color: #999; }
        .notif-message { color: #666; line-height: 1.6; margin-bottom: 10px; }
        .notif-badge { display: inline-block; padding: 4px 10px; background: #667eea; color: white; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .type-order { background: #4CAF50; }
        .type-delivery { background: #FF9800; }
        .type-system { background: #2196F3; }
        .notif-actions { display: flex; gap: 10px; margin-top: 10px; }
        .btn-small { padding: 6px 15px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; font-size: 12px; }
        .btn-mark-read { background: #6c757d; }
        .empty-state { background: white; padding: 60px; text-align: center; border-radius: 15px; }
        .empty-state h3 { color: #999; margin-bottom: 15px; }
        .mark-all-read { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🔔 Notifications</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="menu.php">Browse Menu</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="notifications.php" style="background: #667eea; color: white;">Notifications</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>All Notifications <?php if($unread_count > 0) echo "($unread_count unread)"; ?></h2>
            <?php if ($unread_count > 0): ?>
                <form method="POST" action="mark_all_read.php" style="display: inline;">
                    <button type="submit" class="mark-all-read">Mark All as Read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($notifications->num_rows > 0): ?>
            <?php while($notif = $notifications->fetch_assoc()): ?>
                <div class="notification-card <?php echo !$notif['is_read'] ? 'unread' : ''; ?>">
                    <div class="notif-header">
                        <div>
                            <span class="notif-title"><?php echo htmlspecialchars($notif['title']); ?></span>
                            <span class="notif-badge type-<?php echo $notif['type']; ?>">
                                <?php echo ucfirst($notif['type']); ?>
                            </span>
                        </div>
                        <span class="notif-time"><?php echo date('M d, h:i A', strtotime($notif['created_at'])); ?></span>
                    </div>
                    <p class="notif-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                    <div class="notif-actions">
                        <?php if ($notif['order_id']): ?>
                            <a href="track_order.php?id=<?php echo $notif['order_id']; ?>" class="btn-small">View Order</a>
                        <?php endif; ?>
                        <?php if (!$notif['is_read']): ?>
                            <a href="notifications.php?mark_read=<?php echo $notif['notification_id']; ?>" class="btn-small btn-mark-read">Mark as Read</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3>🔕 No notifications yet</h3>
                <p style="color: #666;">You'll see updates about your orders here</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>