<?php
require_once 'db.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {

    $user_id = $_SESSION['user_id'];
    $post_id = $_POST['post_id'];

    // CHECK IF ALREADY LIKED
    $check = $conn->prepare("SELECT reaction_id FROM reactions WHERE post_id = ? AND user_id = ?");
    $check->bind_param("ii", $post_id, $user_id);
    $check->execute();
    $res = $check->get_result();

    if($res->num_rows > 0) {

        // UNLIKE (DELETE)
        $del = $conn->prepare("DELETE FROM reactions WHERE post_id = ? AND user_id = ?");
        $del->bind_param("ii", $post_id, $user_id);
        $del->execute();

    } else {

        // LIKE (INSERT)
        $ins = $conn->prepare("INSERT INTO reactions (post_id, user_id) VALUES (?, ?)");
        $ins->bind_param("ii", $post_id, $user_id);
        $ins->execute();

        // GET POST OWNER
        $getOwner = $conn->prepare("SELECT user_id FROM posts WHERE post_id = ?");
        $getOwner->bind_param("i", $post_id);
        $getOwner->execute();
        $res = $getOwner->get_result();
        $post = $res->fetch_assoc();

        $receiver_id = $post['user_id'];

        // DON'T notify yourself
        if($receiver_id != $user_id){

            $type = 'react';

            $stmt = $conn->prepare("
                INSERT INTO notifications (receiver_id, sender_id, post_id, notif_type) 
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param("iiis", $receiver_id, $user_id, $post_id, $type);
            $stmt->execute();
        }

    }

    $redirect = isset($_SERVER['HTTP_REFERER']) 
    ? $_SERVER['HTTP_REFERER'] 
    : 'index.php';

    header("Location: " . $redirect);
    exit();
}
?>
