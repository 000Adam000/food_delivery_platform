<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

// Handle user activation/deactivation
if (isset($_GET['toggle_status'])) {
    $user_id = $_GET['toggle_status'];
    $conn->query("UPDATE users SET is_active = NOT is_active WHERE user_id = $user_id");
    header('Location: users.php?updated=1');
    exit;
}

// Filter by role
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$sql = "SELECT * FROM users WHERE 1=1";
if ($role_filter) {
    $sql .= " AND role = '$role_filter'";
}
$sql .= " ORDER BY role, full_name";

$users = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management - Admin</title>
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
        .filters { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; }
        .filter-btn { padding: 10px 20px; border: 2px solid #3498db; border-radius: 20px; background: white; color: #3498db; text-decoration: none; transition: all 0.3s; }
        .filter-btn:hover, .filter-btn.active { background: #3498db; color: white; }
        table { width: 100%; background: white; border-collapse: collapse; border-radius: 15px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        .role-badge { padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .role-customer { background: #e3f2fd; color: #1976d2; }
        .role-chef { background: #ffebee; color: #d32f2f; }
        .role-delivery { background: #e8f5e9; color: #388e3c; }
        .role-admin { background: #fce4ec; color: #c2185b; }
        .active-badge { background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 12px; font-size: 12px; }
        .inactive-badge { background: #f8d7da; color: #721c24; padding: 5px 10px; border-radius: 12px; font-size: 12px; }
        .btn-small { padding: 6px 12px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; font-size: 12px; }
        .btn-danger { background: #dc3545; }
        .btn-success { background: #28a745; }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>👥 User Management</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="users.php" class="active">User Management</a></li>
            <li><a href="menu_management.php">Menu Management</a></li>
            <li><a href="orders.php">All Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="success-msg">✓ User status updated successfully!</div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>System Users</h2>
            <a href="create_user.php" style="padding: 12px 25px; background: #28a745; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">+ Create New User</a>
        </div>

        <div class="filters">
            <strong>Filter by Role:</strong>
            <a href="users.php" class="filter-btn <?php echo !$role_filter ? 'active' : ''; ?>">All</a>
            <a href="users.php?role=customer" class="filter-btn <?php echo $role_filter=='customer' ? 'active' : ''; ?>">Customers</a>
            <a href="users.php?role=chef" class="filter-btn <?php echo $role_filter=='chef' ? 'active' : ''; ?>">Chefs</a>
            <a href="users.php?role=delivery" class="filter-btn <?php echo $role_filter=='delivery' ? 'active' : ''; ?>">Delivery</a>
            <a href="users.php?role=admin" class="filter-btn <?php echo $role_filter=='admin' ? 'active' : ''; ?>">Admins</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['is_active']): ?>
                                <span class="active-badge">Active</span>
                            <?php else: ?>
                                <span class="inactive-badge">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['user_id'] != getUserId()): ?>
                                <a href="users.php?toggle_status=<?php echo $user['user_id']; ?>" 
                                   class="btn-small <?php echo $user['is_active'] ? 'btn-danger' : 'btn-success'; ?>"
                                   onclick="return confirm('Are you sure?')">
                                    <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>