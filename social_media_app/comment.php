<?php
require_once 'db.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {

    $user_id = $_SESSION['user_id'];
    $post_id = $_POST['post_id'];
    $text = mysqli_real_escape_string($conn, $_POST['comment_text']);

    // INSERT COMMENT
    $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment_text) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $post_id, $user_id, $text);
    $stmt->execute();

    // ================= ADD NOTIFICATION =================

    // GET POST OWNER
    $getPost = $conn->prepare("SELECT user_id FROM posts WHERE post_id = ?");
    $getPost->bind_param("i", $post_id);
    $getPost->execute();
    $res = $getPost->get_result();
    $post = $res->fetch_assoc();

    $owner_id = $post['user_id'];

    // DO NOT NOTIFY YOURSELF
    if($owner_id != $user_id){

        $notif = $conn->prepare("
            INSERT INTO notifications (receiver_id, sender_id, post_id, notif_type)
            VALUES (?, ?, ?, 'comment')
        ");
        $notif->bind_param("iii", $owner_id, $user_id, $post_id);
        $notif->execute();
    }

    // ======================================================

    $redirect = isset($_SERVER['HTTP_REFERER']) 
    ? $_SERVER['HTTP_REFERER'] 
    : 'index.php';

    header("Location: " . $redirect);
    exit();
}
?>
