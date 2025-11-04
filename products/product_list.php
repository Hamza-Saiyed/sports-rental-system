<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Get filter parameters
$sport = $_GET['sport'] ?? '';
$category = $_GET['category'] ?? '';
$type = $_GET['type'] ?? ''; // rent or buy
$search = $_GET['search'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

// Build query
$sql = "SELECT p.*, c.name as category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active'";
$params = [];

if (!empty($sport)) {
    $sql .= " AND c.sport_type = ?";
    $params[] = $sport;
}

if (!empty($category)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

if (!empty($type)) {
    if ($type === 'rent') {
        $sql .= " AND p.is_rentable = 1";
    } elseif ($type === 'buy') {
        $sql .= " AND p.purchase_price > 0";
    }
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($min_price)) {
    $sql .= " AND (p.rental_price_daily >= ? OR p.purchase_price >= ?)";
    $params[] = $min_price;
    $params[] = $min_price;
}

if (!empty($max_price)) {
    $sql .= " AND (p.rental_price_daily <= ? OR p.purchase_price <= ?)";
    $params[] = $max_price;
    $params[] = $max_price;
}

$sql .= " ORDER BY p.created_at DESC";

// Execute query
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching products: " . $e->getMessage());
    $products = [];
}

// Get categories for filter
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE status = 'active'");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching categories: " . $e->getMessage());
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Sports Equipment</h1>
        <p>Find the perfect gear for your game</p>
    </div>

    <div class="products-layout">
        <!-- Filters Sidebar -->
        <aside class="filters-sidebar">
            <div class="filter-section">
                <h3>Filters</h3>
                
                <!-- Search -->
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" id="search-input" placeholder="Search equipment..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <!-- Sport Type -->
                <div class="filter-group">
                    <label>Sport Type</label>
                    <select id="sport-filter">
                        <option value="">All Sports</option>
                        <option value="cricket" <?php echo $sport === 'cricket' ? 'selected' : ''; ?>>Cricket</option>
                        <option value="football" <?php echo $sport === 'football' ? 'selected' : ''; ?>>Football</option>
                        <option value="badminton" <?php echo $sport === 'badminton' ? 'selected' : ''; ?>>Badminton</option>
                        <option value="tennis" <?php echo $sport === 'tennis' ? 'selected' : ''; ?>>Tennis</option>
                    </select>
                </div>

                <!-- Category -->
                <div class="filter-group">
                    <label>Category</label>
                    <select id="category-filter">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Type -->
                <div class="filter-group">
                    <label>Availability</label>
                    <select id="type-filter">
                        <option value="">All</option>
                        <option value="rent" <?php echo $type === 'rent' ? 'selected' : ''; ?>>Rent Only</option>
                        <option value="buy" <?php echo $type === 'buy' ? 'selected' : ''; ?>>Buy Only</option>
                    </select>
                </div>

                <!-- Price Range -->
                <div class="filter-group">
                    <label>Price Range (₹)</label>
                    <div class="price-inputs">
                        <input type="number" id="min-price" placeholder="Min" 
                               value="<?php echo $min_price; ?>">
                        <span>to</span>
                        <input type="number" id="max-price" placeholder="Max" 
                               value="<?php echo $max_price; ?>">
                    </div>
                </div>

                <button id="apply-filters" class="btn btn-primary btn-full">Apply Filters</button>
                <button id="reset-filters" class="btn btn-outline btn-full">Reset</button>
            </div>
        </aside>

        <!-- Products Grid -->
        <main class="products-main">
            <div class="products-header">
                <h2>Available Equipment</h2>
                <div class="products-count"><?php echo count($products); ?> items found</div>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>No equipment found</h3>
                    <p>Try adjusting your filters or search terms</p>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="../assets/images/products/<?php echo $product['image'] ?? 'default.jpg'; ?>" 
                                     alt="<?php echo $product['name']; ?>">
                                <div class="product-badges">
                                    <?php if ($product['is_rentable']): ?>
                                        <span class="badge badge-rent">Rent</span>
                                    <?php endif; ?>
                                    <?php if ($product['purchase_price'] > 0): ?>
                                        <span class="badge badge-buy">Buy</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo $product['name']; ?></h3>
                                <p class="product-category"><?php echo $product['category_name']; ?></p>
                                <p class="product-description"><?php echo substr($product['description'], 0, 100); ?>...</p>
                                
                                <div class="product-pricing">
                                    <?php if ($product['is_rentable']): ?>
                                        <div class="price-item">
                                            <span class="price-label">Rent:</span>
                                            <span class="rental-price">₹<?php echo $product['rental_price_daily']; ?>/day</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($product['purchase_price'] > 0): ?>
                                        <div class="price-item">
                                            <span class="price-label">Buy:</span>
                                            <span class="purchase-price">₹<?php echo $product['purchase_price']; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="product-stock">
                                    <span class="stock-status <?php echo $product['quantity_available'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                        <?php echo $product['quantity_available'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                    </span>
                                </div>

                                <div class="product-actions">
                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-primary">View Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
document.getElementById('apply-filters').addEventListener('click', function() {
    const search = document.getElementById('search-input').value;
    const sport = document.getElementById('sport-filter').value;
    const category = document.getElementById('category-filter').value;
    const type = document.getElementById('type-filter').value;
    const minPrice = document.getElementById('min-price').value;
    const maxPrice = document.getElementById('max-price').value;

    const params = new URLSearchParams();
    if (search) params.append('search', search);
    if (sport) params.append('sport', sport);
    if (category) params.append('category', category);
    if (type) params.append('type', type);
    if (minPrice) params.append('min_price', minPrice);
    if (maxPrice) params.append('max_price', maxPrice);

    window.location.href = '?' + params.toString();
});

document.getElementById('reset-filters').addEventListener('click', function() {
    window.location.href = 'product_list.php';
});
</script>

<?php include '../includes/footer.php'; ?>