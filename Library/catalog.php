<?php
require 'db.php';

$category_filter = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$author_filter   = isset($_GET['author_id'])   ? (int)$_GET['author_id']   : 0;

$sql = "
    SELECT
        b.book_id,
        b.title,
        b.isbn,
        b.price,
        b.stock_quantity,
        b.available_to_borrow,
        a.author_name,
        c.category_name,
        p.pub_name
    FROM Books b
    JOIN Authors    a ON b.author_id    = a.author_id
    JOIN Categories c ON b.category_id  = c.category_id
    JOIN Publishers p ON b.publisher_id = p.publisher_id
    WHERE 1=1
";

if ($category_filter > 0) {
    $sql .= " AND b.category_id = :cat_id";
}
if ($author_filter > 0) {
    $sql .= " AND b.author_id = :auth_id";
}
$sql .= " ORDER BY b.title ASC";

$stmt = oci_parse($conn, $sql);
if ($category_filter > 0) oci_bind_by_name($stmt, ':cat_id',  $category_filter);
if ($author_filter   > 0) oci_bind_by_name($stmt, ':auth_id', $author_filter);
oci_execute($stmt);

$books = [];
while ($row = oci_fetch_assoc($stmt)) {
    $books[] = $row;
}
oci_free_statement($stmt);

$cat_sql  = oci_parse($conn, "SELECT category_id, category_name FROM Categories ORDER BY category_name");
oci_execute($cat_sql);
$categories = [];
while ($row = oci_fetch_assoc($cat_sql)) {
    $categories[] = $row;
}
oci_free_statement($cat_sql);

$auth_sql = oci_parse($conn, "SELECT author_id, author_name FROM Authors ORDER BY author_name");
oci_execute($auth_sql);
$authors = [];
while ($row = oci_fetch_assoc($auth_sql)) {
    $authors[] = $row;
}
oci_free_statement($auth_sql);

$pageTitle = "Library Catalog — KBÜ BookHub";
include 'header.php';
?>

<section class="page-hero hero-main fade-in">
    <h1 class="font-head">Library <span style="font-style: italic;">Catalog</span></h1>
    <p>Browse, borrow, or buy books from our collection.</p>

    <div class="search-wrap slide-up">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="live-search"
               placeholder="Search by title, author, or category…"
               autocomplete="off" />
        <div id="search-spinner"></div>
        <div id="ajax-results"></div>
    </div>
</section>

