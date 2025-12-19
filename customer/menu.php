<?php
include '../config/database.php';
include '../config/session.php';
requireRole('customer');

$customer_id = getUserId();

// Get category filter
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT * FROM menu WHERE availability = TRUE";
if ($category) {
    $sql .= " AND category = '$category'";
}
if ($search) {
    $sql .= " AND item_name LIKE '%$search%'";
}
$sql .= " ORDER BY category, item_name";

$menu_items = $conn->query($sql);

// Get cart count
$cart_count = $conn->query("SELECT COUNT(*) as count FROM cart WHERE customer_id = $customer_id")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - FoodHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        nav ul { list-style: none; display: flex; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        nav li a { display: block; padding: 15px 20px; text-decoration: none; color: #333; }
        nav li a:hover { background: #667eea; color: white; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .filters { background: white; padding: 20px; border-radius: 15px; margin-bottom: 30px; display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        .filter-btn { padding: 10px 20px; border: 2px solid #667eea; border-radius: 20px; background: white; color: #667eea; cursor: pointer; transition: all 0.3s; text-decoration: none; }
        .filter-btn:hover, .filter-btn.active { background: #667eea; color: white; }
        .search-box { flex: 1; min-width: 250px; }
        .search-box input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        .menu-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .menu-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .menu-card img { width: 100%; height: 200px; object-fit: cover; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .menu-card-body { padding: 20px; }
        .menu-card h3 { color: #333; margin-bottom: 10px; font-size: 20px; }
        .menu-card .category { display: inline-block; padding: 4px 12px; background: #f0f0f0; border-radius: 12px; font-size: 12px; color: #666; margin-bottom: 10px; }
        .menu-card .description { color: #666; font-size: 14px; margin-bottom: 15px; line-height: 1.5; }
        .menu-card .price-row { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; }
        .menu-card .price { font-size: 24px; font-weight: bold; color: #667eea; }
        .menu-card .prep-time { font-size: 12px; color: #999; }
        .add-to-cart-btn { width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 10px; transition: all 0.3s; }
        .add-to-cart-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4); }
        .cart-float { position: fixed; bottom: 30px; right: 30px; background: #667eea; color: white; padding: 15px 25px; border-radius: 50px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); text-decoration: none; font-weight: 600; z-index: 1000; }
        .cart-float:hover { background: #5568d3; }
        .cart-count { background: #dc3545; border-radius: 50%; padding: 2px 8px; margin-left: 10px; font-size: 14px; }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🍽️ FoodHub Menu</h1>
            <span>👤 <?php echo getUserName(); ?></span>
        </div>
    </div>

    <nav>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="menu.php" style="background: #667eea; color: white;">Browse Menu</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="profile.php">Profile</a></li>
        </ul>
    </nav>

    <div class="container">
        <?php if (isset($_GET['added'])): ?>
            <div class="success-msg">✓ Item added to cart!</div>
        <?php endif; ?>

        <div class="filters">
            <strong>Categories:</strong>
            <a href="menu.php" class="filter-btn <?php echo !$category ? 'active' : ''; ?>">All</a>
            <a href="menu.php?category=Appetizer" class="filter-btn <?php echo $category=='Appetizer' ? 'active' : ''; ?>">Appetizers</a>
            <a href="menu.php?category=Main Course" class="filter-btn <?php echo $category=='Main Course' ? 'active' : ''; ?>">Main Course</a>
            <a href="menu.php?category=Dessert" class="filter-btn <?php echo $category=='Dessert' ? 'active' : ''; ?>">Desserts</a>
            <a href="menu.php?category=Drink" class="filter-btn <?php echo $category=='Drink' ? 'active' : ''; ?>">Drinks</a>
            
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px;">
                    <input type="text" name="search" placeholder="Search menu..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">Search</button>
                </form>
            </div>
        </div>

        <div class="menu-grid">
            <?php while($item = $menu_items->fetch_assoc()): ?>
                <div class="menu-card">
                    <img src="../uploads/food_images/<?php echo $item['image']; ?>" alt="<?php echo $item['item_name']; ?>">
                    <div class="menu-card-body">
                        <span class="category"><?php echo $item['category']; ?></span>
                        <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                        <p class="description"><?php echo htmlspecialchars($item['description']); ?></p>
                        <div class="price-row">
                            <span class="price">$<?php echo number_format($item['price'], 2); ?></span>
                            <span class="prep-time">⏱️ <?php echo $item['preparation_time']; ?> min</span>
                        </div>
                        <form method="POST" action="add_to_cart.php">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <button type="submit" class="add-to-cart-btn">🛒 Add to Cart</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <?php if ($cart_count > 0): ?>
        <a href="cart.php" class="cart-float">
            🛒 View Cart <span class="cart-count"><?php echo $cart_count; ?></span>
        </a>
    <?php endif; ?>
</body>
</html>