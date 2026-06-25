<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'add_to_cart':
        $book_id = intval($_GET['book_id']);
        
        // Check if cart exists
        $sql = "SELECT cart_id FROM Cart WHERE user_id = :p_user";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":p_user", $user_id);
        oci_execute($s);
        $cart = oci_fetch_assoc($s);

        if (!$cart) {
            $sql = "INSERT INTO Cart(user_id) VALUES(:p_user2)";
            $i = oci_parse($conn, $sql);
            oci_bind_by_name($i, ":p_user2", $user_id);
            oci_execute($i);
            
            $sql = "SELECT cart_id FROM Cart WHERE user_id = :p_user3";
            $s = oci_parse($conn, $sql);
            oci_bind_by_name($s, ":p_user3", $user_id);
            oci_execute($s);
            $cart = oci_fetch_assoc($s);
        }
        $cart_id = $cart['CART_ID'];

        // Check if item already in cart
        $sql = "SELECT cart_item_id FROM Cart_Items WHERE cart_id = :p_cart AND book_id = :p_book";
        $q = oci_parse($conn, $sql);
        oci_bind_by_name($q, ":p_cart", $cart_id);
        oci_bind_by_name($q, ":p_book", $book_id);
        oci_execute($q);
        $item = oci_fetch_assoc($q);

        if ($item) {
            $sql = "UPDATE Cart_Items SET quantity = quantity + 1 WHERE cart_item_id = :p_item";
            $u = oci_parse($conn, $sql);
            oci_bind_by_name($u, ":p_item", $item['CART_ITEM_ID']);
            oci_execute($u);
        } else {
            $sql = "INSERT INTO Cart_Items(cart_id, book_id, quantity) VALUES(:p_cart2, :p_book2, 1)";
            $ins = oci_parse($conn, $sql);
            oci_bind_by_name($ins, ":p_cart2", $cart_id);
            oci_bind_by_name($ins, ":p_book2", $book_id);
            oci_execute($ins);
        }

        // Update Stock
        $sql = "UPDATE Books SET stock_quantity = stock_quantity - 1 WHERE book_id = :p_book3 AND stock_quantity > 0";
        $stock = oci_parse($conn, $sql);
        oci_bind_by_name($stock, ":p_book3", $book_id);
        oci_execute($stock);
        
        oci_commit($conn);
        header("Location: cart.php");
        break;

    case 'remove_cart_item':
        $cart_item_id = intval($_GET['id']);
        
        $sql = "SELECT book_id, quantity FROM Cart_Items WHERE cart_item_id = :ciid";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":ciid", $cart_item_id);
        oci_execute($s);
        $item = oci_fetch_assoc($s);

        if ($item) {
            $book_id = $item['BOOK_ID'];
            $quantity = $item['QUANTITY'];

            $sql_stock = "UPDATE Books SET stock_quantity = stock_quantity + :qty WHERE book_id = :bid";
            $s_stock = oci_parse($conn, $sql_stock);
            oci_bind_by_name($s_stock, ":qty", $quantity);
            oci_bind_by_name($s_stock, ":bid", $book_id);
            oci_execute($s_stock, OCI_NO_AUTO_COMMIT);

            $sql_del = "DELETE FROM Cart_Items WHERE cart_item_id = :ciid2";
            $s_del = oci_parse($conn, $sql_del);
            oci_bind_by_name($s_del, ":ciid2", $cart_item_id);
            oci_execute($s_del, OCI_NO_AUTO_COMMIT);

            oci_commit($conn);
        }
        header("Location: cart.php");
        break;

