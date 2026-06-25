<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT order_id, order_date, total_amount
        FROM Orders
        WHERE user_id = :u
        ORDER BY order_date DESC";

$s = oci_parse($conn, $sql);
oci_bind_by_name($s, ":u", $user_id);
oci_execute($s);

$pageTitle = "My Orders - KBÜ BookHub";
include 'header.php';
?>

<section class="page-hero hero-main">
    <div class="container">
        <h1>My <span style="font-style: italic;">Orders</span></h1>
        <p>Review your past book purchases</p>
    </div>
</section>

<div class="container pb-lg">
    <div class="table-wrap" style="margin: 4rem 0;">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $found = false;
                while($row = oci_fetch_assoc($s)): 
                $found = true;
                ?>
                <tr>
                    <td><strong>#<?php echo $row['ORDER_ID']; ?></strong></td>
                    <td><?php echo $row['ORDER_DATE']; ?></td>
                    <td><strong>$<?php echo number_format($row['TOTAL_AMOUNT'], 2); ?></strong></td>
                    <td><span class="badge badge-success">Completed</span></td>
                </tr>
                <?php endwhile; ?>
                
                <?php if(!$found): ?>
                <tr>
                    <td colspan="4">
                        <div class="empty-state">
                            <span class="empty-icon">📦</span>
                            <h3>You have no past orders</h3>
                            <a href="catalog.php" class="btn btn-primary mt-md">Browse Catalog</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>