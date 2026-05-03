<?php
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$my_id = $_SESSION['user_id'];

// VALIDATE INPUT
if(!isset($_POST['user_id']) || empty($_POST['user_id'])){
    die("No user selected.");
}

$user_id = intval($_POST['user_id']);

// PREVENT DUPLICATE
$check = $conn->query("
    SELECT * FROM friends 
    WHERE (user_one=$my_id AND user_two=$user_id)
    OR (user_one=$user_id AND user_two=$my_id)
");

if($check->num_rows == 0) {

    // INSERT FRIEND REQUEST
    $conn->query("
        INSERT INTO friends (user_one, user_two, status)
        VALUES ($my_id, $user_id, 'pending')
    ");

    // INSERT NOTIFICATION (CRITICAL LINE)
    $conn->query("
        INSERT INTO notifications (receiver_id, sender_id, notif_type)
        VALUES ($user_id, $my_id, 'friend_request')
    ");
}

header("Location: profile.php?id=".$user_id);
exit();