case 'borrow_book':

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $book_id = intval($_POST['book_id']);
        $due_date = $_POST['due_date'];
        $loan_date = date('Y-m-d');

        // Check available copies first
        $check_sql = "SELECT available_to_borrow 
                      FROM Books 
                      WHERE book_id = :book_id";

        $check_stmt = oci_parse($conn, $check_sql);
        oci_bind_by_name($check_stmt, ":book_id", $book_id);
        oci_execute($check_stmt);

        $book = oci_fetch_assoc($check_stmt);

        if (!$book || $book['AVAILABLE_TO_BORROW'] <= 0) {
            $pageTitle = "Book Unavailable";
            include 'header.php';
            echo "
            <main class='container'>
                <div class='empty-state'>
                    <span class='empty-icon'>📚</span>
                    <h3>Book Unavailable</h3>
                    <p>We're sorry, but all copies of this book are currently borrowed. Please check back later or add it to your wishlist.</p>
                    <a href='catalog.php' class='btn btn-primary'>Back to Catalog</a>
                </div>
            </main>";
            include 'footer.php';
            exit();
        }

        // Insert Loan
       $insert = "INSERT INTO Loans
          (user_id, book_id, loan_date, due_date, status)
          VALUES
          (:user_id,
           :book_id,
           TO_DATE(:loan_date,'YYYY-MM-DD'),
           TO_DATE(:due_date,'YYYY-MM-DD'),
           'BORROWED')";

        $s = oci_parse($conn, $insert);

        oci_bind_by_name($s, ":user_id", $user_id);
        oci_bind_by_name($s, ":book_id", $book_id);
        oci_bind_by_name($s, ":loan_date", $loan_date);
        oci_bind_by_name($s, ":due_date", $due_date);

        $result = oci_execute($s, OCI_NO_AUTO_COMMIT);

        if (!$result) {
            $e = oci_error($s);
            die("Insert Error: " . $e['message']);
        }

        // Decrease available copies
        $update = "UPDATE Books
                   SET available_to_borrow = available_to_borrow - 1
                   WHERE book_id = :book_id";

        $u = oci_parse($conn, $update);

        oci_bind_by_name($u, ":book_id", $book_id);

        $update_result = oci_execute($u, OCI_NO_AUTO_COMMIT);

        if (!$update_result) {
            $e = oci_error($u);
            die("Update Error: " . $e['message']);
        }

        oci_commit($conn);

        header("Location: loans.php");
        exit();
    }

    break;

    case 'return_book':
        $loan_id = isset($_GET['loan_id']) ? $_GET['loan_id'] : '';
        $book_id = isset($_GET['book_id']) ? $_GET['book_id'] : '';

        $sql = "UPDATE Loans SET status = 'Returned', return_date = SYSDATE WHERE loan_id = :p_loan_id AND user_id = :p_user_id";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":p_loan_id", $loan_id);
        oci_bind_by_name($s, ":p_user_id", $user_id);
        if (!oci_execute($s)) {
            $e = oci_error($s);
            die("Return error: " . $e['message']);
        }

        $sql = "UPDATE Books SET available_to_borrow = available_to_borrow + 1 WHERE book_id = :p_book_id";
        $b = oci_parse($conn, $sql);
        oci_bind_by_name($b, ":p_book_id", $book_id);
        oci_execute($b);

        header("Location: loans.php");
        break;

    case 'renew_book':
        $loan_id = isset($_GET['loan_id']) ? $_GET['loan_id'] : '';
        // Extend due date by 7 days
        $sql = "UPDATE Loans SET due_date = due_date + 7 WHERE loan_id = :p_loan_id AND user_id = :p_user_id AND (status = 'BORROWED' OR status = 'Active')";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":p_loan_id", $loan_id);
        oci_bind_by_name($s, ":p_user_id", $user_id);
        if (!oci_execute($s)) {
            $e = oci_error($s);
            die("Renew error: " . $e['message']);
        }
        header("Location: loans.php");
        break;

    case 'add_to_wishlist':
        $book_id = $_GET['book_id'];
        
        $sql = "SELECT wishlist_id FROM Wishlist WHERE user_id = :u AND book_id = :b";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":u", $user_id);
        oci_bind_by_name($s, ":b", $book_id);
        oci_execute($s);
        if (!oci_fetch_assoc($s)) {
            $sql = "INSERT INTO Wishlist(user_id, book_id, date_added) VALUES(:u2, :b2, SYSDATE)";
            $i = oci_parse($conn, $sql);
            oci_bind_by_name($i, ":u2", $user_id);
            oci_bind_by_name($i, ":b2", $book_id);
            oci_execute($i);
        }
        header("Location: wishlist.php");
        break;

    case 'remove_wishlist':
        $wishlist_id = $_GET['id'];
        $sql = "DELETE FROM Wishlist WHERE wishlist_id = :wid";
        $s = oci_parse($conn, $sql);
        oci_bind_by_name($s, ":wid", $wishlist_id);
        oci_execute($s);
        header("Location: wishlist.php");
        break;

    case 'submit_review':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $book_id = $_POST['book_id'];
            $rating = $_POST['rating'];
            $comments = $_POST['comments'];

            $sql = "INSERT INTO Reviews(book_id, user_id, rating, comments) 
                    VALUES(:bid, :uid, :rat, :com)";
            $s = oci_parse($conn, $sql);
            oci_bind_by_name($s, ":bid", $book_id);
            oci_bind_by_name($s, ":uid", $user_id);
            oci_bind_by_name($s, ":rat", $rating);
            oci_bind_by_name($s, ":com", $comments);
            oci_execute($s);
            header("Location: reviews.php?book_id=" . $book_id);
        }
        break;

    default:
        header("Location: index.php");
        break;
}

exit();
?>
