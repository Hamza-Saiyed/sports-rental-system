<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];
$user = [];

// Fetch user details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Error fetching user details: " . $e->getMessage());
}

// Redirect if cart is empty
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// Calculate totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['product']['purchase_price'] * $item['quantity'];
}
$tax = $subtotal * 0.18;
$grand_total = $subtotal + $tax;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = sanitize_input($_POST['shipping_address']);
    $payment_method = sanitize_input($_POST['payment_method']);
    
    // Generate order number
    $order_number = 'ORD' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    try {
        $pdo->beginTransaction();
        
        // Create order record
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, order_number, total_amount, status, 
                shipping_address, payment_method, payment_status
            ) VALUES (?, ?, ?, 'pending', ?, ?, 'pending')
        ");
        
        $stmt->execute([
            $user_id, $order_number, $grand_total, 
            $shipping_address, $payment_method
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // Create order items and update inventory
        foreach ($cart as $item) {
            $item_total = $item['product']['purchase_price'] * $item['quantity'];
            
            $stmt = $pdo->prepare("
                INSERT INTO order_items (
                    order_id, product_id, quantity, unit_price, total_price
                ) VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $order_id, $item['product_id'], $item['quantity'],
                $item['product']['purchase_price'], $item_total
            ]);
            
            // Update product quantity
            $stmt = $pdo->prepare("
                UPDATE products 
                SET quantity_available = quantity_available - ? 
                WHERE id = ?
            ");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        $pdo->commit();
        
        // Clear cart
        unset($_SESSION['cart']);
        
        $_SESSION['order_number'] = $order_number;
        header('Location: payment_success.php');
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_message = "Error creating order: " . $e->getMessage();
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Checkout</h1>
        <p>Complete your purchase</p>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="checkout-layout">
            <div class="checkout-form">
                <div class="form-section">
                    <h3>Shipping Information</h3>
                    
                    <div class="form-group">
                        <label for="shipping_address">Shipping Address *</label>
                        <textarea id="shipping_address" name="shipping_address" rows="3" required><?php 
                            echo $_POST['shipping_address'] ?? $user['address'] ?? ''; 
                        ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Payment Method</h3>
                    
                    <div class="payment-methods">
                        <div class="payment-option">
                            <input type="radio" id="card" name="payment_method" value="card" required 
                                   <?php echo ($_POST['payment_method'] ?? '') == 'card' ? 'checked' : ''; ?>>
                            <label for="card">
                                <i class="fas fa-credit-card"></i>
                                Credit/Debit Card
                            </label>
                        </div>
                        
                        <div class="payment-option">
                            <input type="radio" id="upi" name="payment_method" value="upi"
                                   <?php echo ($_POST['payment_method'] ?? '') == 'upi' ? 'checked' : ''; ?>>
                            <label for="upi">
                                <i class="fas fa-mobile-alt"></i>
                                UPI Payment
                            </label>
                        </div>
                        
                        <div class="payment-option">
                            <input type="radio" id="cod" name="payment_method" value="cod"
                                   <?php echo ($_POST['payment_method'] ?? '') == 'cod' ? 'checked' : ''; ?>>
                            <label for="cod">
                                <i class="fas fa-money-bill-wave"></i>
                                Cash on Delivery
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Contact Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" value="<?php echo $user['name']; ?>" disabled>
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" value="<?php echo $user['email']; ?>" disabled>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" value="<?php echo $user['phone']; ?>" disabled>
                    </div>
                </div>
            </div>

            <div class="checkout-summary">
                <div class="summary-card">
                    <h3>Order Summary</h3>
                    
                    <div class="order-items">
                        <?php foreach ($cart as $item): ?>
                            <div class="summary-item">
                                <div class="item-info">
                                    <h4><?php echo $item['product']['name']; ?></h4>
                                    <p>Qty: <?php echo $item['quantity']; ?> × ₹<?php echo $item['product']['purchase_price']; ?></p>
                                </div>
                                <div class="item-total">
                                    ₹<?php echo $item['product']['purchase_price'] * $item['quantity']; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>₹<?php echo $subtotal; ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Tax (18%):</span>
                            <span>₹<?php echo $tax; ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span>₹0</span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span>₹<?php echo $grand_total; ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-full">Place Order</button>
                    <a href="cart.php" class="btn btn-outline btn-full">Back to Cart</a>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.checkout-layout {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
}

.checkout-form {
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

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.form-section h3 {
    color: #1E40AF;
    margin-bottom: 1rem;
    font-size: 1.25rem;
}

.payment-methods {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.payment-option {
    border: 2px solid #E5E7EB;
    border-radius: 8px;
    padding: 1rem;
    transition: all 0.3s ease;
}

.payment-option:hover {
    border-color: #1E40AF;
}

.payment-option input[type="radio"] {
    display: none;
}

.payment-option input[type="radio"]:checked + label {
    color: #1E40AF;
    font-weight: 600;
}

.payment-option input[type="radio"]:checked ~ .payment-option {
    border-color: #1E40AF;
    background: #F0F9FF;
}

.payment-option label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    margin: 0;
}

.payment-option i {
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
.form-group textarea:focus {
    outline: none;
    border-color: #1E40AF;
}

.form-group input:disabled {
    background: #F3F4F6;
    color: #6B7280;
}

.checkout-summary {
    position: sticky;
    top: 100px;
}

.summary-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.order-items {
    margin: 1rem 0;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: start;
    padding: 0.75rem 0;
    border-bottom: 1px solid #F3F4F6;
}

.summary-item:last-child {
    border-bottom: none;
}

.item-info h4 {
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.item-info p {
    color: #6B7280;
    font-size: 0.8rem;
    margin: 0;
}

.item-total {
    font-weight: 600;
    color: #EA580C;
}

.summary-totals {
    margin: 1rem 0;
    padding-top: 1rem;
    border-top: 1px solid #E5E7EB;
}

@media (max-width: 768px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .payment-methods {
        gap: 0.5rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>