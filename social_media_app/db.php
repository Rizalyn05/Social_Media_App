<?php
// So the app remembers who is logged in
session_start();

$server_name = "localhost";
$username = "root";
$password = "";
$db_name = "aura_dbase";

$conn = new mysqli(
    $server_name, 
    $username, 
    $password, 
    $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>