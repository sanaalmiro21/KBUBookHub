<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
header("Location: login.php");
exit();
}

$user_id = $_SESSION['user_id'];

header("Location: place_order.php");
exit();
?>