<div class="main-wrap">

    <aside class="sidebar">
        <h3 style="display: flex; align-items: center; gap: 10px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
            Filter Books
        </h3>
        <form method="GET" action="catalog.php">
            <div class="filter-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['CATEGORY_ID'] ?>"
                            <?= ($category_filter == $cat['CATEGORY_ID']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['CATEGORY_NAME']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Author</label>
                <select name="author_id">
                    <option value="0">All Authors</option>
                    <?php foreach ($authors as $auth): ?>
                        <option value="<?= $auth['AUTHOR_ID'] ?>"
                            <?= ($author_filter == $auth['AUTHOR_ID']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($auth['AUTHOR_NAME']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block mb-sm">Apply Filters</button>
            <a href="catalog.php" class="btn btn-secondary btn-block">Clear Filters</a>
        </form>
    </aside>

    <main>
        <div class="catalog-header">
            <h2>All Books</h2>
            <span class="result-count"><?= count($books) ?> result<?= count($books) != 1 ? 's' : '' ?></span>
        </div>

        <div id="books-grid">
        <?php if (empty($books)): ?>
            <div class="empty-state">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.5">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
                <p>No books found matching your filters.</p>
            </div>
        <?php else: ?>
            <?php foreach ($books as $book): 
                $canBorrow = $book['AVAILABLE_TO_BORROW'] > 0;
                $canBuy    = $book['STOCK_QUANTITY'] > 0;
            ?>
            <div class="book-card">
                <div class="book-cover">
                    <span class="book-cover-title"><?= htmlspecialchars($book['TITLE']) ?></span>
                </div>

                <div class="book-body">
                    <a href="book_detail.php?book_id=<?= $book['BOOK_ID'] ?>" class="book-title-link">
                        <div class="book-title"><?= htmlspecialchars($book['TITLE']) ?></div>
                    </a>
                    <div class="book-author">by <?= htmlspecialchars($book['AUTHOR_NAME']) ?></div>
                    <div class="book-meta">
                        <span><?= htmlspecialchars($book['CATEGORY_NAME']) ?></span>
                        <span><?= htmlspecialchars($book['PUB_NAME']) ?></span>
                    </div>

                    <div class="book-stats">
                        <div class="stat-box">
                            <span class="stat-label">FOR BORROW</span>
                            <span class="stat-val"><?= $book['AVAILABLE_TO_BORROW'] ?></span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">IN STOCK</span>
                            <span class="stat-val accent"><?= $book['STOCK_QUANTITY'] ?></span>
                        </div>
                    </div>

                    <div class="book-price">$<?= number_format($book['PRICE'], 2) ?></div>

                    <a href="borrow.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary btn-block mb-sm <?= !$canBorrow ? 'btn-disabled' : '' ?>">
                        <?= $canBorrow ? '📖 Borrow' : '❌ Unavailable' ?>
                    </a>
                    <a href="process.php?action=add_to_cart&book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-primary btn-block mb-md <?= !$canBuy ? 'btn-disabled' : '' ?>">
                        <?= $canBuy ? '🛒 Add to Cart' : 'Out of Stock' ?>
                    </a>
                    <div class="card-actions" style="display: flex; gap: 0.5rem; background: transparent; padding: 0;">
                        <a href="process.php?action=add_to_wishlist&book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary" style="flex: 1; padding: 0.5rem; font-size: 0.8rem;">♡ Wishlist</a>
                        <a href="reviews.php?book_id=<?= $book['BOOK_ID'] ?>" class="btn btn-secondary" style="flex: 1; padding: 0.5rem; font-size: 0.8rem;">⭐ Reviews</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </main>
</div>

<script>
    // Live Search Script (kept original)
    const searchInput  = document.getElementById('live-search');
    const resultsBox   = document.getElementById('ajax-results');
    const spinner      = document.getElementById('search-spinner');
    let debounceTimer;

    searchInput.addEventListener('input', function () {
        const query = this.value.trim();
        clearTimeout(debounceTimer);
        if (query.length < 2) { resultsBox.style.display = 'none'; spinner.style.display = 'none'; return; }
        spinner.style.display = 'block';
        debounceTimer = setTimeout(() => {
            fetch('search_ajax.php?q=' + encodeURIComponent(query))
                .then(res => res.json())
                .then(data => { spinner.style.display = 'none'; renderResults(data); })
                .catch(() => { spinner.style.display = 'none'; resultsBox.style.display = 'none'; });
        }, 350);
    });

    function renderResults(books) {
        resultsBox.innerHTML = '';
        if (books.length === 0) {
            resultsBox.innerHTML = '<div class="ajax-no-results">No books found.</div>';
        } else {
            books.forEach(book => {
                const item = document.createElement('div');
                item.className = 'ajax-item';
                item.innerHTML = `<div><div class="ajax-title">${escapeHtml(book.title)}</div><div class="ajax-meta">${escapeHtml(book.author_name)}</div></div>`;
                item.addEventListener('click', () => { window.location.href = 'book_detail.php?book_id=' + book.book_id; });
                resultsBox.appendChild(item);
            });
        }
        resultsBox.style.display = 'block';
    }
    function escapeHtml(str) { const div = document.createElement('div'); div.appendChild(document.createTextNode(str || '')); return div.innerHTML; }
    document.addEventListener('click', e => { if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) resultsBox.style.display = 'none'; });
</script>

<?php include 'footer.php'; ?>
