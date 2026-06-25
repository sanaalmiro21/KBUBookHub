<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$loan_id = $_POST['loan_id'];
$due = $_POST['due_date'];

$today = date('Y-m-d');

if(strtotime($due) < strtotime($today)){
    header("Location: loans.php?msg=invaliddate");
    exit();
}

$sql = "UPDATE Loans
        SET due_date = TO_DATE(:dd,'YYYY-MM-DD')
        WHERE loan_id = :lid";

$s = oci_parse($conn,$sql);

oci_bind_by_name($s,":dd",$due);
oci_bind_by_name($s,":lid",$loan_id);

oci_execute($s);

header("Location: loans.php?msg=renewed");
exit();
?>

