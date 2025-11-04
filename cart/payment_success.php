<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$order_number = $_SESSION['order_number'] ?? '';

// Clear order number from session after displaying
unset($_SESSION['order_number']);

// If no order number, redirect to orders page
if (empty($order_number)) {
    header('Location: ../orders/orders.php');
    exit;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h1>Order Confirmed!</h1>
        <p class="success-message">Thank you for your purchase. Your order has been successfully placed.</p>
        
        <div class="order-details">
            <div class="detail-card">
                <h3>Order Information</h3>
                <div class="detail-item">
                    <span class="label">Order Number:</span>
                    <span class="value"><?php echo $order_number; ?></span>
                </div>
                <div class="detail-item">
                    <span class="label">Order Date:</span>
                    <span class="value"><?php echo date('F j, Y'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="label">Status:</span>
                    <span class="value status-confirmed">Confirmed</span>
                </div>
            </div>
        </div>

        <div class="next-steps">
            <h3>What's Next?</h3>
            <div class="steps-grid">
                <div class="step">
                    <div class="step-number">1</div>
                    <h4>Order Processing</h4>
                    <p>We'll process your order within 24 hours</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h4>Shipping</h4>
                    <p>Your items will be shipped within 2-3 business days</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h4>Delivery</h4>
                    <p>Expected delivery within 5-7 business days</p>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="../orders/orders.php" class="btn btn-primary">
                <i class="fas fa-shopping-bag"></i> View My Orders
            </a>
            <a href="../products/product_list.php" class="btn btn-outline">
                <i class="fas fa-shopping-cart"></i> Continue Shopping
            </a>
        </div>

        <div class="support-info">
            <p>Need help? <a href="../contact.php">Contact our support team</a></p>
        </div>
    </div>
</div>

<style>
.success-container {
    max-width: 600px;
    margin: 2rem auto;
    text-align: center;
    background: white;
    padding: 3rem;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.success-icon {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, #10B981, #34D399);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 2rem;
    color: white;
    font-size: 3rem;
}

.success-container h1 {
    color: #111827;
    margin-bottom: 1rem;
    font-size: 2.5rem;
}

.success-message {
    color: #6B7280;
    font-size: 1.2rem;
    margin-bottom: 2rem;
    line-height: 1.6;
}

.order-details {
    margin: 2rem 0;
}

.detail-card {
    background: #F9FAFB;
    padding: 2rem;
    border-radius: 10px;
    text-align: left;
}

.detail-card h3 {
    color: #111827;
    margin-bottom: 1.5rem;
    text-align: center;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid #E5E7EB;
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item .label {
    color: #6B7280;
    font-weight: 500;
}

.detail-item .value {
    color: #111827;
    font-weight: 600;
}

.status-confirmed {
    color: #065F46 !important;
    background: #D1FAE5;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
}

.next-steps {
    margin: 3rem 0;
}

.next-steps h3 {
    color: #111827;
    margin-bottom: 2rem;
    font-size: 1.5rem;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.step {
    text-align: center;
    padding: 1.5rem;
    background: #F9FAFB;
    border-radius: 10px;
}

.step-number {
    width: 40px;
    height: 40px;
    background: #1E40AF;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    margin: 0 auto 1rem;
}

.step h4 {
    color: #111827;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.step p {
    color: #6B7280;
    font-size: 0.9rem;
    line-height: 1.4;
    margin: 0;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin: 2rem 0;
}

.support-info {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #E5E7EB;
}

.support-info a {
    color: #1E40AF;
    text-decoration: none;
    font-weight: 500;
}

.support-info a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .success-container {
        margin: 1rem;
        padding: 2rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .steps-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>