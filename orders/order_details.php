<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['id'] ?? 0;
$is_admin = $_SESSION['is_admin'] ?? false;

// Fetch order details
$order = [];
$order_items = [];

try {
    if ($is_admin) {
        // Admin can view any order
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
    } else {
        // Users can only view their own orders
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ? AND o.user_id = ?
        ");
    }
    
    $params = $is_admin ? [$order_id] : [$order_id, $user_id];
    $stmt->execute($params);
    $order = $stmt->fetch();

    if (!$order) {
        header('Location: orders.php');
        exit;
    }

    // Fetch order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image, p.brand 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Error fetching order details: " . $e->getMessage());
    header('Location: orders.php');
    exit;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Order Details</h1>
        <p>Order #<?php echo $order['order_number']; ?></p>
    </div>

    <div class="order-details-layout">
        <div class="order-main">
            <!-- Order Status Timeline -->
            <div class="status-timeline">
                <h3>Order Status</h3>
                <div class="timeline">
                    <div class="timeline-step <?php echo $order['status'] !== 'cancelled' ? 'completed' : ''; ?>">
                        <div class="step-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="step-info">
                            <h4>Order Placed</h4>
                            <p>Order confirmed and received</p>
                        </div>
                    </div>
                    
                    <div class="timeline-step <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                        <div class="step-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="step-info">
                            <h4>Processing</h4>
                            <p>Preparing your order</p>
                        </div>
                    </div>
                    
                    <div class="timeline-step <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'completed' : ''; ?>">
                        <div class="step-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="step-info">
                            <h4>Shipped</h4>
                            <p>Order is on the way</p>
                        </div>
                    </div>
                    
                    <div class="timeline-step <?php echo $order['status'] === 'delivered' ? 'completed' : ''; ?>">
                        <div class="step-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="step-info">
                            <h4>Delivered</h4>
                            <p>Order delivered successfully</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="order-items-section">
                <h3>Order Items</h3>
                <div class="items-list">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <img src="../assets/images/products/<?php echo $item['image'] ?? 'default.jpg'; ?>" 
                                     alt="<?php echo $item['product_name']; ?>">
                            </div>
                            
                            <div class="item-details">
                                <h4><?php echo $item['product_name']; ?></h4>
                                <p class="item-brand"><?php echo $item['brand']; ?></p>
                                <p class="item-quantity">Quantity: <?php echo $item['quantity']; ?></p>
                            </div>
                            
                            <div class="item-pricing">
                                <div class="unit-price">₹<?php echo $item['unit_price']; ?></div>
                                <div class="item-total">₹<?php echo $item['total_price']; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="order-sidebar">
            <!-- Order Summary -->
            <div class="summary-card">
                <h3>Order Summary</h3>
                
                <div class="summary-details">
                    <div class="detail-item">
                        <span class="label">Order Number:</span>
                        <span class="value">#<?php echo $order['order_number']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Order Date:</span>
                        <span class="value"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Status:</span>
                        <span class="value status-<?php echo strtolower($order['status']); ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Payment Method:</span>
                        <span class="value"><?php echo ucfirst($order['payment_method'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Payment Status:</span>
                        <span class="value status-<?php echo strtolower($order['payment_status']); ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="summary-card">
                <h3>Customer Information</h3>
                
                <div class="summary-details">
                    <div class="detail-item">
                        <span class="label">Name:</span>
                        <span class="value"><?php echo $order['user_name']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo $order['user_email']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Phone:</span>
                        <span class="value"><?php echo $order['user_phone'] ?? 'N/A'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Shipping Information -->
            <div class="summary-card">
                <h3>Shipping Address</h3>
                <div class="shipping-address">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
            </div>

            <!-- Order Totals -->
            <div class="summary-card">
                <h3>Order Total</h3>
                
                <div class="order-totals">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span>₹<?php echo $order['total_amount'] / 1.18; ?></span>
                    </div>
                    <div class="total-row">
                        <span>Tax (18%):</span>
                        <span>₹<?php echo $order['total_amount'] * 0.18; ?></span>
                    </div>
                    <div class="total-row">
                        <span>Shipping:</span>
                        <span>₹0</span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total:</span>
                        <span>₹<?php echo $order['total_amount']; ?></span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <?php if (!$is_admin): ?>
                    <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
                        <form method="POST" action="orders.php" style="width: 100%;">
                            <input type="hidden" name="action" value="cancel_order">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" class="btn btn-outline btn-full" 
                                    onclick="return confirm('Are you sure you want to cancel this order?')">
                                Cancel Order
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($order['status'] === 'delivered'): ?>
                        <button type="button" class="btn btn-outline btn-full" 
                                onclick="openReturnModal(<?php echo $order['id']; ?>)">
                            Return Item
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                
                <a href="orders.php" class="btn btn-primary btn-full">Back to Orders</a>
            </div>
        </div>
    </div>
</div>

<style>
.order-details-layout {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
}

.order-main {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.status-timeline {
    margin-bottom: 2rem;
}

.status-timeline h3 {
    color: #111827;
    margin-bottom: 1.5rem;
}

.timeline {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.timeline-step {
    text-align: center;
    padding: 1.5rem;
    border: 2px solid #E5E7EB;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.timeline-step.completed {
    border-color: #10B981;
    background: #F0FDF4;
}

.timeline-step.completed .step-icon {
    background: #10B981;
    color: white;
}

.step-icon {
    width: 60px;
    height: 60px;
    background: #E5E7EB;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    transition: all 0.3s ease;
}

.step-info h4 {
    color: #111827;
    margin-bottom: 0.5rem;
    font-size: 1rem;
}

.step-info p {
    color: #6B7280;
    font-size: 0.875rem;
    margin: 0;
}

.order-items-section {
    margin-top: 2rem;
}

.order-items-section h3 {
    color: #111827;
    margin-bottom: 1.5rem;
}

.items-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.order-item {
    display: grid;
    grid-template-columns: 80px 1fr auto;
    gap: 1rem;
    padding: 1.5rem;
    background: #F9FAFB;
    border-radius: 8px;
    align-items: center;
}

.item-image img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 6px;
}

.item-details h4 {
    color: #111827;
    margin-bottom: 0.5rem;
}

.item-brand {
    color: #6B7280;
    margin-bottom: 0.25rem;
    font-size: 0.875rem;
}

.item-quantity {
    color: #6B7280;
    font-size: 0.875rem;
    margin: 0;
}

.item-pricing {
    text-align: right;
}

.unit-price {
    color: #6B7280;
    font-size: 0.875rem;
    margin-bottom: 0.25rem;
}

.item-total {
    color: #111827;
    font-weight: 600;
    font-size: 1.1rem;
}

.order-sidebar {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.summary-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.summary-card h3 {
    color: #111827;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #E5E7EB;
}

.summary-details {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.detail-item .label {
    color: #6B7280;
    font-size: 0.875rem;
}

.detail-item .value {
    color: #111827;
    font-weight: 500;
    text-align: right;
}

.shipping-address {
    color: #111827;
    line-height: 1.6;
    white-space: pre-line;
}

.order-totals {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
}

.total-row:not(:last-child) {
    border-bottom: 1px solid #E5E7EB;
}

.total-row.grand-total {
    font-weight: 600;
    font-size: 1.2rem;
    color: #111827;
    border-top: 2px solid #E5E7EB;
    margin-top: 0.5rem;
    padding-top: 1rem;
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.btn-full {
    width: 100%;
    justify-content: center;
}

.status-pending { color: #92400E; background: #FEF3C7; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
.status-processing { color: #1E40AF; background: #DBEAFE; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
.status-shipped { color: #065F46; background: #D1FAE5; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
.status-delivered { color: #065F46; background: #D1FAE5; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
.status-cancelled { color: #991B1B; background: #FEE2E2; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }

@media (max-width: 768px) {
    .order-details-layout {
        grid-template-columns: 1fr;
    }
    
    .timeline {
        grid-template-columns: 1fr;
    }
    
    .order-item {
        grid-template-columns: 60px 1fr;
        gap: 1rem;
    }
    
    .item-pricing {
        grid-column: 1 / -1;
        text-align: left;
        display: flex;
        gap: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>