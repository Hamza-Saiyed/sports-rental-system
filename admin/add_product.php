<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Set page title
$page_title = 'Add Product';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

$categories = [];
$success_message = '';
$error_message = '';

// Fetch categories for dropdown
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE status = 'active'");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching categories: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $brand = sanitize_input($_POST['brand']);
    
    // Rental information
    $is_rentable = isset($_POST['is_rentable']) ? 1 : 0;
    $rental_price_daily = $_POST['rental_price_daily'] ?: 0;
    $security_deposit = $_POST['security_deposit'] ?: 0;
    
    // Purchase information
    $purchase_price = $_POST['purchase_price'] ?: 0;
    
    // Inventory
    $quantity_available = (int)$_POST['quantity_available'];
    $condition_status = sanitize_input($_POST['condition_status']);
    
    // Featured
    $featured = isset($_POST['featured']) ? 1 : 0;

    // Validation
    if (empty($name) || empty($description) || empty($category_id)) {
        $error_message = "Please fill in all required fields.";
    } else {
        try {
            // Handle image upload
            $image_name = 'default.jpg';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../assets/images/products/';
                $image_name = time() . '_' . basename($_FILES['image']['name']);
                $target_file = $upload_dir . $image_name;
                
                // Check file type
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($imageFileType, $allowed_types)) {
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                        // Image uploaded successfully
                    } else {
                        $error_message = "Sorry, there was an error uploading your file.";
                    }
                } else {
                    $error_message = "Only JPG, JPEG, PNG & GIF files are allowed.";
                }
            }

            if (empty($error_message)) {
                $stmt = $pdo->prepare("
                    INSERT INTO products (
                        name, description, category_id, brand, image, 
                        is_rentable, rental_price_daily, security_deposit,
                        purchase_price, quantity_available, condition_status, featured
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $name, $description, $category_id, $brand, $image_name,
                    $is_rentable, $rental_price_daily, $security_deposit,
                    $purchase_price, $quantity_available, $condition_status, $featured
                ]);
                
                $success_message = "Product added successfully!";
                
                // Clear form
                $_POST = [];
            }
            
        } catch (PDOException $e) {
            $error_message = "Error adding product: " . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="admin-header">
        <h1>Add New Product</h1>
        <p>Add new sports equipment to your inventory</p>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="admin-form">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-section">
                <h3>Basic Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo $_POST['name'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo $category['name']; ?> (<?php echo $category['sport_type']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="4" required><?php echo $_POST['description'] ?? ''; ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="brand">Brand</label>
                        <input type="text" id="brand" name="brand" 
                               value="<?php echo $_POST['brand'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="condition_status">Condition *</label>
                        <select id="condition_status" name="condition_status" required>
                            <option value="new" <?php echo ($_POST['condition_status'] ?? '') == 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="excellent" <?php echo ($_POST['condition_status'] ?? '') == 'excellent' ? 'selected' : ''; ?>>Excellent</option>
                            <option value="good" <?php echo ($_POST['condition_status'] ?? '') == 'good' ? 'selected' : ''; ?>>Good</option>
                            <option value="fair" <?php echo ($_POST['condition_status'] ?? '') == 'fair' ? 'selected' : ''; ?>>Fair</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>Rental Information</h3>
                
                <div class="form-row">
                    <div class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="is_rentable" value="1" 
                                   <?php echo isset($_POST['is_rentable']) ? 'checked' : 'checked'; ?>>
                            Available for Rent
                        </label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="rental_price_daily">Rental Price (Daily) *</label>
                        <input type="number" id="rental_price_daily" name="rental_price_daily" 
                               step="0.01" min="0" value="<?php echo $_POST['rental_price_daily'] ?? ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="security_deposit">Security Deposit</label>
                        <input type="number" id="security_deposit" name="security_deposit" 
                               step="0.01" min="0" value="<?php echo $_POST['security_deposit'] ?? '0'; ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>Purchase Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="purchase_price">Purchase Price</label>
                        <input type="number" id="purchase_price" name="purchase_price" 
                               step="0.01" min="0" value="<?php echo $_POST['purchase_price'] ?? ''; ?>">
                        <small>Leave 0 if not available for purchase</small>
                    </div>

                    <div class="form-group">
                        <label for="quantity_available">Quantity Available *</label>
                        <input type="number" id="quantity_available" name="quantity_available" 
                               min="0" value="<?php echo $_POST['quantity_available'] ?? '1'; ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>Media & Settings</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="image">Product Image</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <small>Recommended: 500x500px, JPG, PNG, or GIF</small>
                    </div>

                    <div class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="featured" value="1" 
                                   <?php echo isset($_POST['featured']) ? 'checked' : ''; ?>>
                            Feature this product on homepage
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Product</button>
                <a href="dashboard.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<style>
.admin-form {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.form-section {
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid #E5E7EB;
}

.form-section:last-of-type {
    border-bottom: none;
}

.form-section h3 {
    color: #1E40AF;
    margin-bottom: 1rem;
    font-size: 1.25rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #111827;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #E5E7EB;
    border-radius: 8px;
    font-family: inherit;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #1E40AF;
}

.checkbox-group label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.checkbox-group input[type="checkbox"] {
    width: auto;
}

.form-group small {
    display: block;
    margin-top: 0.25rem;
    color: #6B7280;
    font-size: 0.875rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>