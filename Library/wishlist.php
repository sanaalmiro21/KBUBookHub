<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT w.wishlist_id, b.book_id, b.title, b.price, w.date_added
        FROM Wishlist w
        JOIN Books b ON w.book_id = b.book_id
        WHERE w.user_id = :u
        ORDER BY w.date_added DESC";

$s = oci_parse($conn, $sql);
oci_bind_by_name($s, ":u", $user_id);
oci_execute($s);

$pageTitle = "My Wishlist - KBÜ BookHub";
include 'header.php';
?>

<section class="page-hero hero-main">
    <div class="container">
        <h1>My <span style="font-style: italic;">Wishlist</span></h1>
        <p>Books you've saved for later</p>
    </div>
</section>

<div class="container pb-lg">
    <div class="wishlist-grid">
        <?php 
        $found = false;
        while($row = oci_fetch_assoc($s)): 
        $found = true;
        ?>
        <div class="wishlist-card">
            <div class="wishlist-cover">
                <h3><?php echo htmlspecialchars($row['TITLE']); ?></h3>
            </div>
            <div class="wishlist-body">
                <div class="book-meta">
                    <span style="font-weight: 600; color: var(--text-muted);">Added: <?php echo $row['DATE_ADDED']; ?></span>
                </div>
                <div class="wishlist-price">$<?php echo number_format($row['PRICE'], 2); ?></div>
                
                <div class="card-actions" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <a href="process.php?action=add_to_cart&book_id=<?php echo $row['BOOK_ID']; ?>" class="btn btn-primary btn-block">Add to Cart</a>
                    <a href="process.php?action=remove_wishlist&id=<?php echo $row['WISHLIST_ID']; ?>" class="btn btn-danger btn-block">Remove from Wishlist</a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    
    <?php if(!$found): ?>
        <div class="empty-state">
            <span class="empty-icon">♡</span>
            <h3>Your wishlist is empty</h3>
            <p class="text-muted mb-lg">Start exploring our collection to add books you love!</p>
            <a href="catalog.php" class="btn btn-primary">Browse Catalog</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
