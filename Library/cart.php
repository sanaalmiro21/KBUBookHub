<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get or Create Cart
$s = oci_parse($conn, "SELECT cart_id FROM Cart WHERE user_id = :u");
oci_bind_by_name($s, ":u", $user_id);
oci_execute($s);
$cart = oci_fetch_assoc($s);

if(!$cart){
    $i = oci_parse($conn, "INSERT INTO Cart(user_id) VALUES(:u)");
    oci_bind_by_name($i, ":u", $user_id);
    oci_execute($i);
    $s = oci_parse($conn, "SELECT cart_id FROM Cart WHERE user_id = :u");
    oci_bind_by_name($s, ":u", $user_id);
    oci_execute($s);
    $cart = oci_fetch_assoc($s);
}

$cart_id = $cart['CART_ID'];
$q = oci_parse($conn, "SELECT ci.cart_item_id, ci.book_id, ci.quantity, b.title, b.price FROM Cart_Items ci JOIN Books b ON ci.book_id = b.book_id WHERE ci.cart_id = :cid");
oci_bind_by_name($q, ":cid", $cart_id);
oci_execute($q);

$pageTitle = "My Cart - KBÜ BookHub";
include 'header.php';
?>

<section class="page-hero hero-main">
    <div class="container">
        <h1>My <span style="font-style: italic;">Shopping Cart</span></h1>
        <p>Items you've selected for purchase</p>
    </div>
</section>

<div class="container pb-lg">
    <?php 
    $total = 0;
    $found = false;
    $items = [];
    while($row = oci_fetch_assoc($q)) {
        $found = true;
        $items[] = $row;
        $total += $row['PRICE'] * $row['QUANTITY'];
    }
    ?>

    <?php if($found): ?>
        <div style="display: grid; grid-template-columns: 1fr 350px; gap: 3rem; margin-top: 3rem;">
            <div class="cart-items">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Book Title</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $row): 
                                $subtotal = $row['PRICE'] * $row['QUANTITY'];
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['TITLE']); ?></strong><br>
                                    <small class="text-muted">$<?php echo number_format($row['PRICE'], 2); ?> per copy</small>
                                </td>
                                <td><?php echo $row['QUANTITY']; ?></td>
                                <td><strong>$<?php echo number_format($subtotal, 2); ?></strong></td>
                                <td>
                                    <a href="process.php?action=remove_cart_item&id=<?php echo $row['CART_ITEM_ID']; ?>" class="btn btn-danger btn-sm">Remove</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="cart-summary">
                <div class="card" style="position: sticky; top: 120px;">
                    <h3 class="card-title" style="font-size: 1.5rem;">Order Summary</h3>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                        <span>Subtotal</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 2rem; font-weight: 700; font-size: 1.25rem; border-top: 1px solid var(--accent); padding-top: 1rem;">
                        <span>Total</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <a href="place_order.php" class="btn btn-primary btn-block">Checkout Now</a>
                    <a href="catalog.php" class="btn btn-secondary btn-block mt-sm">Continue Shopping</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon">🛒</span>
            <h3>Your cart is currently empty</h3>
            <p class="text-muted mb-lg">Looks like you haven't added anything to your cart yet.</p>
            <a href="catalog.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>