<?php 
require_once "db.php"; 

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$my_id = $_SESSION['user_id'];
$profile_id = isset($_GET['id']) ? intval($_GET['id']) : $my_id;

// GET USER
$user = $conn->query("SELECT * FROM users WHERE user_id=$profile_id")->fetch_assoc();
if(!$user) die("User not found");

// UPDATE PROFILE
if($_SERVER['REQUEST_METHOD'] === 'POST' && $my_id == $profile_id){

    $fullname = $conn->real_escape_string($_POST['fullname']);
    $email    = $conn->real_escape_string($_POST['email']);
    $bio      = $conn->real_escape_string($_POST['bio']);

    $profile_pic = $user['profile_pic'];

    if(!empty($_FILES['profile_pic']['name'])){
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];

        if(in_array($ext,$allowed)){
            $filename = "user_" . $my_id . "_" . time() . "." . $ext;
            $target = "uploads/" . $filename;

            if(move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target)){
                $profile_pic = $filename;
            }
        }
    }

    $conn->query("UPDATE users SET 
        fullname='$fullname',
        email='$email',
        bio='$bio',
        profile_pic='$profile_pic'
        WHERE user_id=$my_id");

    header("Location: profile.php?id=".$my_id);
    exit();
}

// FRIEND STATUS
$friend_status = "none";
$row = null;

