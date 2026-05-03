<?php 
require_once "db.php";

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$my_id = $_SESSION['user_id'];
?>

<?php include 'navbar.php'; ?>

<link rel="stylesheet" href="assets/style.css">

<div class="main-container">
    <div class="notif-card">
        <h2 class="notif-title">Notifications</h2>

        <?php
        // JOIN users to get sender name + profile pic
        $n = $conn->query("
            SELECT n.*, u.fullname, u.profile_pic 
            FROM notifications n
            JOIN users u ON n.sender_id = u.user_id
            WHERE n.receiver_id = $my_id
            ORDER BY n.created_at DESC
        ");

        while($row = $n->fetch_assoc()):

            // BUILD MESSAGE BASED ON TYPE
            $type = trim(strtolower($row['notif_type']));

            if ($type == 'friend_request') {
                $message = "sent you a friend request";
            } 
            elseif ($type == 'friend_accept') {
                $message = "accepted your friend request";
            } 
            elseif ($type == 'react') {
                $message = "reacted # to your post";
            } 
            elseif ($type == 'comment') {
                $message = "commented on your post";
            } 
            elseif ($type == 'new_post') {
                $message = "posted something new";
            } 
            else {
                $message = "did something"; // fallback only if something unexpected happens
            }
        ?>

            <div class="notif-item">
                <a href="profile.php?id=<?php echo $row['sender_id']; ?>">
                    <img src="uploads/<?php echo $row['profile_pic'] ?: 'default-avatar.png'; ?>" class="notif-avatar">
                </a>

                <div class="notif-content">
                    <a href="profile.php?id=<?php echo $row['sender_id']; ?>">
                        <p>
                            <strong><?php echo htmlspecialchars($row['fullname']); ?></strong>
                            <?php echo htmlspecialchars($message); ?>
                        </p>
                    </a>
                    <span><?php echo date('g:i a', strtotime($row['created_at'])); ?></span>
                </div>
            </div>

        <?php endwhile; ?>

    </div>
</div>