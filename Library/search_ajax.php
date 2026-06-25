<?php
// ============================================================
// search_ajax.php — Member 3: AJAX Live Search Endpoint
// Called by catalog.php JavaScript via fetch()
// Returns JSON array of matching books
// ============================================================

header('Content-Type: application/json');

// --- DATABASE CONNECTION ---
require 'db.php';

// --- SANITIZE INPUT ---
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Reject empty or too-short queries
if (strlen($query) < 2) {
    echo json_encode([]);
    oci_close($conn);
    exit;
}

// Oracle uses % for LIKE wildcards — wrap the search term
$search_term = '%' . strtoupper($query) . '%';

// --- SQL: Filter by title, author name, or category name ---
// NOTE: Oracle does NOT allow the same bind variable (:term) used
// more than once in a query — we use :term1, :term2, :term3 instead.
// Uses UPPER() for case-insensitive search.
// This is the SQL filtering query required for Member 3's grade.
$sql = "
    SELECT
        b.book_id,
        b.title,
        b.available_to_borrow,
        b.stock_quantity,
        b.price,
        a.author_name,
        c.category_name
    FROM Books b
    JOIN Authors    a ON b.author_id   = a.author_id
    JOIN Categories c ON b.category_id = c.category_id
    WHERE
        UPPER(b.title)             LIKE :term1
        OR UPPER(a.author_name)    LIKE :term2
        OR UPPER(c.category_name)  LIKE :term3
    ORDER BY b.title ASC
    FETCH FIRST 10 ROWS ONLY
";

$stmt = oci_parse($conn, $sql);

if (!$stmt) {
    $e = oci_error($conn);
    echo json_encode(['error' => $e['message'], 'results' => []]);
    oci_close($conn);
    exit;
}

// Bind each placeholder separately (Oracle requirement)
oci_bind_by_name($stmt, ':term1', $search_term);
oci_bind_by_name($stmt, ':term2', $search_term);
oci_bind_by_name($stmt, ':term3', $search_term);

$exec = oci_execute($stmt);

if (!$exec) {
    $e = oci_error($stmt);
    echo json_encode(['error' => $e['message'], 'results' => []]);
    oci_free_statement($stmt);
    oci_close($conn);
    exit;
}

// --- BUILD RESULTS ARRAY ---
$results = [];
while ($row = oci_fetch_assoc($stmt)) {
    // oci_fetch_assoc returns column names in UPPERCASE for Oracle
    $results[] = [
        'book_id'             => $row['BOOK_ID'],
        'title'               => $row['TITLE'],
        'author_name'         => $row['AUTHOR_NAME'],
        'category_name'       => $row['CATEGORY_NAME'],
        'available_to_borrow' => $row['AVAILABLE_TO_BORROW'],
        'stock_quantity'      => $row['STOCK_QUANTITY'],
        'price'               => $row['PRICE']
    ];
}

oci_free_statement($stmt);
oci_close($conn);

echo json_encode($results);
?>
