<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

// Set page title
$page_title = 'About Us';

include 'includes/header.php';
?>

    <div class="page-header">
        <div class="container">
            <h1>About SportRent</h1>
            <p>Your trusted partner in sports equipment rental and purchase</p>
        </div>
    </div>

    <div class="container" style="padding: 60px 0;">
        <h2>Our Story</h2>
        <p>Founded in 2024, SportRent emerged from a simple idea: making quality sports equipment accessible to everyone.</p>
        
        <h2>Our Mission</h2>
        <p>To revolutionize the way people access sports equipment by providing flexible, affordable, and convenient rental and purchase options.</p>
        
        <h2>Why Choose Us?</h2>
        <ul>
            <li>Quality equipment with regular maintenance</li>
            <li>Affordable rental and purchase prices</li>
            <li>Flexible rental durations</li>
            <li>Excellent customer support</li>
        </ul>
    </div>

<?php include 'includes/footer.php'; ?>