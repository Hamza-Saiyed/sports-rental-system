<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Set page title
$page_title = 'Admin Dashboard';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

// Fetch dashboard statistics
try {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE is_admin = 0");
    $total_users = $stmt->fetch()['total_users'];

    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as total_products FROM products WHERE status = 'active'");
    $total_products = $stmt->fetch()['total_products'];

    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
    $total_orders = $stmt->fetch()['total_orders'];

    // Total rentals
    $stmt = $pdo->query("SELECT COUNT(*) as total_rentals FROM rentals");
    $total_rentals = $stmt->fetch()['total_rentals'];

    // Recent orders
    $stmt = $pdo->query("
        SELECT o.*, u.name as user_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
        LIMIT 5
    ");
    $recent_orders = $stmt->fetchAll();

    // Recent rentals
    $stmt = $pdo->query("
        SELECT r.*, u.name as user_name 
        FROM rentals r 
        LEFT JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC 
        LIMIT 5
    ");
    $recent_rentals = $stmt->fetchAll();

    // Revenue stats
    $stmt = $pdo->query("
        SELECT 
            SUM(total_amount) as total_revenue,
            SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END) as completed_revenue
        FROM orders
    ");
    $revenue_stats = $stmt->fetch();

} catch (PDOException $e) {
    error_log("Error fetching dashboard data: " . $e->getMessage());
    $total_users = $total_products = $total_orders = $total_rentals = 0;
    $recent_orders = $recent_rentals = [];
    $revenue_stats = ['total_revenue' => 0, 'completed_revenue' => 0];
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="admin-header">
        <h1>Admin Dashboard</h1>
        <p>Manage your sports rental system</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_users; ?></h3>
                <p>Total Users</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-dumbbell"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_products; ?></h3>
                <p>Active Products</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_rentals; ?></h3>
                <p>Total Rentals</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-rupee-sign"></i>
            </div>
            <div class="stat-info">
                <h3>₹<?php echo number_format($revenue_stats['total_revenue']); ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3>₹<?php echo number_format($revenue_stats['completed_revenue']); ?></h3>
                <p>Completed Revenue</p>
            </div>
        </div>
    </div>

    <div class="admin-content">
        <!-- Recent Orders -->
        <div class="admin-section">
            <h2>Recent Orders</h2>
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['order_number']; ?></td>
                                <td><?php echo $order['user_name']; ?></td>
                                <td>₹<?php echo $order['total_amount']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <a href="view_orders.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Rentals -->
        <div class="admin-section">
            <h2>Recent Rentals</h2>
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Rental ID</th>
                            <th>Customer</th>
                            <th>Duration</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Dates</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_rentals as $rental): ?>
                            <tr>
                                <td>#<?php echo $rental['rental_number']; ?></td>
                                <td><?php echo $rental['user_name']; ?></td>
                                <td><?php echo $rental['total_days']; ?> days</td>
                                <td>₹<?php echo $rental['total_amount']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($rental['status']); ?>">
                                        <?php echo ucfirst($rental['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M j', strtotime($rental['rental_start_date'])); ?> - 
                                    <?php echo date('M j', strtotime($rental['rental_end_date'])); ?>
                                </td>
                                <td>
                                    <a href="rental_management.php?id=<?php echo $rental['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.admin-header {
    margin-bottom: 2rem;
    text-align: center;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #1E40AF, #3B82F6);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.stat-info h3 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    color: #111827;
}

.stat-info p {
    color: #6B7280;
    margin: 0;
}

.admin-content {
    display: grid;
    gap: 2rem;
}

.admin-section {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.admin-section h2 {
    margin-bottom: 1rem;
    color: #111827;
}

.table-container {
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #E5E7EB;
}

.admin-table th {
    background: #F3F4F6;
    font-weight: 600;
    color: #111827;
}

.admin-table tr:hover {
    background: #F9FAFB;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending { background: #FEF3C7; color: #92400E; }
.status-processing { background: #DBEAFE; color: #1E40AF; }
.status-delivered { background: #D1FAE5; color: #065F46; }
.status-cancelled { background: #FEE2E2; color: #991B1B; }
.status-confirmed { background: #DBEAFE; color: #1E40AF; }
.status-active { background: #D1FAE5; color: #065F46; }
.status-completed { background: #D1FAE5; color: #065F46; }
</style>

<?php include '../includes/footer.php'; ?>