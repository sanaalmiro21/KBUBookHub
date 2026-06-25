<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT l.loan_id, l.book_id, l.loan_date, l.due_date, l.status, b.title
        FROM Loans l
        JOIN Books b ON l.book_id = b.book_id
        WHERE l.user_id = :u AND (l.status = 'BORROWED' OR l.status = 'Active')
        ORDER BY l.loan_date DESC";

$s = oci_parse($conn, $sql);
oci_bind_by_name($s, ":u", $user_id);
oci_execute($s);

$pageTitle = "My Loans - KBÜ BookHub";
include 'header.php';
?>

<section class="page-hero hero-main">
    <div class="container">
        <h1>My <span style="font-style: italic;">Borrowed Books</span></h1>
        <p>Track your reading progress and due dates</p>
    </div>
</section>

<div class="container pb-lg">
    <div class="table-wrap" style="margin: 4rem 0;">
        <table>
            <thead>
                <tr>
                    <th>Book Title</th>
                    <th>Loan Date</th>
                    <th>Due Date</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $found = false;
                while($row = oci_fetch_assoc($s)): 
                $found = true;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['TITLE']); ?></strong></td>
                    <td><?php echo $row['LOAN_DATE']; ?></td>
                    <td><?php echo $row['DUE_DATE']; ?></td>
                    <td class="text-center">
                        <span class="badge <?php echo ($row['STATUS']=='BORROWED' || $row['STATUS']=='Active') ? 'badge-warning' : 'badge-success'; ?>">
                            <?php echo $row['STATUS']; ?>
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 0.5rem; justify-content: center;">
                            <?php if($row['STATUS'] == 'BORROWED' || $row['STATUS'] == 'Active'): ?>
                                <a href="process.php?action=return_book&loan_id=<?php echo $row['LOAN_ID']; ?>&book_id=<?php echo $row['BOOK_ID']; ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Return this book?')">Return</a>
                                <a href="process.php?action=renew_book&loan_id=<?php echo $row['LOAN_ID']; ?>" class="btn btn-primary btn-sm">Renew</a>
                            <?php else: ?>
                                <span class="text-muted">Completed</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if(!$found): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <span class="empty-icon">📖</span>
                            <h3>You have no active loans</h3>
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