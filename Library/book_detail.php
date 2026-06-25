<?php
session_start();
require 'db.php';

$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;
if ($book_id <= 0) {
    header("Location: catalog.php");
    exit;
}

$sql = "SELECT b.book_id, b.title, b.isbn, b.price, b.stock_quantity, b.available_to_borrow, a.author_name, a.nationality, c.category_name, p.pub_name, p.address AS pub_address
    FROM Books b JOIN Authors a ON b.author_id = a.author_id JOIN Categories c ON b.category_id = c.category_id JOIN Publishers p ON b.publisher_id = p.publisher_id WHERE b.book_id = :book_id";

$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':book_id', $book_id);
oci_execute($stmt);
$book = oci_fetch_assoc($stmt);
if (!$book) { header("Location: catalog.php"); exit; }

// FETCH REVIEWS
$rev_stmt = oci_parse($conn, "SELECT r.rating, r.comments, u.full_name FROM Reviews r JOIN Users u ON r.user_id = u.user_id WHERE r.book_id = :book_id ORDER BY r.review_id DESC");
oci_bind_by_name($rev_stmt, ':book_id', $book_id);
oci_execute($rev_stmt);
$reviews = [];
while ($row = oci_fetch_assoc($rev_stmt)) { $reviews[] = $row; }

// AVG RATING
$avg_stmt = oci_parse($conn, "SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS total_reviews FROM Reviews WHERE book_id = :book_id");
oci_bind_by_name($avg_stmt, ':book_id', $book_id);
oci_execute($avg_stmt);
$avg_row = oci_fetch_assoc($avg_stmt);
$avg_rating = $avg_row['AVG_RATING'] ?? 0;
$total_reviews = $avg_row['TOTAL_REVIEWS'] ?? 0;

function renderStars($rating) {
    $rating = round($rating);
    $out = '';
    for ($i = 1; $i <= 5; $i++) { $out .= $i <= $rating ? '★' : '☆'; }
    return $out;
}

