<?php
require_once 'db.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(isset($_POST['submit_post'])) {

    $user_id = $_SESSION['user_id'];
    $content = $conn->real_escape_string($_POST['content']);

    $image = "";

    if(isset($_FILES['image']) && $_FILES['image']['error'] === 0){

        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if(in_array($ext, $allowed_types)){

            $filename = "post_" . time() . "_" . uniqid() . "." . $ext;
            $target = "uploads/" . $filename;

            if(move_uploaded_file($_FILES['image']['tmp_name'], $target)){
                $image = $filename; // store filename in DB
                $_SESSION['last_uploaded'] = $filename; // optional
            }
        }
    }


    // PREVENT EMPTY POST
    if(empty($content) && empty($image)){
        die("Post cannot be empty.");
    }

    // INSERT POST
    $conn->query("
        INSERT INTO posts (user_id, content, post_image, created_at)
        VALUES ($user_id, '$content', '$image', NOW())
    ");

    $post_id = $conn->insert_id;

    // NOTIFY FRIENDS
    $friends = $conn->query("
        SELECT 
            CASE 
                WHEN user_one = $user_id THEN user_two 
                ELSE user_one 
            END as friend_id
        FROM friends
        WHERE (user_one = $user_id OR user_two = $user_id)
        AND status = 'accepted'
    ");

    while($f = $friends->fetch_assoc()){
        $friend_id = $f['friend_id'];

        $conn->query("
            INSERT INTO notifications (receiver_id, sender_id, post_id, notif_type)
            VALUES ($friend_id, $user_id, $post_id, 'new_post')
        ");
    }

    header("Location: index.php");
    exit();
}
?>
