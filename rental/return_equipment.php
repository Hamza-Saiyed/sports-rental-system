<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$rental_id = $_GET['id'] ?? 0;

// Fetch rental details
$rental = [];
$rental_items = [];

try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name 
        FROM rentals r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.id = ? AND r.user_id = ?
    ");
    $stmt->execute([$rental_id, $user_id]);
    $rental = $stmt->fetch();

    if (!$rental) {
        header('Location: my_rentals.php');
        exit;
    }

    // Fetch rental items
    $stmt = $pdo->prepare("
        SELECT ri.*, p.name as product_name, p.image, p.brand, p.condition_status as original_condition
        FROM rental_items ri 
        LEFT JOIN products p ON ri.product_id = p.id 
        WHERE ri.rental_id = ?
    ");
    $stmt->execute([$rental_id]);
    $rental_items = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Error fetching rental details: " . $e->getMessage());
    header('Location: my_rentals.php');
    exit;
}

// Handle return submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $return_notes = sanitize_input($_POST['return_notes']);
    $equipment_condition = sanitize_input($_POST['equipment_condition']);
    
    try {
        // Update rental status to completed
        $stmt = $pdo->prepare("UPDATE rentals SET status = 'completed' WHERE id = ?");
        $stmt->execute([$rental_id]);
        
        // Here you would typically:
        // 1. Process security deposit refund
        // 2. Update equipment condition in inventory
        // 3. Send notification to admin
        // 4. Handle any damage charges
        
        $_SESSION['success_message'] = "Equipment return submitted successfully! Security deposit will be processed within 3-5 business days.";
        header('Location: my_rentals.php');
        exit;
        
    } catch (PDOException $e) {
        $error_message = "Error processing return: " . $e->getMessage();
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Return Equipment</h1>
        <p>Submit your equipment return</p>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="return-form">
        <div class="return-summary">
            <h3>Rental Summary</h3>
            <div class="summary-details">
                <div class="detail-item">
                    <span class="label">Rental Number:</span>
                    <span class="value">#<?php echo $rental['rental_number']; ?></span>
                </div>
                <div class="detail-item">
                    <span class="label">Rental Period:</span>
                    <span class="value">
                        <?php echo date('M j, Y', strtotime($rental['rental_start_date'])); ?> - 
                        <?php echo date('M j, Y', strtotime($rental['rental_end_date'])); ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="label">Security Deposit:</span>
                    <span class="value">₹<?php echo $rental['security_deposit']; ?></span>
                </div>
            </div>
        </div>

        <form method="POST" action="">
            <div class="form-section">
                <h3>Equipment Condition</h3>
                <p>Please assess the condition of each returned item:</p>
                
                <div class="equipment-list">
                    <?php foreach ($rental_items as $item): ?>
                        <div class="equipment-item">
                            <div class="item-header">
                                <img src="../assets/images/products/<?php echo $item['image'] ?? 'default.jpg'; ?>" 
                                     alt="<?php echo $item['product_name']; ?>" class="item-image">
                                <div class="item-info">
                                    <h4><?php echo $item['product_name']; ?></h4>
                                    <p class="item-brand"><?php echo $item['brand']; ?></p>
                                    <p class="original-condition">Original Condition: <?php echo ucfirst($item['original_condition']); ?></p>
                                </div>
                            </div>
                            
                            <div class="condition-assessment">
                                <div class="form-group">
                                    <label>Current Condition</label>
                                    <select name="equipment_condition[<?php echo $item['product_id']; ?>]" required>
                                        <option value="excellent">Excellent - No visible wear</option>
                                        <option value="good">Good - Minor wear</option>
                                        <option value="fair">Fair - Noticeable wear</option>
                                        <option value="poor">Poor - Significant damage</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Damage Description (if any)</label>
                                    <textarea name="damage_description[<?php echo $item['product_id']; ?>]" 
                                              placeholder="Describe any damage or issues..."></textarea>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-section">
                <h3>Return Notes</h3>
                <div class="form-group">
                    <label for="return_notes">Additional Notes</label>
                    <textarea id="return_notes" name="return_notes" rows="4" 
                              placeholder="Any additional information about the return..."></textarea>
                </div>
            </div>

            <div class="return-notice">
                <h4>Return Process</h4>
                <ul>
                    <li>Equipment will be inspected upon receipt</li>
                    <li>Security deposit will be refunded within 3-5 business days after inspection</li>
                    <li>Any damage beyond normal wear may result in deposit deduction</li>
                    <li>Please ensure all items are clean and dry before return</li>
                </ul>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit Return</button>
                <a href="my_rentals.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<style>
.return-form {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.return-summary {
    background: #F3F4F6;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.return-summary h3 {
    margin-bottom: 1rem;
    color: #111827;
}

.summary-details {
    display: grid;
    gap: 0.5rem;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
}

.detail-item:not(:last-child) {
    border-bottom: 1px solid #E5E7EB;
}

.detail-item .label {
    color: #6B7280;
    font-weight: 500;
}

.detail-item .value {
    color: #111827;
    font-weight: 600;
}

.equipment-list {
    margin: 1.5rem 0;
}

.equipment-item {
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1rem;
}

.item-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.item-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 6px;
}

.item-info h4 {
    margin-bottom: 0.5rem;
    color: #111827;
}

.item-brand {
    color: #6B7280;
    margin-bottom: 0.25rem;
}

.original-condition {
    color: #6B7280;
    font-size: 0.875rem;
    margin: 0;
}

.condition-assessment {
    display: grid;
    gap: 1rem;
}

.return-notice {
    background: #FFFBEB;
    border: 1px solid #FCD34D;
    border-radius: 8px;
    padding: 1.5rem;
    margin: 1.5rem 0;
}

.return-notice h4 {
    color: #92400E;
    margin-bottom: 1rem;
}

.return-notice ul {
    margin: 0;
    padding-left: 1.5rem;
    color: #92400E;
}

.return-notice li {
    margin-bottom: 0.5rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

@media (max-width: 768px) {
    .item-header {
        flex-direction: column;
        text-align: center;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>