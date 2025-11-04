<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$rental_cart = $_SESSION['rental_cart'] ?? [];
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
if (empty($rental_cart)) {
    header('Location: rental_cart.php');
    exit;
}

// Calculate totals
$total_amount = 0;
$total_deposit = 0;
foreach ($rental_cart as $item) {
    $total_amount += $item['product']['rental_price_daily'] * $item['quantity'];
    $total_deposit += $item['product']['security_deposit'] * $item['quantity'];
}

$grand_total = $total_amount + $total_deposit;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rental_start_date = sanitize_input($_POST['rental_start_date']);
    $rental_end_date = sanitize_input($_POST['rental_end_date']);
    $delivery_address = sanitize_input($_POST['delivery_address']);
    $special_instructions = sanitize_input($_POST['special_instructions']);
    
    // Validate dates
    $start_date = new DateTime($rental_start_date);
    $end_date = new DateTime($rental_end_date);
    $today = new DateTime();
    
    if ($start_date < $today) {
        $error_message = "Rental start date cannot be in the past.";
    } elseif ($end_date <= $start_date) {
        $error_message = "Rental end date must be after start date.";
    } else {
        $total_days = $start_date->diff($end_date)->days;
        
        // Generate rental number
        $rental_number = 'RN' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
        
        try {
            $pdo->beginTransaction();
            
            // Create rental record
            $stmt = $pdo->prepare("
                INSERT INTO rentals (
                    user_id, rental_number, rental_start_date, rental_end_date, 
                    total_days, total_amount, security_deposit, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            $stmt->execute([
                $user_id, $rental_number, $rental_start_date, $rental_end_date,
                $total_days, $total_amount, $total_deposit
            ]);
            
            $rental_id = $pdo->lastInsertId();
            
            // Create rental items
            foreach ($rental_cart as $item) {
                $item_total = $item['product']['rental_price_daily'] * $item['quantity'] * $total_days;
                
                $stmt = $pdo->prepare("
                    INSERT INTO rental_items (
                        rental_id, product_id, quantity, daily_rate, total_amount
                    ) VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $rental_id, $item['product_id'], $item['quantity'],
                    $item['product']['rental_price_daily'], $item_total
                ]);
            }
            
            $pdo->commit();
            
            // Clear rental cart
            unset($_SESSION['rental_cart']);
            
            $_SESSION['success_message'] = "Rental booking confirmed! Your rental number is: " . $rental_number;
            header('Location: my_rentals.php');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Error creating rental: " . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Rental Checkout</h1>
        <p>Complete your rental booking</p>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="checkout-layout">
            <div class="checkout-form">
                <div class="form-section">
                    <h3>Rental Dates</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="rental_start_date">Start Date *</label>
                            <input type="date" id="rental_start_date" name="rental_start_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required
                                   value="<?php echo $_POST['rental_start_date'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="rental_end_date">End Date *</label>
                            <input type="date" id="rental_end_date" name="rental_end_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required
                                   value="<?php echo $_POST['rental_end_date'] ?? ''; ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Delivery Information</h3>
                    
                    <div class="form-group">
                        <label for="delivery_address">Delivery Address *</label>
                        <textarea id="delivery_address" name="delivery_address" rows="3" required><?php 
                            echo $_POST['delivery_address'] ?? $user['address'] ?? ''; 
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="special_instructions">Special Instructions</label>
                        <textarea id="special_instructions" name="special_instructions" rows="3"><?php 
                            echo $_POST['special_instructions'] ?? ''; 
                        ?></textarea>
                        <small>Any specific delivery timing or instructions</small>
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
                    
                    <div class="rental-items">
                        <?php foreach ($rental_cart as $item): ?>
                            <div class="summary-item">
                                <div class="item-info">
                                    <h4><?php echo $item['product']['name']; ?></h4>
                                    <p>Qty: <?php echo $item['quantity']; ?> × ₹<?php echo $item['product']['rental_price_daily']; ?>/day</p>
                                </div>
                                <div class="item-total">
                                    ₹<?php echo $item['product']['rental_price_daily'] * $item['quantity']; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Rental Total:</span>
                            <span>₹<?php echo $total_amount; ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Security Deposit:</span>
                            <span>₹<?php echo $total_deposit; ?></span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total Payable:</span>
                            <span>₹<?php echo $grand_total; ?></span>
                        </div>
                    </div>
                    
                    <div class="summary-note">
                        <p><strong>Important:</strong></p>
                        <ul>
                            <li>Security deposit will be refunded after equipment return</li>
                            <li>Equipment must be returned in same condition</li>
                            <li>Late returns may incur additional charges</li>
                            <li>Free delivery within city limits</li>
                        </ul>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-full">Confirm Rental Booking</button>
                    <a href="rental_cart.php" class="btn btn-outline btn-full">Back to Cart</a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDateInput = document.getElementById('rental_start_date');
    const endDateInput = document.getElementById('rental_end_date');
    
    // Set minimum end date based on start date
    startDateInput.addEventListener('change', function() {
        endDateInput.min = this.value;
        
        // If end date is before new start date, clear it
        if (endDateInput.value && endDateInput.value < this.value) {
            endDateInput.value = '';
        }
    });
});
</script>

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

.rental-items {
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
    color: #1E40AF;
}

.summary-totals {
    margin: 1rem 0;
    padding-top: 1rem;
    border-top: 1px solid #E5E7EB;
}

.summary-note {
    margin: 1rem 0;
    padding: 1rem;
    background: #F3F4F6;
    border-radius: 8px;
    font-size: 0.875rem;
}

.summary-note ul {
    margin: 0.5rem 0 0 1rem;
    padding: 0;
}

.summary-note li {
    margin-bottom: 0.25rem;
}

@media (max-width: 768px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>