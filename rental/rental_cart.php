<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$rental_cart = [];
$total_amount = 0;
$total_deposit = 0;

// Handle add to rental cart
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    // Fetch product details
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_rentable = 1 AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            // Initialize rental cart in session
            if (!isset($_SESSION['rental_cart'])) {
                $_SESSION['rental_cart'] = [];
            }
            
            // Check if product already in cart
            $found = false;
            foreach ($_SESSION['rental_cart'] as &$item) {
                if ($item['product_id'] == $product_id) {
                    $item['quantity'] += 1;
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                $_SESSION['rental_cart'][] = [
                    'product_id' => $product_id,
                    'quantity' => 1,
                    'product' => $product
                ];
            }
            
            $_SESSION['success_message'] = "Product added to rental cart!";
        }
    } catch (PDOException $e) {
        error_log("Error adding to rental cart: " . $e->getMessage());
    }
    
    header('Location: rental_cart.php');
    exit;
}

// Handle remove from cart
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    if (isset($_SESSION['rental_cart'])) {
        $_SESSION['rental_cart'] = array_filter($_SESSION['rental_cart'], function($item) use ($product_id) {
            return $item['product_id'] != $product_id;
        });
    }
    
    header('Location: rental_cart.php');
    exit;
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    if (isset($_SESSION['rental_cart'])) {
        foreach ($_SESSION['rental_cart'] as &$item) {
            if ($item['product_id'] == $product_id) {
                if ($quantity <= 0) {
                    // Remove item if quantity is 0
                    $_SESSION['rental_cart'] = array_filter($_SESSION['rental_cart'], function($i) use ($product_id) {
                        return $i['product_id'] != $product_id;
                    });
                } else {
                    $item['quantity'] = $quantity;
                }
                break;
            }
        }
    }
    
    header('Location: rental_cart.php');
    exit;
}

// Calculate totals
if (isset($_SESSION['rental_cart'])) {
    $rental_cart = $_SESSION['rental_cart'];
    foreach ($rental_cart as $item) {
        $total_amount += $item['product']['rental_price_daily'] * $item['quantity'];
        $total_deposit += $item['product']['security_deposit'] * $item['quantity'];
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Rental Cart</h1>
        <p>Review your rental equipment and dates</p>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>

    <?php if (empty($rental_cart)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your rental cart is empty</h3>
            <p>Add some equipment to get started with your rental</p>
            <a href="../products/product_list.php?type=rent" class="btn btn-primary">Browse Rentable Equipment</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <h2>Rental Items (<?php echo count($rental_cart); ?>)</h2>
                
                <?php foreach ($rental_cart as $item): ?>
                    <div class="cart-item">
                        <div class="item-image">
                            <img src="../assets/images/products/<?php echo $item['product']['image'] ?? 'default.jpg'; ?>" 
                                 alt="<?php echo $item['product']['name']; ?>">
                        </div>
                        
                        <div class="item-details">
                            <h3><?php echo $item['product']['name']; ?></h3>
                            <p class="item-brand"><?php echo $item['product']['brand']; ?></p>
                            <p class="item-condition">Condition: <?php echo ucfirst($item['product']['condition_status']); ?></p>
                            
                            <div class="item-pricing">
                                <div class="price">₹<?php echo $item['product']['rental_price_daily']; ?> per day</div>
                                <div class="deposit">Security Deposit: ₹<?php echo $item['product']['security_deposit']; ?></div>
                            </div>
                        </div>
                        
                        <div class="item-quantity">
                            <form method="POST" class="quantity-form">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <label>Quantity:</label>
                                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="10">
                                <button type="submit" name="update_quantity" class="btn btn-sm">Update</button>
                            </form>
                        </div>
                        
                        <div class="item-actions">
                            <a href="?action=remove&id=<?php echo $item['product_id']; ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-trash"></i> Remove
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <div class="summary-card">
                    <h3>Rental Summary</h3>
                    
                    <div class="summary-row">
                        <span>Equipment Total:</span>
                        <span>₹<?php echo $total_amount; ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Security Deposit:</span>
                        <span>₹<?php echo $total_deposit; ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total Payable:</span>
                        <span>₹<?php echo $total_amount + $total_deposit; ?></span>
                    </div>
                    
                    <div class="summary-note">
                        <p><small>Note: Security deposit will be refunded after equipment return</small></p>
                    </div>
                    
                    <a href="rental_checkout.php" class="btn btn-primary btn-full">Proceed to Checkout</a>
                    <a href="../products/product_list.php?type=rent" class="btn btn-outline btn-full">Continue Shopping</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.cart-layout {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 2rem;
}

.cart-items {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.cart-item {
    display: grid;
    grid-template-columns: 100px 1fr auto auto;
    gap: 1rem;
    padding: 1.5rem 0;
    border-bottom: 1px solid #E5E7EB;
    align-items: start;
}

.cart-item:last-child {
    border-bottom: none;
}

.item-image img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 8px;
}

.item-details h3 {
    margin-bottom: 0.5rem;
    color: #111827;
}

.item-brand {
    color: #6B7280;
    margin-bottom: 0.25rem;
}

.item-condition {
    color: #6B7280;
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.item-pricing .price {
    font-weight: 600;
    color: #1E40AF;
    font-size: 1.1rem;
}

.item-pricing .deposit {
    color: #6B7280;
    font-size: 0.875rem;
}

.quantity-form {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    align-items: center;
}

.quantity-form input {
    width: 80px;
    padding: 0.5rem;
    border: 1px solid #E5E7EB;
    border-radius: 4px;
    text-align: center;
}

.item-actions {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.cart-summary {
    position: sticky;
    top: 100px;
}

.summary-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.summary-card h3 {
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #E5E7EB;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 1rem;
}

.summary-row.total {
    font-weight: 600;
    font-size: 1.2rem;
    color: #111827;
    border-top: 1px solid #E5E7EB;
    padding-top: 1rem;
    margin-top: 1rem;
}

.summary-note {
    margin: 1rem 0;
    padding: 1rem;
    background: #F3F4F6;
    border-radius: 8px;
    font-size: 0.875rem;
}

@media (max-width: 768px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }
    
    .cart-item {
        grid-template-columns: 80px 1fr;
        gap: 1rem;
    }
    
    .item-quantity,
    .item-actions {
        grid-column: 1 / -1;
        justify-self: start;
    }
    
    .quantity-form {
        flex-direction: row;
    }
}
</style>

<?php include '../includes/footer.php'; ?>