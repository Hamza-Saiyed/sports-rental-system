<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if product ID is provided
if (!isset($_GET['id'])) {
    header('Location: product_list.php');
    exit;
}

$product_id = (int)$_GET['id'];

// Fetch product details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, c.sport_type 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.status = 'active'
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        header('Location: product_list.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching product: " . $e->getMessage());
    header('Location: product_list.php');
    exit;
}

// Fetch reviews
$reviews = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.product_id = ? AND r.status = 'approved'
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$product_id]);
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching reviews: " . $e->getMessage());
}

// Calculate average rating
$avg_rating = 0;
if (!empty($reviews)) {
    $total_rating = 0;
    foreach ($reviews as $review) {
        $total_rating += $review['rating'];
    }
    $avg_rating = round($total_rating / count($reviews), 1);
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="product-detail">
        <!-- Breadcrumb -->
        <nav class="breadcrumb">
            <a href="../index.php">Home</a> &gt;
            <a href="product_list.php">Equipment</a> &gt;
            <a href="product_list.php?sport=<?php echo $product['sport_type']; ?>">
                <?php echo ucfirst($product['sport_type']); ?>
            </a> &gt;
            <span><?php echo $product['name']; ?></span>
        </nav>

        <div class="product-layout">
            <!-- Product Images -->
            <div class="product-images">
                <div class="main-image">
                    <img src="../assets/images/products/<?php echo $product['image'] ?? 'default.jpg'; ?>" 
                         alt="<?php echo $product['name']; ?>">
                </div>
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <h1 class="product-title"><?php echo $product['name']; ?></h1>
                <p class="product-category"><?php echo $product['category_name']; ?></p>

                <!-- Rating -->
                <div class="product-rating">
                    <div class="stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= $avg_rating ? 'active' : ''; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <span class="rating-text">(<?php echo $avg_rating; ?> • <?php echo count($reviews); ?> reviews)</span>
                </div>

                <!-- Description -->
                <div class="product-description">
                    <p><?php echo $product['description']; ?></p>
                </div>

                <!-- Specifications -->
                <div class="product-specs">
                    <h3>Specifications</h3>
                    <div class="specs-grid">
                        <div class="spec-item">
                            <span class="spec-label">Brand:</span>
                            <span class="spec-value"><?php echo $product['brand'] ?? 'N/A'; ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Condition:</span>
                            <span class="spec-value"><?php echo ucfirst($product['condition_status']); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Availability:</span>
                            <span class="spec-value <?php echo $product['quantity_available'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <?php echo $product['quantity_available'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="product-pricing">
                    <?php if ($product['is_rentable']): ?>
                        <div class="price-option">
                            <h3>Rent this Item</h3>
                            <div class="price-amount">₹<?php echo $product['rental_price_daily']; ?> per day</div>
                            <p>Security Deposit: ₹<?php echo $product['security_deposit'] ?? 0; ?></p>
                            <a href="../rental/rental_cart.php?action=add&id=<?php echo $product['id']; ?>" 
                               class="btn btn-primary" 
                               <?php echo $product['quantity_available'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-calendar-alt"></i> Add to Rental Cart
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ($product['purchase_price'] > 0): ?>
                        <div class="price-option">
                            <h3>Buy this Item</h3>
                            <div class="price-amount">₹<?php echo $product['purchase_price']; ?></div>
                            <a href="../cart/cart.php?action=add&id=<?php echo $product['id']; ?>" 
                               class="btn btn-secondary"
                               <?php echo $product['quantity_available'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="reviews-section">
            <h2>Customer Reviews</h2>
            
            <?php if (empty($reviews)): ?>
                <div class="no-reviews">
                    <p>No reviews yet. Be the first to review this product!</p>
                </div>
            <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <strong><?php echo $review['user_name']; ?></strong>
                                    <div class="review-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="review-date">
                                    <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                                </span>
                            </div>
                            <h4 class="review-title"><?php echo $review['title']; ?></h4>
                            <p class="review-text"><?php echo $review['comment']; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>