<?php
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$my_id = $_SESSION['user_id'];

// GET user_id from POST
if(isset($_POST['user_id'])){
    $user_id = intval($_POST['user_id']); // sender of request
} else {
    die("Invalid request.");
}

// ACCEPT FRIEND
$conn->query("
    UPDATE friends 
    SET status='accepted' 
    WHERE user_one=$user_id AND user_two=$my_id
");

// SEND NOTIFICATION
$conn->query("
    INSERT INTO notifications (receiver_id, sender_id, notif_type)
    VALUES ($user_id, $my_id, 'friend_accept')
");

header("Location: profile.php?id=".$user_id);
exit();
