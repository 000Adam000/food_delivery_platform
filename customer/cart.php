<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Handle quantity updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_quantity'])) {
        $cart_id = $_POST['cart_id'];
        $quantity = $_POST['quantity'];
        if ($quantity > 0) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND customer_id = ?");
            $stmt->bind_param("iii", $quantity, $cart_id, $customer_id);
            $stmt->execute();
        }
    } elseif (isset($_POST['remove_item'])) {
        $cart_id = $_POST['cart_id'];
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ? AND customer_id = ?");
        $stmt->bind_param("ii", $cart_id, $customer_id);
        $stmt->execute();
    }
    header('Location: cart.php');
    exit;
}

// Get cart items
$cart_items = $conn->query("
    SELECT c.*, m.item_name, m.description, m.price, m.image, (m.price * c.quantity) as subtotal
    FROM cart c
    JOIN menu m ON c.item_id = m.item_id
    WHERE c.customer_id = $customer_id
");

// Calculate total
$total = 0;
$items_array = [];
while ($item = $cart_items->fetch_assoc()) {
    $total += $item['subtotal'];
    $items_array[] = $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shopping Cart - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .cart-empty { background: white; padding: 60px; text-align: center; border-radius: 15px; }
        .cart-empty h2 { color: #999; margin-bottom: 20px; }
        .cart-item { background: white; padding: 20px; border-radius: 15px; margin-bottom: 15px; display: flex; gap: 20px; align-items: center; }
        .cart-item img { width: 100px; height: 100px; object-fit: cover; border-radius: 10px; }
        .item-info { flex: 1; }
        .item-info h3 { margin-bottom: 5px; }
        .item-info .price { color: #667eea; font-weight: bold; }
        .quantity-control { display: flex; align-items: center; gap: 10px; }
        .quantity-control input { width: 60px; text-align: center; padding: 8px; border: 2px solid #ddd; border-radius: 5px; }
        .quantity-control button { padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .remove-btn { padding: 8px 15px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .cart-summary { background: white; padding: 30px; border-radius: 15px; position: sticky; top: 20px; }
        .cart-summary h2 { margin-bottom: 20px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #e0e0e0; }
        .total-row { font-size: 24px; font-weight: bold; color: #667eea; }
        .checkout-btn { width: 100%; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-size: 18px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        .checkout-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4); transition: all 0.3s; }
        .cart-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🛒 Shopping Cart</h1>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="menu.php">Browse Menu</a></li>
            <li><a href="cart.php" style="background: #667eea; color: white;">My Cart</a></li>
            <li><a href="my_orders.php">My Orders</a></li>
        </ul>
    </nav>

    <div class="container">
        <?php if (count($items_array) == 0): ?>
            <div class="cart-empty">
                <h2>🛒 Your cart is empty</h2>
                <p style="color: #666; margin-bottom: 20px;">Add some delicious items to get started!</p>
                <a href="menu.php" style="display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px;">Browse Menu</a>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <div>
                    <h2 style="margin-bottom: 20px;">Cart Items (<?php echo count($items_array); ?>)</h2>
                    <?php foreach ($items_array as $item): ?>
                        <div class="cart-item">
                            <img src="../uploads/food_images/<?php echo $item['image']; ?>" alt="<?php echo $item['item_name']; ?>">
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <p style="color: #666; font-size: 14px;"><?php echo htmlspecialchars($item['description']); ?></p>
                                <p class="price">$<?php echo number_format($item['price'], 2); ?> each</p>
                            </div>
                            <div class="quantity-control">
                                <form method="POST" style="display: flex; align-items: center; gap: 10px;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1">
                                    <button type="submit" name="update_quantity">Update</button>
                                </form>
                            </div>
                            <div>
                                <p style="font-size: 20px; font-weight: bold; color: #667eea;">$<?php echo number_format($item['subtotal'], 2); ?></p>
                                <form method="POST" style="margin-top: 10px;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <button type="submit" name="remove_item" class="remove-btn">Remove</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="summary-row total-row">
                        <span>Total:</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <a href="checkout.php" style="text-decoration: none;">
                        <button class="checkout-btn">Proceed to Checkout →</button>
                    </a>
                    <a href="menu.php" style="display: block; text-align: center; margin-top: 15px; color: #667eea; text-decoration: none;">← Continue Shopping</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>