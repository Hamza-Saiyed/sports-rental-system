<?php
// Check if user is logged in (session already started in config.php)
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo defined('SITE_NAME') ? SITE_NAME : 'SportRent'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo getBaseUrl(); ?>assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?php echo getBaseUrl(); ?>index.php" class="nav-logo-link">
                <i class="fas fa-dumbbell"></i>
                <span class="nav-logo"><?php echo defined('SITE_NAME') ? SITE_NAME : 'SportRent'; ?></span>
            </a>
            <div class="nav-menu">
                <a href="<?php echo getBaseUrl(); ?>index.php" class="nav-link">Home</a>
                <a href="<?php echo getBaseUrl(); ?>products/product_list.php" class="nav-link">Equipment</a>
                <a href="<?php echo getBaseUrl(); ?>about.php" class="nav-link">About</a>
                <a href="<?php echo getBaseUrl(); ?>contact.php" class="nav-link">Contact</a>
                
                <?php if ($is_logged_in): ?>
                    <div class="nav-dropdown">
                        <a href="#" class="nav-link">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
                        </a>
                        <div class="dropdown-content">
                            <a href="<?php echo getBaseUrl(); ?>orders/orders.php">My Orders</a>
                            <a href="<?php echo getBaseUrl(); ?>rental/my_rentals.php">My Rentals</a>
                            <?php if ($is_admin): ?>
                                <a href="<?php echo getBaseUrl(); ?>admin/dashboard.php">Admin Panel</a>
                            <?php endif; ?>
                            <a href="<?php echo getBaseUrl(); ?>auth/logout.php">Logout</a>
                        </div>
                    </div>
                    <a href="<?php echo getBaseUrl(); ?>cart/cart.php" class="nav-link cart-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count">0</span>
                    </a>
                <?php else: ?>
                    <a href="<?php echo getBaseUrl(); ?>auth/login.php" class="nav-link">Login</a>
                    <a href="<?php echo getBaseUrl(); ?>auth/register.php" class="nav-link btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="main-content">
