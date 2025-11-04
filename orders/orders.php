<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user's orders and rentals
$orders = [];
$rentals = [];

try {
    // Fetch purchase orders
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as item_count,
               SUM(oi.total_price) as order_total
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();

    // Fetch rentals
    $stmt = $pdo->prepare("
        SELECT r.*, 
               COUNT(ri.id) as item_count
        FROM rentals r 
        LEFT JOIN rental_items ri ON r.id = ri.rental_id 
        WHERE r.user_id = ? 
        GROUP BY r.id 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $rentals = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching orders: " . $e->getMessage());
}

// Handle actions (cancel order, return request, etc.)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = $_POST['order_id'] ?? '';
    $rental_id = $_POST['rental_id'] ?? '';
    
    if ($action === 'cancel_order' && $order_id) {
        // Cancel order logic
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
            $stmt->execute([$order_id, $user_id]);
            
            // Send email notification to admin (in real implementation)
            $_SESSION['success_message'] = "Order cancelled successfully.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Failed to cancel order: " . $e->getMessage();
        }
    }
    
    if ($action === 'request_return' && $order_id) {
        // Handle return request
        $reason = sanitize_input($_POST['return_reason']);
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO return_requests (order_id, user_id, reason, status) 
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->execute([$order_id, $user_id, $reason]);
            
            $_SESSION['success_message'] = "Return request submitted successfully.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Failed to submit return request: " . $e->getMessage();
        }
    }
    
    header('Location: orders.php');
    exit;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>My Orders & Rentals</h1>
        <p>Manage your purchases and rental bookings</p>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab-button active" data-tab="purchases">Purchase Orders (<?php echo count($orders); ?>)</button>
        <button class="tab-button" data-tab="rentals">Rental Bookings (<?php echo count($rentals); ?>)</button>
    </div>

    <!-- Purchases Tab -->
    <div id="purchases" class="tab-content active">
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-bag"></i>
                <h3>No purchase orders yet</h3>
                <p>Start shopping to see your orders here</p>
                <a href="../products/product_list.php" class="btn btn-primary">Browse Equipment</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo $order['order_number']; ?></h3>
                                <p class="order-date">Placed on <?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-details">
                            <div class="order-meta">
                                <div class="meta-item">
                                    <span class="meta-label">Items:</span>
                                    <span class="meta-value"><?php echo $order['item_count']; ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Total:</span>
                                    <span class="meta-value">₹<?php echo $order['order_total']; ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Payment:</span>
                                    <span class="meta-value"><?php echo ucfirst($order['payment_status']); ?></span>
                                </div>
                            </div>

                            <div class="order-actions">
                                <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="cancel_order">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" 
                                                onclick="return confirm('Are you sure you want to cancel this order?')">
                                            Cancel Order
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($order['status'] === 'delivered'): ?>
                                    <button type="button" class="btn btn-outline btn-sm" 
                                            onclick="openReturnModal(<?php echo $order['id']; ?>)">
                                        Return Item
                                    </button>
                                <?php endif; ?>

                                <?php if ($order['status'] === 'shipped'): ?>
                                    <span class="text-muted">No actions available</span>
                                <?php endif; ?>

                                <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Rentals Tab -->
    <div id="rentals" class="tab-content">
        <?php if (empty($rentals)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-alt"></i>
                <h3>No rental bookings yet</h3>
                <p>Start renting equipment to see your bookings here</p>
                <a href="../products/product_list.php?type=rent" class="btn btn-primary">Rent Equipment</a>
            </div>
        <?php else: ?>
            <div class="rentals-list">
                <?php foreach ($rentals as $rental): ?>
                    <div class="rental-card">
                        <div class="rental-header">
                            <div class="rental-info">
                                <h3>Rental #<?php echo $rental['rental_number']; ?></h3>
                                <p class="rental-date">
                                    <?php echo date('M j, Y', strtotime($rental['rental_start_date'])); ?> 
                                    to 
                                    <?php echo date('M j, Y', strtotime($rental['rental_end_date'])); ?>
                                </p>
                            </div>
                            <div class="rental-status">
                                <span class="status-badge status-<?php echo strtolower($rental['status']); ?>">
                                    <?php echo ucfirst($rental['status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="rental-details">
                            <div class="rental-meta">
                                <div class="meta-item">
                                    <span class="meta-label">Duration:</span>
                                    <span class="meta-value"><?php echo $rental['total_days']; ?> days</span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Total:</span>
                                    <span class="meta-value">₹<?php echo $rental['total_amount']; ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Deposit:</span>
                                    <span class="meta-value">₹<?php echo $rental['security_deposit']; ?></span>
                                </div>
                            </div>

                            <div class="rental-actions">
                                <?php if (in_array($rental['status'], ['pending', 'confirmed'])): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="cancel_rental">
                                        <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"
                                                onclick="return confirm('Are you sure you want to cancel this rental?')">
                                            Cancel Rental
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($rental['status'] === 'active'): ?>
                                    <a href="../rental/return_equipment.php?id=<?php echo $rental['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        Return Equipment
                                    </a>
                                <?php endif; ?>

                                <a href="../rental/my_rentals.php?id=<?php echo $rental['id']; ?>" 
                                   class="btn btn-outline btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Return Request Modal -->
<div id="returnModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Request Return</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form id="returnForm" method="POST">
            <input type="hidden" name="action" value="request_return">
            <input type="hidden" name="order_id" id="return_order_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="return_reason">Reason for Return *</label>
                    <textarea id="return_reason" name="return_reason" required 
                              placeholder="Please describe why you want to return this item..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Upload Images (Optional)</label>
                    <input type="file" accept="image/*" multiple>
                    <small>Upload photos showing any issues with the product</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeReturnModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Return Request</button>
            </div>
        </form>
    </div>
</div>

<style>
.tabs {
    display: flex;
    border-bottom: 2px solid var(--border-light);
    margin-bottom: var(--space-lg);
}

.tab-button {
    padding: var(--space-md) var(--space-lg);
    background: none;
    border: none;
    font-size: 1rem;
    font-weight: 500;
    color: var(--text-gray);
    cursor: pointer;
    border-bottom: 3px solid transparent;
    transition: all 0.3s ease;
}

.tab-button.active {
    color: var(--primary-blue);
    border-bottom-color: var(--primary-blue);
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.order-card, .rental-card {
    background: white;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    padding: var(--space-lg);
    margin-bottom: var(--space-md);
    transition: box-shadow 0.3s ease;
}

.order-card:hover, .rental-card:hover {
    box-shadow: var(--shadow-md);
}

.order-header, .rental-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--space-md);
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending { background: #FEF3C7; color: #92400E; }
.status-processing { background: #DBEAFE; color: #1E40AF; }
.status-shipped { background: #D1FAE5; color: #065F46; }
.status-delivered { background: #D1FAE5; color: #065F46; }
.status-cancelled { background: #FEE2E2; color: #991B1B; }
.status-confirmed { background: #DBEAFE; color: #1E40AF; }
.status-active { background: #D1FAE5; color: #065F46; }
.status-completed { background: #D1FAE5; color: #065F46; }
.status-overdue { background: #FEE2E2; color: #991B1B; }

.order-details, .rental-details {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: var(--space-lg);
    align-items: center;
}

.order-meta, .rental-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: var(--space-md);
}

.meta-item {
    display: flex;
    flex-direction: column;
}

.meta-label {
    font-size: 0.9rem;
    color: var(--text-gray);
    margin-bottom: 0.25rem;
}

.meta-value {
    font-weight: 600;
    color: var(--text-dark);
}

.order-actions, .rental-actions {
    display: flex;
    gap: var(--space-sm);
    align-items: center;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: white;
    border-radius: var(--radius-lg);
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--space-lg);
    border-bottom: 1px solid var(--border-light);
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--text-gray);
}

.modal-body {
    padding: var(--space-lg);
}

.modal-footer {
    padding: var(--space-lg);
    border-top: 1px solid var(--border-light);
    display: flex;
    justify-content: flex-end;
    gap: var(--space-sm);
}

.text-muted {
    color: var(--text-gray);
}

@media (max-width: 768px) {
    .order-details, .rental-details {
        grid-template-columns: 1fr;
        gap: var(--space-md);
    }
    
    .order-meta, .rental-meta {
        grid-template-columns: 1fr;
    }
    
    .order-actions, .rental-actions {
        flex-wrap: wrap;
    }
    
    .tabs {
        flex-direction: column;
    }
    
    .tab-button {
        text-align: left;
    }
}
</style>

<script>
// Tab functionality
document.querySelectorAll('.tab-button').forEach(button => {
    button.addEventListener('click', function() {
        // Remove active class from all buttons and contents
        document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        
        // Add active class to clicked button and corresponding content
        this.classList.add('active');
        const tabId = this.getAttribute('data-tab');
        document.getElementById(tabId).classList.add('active');
    });
});

// Return modal functionality
function openReturnModal(orderId) {
    document.getElementById('return_order_id').value = orderId;
    document.getElementById('returnModal').classList.add('active');
}

function closeReturnModal() {
    document.getElementById('returnModal').classList.remove('active');
    document.getElementById('returnForm').reset();
}

// Close modal when clicking outside
document.getElementById('returnModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeReturnModal();
    }
});

document.querySelector('.modal-close').addEventListener('click', closeReturnModal);
</script>

<?php include '../includes/footer.php'; ?>