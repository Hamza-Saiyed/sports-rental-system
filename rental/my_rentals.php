<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$rentals = [];

// Fetch user's rentals
try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               COUNT(ri.id) as item_count,
               SUM(ri.total_amount) as rental_total
        FROM rentals r 
        LEFT JOIN rental_items ri ON r.id = ri.rental_id 
        WHERE r.user_id = ? 
        GROUP BY r.id 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $rentals = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching rentals: " . $e->getMessage());
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>My Rentals</h1>
        <p>Manage your rental bookings</p>
    </div>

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
                                (<?php echo $rental['total_days']; ?> days)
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
                                <span class="meta-label">Items:</span>
                                <span class="meta-value"><?php echo $rental['item_count']; ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Rental Total:</span>
                                <span class="meta-value">₹<?php echo $rental['rental_total']; ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Security Deposit:</span>
                                <span class="meta-value">₹<?php echo $rental['security_deposit']; ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Booked On:</span>
                                <span class="meta-value"><?php echo date('M j, Y g:i A', strtotime($rental['created_at'])); ?></span>
                            </div>
                        </div>

                        <div class="rental-actions">
                            <?php if (in_array($rental['status'], ['pending', 'confirmed'])): ?>
                                <form method="POST" action="cancel_rental.php" style="display: inline;">
                                    <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"
                                            onclick="return confirm('Are you sure you want to cancel this rental?')">
                                        Cancel Rental
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($rental['status'] === 'active'): ?>
                                <a href="return_equipment.php?id=<?php echo $rental['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    Return Equipment
                                </a>
                            <?php endif; ?>

                            <button type="button" class="btn btn-outline btn-sm" 
                                    onclick="viewRentalDetails(<?php echo $rental['id']; ?>)">
                                View Details
                            </button>
                        </div>
                    </div>

                    <!-- Rental Items (hidden by default) -->
                    <div class="rental-items" id="items-<?php echo $rental['id']; ?>" style="display: none;">
                        <h4>Rental Items</h4>
                        <?php
                        // Fetch rental items
                        try {
                            $stmt = $pdo->prepare("
                                SELECT ri.*, p.name as product_name, p.image, p.brand
                                FROM rental_items ri 
                                LEFT JOIN products p ON ri.product_id = p.id 
                                WHERE ri.rental_id = ?
                            ");
                            $stmt->execute([$rental['id']]);
                            $rental_items = $stmt->fetchAll();
                            
                            foreach ($rental_items as $item):
                        ?>
                            <div class="rental-item">
                                <img src="../assets/images/products/<?php echo $item['image'] ?? 'default.jpg'; ?>" 
                                     alt="<?php echo $item['product_name']; ?>" class="item-thumb">
                                <div class="item-info">
                                    <h5><?php echo $item['product_name']; ?></h5>
                                    <p class="item-brand"><?php echo $item['brand']; ?></p>
                                    <p class="item-quantity">Quantity: <?php echo $item['quantity']; ?></p>
                                </div>
                                <div class="item-pricing">
                                    <div class="daily-rate">₹<?php echo $item['daily_rate']; ?>/day</div>
                                    <div class="item-total">₹<?php echo $item['total_amount']; ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php } catch (PDOException $e) {
                            echo '<p>Error loading rental items.</p>';
                        } ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function viewRentalDetails(rentalId) {
    const itemsDiv = document.getElementById('items-' + rentalId);
    if (itemsDiv.style.display === 'none') {
        itemsDiv.style.display = 'block';
    } else {
        itemsDiv.style.display = 'none';
    }
}
</script>

<style>
.rental-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    margin-bottom: 1.5rem;
}

.rental-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.rental-info h3 {
    margin-bottom: 0.5rem;
    color: #111827;
}

.rental-date {
    color: #6B7280;
    margin: 0;
}

.rental-details {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 1.5rem;
    align-items: center;
}

.rental-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.meta-item {
    display: flex;
    flex-direction: column;
}

.meta-label {
    font-size: 0.875rem;
    color: #6B7280;
    margin-bottom: 0.25rem;
}

.meta-value {
    font-weight: 600;
    color: #111827;
}

.rental-actions {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.rental-items {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #E5E7EB;
}

.rental-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #F9FAFB;
    border-radius: 8px;
    margin-bottom: 0.5rem;
}

.item-thumb {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
}

.item-info h5 {
    margin-bottom: 0.25rem;
    color: #111827;
}

.item-brand {
    color: #6B7280;
    font-size: 0.875rem;
    margin-bottom: 0.25rem;
}

.item-quantity {
    color: #6B7280;
    font-size: 0.875rem;
    margin: 0;
}

.item-pricing {
    margin-left: auto;
    text-align: right;
}

.daily-rate {
    color: #1E40AF;
    font-weight: 600;
}

.item-total {
    color: #111827;
    font-weight: 600;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending { background: #FEF3C7; color: #92400E; }
.status-confirmed { background: #DBEAFE; color: #1E40AF; }
.status-active { background: #D1FAE5; color: #065F46; }
.status-completed { background: #D1FAE5; color: #065F46; }
.status-cancelled { background: #FEE2E2; color: #991B1B; }
.status-overdue { background: #FEE2E2; color: #991B1B; }

@media (max-width: 768px) {
    .rental-details {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .rental-meta {
        grid-template-columns: 1fr 1fr;
    }
    
    .rental-actions {
        flex-wrap: wrap;
    }
    
    .rental-item {
        flex-direction: column;
        text-align: center;
    }
    
    .item-pricing {
        margin-left: 0;
        text-align: center;
    }
}
</style>

<?php include '../includes/footer.php'; ?>