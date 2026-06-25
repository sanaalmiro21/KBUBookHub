<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

/* GET CART */
$sql = "SELECT cart_id FROM Cart WHERE user_id = :u";
$s = oci_parse($conn, $sql);
oci_bind_by_name($s, ":u", $user_id);
oci_execute($s);

$cart = oci_fetch_assoc($s);

if(!$cart){
    header("Location: cart.php");
    exit();
}

$cart_id = $cart['CART_ID'];

/* GET ITEMS */
$sql = "SELECT ci.book_id, ci.quantity, b.price
        FROM Cart_Items ci
        JOIN Books b ON ci.book_id = b.book_id
        WHERE ci.cart_id = :cid";

$q = oci_parse($conn, $sql);
oci_bind_by_name($q, ":cid", $cart_id);
oci_execute($q);

$items = [];
$total = 0;

while($row = oci_fetch_assoc($q)){
    $items[] = $row;
    $total += $row['PRICE'] * $row['QUANTITY'];
}

if(empty($items)){
    header("Location: cart.php");
    exit();
}

/* START TRANSACTION */

/* INSERT ORDER */
$sql = "INSERT INTO Orders(user_id, order_date, total_amount)
        VALUES(:u2, SYSDATE, :tot)";

$i = oci_parse($conn, $sql);
oci_bind_by_name($i, ":u2", $user_id);
oci_bind_by_name($i, ":tot", $total);
oci_execute($i, OCI_NO_AUTO_COMMIT);

if(!$i){
    die("Insert statement failed");
}

$e = oci_error($i);
if($e){
    die("Order insert error: " . $e['message']);
}

/* GET LAST ORDER ID (SAFE VERSION) */
$sql = "SELECT order_id
        FROM Orders
        WHERE user_id = :u3
        ORDER BY order_id DESC
        FETCH FIRST 1 ROWS ONLY";

$m = oci_parse($conn, $sql);
oci_bind_by_name($m, ":u3", $user_id);
oci_execute($m, OCI_NO_AUTO_COMMIT);

$new = oci_fetch_assoc($m);

$order_id = (int)$new['ORDER_ID'];

/* INSERT ITEMS */
foreach($items as $it){

    $sql = "INSERT INTO Order_Items(
                order_id,
                book_id,
                quantity,
                unit_price
            )
            VALUES(
                :oid,
                :bid,
                :qty,
                :pr
            )";

    $x = oci_parse($conn, $sql);

    oci_bind_by_name($x, ":oid", $order_id);
    oci_bind_by_name($x, ":bid", $it['BOOK_ID']);
    oci_bind_by_name($x, ":qty", $it['QUANTITY']);
    oci_bind_by_name($x, ":pr", $it['PRICE']);

    oci_execute($x, OCI_NO_AUTO_COMMIT);

    /* STOCK ALREADY REDUCED AT ADD_TO_CART */
}

/* CLEAR CART */
$sql = "DELETE FROM Cart_Items WHERE cart_id = :cc";
$d = oci_parse($conn, $sql);
oci_bind_by_name($d, ":cc", $cart_id);
oci_execute($d, OCI_NO_AUTO_COMMIT);

/* FINAL COMMIT */
oci_commit($conn);

header("Location: orders.php");
exit();
?>