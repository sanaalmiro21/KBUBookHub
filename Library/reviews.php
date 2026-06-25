<?php
session_start();
require 'db.php';

$book_id = $_GET['book_id'];

$t = oci_parse($conn, "SELECT title FROM Books WHERE book_id = :bid");
oci_bind_by_name($t, ":bid", $book_id);
oci_execute($t);
$book = oci_fetch_assoc($t);

$s = oci_parse($conn, "SELECT r.rating, r.comments, u.full_name FROM Reviews r JOIN Users u ON r.user_id = u.user_id WHERE r.book_id = :bid2 ORDER BY r.review_id DESC");
oci_bind_by_name($s, ":bid2", $book_id);
oci_execute($s);

$pageTitle = "Reviews - " . htmlspecialchars($book['TITLE']);
include 'header.php';
?>

<section class="catalog-hero">
    <h1>Reviews: <em><?php echo htmlspecialchars($book['TITLE']); ?></em></h1>
    <p>Read what others are saying about this book.</p>
</section>

<div class="container section">

    <?php if(isset($_SESSION['user_id'])): ?>
        <div class="card mb-xl" style="background: white; max-width: 600px; margin: 0 auto 3rem;">
            <h3>Write a Review</h3>
            <form action="process.php?action=submit_review" method="POST" class="mt-md">
                <input type="hidden" name="book_id" value="<?php echo $book_id; ?>">
                <div class="form-group">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-control" required>
                        <option value="5">⭐⭐⭐⭐⭐ (5 Stars)</option>
                        <option value="4">⭐⭐⭐⭐ (4 Stars)</option>
                        <option value="3">⭐⭐⭐ (3 Stars)</option>
                        <option value="2">⭐⭐ (2 Stars)</option>
                        <option value="1">⭐ (1 Star)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Your Comments</label>
                    <textarea name="comments" class="form-control" placeholder="What did you think of the book?" required style="min-height: 120px;"></textarea>
                </div>
                <button class="btn btn-primary btn-block">Submit Review</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="grid-2">
        <?php 
        $found = false;
        while($row = oci_fetch_assoc($s)): 
        $found = true;
        ?>
        <div class="review-card slide-up">
            <div class="rating-stars"><?php echo str_repeat('★', $row['RATING']) . str_repeat('☆', 5 - $row['RATING']); ?></div>
            <div class="review-author"><?php echo htmlspecialchars($row['FULL_NAME']); ?></div>
            <p class="review-text"><?php echo is_object($row['COMMENTS']) ? htmlspecialchars($row['COMMENTS']->load()) : htmlspecialchars($row['COMMENTS']); ?></p>
        </div>
        <?php endwhile; ?>

        <?php if(!$found): ?>
            <div class="empty-state" style="grid-column: 1/-1;">
                <h3>No Reviews Yet</h3>
                <p>Be the first to share your thoughts!</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="text-center mt-xl">
        <a href="book_detail.php?book_id=<?php echo $book_id; ?>" class="btn btn-ghost">← Back to Book Details</a>
    </div>
</div>

<?php include 'footer.php'; ?>
