<?php
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$my_id = $_SESSION['user_id'];

// get profile ID from URL
if(!isset($_GET['id'])){
    die("No user selected.");
}

$profile_id = (int) $_GET['id'];

// fetch user
$user = $conn->query("SELECT * FROM users WHERE user_id=$profile_id")->fetch_assoc();

if(!$user){
    die("User not found.");
}

// check friendship status
$check = $conn->query("
    SELECT * FROM friends 
    WHERE (user_one=$my_id AND user_two=$profile_id)
       OR (user_one=$profile_id AND user_two=$my_id)
");

$friend_status = "none";

if($check->num_rows > 0){
    $row = $check->fetch_assoc();
    $friend_status = $row['status']; // pending / accepted
}

// get posts
$posts = $conn->query("
    SELECT p.*, u.fullname,
        (SELECT COUNT(*) FROM reactions WHERE post_id=p.post_id) as react_count,
        (SELECT COUNT(*) FROM comments WHERE post_id=p.post_id) as comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.user_id
    WHERE p.user_id = $profile_id
    ORDER BY p.created_at DESC
");
?>

