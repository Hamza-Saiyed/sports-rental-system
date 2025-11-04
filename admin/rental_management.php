<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

// Fetch all rentals
$rentals = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.name as user_name, u.email as user_email 
        FROM rentals r 
        LEFT JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC
    ");
    $rentals = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching rentals: " . $e->getMessage());
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $rental_id = (int)$_POST['rental_id'];
    $new_status = sanitize_input($_POST['status']);
    
    try {
        $stmt = $pdo->prepare("UPDATE rentals SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $rental_id]);
        
        $_SESSION['success_message'] = "Rental status updated successfully!";
        header('Location: rental_management.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating rental status: " . $e->getMessage();
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="admin-header">
        <h1>Manage Rentals</h1>
        <p>View and manage all rental bookings</p>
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
                        <th>Rental ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Duration</th>
                        <th>Amount</th>
                        <th>Deposit</th>
                        <th>Status</th>
                        <th>Dates</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rentals as $rental): ?>
                        <tr>
                            <td>#<?php echo $rental['rental_number']; ?></td>
                            <td><?php echo $rental['user_name']; ?></td>
                            <td><?php echo $rental['user_email']; ?></td>
                            <td><?php echo $rental['total_days']; ?> days</td>
                            <td>₹<?php echo $rental['total_amount']; ?></td>
                            <td>₹<?php echo $rental['security_deposit']; ?></td>
                            <td>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="rental_id" value="<?php echo $rental['id']; ?>">
                                    <select name="status" onchange="this.form.submit()">
                                        <option value="pending" <?php echo $rental['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $rental['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="active" <?php echo $rental['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="completed" <?php echo $rental['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $rental['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="overdue" <?php echo $rental['status'] == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td>
                                <?php echo date('M j', strtotime($rental['rental_start_date'])); ?> - 
                                <?php echo date('M j', strtotime($rental['rental_end_date'])); ?>
                            </td>
                            <td>
                                <a href="../rental/my_rentals.php?id=<?php echo $rental['id']; ?>" class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>