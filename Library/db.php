<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$username = "LIB_ADMIN";
$password = "Karabuk2026";
$connection_string = "localhost:1521/XEPDB1";

$conn = oci_connect($username, $password, $connection_string);

if (!$conn) {
    $e = oci_error();
    die("Database connection failed: " . $e['message']);
}
?>
