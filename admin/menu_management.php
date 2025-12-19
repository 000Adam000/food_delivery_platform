<?php
include '../config/database.php';
include '../config/session.php';
requireRole('admin');

$success = '';
$error = '';

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_item'])) {
        $item_name = trim($_POST['item_name']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $price = $_POST['price'];
        $prep_time = $_POST['preparation_time'];
        
        $stmt = $conn->prepare("INSERT INTO menu (item_name, description, category, price, preparation_time) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdi", $item_name, $description, $category, $price, $prep_time);
        
        if ($stmt->execute()) {
            $success = "Menu item added successfully!";
        } else {
            $error = "Error adding item.";
        }
    } elseif (isset($_POST['update_item'])) {
        $item_id = $_POST['item_id'];
        $item_name = trim($_POST['item_name']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $price = $_POST['price'];
        $prep_time = $_POST['preparation_time'];
        $availability = isset($_POST['availability']) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE menu SET item_name = ?, description = ?, category = ?, price = ?, preparation_time = ?, availability = ? WHERE item_id = ?");
        $stmt->bind_param("sssdiiii", $item_name, $description, $category, $price, $prep_time, $availability, $item_id);
        
        if ($stmt->execute()) {
            $success = "Menu item updated successfully!";
        } else {
            $error = "Error updating item.";
        }
    } elseif (isset($_POST['delete_item'])) {
        $item_id = $_POST['item_id'];
        
        // Check if item is in any orders
        $check = $conn->query("SELECT COUNT(*) as count FROM order_details WHERE item_id = $item_id")->fetch_assoc()['count'];
        
        if ($check > 0) {
            $error = "Cannot delete item that appears in orders. Set to unavailable instead.";
        } else {
            $conn->query("DELETE FROM menu WHERE item_id = $item_id");
            $success = "Menu item deleted successfully!";
        }
    }
}

// Get all menu items
$menu_items = $conn->query("SELECT * FROM menu ORDER BY category, item_name");

// Get item for editing
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $edit_item = $conn->query("SELECT * FROM menu WHERE item_id = $edit_id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Menu Management - Admin</title>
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
        .page-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .form-section { background: white; padding: 30px; border-radius: 15px; height: fit-content; }
        .form-section h2 { margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 5px; }
        .form-group textarea { resize: vertical; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: #3498db; color: white; width: 100%; }
        .btn-cancel { background: #6c757d; color: white; margin-top: 10px; }
        .menu-table-section { background: white; padding: 30px; border-radius: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        .category-badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .cat-appetizer { background: #e3f2fd; color: #1976d2; }
        .cat-main-course { background: #ffebee; color: #d32f2f; }
        .cat-dessert { background: #f3e5f5; color: #7b1fa2; }
        .cat-drink { background: #e8f5e9; color: #388e3c; }
        .cat-side-dish { background: #fff3e0; color: #f57c00; }
        .available { color: #4CAF50; font-weight: bold; }
        .unavailable { color: #dc3545; font-weight: bold; }
        .btn-small { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 12px; text-decoration: none; display: inline-block; }
        .btn-edit { background: #3498db; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input[type="checkbox"] { width: auto; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🍽️ Menu Management</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="users.php">User Management</a></li>
            <li><a href="menu_management.php" class="active">Menu Management</a></li>
            <li><a href="orders.php">All Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <?php if ($success): ?>
            <div class="success">✓ <?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error">✗ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="page-grid">
            <div class="form-section">
                <h2><?php echo $edit_item ? 'Edit Menu Item' : 'Add New Item'; ?></h2>
                <form method="POST">
                    <?php if ($edit_item): ?>
                        <input type="hidden" name="item_id" value="<?php echo $edit_item['item_id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Item Name: *</label>
                        <input type="text" name="item_name" required value="<?php echo $edit_item ? htmlspecialchars($edit_item['item_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Description:</label>
                        <textarea name="description" rows="3"><?php echo $edit_item ? htmlspecialchars($edit_item['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Category: *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Appetizer" <?php echo ($edit_item && $edit_item['category']=='Appetizer') ? 'selected' : ''; ?>>Appetizer</option>
                            <option value="Main Course" <?php echo ($edit_item && $edit_item['category']=='Main Course') ? 'selected' : ''; ?>>Main Course</option>
                            <option value="Dessert" <?php echo ($edit_item && $edit_item['category']=='Dessert') ? 'selected' : ''; ?>>Dessert</option>
                            <option value="Drink" <?php echo ($edit_item && $edit_item['category']=='Drink') ? 'selected' : ''; ?>>Drink</option>
                            <option value="Side Dish" <?php echo ($edit_item && $edit_item['category']=='Side Dish') ? 'selected' : ''; ?>>Side Dish</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Price ($): *</label>
                        <input type="number" name="price" step="0.01" min="0" required value="<?php echo $edit_item ? $edit_item['price'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Preparation Time (minutes): *</label>
                        <input type="number" name="preparation_time" min="1" required value="<?php echo $edit_item ? $edit_item['preparation_time'] : '15'; ?>">
                    </div>

                    <?php if ($edit_item): ?>
                        <div class="form-group checkbox-group">
                            <input type="checkbox" name="availability" id="availability" <?php echo $edit_item['availability'] ? 'checked' : ''; ?>>
                            <label for="availability" style="margin-bottom: 0;">Available for ordering</label>
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="<?php echo $edit_item ? 'update_item' : 'add_item'; ?>" class="btn btn-primary">
                        <?php echo $edit_item ? 'Update Item' : 'Add Item'; ?>
                    </button>

                    <?php if ($edit_item): ?>
                        <a href="menu_management.php" class="btn btn-cancel" style="display: block; text-align: center; text-decoration: none;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="menu-table-section">
                <h2 style="margin-bottom: 20px;">Menu Items</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Prep Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($item = $menu_items->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $item['item_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                <td>
                                    <span class="category-badge cat-<?php echo strtolower(str_replace(' ', '-', $item['category'])); ?>">
                                        <?php echo $item['category']; ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['preparation_time']; ?> min</td>
                                <td>
                                    <span class="<?php echo $item['availability'] ? 'available' : 'unavailable'; ?>">
                                        <?php echo $item['availability'] ? 'Available' : 'Unavailable'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="menu_management.php?edit=<?php echo $item['item_id']; ?>" class="btn-small btn-edit">Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this item?');">
                                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                        <button type="submit" name="delete_item" class="btn-small btn-delete">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>