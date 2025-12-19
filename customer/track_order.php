<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();
$order_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get order details
$stmt = $conn->prepare("SELECT o.*, u.full_name as customer_name, d.full_name as driver_name, d.phone_number as driver_phone 
                        FROM orders o 
                        JOIN users u ON o.customer_id = u.user_id 
                        LEFT JOIN users d ON o.delivery_person_id = d.user_id 
                        WHERE o.order_id = ? AND o.customer_id = ?");
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: my_orders.php');
    exit;
}

// Get order items
$items = $conn->query("SELECT od.*, m.item_name FROM order_details od JOIN menu m ON od.item_id = m.item_id WHERE od.order_id = $order_id");

// Get status history
$history = $conn->query("SELECT * FROM order_status_history WHERE order_id = $order_id ORDER BY changed_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Track Order #<?php echo $order_id; ?> - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .section { background: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .section h2 { margin-bottom: 20px; color: #333; }
        .progress-tracker { position: relative; padding: 40px 0; }
        .progress-step { position: relative; padding-left: 60px; margin-bottom: 30px; }
        .progress-step::before { content: ''; position: absolute; left: 20px; top: 0; width: 3px; height: 100%; background: #e0e0e0; }
        .progress-step.completed::before { background: #4CAF50; }
        .progress-step.active::before { background: #667eea; }
        .step-icon { position: absolute; left: 0; top: 0; width: 40px; height: 40px; border-radius: 50%; background: #e0e0e0; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .progress-step.completed .step-icon { background: #4CAF50; color: white; }
        .progress-step.active .step-icon { background: #667eea; color: white; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
        .step-title { font-weight: 600; color: #333; margin-bottom: 5px; }
        .step-time { font-size: 12px; color: #999; }
        .order-items table { width: 100%; border-collapse: collapse; }
        .order-items th, .order-items td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .order-items th { background: #f8f9fa; font-weight: 600; }
        .total-row { font-size: 20px; font-weight: bold; color: #667eea; }
        .driver-info { background: #f8f9fa; padding: 20px; border-radius: 10px; display: flex; align-items: center; gap: 20px; }
        .driver-avatar { width: 60px; height: 60px; border-radius: 50%; background: #667eea; color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; }
    </style>
    <script>
        // Auto-refresh order status every 10 seconds
        setInterval(function() {
            location.reload();
        }, 10000);
    </script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📍 Track Order #<?php echo $order_id; ?></h1>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['placed'])): ?>
            <div class="success-msg">✓ Order placed successfully! Your order is being processed.</div>
        <?php endif; ?>

        <div class="section">
            <h2>Order Status</h2>
            <div class="progress-tracker">
                <div class="progress-step <?php echo in_array($order['status'], ['placed','confirmed','preparing','ready','out_for_delivery','delivered']) ? 'completed' : 'active'; ?>">
                    <div class="step-icon">📝</div>
                    <div class="step-title">Order Placed</div>
                    <div class="step-time"><?php echo date('M d, Y h:i A', strtotime($order['order_date'].' '.$order['order_time'])); ?></div>
                </div>
                <div class="progress-step <?php echo in_array($order['status'], ['confirmed','preparing','ready','out_for_delivery','delivered']) ? 'completed' : ($order['status']=='placed' ? 'active' : ''); ?>">
                    <div class="step-icon">✓</div>
                    <div class="step-title">Order Confirmed</div>
                    <div class="step-time"><?php echo $order['status']=='placed' ? 'Pending' : 'Confirmed'; ?></div>
                </div>
                <div class="progress-step <?php echo in_array($order['status'], ['preparing','ready','out_for_delivery','delivered']) ? 'completed' : ($order['status']=='confirmed' ? 'active' : ''); ?>">
                    <div class="step-icon">👨‍🍳</div>
                    <div class="step-title">Preparing Food</div>
                    <div class="step-time"><?php echo in_array($order['status'], ['preparing','ready','out_for_delivery','delivered']) ? 'In kitchen' : 'Not started'; ?></div>
                </div>
                <div class="progress-step <?php echo in_array($order['status'], ['ready','out_for_delivery','delivered']) ? 'completed' : ($order['status']=='preparing' ? 'active' : ''); ?>">
                    <div class="step-icon">✓</div>
                    <div class="step-title">Food Ready</div>
                    <div class="step-time"><?php echo in_array($order['status'], ['ready','out_for_delivery','delivered']) ? 'Ready for pickup' : 'Preparing'; ?></div>
                </div>
                <div class="progress-step <?php echo in_array($order['status'], ['out_for_delivery','delivered']) ? 'completed' : ($order['status']=='ready' ? 'active' : ''); ?>">
                    <div class="step-icon">🚗</div>
                    <div class="step-title">Out for Delivery</div>
                    <div class="step-time"><?php echo $order['status']=='out_for_delivery' ? 'On the way' : ($order['status']=='delivered' ? 'Delivered' : 'Pending'); ?></div>
                </div>
                <div class="progress-step <?php echo $order['status']=='delivered' ? 'completed' : ($order['status']=='out_for_delivery' ? 'active' : ''); ?>">
                    <div class="step-icon">🎉</div>
                    <div class="step-title">Delivered</div>
                    <div class="step-time"><?php echo $order['status']=='delivered' ? 'Completed' : 'In progress'; ?></div>
                </div>
            </div>
        </div>

        <?php if ($order['status'] == 'out_for_delivery' && $order['driver_name']): ?>
            <div class="section">
                <h2>Delivery Person</h2>
                <div class="driver-info">
                    <div class="driver-avatar">🚗</div>
                    <div>
                        <h3><?php echo htmlspecialchars($order['driver_name']); ?></h3>
                        <p style="color: #666;">Phone: <?php echo htmlspecialchars($order['driver_phone']); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="section order-items">
            <h2>Order Items</h2>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>$<?php echo number_format($item['price_at_order'], 2); ?></td>
                            <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr class="total-row">
                        <td colspan="3">Total</td>
                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <a href="my_orders.php" style="display: inline-block; padding: 12px 25px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px;">← Back to Orders</a>
    </div>
</body>
</html>