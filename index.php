<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

// Set page title
$page_title = 'Home';

// Fetch featured products
$featured_products = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.featured = 1 AND p.status = 'active' 
        LIMIT 8
    ");
    $featured_products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching featured products: " . $e->getMessage());
}

include 'includes/header.php';
?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1 style="font-size: 3rem; margin-bottom: 1rem;">Rent & Buy Sports Equipment</h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">Get top-quality sports gear for your next game</p>
            <div>
                <a href="products/product_list.php?type=rent" class="btn" style="background: #EA580C; margin-right: 1rem;">
                    <i class="fas fa-calendar-alt"></i> Rent Equipment
                </a>
                <a href="products/product_list.php?type=buy" class="btn" style="background: #10B981;">
                    <i class="fas fa-shopping-bag"></i> Buy Equipment
                </a>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section style="padding: 60px 0;">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem;">Featured Equipment</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <?php foreach ($featured_products as $product): ?>
                    <div style="background: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden;">
                        <div style="height: 200px; background: #f3f4f6; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-dumbbell" style="font-size: 3rem; color: #6B7280;"></i>
                        </div>
                        <div style="padding: 1.5rem;">
                            <h3 style="margin: 0 0 0.5rem 0;"><?php echo $product['name']; ?></h3>
                            <p style="color: #6B7280; margin: 0 0 1rem 0;"><?php echo $product['category_name']; ?></p>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-weight: 600; color: #1E40AF;">₹<?php echo $product['rental_price_daily']; ?>/day</span>
                                <a href="products/product_detail.php?id=<?php echo $product['id']; ?>" class="btn" style="padding: 8px 16px; font-size: 0.9rem;">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

<?php include 'includes/footer.php'; ?>