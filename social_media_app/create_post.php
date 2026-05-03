<?php
// Get logged-in user
$sender_id = $_SESSION['user_id'];
$type = 'new_post';

// Get all friends of the user
$friends = $conn->prepare("SELECT friend_id FROM friends WHERE user_id = ?");
$friends->bind_param("i", $sender_id);
$friends->execute();
$result = $friends->get_result();

// Prepare notification insert
$stmt = $conn->prepare("
    INSERT INTO notifications (sender_id, receiver_id, notif_type, created_at)
    VALUES (?, ?, ?, NOW())
");

while ($row = $result->fetch_assoc()) {
    $receiver_id = $row['friend_id'];

    $stmt->bind_param("iis", $sender_id, $receiver_id, $type);
    $stmt->execute();
}
?>