<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    
    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields are required!";
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "Email already exists!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone_number, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $full_name, $email, $phone, $password_hash, $role);
            
            if ($stmt->execute()) {
                $success = "User created successfully!";
                $_POST = array();
            } else {
                $error = "Error creating user. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create User - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .container { max-width: 600px; margin: 30px auto; padding: 0 20px; }
        .form-section { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #3498db; color: white; }
        .btn-secondary { background: #6c757d; color: white; text-decoration: none; display: inline-block; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>➕ Create New User</h1>
        </div>
    </div>

    <div class="container">
        <div class="form-section">
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Full Name: *</label>
                    <input type="text" name="full_name" required value="<?php echo $_POST['full_name'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label>Email: *</label>
                    <input type="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label>Phone Number: *</label>
                    <input type="text" name="phone_number" required value="<?php echo $_POST['phone_number'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label>Role: *</label>
                    <select name="role" required>
                        <option value="">Select Role</option>
                        <option value="chef">Chef</option>
                        <option value="delivery">Delivery Person</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Password: *</label>
                    <input type="password" name="password" required>
                    <small style="color: #666;">Minimum 6 characters</small>
                </div>

                <div style="display: flex; gap: 15px;">
                    <button type="submit" class="btn btn-primary">Create User</button>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>