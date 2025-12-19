<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    
    if (empty($full_name) || empty($phone_number) || empty($address)) {
        $error = "All fields are required!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone_number = ?, address = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $full_name, $phone_number, $address, $customer_id);
        
        if ($stmt->execute()) {
            $_SESSION['full_name'] = $full_name; // Update session
            $success = "Profile updated successfully!";
        } else {
            $error = "Error updating profile. Please try again.";
        }
    }
}

// Get customer info
$customer = $conn->query("SELECT * FROM users WHERE user_id = $customer_id")->fetch_assoc();

// Get statistics
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE customer_id = $customer_id")->fetch_assoc()['count'];
$total_spent = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE customer_id = $customer_id AND status = 'delivered'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - FoodHub</title>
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
        .profile-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .profile-sidebar { background: white; padding: 30px; border-radius: 15px; text-align: center; height: fit-content; }
        .avatar { width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 48px; margin: 0 auto 20px; }
        .profile-name { font-size: 24px; font-weight: bold; color: #333; margin-bottom: 10px; }
        .profile-email { color: #666; margin-bottom: 20px; }
        .profile-stats { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px; }
        .stat-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .stat-label { color: #666; }
        .stat-value { font-weight: bold; color: #667eea; }
        .profile-form { background: white; padding: 30px; border-radius: 15px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #667eea; }
        .btn-update { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .btn-update:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4); transition: all 0.3s; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .account-info { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #ddd; }
        .info-row:last-child { border-bottom: none; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👤 My Profile</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="menu.php">Browse Menu</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="profile.php" style="background: #667eea; color: white;">Profile</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="profile-grid">
            <div class="profile-sidebar">
                <div class="avatar">
                    <?php echo strtoupper(substr($customer['full_name'], 0, 1)); ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($customer['full_name']); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($customer['email']); ?></div>
                
                <div class="profile-stats">
                    <h3 style="margin-bottom: 15px; color: #333;">Your Stats</h3>
                    <div class="stat-row">
                        <span class="stat-label">Total Orders:</span>
                        <span class="stat-value"><?php echo $total_orders; ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Total Spent:</span>
                        <span class="stat-value">$<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Member Since:</span>
                        <span class="stat-value"><?php echo date('M Y', strtotime($customer['created_at'])); ?></span>
                    </div>
                </div>
            </div>

            <div>
                <div class="profile-form">
                    <h2 style="margin-bottom: 20px;">Edit Profile</h2>
                    
                    <?php if ($success): ?>
                        <div class="success">✓ <?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="error">✗ <?php echo $error; ?></div>
                    <?php endif; ?>

                    <div class="account-info">
                        <h3 style="margin-bottom: 15px;">Account Information</h3>
                        <div class="info-row">
                            <span>Email:</span>
                            <strong><?php echo htmlspecialchars($customer['email']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Account Type:</span>
                            <strong><?php echo ucfirst($customer['role']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Status:</span>
                            <strong style="color: #4CAF50;">Active</strong>
                        </div>
                    </div>

                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name: *</label>
                            <input type="text" name="full_name" required value="<?php echo htmlspecialchars($customer['full_name']); ?>">
                        </div>

                        <div class="form-group">
                            <label>Phone Number: *</label>
                            <input type="text" name="phone_number" required value="<?php echo htmlspecialchars($customer['phone_number']); ?>">
                        </div>

                        <div class="form-group">
                            <label>Delivery Address: *</label>
                            <textarea name="address" rows="3" required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                        </div>

                        <button type="submit" class="btn-update">Update Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>