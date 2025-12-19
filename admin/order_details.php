<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

$order_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get order details with all related information
$stmt = $conn->prepare("
    SELECT o.*, 
           c.full_name as customer_name, c.phone_number as customer_phone, c.email as customer_email, c.address as customer_address,
           ch.full_name as chef_name, ch.phone_number as chef_phone,
           d.full_name as delivery_name, d.phone_number as delivery_phone
    FROM orders o
    JOIN users c ON o.customer_id = c.user_id
    LEFT JOIN users ch ON o.chef_id = ch.user_id
    LEFT JOIN users d ON o.delivery_person_id = d.user_id
    WHERE o.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$items = $conn->query("
    SELECT od.*, m.item_name, m.category 
    FROM order_details od 
    JOIN menu m ON od.item_id = m.item_id 
    WHERE od.order_id = $order_id
");

// Get order status history
$history = $conn->query("
    SELECT osh.*, u.full_name as changed_by_name, u.role 
    FROM order_status_history osh 
    JOIN users u ON osh.changed_by = u.user_id 
    WHERE osh.order_id = $order_id 
    ORDER BY osh.changed_at ASC
");

// Get available chefs and delivery personnel for assignment
$available_chefs = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'chef' AND is_active = TRUE");
$available_delivery = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'delivery' AND is_active = TRUE");

// Handle status update or assignment
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['new_status'];
        $admin_id = getUserId();
        
        $stmt = $conn->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        
        if ($stmt->execute()) {
            // Log status change
            $conn->query("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, notes) 
                         VALUES ($order_id, '{$order['status']}', '$new_status', $admin_id, 'Changed by admin')");
            
            // Notify customer
            $customer_id = $order['customer_id'];
            $message = "Your order status has been updated to: " . ucfirst(str_replace('_', ' ', $new_status));
            $conn->query("INSERT INTO notifications (user_id, order_id, title, message, type) 
                         VALUES ($customer_id, $order_id, 'Order Update', '$message', 'order')");
            
            $success = "Order status updated successfully!";
            header("Location: order_details.php?id=$order_id&updated=1");
            exit;
        }
    } elseif (isset($_POST['assign_chef'])) {
        $chef_id = $_POST['chef_id'];
        $stmt = $conn->prepare("UPDATE orders SET chef_id = ?, updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("ii", $chef_id, $order_id);
        $stmt->execute();
        $success = "Chef assigned successfully!";
        header("Location: order_details.php?id=$order_id&updated=1");
        exit;
    } elseif (isset($_POST['assign_delivery'])) {
        $delivery_id = $_POST['delivery_person_id'];
        $stmt = $conn->prepare("UPDATE orders SET delivery_person_id = ?, status = 'out_for_delivery', updated_at = NOW() WHERE order_id = ?");
        $stmt->bind_param("ii", $delivery_id, $order_id);
        $stmt->execute();
        
        // Notify delivery person and customer
        $delivery_name = $conn->query("SELECT full_name FROM users WHERE user_id = $delivery_id")->fetch_assoc()['full_name'];
        $conn->query("INSERT INTO notifications (user_id, order_id, title, message, type) 
                     VALUES ($delivery_id, $order_id, 'New Delivery Assignment', 'You have been assigned order #$order_id', 'delivery')");
        $conn->query("INSERT INTO notifications (user_id, order_id, title, message, type) 
                     VALUES ({$order['customer_id']}, $order_id, 'Driver Assigned', 'Your order is out for delivery with $delivery_name', 'delivery')");
        
        $success = "Delivery person assigned successfully!";
        header("Location: order_details.php?id=$order_id&updated=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order #<?php echo $order_id; ?> Details - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .section { background: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .section h2 { margin-bottom: 20px; color: #333; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px; }
        .info-item { }
        .info-label { font-size: 12px; color: #666; margin-bottom: 5px; text-transform: uppercase; }
        .info-value { font-weight: 600; color: #333; font-size: 16px; }
        .status-badge { padding: 8px 15px; border-radius: 20px; font-size: 13px; font-weight: bold; display: inline-block; }
        .status-placed { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #cce5ff; color: #004085; }
        .status-preparing { background: #d1ecf1; color: #0c5460; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-out_for_delivery { background: #cfe2ff; color: #084298; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        .total-row { font-size: 18px; font-weight: bold; color: #3498db; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group select { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .timeline { position: relative; padding-left: 40px; }
        .timeline-item { position: relative; padding-bottom: 25px; }
        .timeline-item::before { content: ''; position: absolute; left: -32px; top: 0; width: 3px; height: 100%; background: #e0e0e0; }
        .timeline-dot { position: absolute; left: -40px; top: 0; width: 16px; height: 16px; border-radius: 50%; background: #3498db; }
        .timeline-content { background: #f8f9fa; padding: 15px; border-radius: 8px; }
        .timeline-time { font-size: 12px; color: #999; margin-bottom: 5px; }
        .contact-card { background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 15px; }
        .contact-card h4 { margin-bottom: 10px; color: #333; }
        .contact-info { display: flex; flex-direction: column; gap: 5px; }
        .contact-info span { font-size: 14px; color: #666; }
        .contact-info a { color: #3498db; text-decoration: none; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📦 Order #<?php echo $order_id; ?> Details</h1>
            <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="success">✓ Order updated successfully!</div>
        <?php endif; ?>

        <div class="grid">
            <div>
                <!-- Order Information -->
                <div class="section">
                    <h2>Order Information</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Order ID</div>
                            <div class="info-value">#<?php echo $order['order_id']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Date</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Time</div>
                            <div class="info-value"><?php echo date('h:i A', strtotime($order['order_time'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Payment Method</div>
                            <div class="info-value"><?php echo ucfirst($order['payment_method']); ?> on Delivery</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Total Amount</div>
                            <div class="info-value" style="color: #3498db; font-size: 20px;">$<?php echo number_format($order['total_amount'], 2); ?></div>
                        </div>
                    </div>

                    <div style="margin-top: 20px;">
                        <div class="info-label">Delivery Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['delivery_address']); ?></div>
                    </div>

                    <?php if ($order['delivery_instructions']): ?>
                        <div style="margin-top: 15px;">
                            <div class="info-label">Delivery Instructions</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['delivery_instructions']); ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Order Items -->
                <div class="section">
                    <h2>Order Items</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = $items->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><?php echo $item['category']; ?></td>
                                    <td>$<?php echo number_format($item['price_at_order'], 2); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                            <tr class="total-row">
                                <td colspan="4" style="text-align: right;">Total:</td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Order History -->
                <div class="section">
                    <h2>Order Status History</h2>
                    <div class="timeline">
                        <?php while($h = $history->fetch_assoc()): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div class="timeline-time"><?php echo date('M d, Y h:i A', strtotime($h['changed_at'])); ?></div>
                                    <strong><?php echo ucfirst(str_replace('_', ' ', $h['new_status'])); ?></strong>
                                    <div style="font-size: 13px; color: #666; margin-top: 5px;">
                                        Changed by: <?php echo htmlspecialchars($h['changed_by_name']); ?> (<?php echo ucfirst($h['role']); ?>)
                                    </div>
                                    <?php if ($h['notes']): ?>
                                        <div style="font-size: 13px; color: #666; margin-top: 5px;">
                                            Note: <?php echo htmlspecialchars($h['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <div>
                <!-- Customer Information -->
                <div class="section">
                    <h2>Customer Information</h2>
                    <div class="contact-card">
                        <h4>👤 <?php echo htmlspecialchars($order['customer_name']); ?></h4>
                        <div class="contact-info">
                            <span>📧 <a href="mailto:<?php echo $order['customer_email']; ?>"><?php echo htmlspecialchars($order['customer_email']); ?></a></span>
                            <span>📱 <a href="tel:<?php echo $order['customer_phone']; ?>"><?php echo htmlspecialchars($order['customer_phone']); ?></a></span>
                            <span>📍 <?php echo htmlspecialchars($order['customer_address']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Chef Assignment -->
                <div class="section">
                    <h2>Chef Assignment</h2>
                    <?php if ($order['chef_name']): ?>
                        <div class="contact-card">
                            <h4>👨‍🍳 <?php echo htmlspecialchars($order['chef_name']); ?></h4>
                            <div class="contact-info">
                                <span>📱 <?php echo htmlspecialchars($order['chef_phone']); ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="form-group">
                                <label>Assign Chef:</label>
                                <select name="chef_id" required>
                                    <option value="">Select Chef</option>
                                    <?php while($chef = $available_chefs->fetch_assoc()): ?>
                                        <option value="<?php echo $chef['user_id']; ?>"><?php echo htmlspecialchars($chef['full_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" name="assign_chef" class="btn btn-success" style="width: 100%;">Assign Chef</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Delivery Assignment -->
                <div class="section">
                    <h2>Delivery Assignment</h2>
                    <?php if ($order['delivery_name']): ?>
                        <div class="contact-card">
                            <h4>🚗 <?php echo htmlspecialchars($order['delivery_name']); ?></h4>
                            <div class="contact-info">
                                <span>📱 <?php echo htmlspecialchars($order['delivery_phone']); ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="form-group">
                                <label>Assign Delivery Person:</label>
                                <select name="delivery_person_id" required>
                                    <option value="">Select Delivery Person</option>
                                    <?php while($delivery = $available_delivery->fetch_assoc()): ?>
                                        <option value="<?php echo $delivery['user_id']; ?>"><?php echo htmlspecialchars($delivery['full_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" name="assign_delivery" class="btn btn-success" style="width: 100%;">Assign Delivery</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Update Status -->
                <div class="section">
                    <h2>Update Order Status</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Change Status To:</label>
                            <select name="new_status" required>
                                <option value="">Select Status</option>
                                <option value="placed" <?php echo $order['status']=='placed' ? 'selected' : ''; ?>>Placed</option>
                                <option value="confirmed" <?php echo $order['status']=='confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="preparing" <?php echo $order['status']=='preparing' ? 'selected' : ''; ?>>Preparing</option>
                                <option value="ready" <?php echo $order['status']=='ready' ? 'selected' : ''; ?>>Ready</option>
                                <option value="out_for_delivery" <?php echo $order['status']=='out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                <option value="delivered" <?php echo $order['status']=='delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status']=='cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_status" class="btn btn-primary" style="width: 100%;">Update Status</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>