$check = $conn->query("
    SELECT * FROM friends 
    WHERE 
    (user_one = $my_id AND user_two = $profile_id)
    OR
    (user_one = $profile_id AND user_two = $my_id)
");

if($check->num_rows > 0){
    $row = $check->fetch_assoc();
    $friend_status = $row['status'];
}

// FRIENDS LIST
$friends = $conn->query("
    SELECT u.* 
    FROM friends f
    JOIN users u 
      ON (u.user_id = f.user_one OR u.user_id = f.user_two)
    WHERE (f.user_one = $profile_id OR f.user_two = $profile_id)
      AND f.status = 'accepted'
      AND u.user_id != $profile_id
");

// POSTS
$posts = $conn->query("
    SELECT p.*, u.fullname, u.profile_pic,
    (SELECT COUNT(*) FROM reactions WHERE post_id=p.post_id) as react_count,
    (SELECT COUNT(*) FROM comments WHERE post_id=p.post_id) as comment_count
    FROM posts p
    JOIN users u ON p.user_id=u.user_id
    WHERE p.user_id=$profile_id
    ORDER BY p.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Profile</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="main-container">

<!-- PROFILE CARD -->
<div class="profile-card">

    <div class="profile-cover"></div>

    <div class="profile-body-horizontal">

        <!-- LEFT -->
        <div class="profile-left">

            <?php
            $profilePic = !empty($user['profile_pic']) 
                ? 'uploads/'.$user['profile_pic'] 
                : 'assets/default-avatar.png';
            ?>

            <img src="<?php echo $profilePic; ?>" class="avatar-lg">

            <h2><?php echo htmlspecialchars($user['fullname']); ?></h2>

            <p class="friend-count">
                <?php echo $friends->num_rows; ?> friends
            </p>

            <p class="profile-bio">
                <?php echo !empty($user['bio']) 
                    ? htmlspecialchars($user['bio']) 
                    : "No bio yet."; ?>
            </p>

        </div>

        <!-- RIGHT BUTTONS -->
        <div class="profile-right">

            <?php if($my_id == $profile_id): ?>

                <a href="profile.php?id=<?php echo $profile_id; ?>&edit=1" class="btn">Edit Profile</a>
                <a href="profile.php?id=<?php echo $profile_id; ?>&friends=1" class="btn">Friends</a>


            <?php else: ?>

                <?php if($friend_status == "none"): ?>
                    <form action="add_friend.php" method="POST">
                        <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                        <button class="btn">Add Friend</button>
                    </form>

                <?php elseif($friend_status == "pending"): ?>

                    <?php if($row && $row['user_two'] == $my_id): ?>
                        <form action="accept_friend.php" method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                            <button class="btn">Accept</button>
                        </form>
                    <?php else: ?>
                        <button class="btn" disabled>Pending</button>
                    <?php endif; ?>

                <?php elseif($friend_status == "accepted"): ?>
                    <form action="remove_friend.php" method="POST">
                        <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                        <button class="btn">Unfriend</button>
                    </form>
                <?php endif; ?>

            <?php endif; ?>

        </div>

    </div>
</div>

<!-- POSTS -->
<h2 class="section-title">Posts</h2>

<?php while($post = $posts->fetch_assoc()): ?>
<div class="post-card">

    <div class="post-header">
        <img src="<?php echo !empty($post['profile_pic']) 
        ? 'uploads/'.$post['profile_pic'] 
        : 'assets/default-avatar.png'; ?>" class="avatar">

        <div class="post-info">
            <strong><?php echo htmlspecialchars($post['fullname']); ?></strong>
            <span><?php echo date('M d, g:i a', strtotime($post['created_at'])); ?></span>
        </div>
    </div>

    <div class="post-content">
        <p><?php echo htmlspecialchars($post['content']); ?></p>

        <?php if(!empty($post['post_image'])): ?>
            <img src="uploads/<?php echo $post['post_image']; ?>" class="post-image">
        <?php endif; ?>
    </div>

    <!-- REACT + COMMENT -->
    <div class="post-footer">
        <form action="react.php" method="POST">
            <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
            <button class="footer-btn">
                # React (<?php echo $post['react_count']; ?>)
            </button>
        </form>

        <button class="footer-btn">
            💬 Comment (<?php echo $post['comment_count']; ?>)
        </button>
    </div>

    <!-- COMMENTS -->
    <div class="comment-section">
<?php
$p_id = $post['post_id'];
$comments = $conn->query("
    SELECT c.*, u.user_id, u.fullname, u.profile_pic 
    FROM comments c 
    JOIN users u ON c.user_id = u.user_id 
    WHERE c.post_id = $p_id 
    ORDER BY c.created_at ASC
");

while($comment = $comments->fetch_assoc()):
?>
    <div class="comment">

        <a href="profile.php?id=<?php echo $comment['user_id']; ?>">
            <img src="<?php echo !empty($comment['profile_pic']) 
            ? 'uploads/'.$comment['profile_pic'] 
            : 'assets/default-avatar.png'; ?>" class="avatar-sm">
        </a>

        <div class="comment-bubble">
            <a href="profile.php?id=<?php echo $comment['user_id']; ?>">
                <strong><?php echo htmlspecialchars($comment['fullname']); ?></strong>
            </a>

            <p><?php echo htmlspecialchars($comment['comment_text']); ?></p>
        </div>

    </div>
<?php endwhile; ?>

<form action="comment.php" method="POST" class="comment-input-area">
    <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">

    <div class="comment-input-wrapper">
        <input type="text" name="comment_text" placeholder="Write a comment..." required>
        <button type="submit" class="send-btn">➤</button>
    </div>
</form>
</div>


</div>
<?php endwhile; ?>

</div>

<!-- FRIENDS MODAL -->

<?php if(isset($_GET['friends'])): ?>
<div class="modal">
  <div class="modal-content">

    <h2>Friends</h2>

    <?php $friends->data_seek(0); ?>
    <?php while($f = $friends->fetch_assoc()): ?>
      <div class="friend-item">
        <img src="<?php echo !empty($f['profile_pic']) 
            ? 'uploads/'.$f['profile_pic'] 
            : 'assets/default-avatar.png'; ?>">
        <span><?php echo htmlspecialchars($f['fullname']); ?></span>
      </div>
    <?php endwhile; ?>

    <a href="profile.php?id=<?php echo $profile_id; ?>" class="btn-close">Close</a>

  </div>
</div>
<?php endif; ?>

<!-- EDIT PROFILE MODAL -->

<?php if(isset($_GET['edit']) && $my_id == $profile_id): ?>
<div class="modal">
  <div class="modal-content">

    <form method="post" enctype="multipart/form-data">
      <h2>Edit Profile</h2>

      <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
      <textarea name="bio"><?php echo htmlspecialchars($user['bio']); ?></textarea>
      <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
      <input type="file" name="profile_pic">

      <div class="modal-actions">
        <button type="submit" class="btn-submit">Save Changes</button>
        <a href="profile.php?id=<?php echo $profile_id; ?>" class="btn-cancel">Cancel</a>
    </div>

    </form>

  </div>
</div>
<?php endif; ?>


</body>
</html>