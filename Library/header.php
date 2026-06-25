<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'KBÜ BookHub'; ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <a href="index.php" class="site-logo">KBÜ <span>BookHub</span></a>
    <nav class="site-nav">
        <a href="index.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>">Home</a>
        <a href="catalog.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'catalog.php') ? 'active' : '' ?>">Catalog</a>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="loans.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'loans.php') ? 'active' : '' ?>">My Loans</a>
            <a href="orders.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : '' ?>">Orders</a>
            <a href="cart.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'cart.php') ? 'active' : '' ?>">Cart</a>
            <a href="wishlist.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'wishlist.php') ? 'active' : '' ?>">♡ Wishlist</a>
            
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN'): ?>
                <a href="admin.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin.php') ? 'active' : '' ?>" style="color:#ffd700; font-weight:bold;">Admin Panel</a>
            <?php endif; ?>
            
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'login.php') ? 'active' : '' ?>">Login</a>
            <a href="register.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'register.php') ? 'active' : '' ?>">Register</a>
        <?php endif; ?>
    </nav>
</header>