$pageTitle = htmlspecialchars($book['TITLE']) . " — KBÜ BookHub";
include 'header.php'; ?>
<div class="container mt-md">
    <div class="breadcrumb" style="margin-bottom: 4rem; padding: 2rem 0; border-bottom: 1px solid var(--accent);">
        <a href="catalog.php" class="text-muted" style="font-size: 1.1rem;">← Back to Catalog</a>
        <span class="text-muted" style="margin: 0 20px; opacity: 0.5;">/</span>
        <span class="font-head" style="font-weight: 600; font-size: 1.1rem;"><?= htmlspecialchars($book['TITLE']) ?></span>
    </div>

    <div class="main-wrap" style="grid-template-columns: 380px 1fr; gap: 6rem; padding-top: 0;">
        
        <!-- LEFT: Visual Representation -->
        <div class="card" style="padding: 0; overflow: hidden; position: sticky; top: 120px; height: fit-content; background: #fff;">
            <div style="background: linear-gradient(135deg, #f5f7fa 0%, var(--accent) 100%); display: flex; align-items: center; justify-content: center; text-align: center; width: 100%;">
                <?php 
                $safeTitle = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $book['TITLE']));
                $imagePath = "images/" . $safeTitle . ".jpg";
                
                // Specific check for the third book's filename typo if still present
                if ($safeTitle === 'introductiontoalgorithms') {
                    if (!file_exists($imagePath)) {
                        $imagePath = "images/introduciontoalgorithms.jpg";
                    }
                }
                
                if (file_exists($imagePath)): 
                ?>
                    <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($book['TITLE']) ?>" style="width: 100%; height: auto; display: block;">
                <?php else: ?>
                    <div style="height: 450px; display: flex; align-items: center; justify-content: center; padding: 3rem;">
                        <h2 class="font-head" style="font-size: 2.2rem; color: var(--primary-dark);"><?= htmlspecialchars($book['TITLE']) ?></h2>
                    </div>
                <?php endif; ?>
            </div>
            <div style="padding: 2rem; border-top: 1px solid var(--accent);">
                <div class="book-price" style="margin: 0; font-size: 2rem; text-align: center;">$<?= number_format($book['PRICE'], 2) ?></div>
                <div class="text-muted" style="font-size: 0.85rem; margin-top: 0.75rem; letter-spacing: 1px; text-align: center;">ISBN: <?= htmlspecialchars($book['ISBN'] ?? 'N/A') ?></div>
            </div>
        </div>

        <!-- RIGHT: Comprehensive Information -->
        <div class="book-info">
            <div style="text-align: center; margin-bottom: 2rem;">
                <span class="badge badge-success mb-xs"><?= htmlspecialchars($book['CATEGORY_NAME']) ?></span>
                <h1 class="font-head" style="font-size: 2.5rem; margin-bottom: 0.25rem; color: var(--text);"><?= htmlspecialchars($book['TITLE']) ?></h1>
                <p class="font-head" style="font-size: 1.2rem; color: var(--text-muted); font-style: italic;">
                    by <span style="font-weight: 600; color: var(--primary);"><?= htmlspecialchars($book['AUTHOR_NAME']) ?></span>
                </p>
            </div>

            <div style="display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--accent);">
                <span style="color: #f1c40f; font-size: 1.2rem;"><?= renderStars($avg_rating) ?></span>
                <span class="text-muted" style="font-weight: 600; font-size: 0.9rem;"><?= $avg_rating ?> / 5 <span style="font-weight: 400; opacity: 0.7;">(<?= $total_reviews ?> student reviews)</span></span>
            </div>

            <div class="book-stats" style="margin-bottom: 3rem; justify-content: center;">
                <div class="stat-box" style="padding: 1rem; flex: 0 1 180px;">
                    <span class="stat-label" style="font-size: 0.6rem;">Available for Borrow</span>
                    <span class="stat-val" style="font-size: 1.3rem;"><?= $book['AVAILABLE_TO_BORROW'] ?> <span style="font-size: 0.8rem; font-weight: 400; opacity: 0.7;">copies</span></span>
                </div>
                <div class="stat-box" style="padding: 1rem; flex: 0 1 180px;">
                    <span class="stat-label" style="font-size: 0.6rem;">In Stock for Purchase</span>
                    <span class="stat-val accent" style="font-size: 1.3rem;"><?= $book['STOCK_QUANTITY'] ?> <span style="font-size: 0.8rem; font-weight: 400; opacity: 0.7;">copies</span></span>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1rem; max-width: 480px; margin: 0 auto;">
                <div style="display: flex; gap: 0.75rem;">
                    <a href="borrow.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary" style="flex: 1; padding: 1rem; font-size: 1rem;">📖 Borrow</a>
                    <a href="process.php?action=add_to_cart&book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-primary" style="flex: 1; padding: 1rem; font-size: 1rem;">🛒 Add to Cart</a>
                </div>
                
                <div style="display: flex; gap: 0.75rem;">
                    <a href="process.php?action=add_to_wishlist&book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary" style="flex: 1; font-size: 0.9rem; padding: 0.75rem;">♡ Wishlist</a>
                    <a href="reviews.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary" style="flex: 1; font-size: 0.9rem; padding: 0.75rem;">⭐ Reviews</a>
                </div>
            </div>

            <div style="margin-top: 5rem; padding-top: 4rem; border-top: 1px solid var(--accent);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3rem;">
                    <h2 class="font-head" style="font-size: 2.2rem;">Student Reviews</h2>
                    <a href="reviews.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary">Write a Review</a>
                </div>

                <?php if(empty($reviews)): ?>
                    <div class="empty-state" style="padding: 3rem; background: #fff; border-radius: var(--radius); border: 1px dashed var(--accent-dark);">
                        <p class="text-muted">No reviews yet. Be the first student to share your thoughts!</p>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                        <?php foreach(array_slice($reviews, 0, 4) as $rev): ?>
                            <div class="card" style="padding: 2rem; background: #fff;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                    <h4 class="font-head" style="font-size: 1.1rem;"><?= htmlspecialchars($rev['FULL_NAME']) ?></h4>
                                    <span style="color: #f1c40f;"><?= renderStars($rev['RATING']) ?></span>
                                </div>
                                <p class="text-muted" style="font-size: 0.95rem; line-height: 1.8;">
                                    "<?php echo is_object($rev['COMMENTS']) ? htmlspecialchars($rev['COMMENTS']->load()) : htmlspecialchars($rev['COMMENTS']); ?>"
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if(count($reviews) > 4): ?>
                        <div class="text-center mt-lg">
                            <a href="reviews.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary">View All <?= $total_reviews ?> Reviews</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
'footer.php'; ?>
