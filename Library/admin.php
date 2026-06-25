<?php
session_start();
require 'db.php';

/* ROLE CHECK */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ADMIN') {
    header("Location: index.php");
    exit();
}

$view = isset($_GET['view']) ? $_GET['view'] : 'dashboard';
$pageTitle = "Admin Panel - " . ucfirst($view);

include 'header.php';
?>

    <section class="page-hero hero-main">
        <div class="container">
            <h1>Admin <span>Dashboard</span></h1>
            <p>Management overview of the Library System.</p>
        </div>
    </section>

    <div class="container">
        <?php if ($view == 'dashboard'): 
            $s1 = oci_parse($conn, "SELECT COUNT(*) AS total FROM Books"); oci_execute($s1); $books_stat = oci_fetch_assoc($s1);
            $s2 = oci_parse($conn, "SELECT COUNT(*) AS total FROM Loans WHERE status = 'BORROWED'"); oci_execute($s2); $loans_stat = oci_fetch_assoc($s2);
            $s3 = oci_parse($conn, "SELECT COUNT(*) AS total FROM Orders"); oci_execute($s3); $orders_stat = oci_fetch_assoc($s3);
            $s4 = oci_parse($conn, "SELECT COUNT(*) AS total FROM Users"); oci_execute($s4); $users_stat = oci_fetch_assoc($s4);
        ?>
            <div class="admin-grid">
                <div class="stat-card">
                    <span class="stat-label">Total Books</span>
                    <span class="stat-number"><?php echo $books_stat['TOTAL']; ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Active Loans</span>
                    <span class="stat-number"><?php echo $loans_stat['TOTAL']; ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Orders</span>
                    <span class="stat-number"><?php echo $orders_stat['TOTAL']; ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Users</span>
                    <span class="stat-number"><?php echo $users_stat['TOTAL']; ?></span>
                </div>
            </div>

            <div class="admin-actions">
                <a href="admin.php?view=inventory" class="btn btn-secondary">Manage Inventory</a>
                <a href="admin.php?view=loans" class="btn btn-secondary">View All Loans</a>
                <a href="admin.php?view=orders" class="btn btn-secondary">View All Orders</a>
            </div>

    <?php elseif ($view == 'loans'): 
        $sql = "SELECT l.loan_id, l.loan_date, l.due_date, l.status, b.title, u.full_name, u.email FROM Loans l JOIN Books b ON l.book_id = b.book_id JOIN Users u ON l.user_id = u.user_id ORDER BY l.loan_date DESC";
        $s = oci_parse($conn, $sql); oci_execute($s);
    ?>
        <section class="page-hero hero-compact">
            <div class="container">
                <h1>All System <span>Loans</span></h1>
            </div>
        </section>

        <div class="container pb-lg">
            <div class="table-wrap" style="margin: 4rem 0;">
                <table>
                    <thead><tr><th>User</th><th>Book Title</th><th>Loan Date</th><th>Due Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while ($loan = oci_fetch_assoc($s)): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($loan['FULL_NAME']); ?></strong><br><small><?php echo htmlspecialchars($loan['EMAIL']); ?></small></td>
                            <td><?php echo htmlspecialchars($loan['TITLE']); ?></td>
                            <td><?php echo $loan['LOAN_DATE']; ?></td><td><?php echo $loan['DUE_DATE']; ?></td>
                            <td><span class="badge <?php echo ($loan['STATUS'] == 'BORROWED') ? 'badge-danger' : 'badge-success'; ?>"><?php echo $loan['STATUS']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-lg">
                <a href="admin.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>

    <?php elseif ($view == 'orders'): 
        $sql = "SELECT o.order_id, o.order_date, o.total_amount, u.full_name, u.email FROM Orders o JOIN Users u ON o.user_id = u.user_id ORDER BY o.order_date DESC";
        $s = oci_parse($conn, $sql); oci_execute($s);
    ?>
        <section class="page-hero hero-compact">
            <div class="container">
                <h1>All System <span>Orders</span></h1>
            </div>
        </section>

        <div class="container pb-lg">
            <div class="table-wrap" style="margin: 4rem 0;">
                <table>
                    <thead><tr><th>Order ID</th><th>User</th><th>Date</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php while ($order = oci_fetch_assoc($s)): ?>
                        <tr>
                            <td>#<?php echo $order['ORDER_ID']; ?></td>
                            <td><strong><?php echo htmlspecialchars($order['FULL_NAME']); ?></strong><br><small><?php echo htmlspecialchars($order['EMAIL']); ?></small></td>
                            <td><?php echo $order['ORDER_DATE']; ?></td>
                            <td><strong>$<?php echo number_format($order['TOTAL_AMOUNT'], 2); ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-lg">
                <a href="admin.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>

    <?php elseif ($view == 'inventory'): 
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
            $book_id = intval($_POST['book_id']);
            $new_stock = intval($_POST['stock_quantity']);
            $new_borrow = intval($_POST['available_to_borrow']);
            $upd = oci_parse($conn, "UPDATE Books SET stock_quantity = :sq, available_to_borrow = :atb WHERE book_id = :bid");
            oci_bind_by_name($upd, ":sq", $new_stock); oci_bind_by_name($upd, ":atb", $new_borrow); oci_bind_by_name($upd, ":bid", $book_id);
            oci_execute($upd);
            echo "<div class='alert alert-success'>Stock updated for #" . $book_id . "!</div>";
        }
        $sql = "SELECT book_id, title, stock_quantity, available_to_borrow FROM Books ORDER BY title ASC";
        $s = oci_parse($conn, $sql); oci_execute($s);
    ?>
        <section class="page-hero hero-compact">
            <div class="container">
                <h1>Manage <span>Inventory</span></h1>
            </div>
        </section>

        <div class="container pb-lg">
            <div class="table-wrap" style="margin: 4rem 0;">
                <table>
                    <thead><tr><th>Book Title</th><th>In Stock</th><th>For Borrow</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php while ($book = oci_fetch_assoc($s)): ?>
                        <tr>
                            <form method="POST" action="admin.php?view=inventory">
                                <td><strong><?php echo htmlspecialchars($book['TITLE']); ?></strong><input type="hidden" name="book_id" value="<?php echo $book['BOOK_ID']; ?>"></td>
                                <td><input type="number" name="stock_quantity" value="<?php echo $book['STOCK_QUANTITY']; ?>" class="form-control" style="width:100px;"></td>
                                <td><input type="number" name="available_to_borrow" value="<?php echo $book['AVAILABLE_TO_BORROW']; ?>" class="form-control" style="width:100px;"></td>
                                <td><button type="submit" name="update_stock" class="btn btn-primary btn-sm">Update</button></td>
                            </form>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-lg">
                <a href="admin.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
