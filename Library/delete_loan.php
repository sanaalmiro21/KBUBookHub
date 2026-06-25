<?php
session_start();
require 'db.php';

$loan_id=$_POST['loan_id'];
$book_id=$_POST['book_id'];

$sql="UPDATE Loans
SET status='Cancelled'
WHERE loan_id=:lid";

$s=oci_parse($conn,$sql);
oci_bind_by_name($s,":lid",$loan_id);
oci_execute($s,OCI_NO_AUTO_COMMIT);

$sql="UPDATE Books
SET available_to_borrow=available_to_borrow+1
WHERE book_id=:bid";

$b=oci_parse($conn,$sql);
oci_bind_by_name($b,":bid",$book_id);
oci_execute($b,OCI_NO_AUTO_COMMIT);

oci_commit($conn);

header("Location: loans.php?msg=cancelled");
exit();
?>