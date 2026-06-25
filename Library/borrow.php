<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$book_id = $_GET['book_id'];
$pageTitle = "Borrow Book - KBÜ BookHub";
include 'header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <h2>Borrow Book</h2>
        <p class="auth-subtitle">Choose a return date.</p>

        <?php if(isset($_GET['error']) && $_GET['error'] == 'invalid_date'): ?>
            <div class="alert alert-error">⚠️ The selected date is invalid.</div>
        <?php endif; ?>

        <form action="process.php?action=borrow_book" method="POST">
            <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($book_id); ?>">
            <div class="form-group">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <button class="btn btn-primary btn-block">Confirm Borrow</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>