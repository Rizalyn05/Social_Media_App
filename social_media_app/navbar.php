<?php
if(!isset($_SESSION)) {
    session_start();
}

require_once "db.php";

$my_id = $_SESSION['user_id'];

// FETCH NOTIFICATIONS
$notifs = $conn->query("
    SELECT n.*, u.fullname 
    FROM notifications n
    JOIN users u ON n.sender_id = u.user_id
    WHERE n.receiver_id = $my_id
    ORDER BY n.created_at DESC
");
?>

<div class="notif-dropdown">

    <button onclick="toggleNotif()"></button>

    <div id="notifBox" class="notif-box" style="display:none;">
        <?php while($n = $notifs->fetch_assoc()): ?>

            <div class="notif-item">
                <strong><?php echo htmlspecialchars($n['fullname']); ?></strong>

                <?php if($n['notif_type'] == 'friend_request'): ?>
                    sent you a friend request

                    <!-- ACCEPT BUTTON -->
                    <form action="accept_friend.php" method="POST">
                        <input type="hidden" name="sender_id" value="<?php echo $n['sender_id']; ?>">
                        <button>Accept</button>
                    </form>

                <?php elseif($n['notif_type'] == 'like'): ?>
                    liked your post

                <?php elseif($n['notif_type'] == 'comment'): ?>
                    commented on your post
                <?php endif; ?>
            </div>

        <?php endwhile; ?>
    </div>

</div>

<script>
function toggleNotif(){
    let box = document.getElementById('notifBox');
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}
</script>

<nav class="main-navbar">
    <div class="nav-content">
        <div class="nav-logo">
            <img src="assets/aura-logo.png" alt="Aura Logo" class="logo-img">
            <span class="logo-text">AURA</span>
        </div>
        <div class="nav-links">
            <a href="index.php" 
               class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
               <i class="icon-home"></i> Feed
            </a>
            <a href="notification.php" 
               class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'notification.php' ? 'active' : ''; ?>">
               <i class="icon-bell"></i> Notification
            </a>
            <a href="profile.php" 
               class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
               <i class="icon-user"></i> Profile
            </a>
            <a href="logout.php" 
               class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'logout.php' ? 'active' : ''; ?>">
               <i class="icon-logout"></i> Logout
            </a>
        </div>
    </div>
</nav>
