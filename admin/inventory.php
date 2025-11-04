<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Set page title
$page_title = 'Inventory Management';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

// Fetch all products with categories
$products = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching products: " . $e->getMessage());
}

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $product_id = (int)$_POST['product_id'];
        $new_status = sanitize_input($_POST['status']);
        
        try {
            $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $product_id]);
            
            $_SESSION['success_message'] = "Product status updated successfully!";
            header('Location: inventory.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating product status: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_quantity'])) {
        $product_id = (int)$_POST['product_id'];
        $new_quantity = (int)$_POST['quantity'];
        
        try {
            $stmt = $pdo->prepare("UPDATE products SET quantity_available = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $product_id]);
            
            $_SESSION['success_message'] = "Product quantity updated successfully!";
            header('Location: inventory.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating product quantity: " . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="admin-header">
        <h1>Inventory Management</h1>
        <p>Manage product inventory and availability</p>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Rent Price</th>
                        <th>Buy Price</th>
                        <th>Quantity</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="../assets/images/products/<?php echo $product['image'] ?? 'default.jpg'; ?>" 
                                         alt="<?php echo $product['name']; ?>" class="product-thumb">
                                    <div>
                                        <strong><?php echo $product['name']; ?></strong>
                                        <small><?php echo $product['brand']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo $product['category_name']; ?></td>
                            <td>
                                <?php if ($product['is_rentable']): ?>
                                    ₹<?php echo $product['rental_price_daily']; ?>/day
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($product['purchase_price'] > 0): ?>
                                    ₹<?php echo $product['purchase_price']; ?>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="quantity-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $product['quantity_available']; ?>" 
                                           min="0" style="width: 80px;">
                                    <button type="submit" name="update_quantity" class="btn btn-sm">Update</button>
                                </form>
                            </td>
                            <td>
                                <span class="status-badge"><?php echo ucfirst($product['condition_status']); ?></span>
                            </td>
                            <td>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <select name="status" onchange="this.form.submit()">
                                        <option value="active" <?php echo $product['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $product['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        <option value="maintenance" <?php echo $product['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td>
                                <a href="add_product.php?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.product-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.product-thumb {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
}

.quantity-form {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.quantity-form input {
    padding: 0.25rem;
    border: 1px solid #E5E7EB;
    border-radius: 4px;
    text-align: center;
}

.text-muted {
    color: #6B7280;
    font-style: italic;
}
</style>

<?php include '../includes/footer.php'; ?>