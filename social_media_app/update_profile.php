<?php
require_once "db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Sanitize inputs
$fullname = $conn->real_escape_string($_POST['fullname']);
$email    = $conn->real_escape_string($_POST['email']);
$bio      = $conn->real_escape_string($_POST['bio']);

// Handle profile picture upload
if (!empty($_FILES['profile_pic']['name'])) {
    $target = "uploads/" . basename($_FILES['profile_pic']['name']);
    move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target);
    $profile_pic = $conn->real_escape_string($_FILES['profile_pic']['name']);

    $conn->query("UPDATE users 
                  SET fullname='$fullname', email='$email', bio='$bio', profile_pic='$profile_pic' 
                  WHERE user_id=$user_id");
} else {
    $conn->query("UPDATE users 
                  SET fullname='$fullname', email='$email', bio='$bio' 
                  WHERE user_id=$user_id");
}

// Redirect back to profile
header("Location: profile.php");
exit();
?>
