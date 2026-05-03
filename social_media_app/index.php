<?php 
require_once 'db.php'; 

if(!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$my_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $my_id");
$user_data = mysqli_fetch_assoc($user_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Aura - Feed</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>


<?php include 'navbar.php'; ?>

<div class="main-container">

    <!-- CREATE POST -->
    <div class="post-card">

        <?php if(isset($_SESSION['last_uploaded'])): ?>
            <p style="color: green;">
                📷 You uploaded: <?php echo htmlspecialchars($_SESSION['last_uploaded']); ?>
            </p>
        <?php unset($_SESSION['last_uploaded']); ?>
        <?php endif; ?>

        <form action="post.php" method="POST" enctype="multipart/form-data">
            <div class="post-input-row">
                <img src="uploads/<?php echo $user_data['profile_pic'] ?: 'default-avatar.png'; ?>" class="avatar">
                <textarea name="content" placeholder="What's on your mind?" required></textarea>
            </div>

            <div class="post-actions">
                <input type="file" name="image" id="file-input" hidden>
                <label for="file-input" class="btn-photo">
                    📷 Photo
                </label>
                <button type="submit" name="submit_post" class="btn-post">Post</button>
            </div>
        </form>
    </div>

    <!-- POSTS -->
    <?php
    $query = "SELECT p.*, u.user_id, u.fullname, u.profile_pic,
                    (SELECT COUNT(*) FROM reactions WHERE post_id = p.post_id) as react_count,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.post_id) as comment_count
              FROM posts p 
              JOIN users u ON p.user_id = u.user_id 
              ORDER BY p.created_at DESC";

    $posts = mysqli_query($conn, $query);

    while($post = mysqli_fetch_assoc($posts)):
    ?>

    <div class="post-card">

        <!-- HEADER -->
        <div class="post-header">

            <!-- CLICKABLE PROFILE IMAGE -->
            <a href="profile.php?id=<?php echo $post['user_id']; ?>">
                <img src="uploads/<?php echo $post['profile_pic'] ?: 'default-avatar.png'; ?>" class="avatar">
            </a>

            <div class="post-info">

                <!-- CLICKABLE NAME -->
                <a href="profile.php?id=<?php echo $post['user_id']; ?>">
                    <strong><?php echo htmlspecialchars($post['fullname']); ?></strong>
                </a>

                <span><?php echo date('M d, g:i a', strtotime($post['created_at'])); ?></span>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="post-content">
            <p><?php echo htmlspecialchars($post['content']); ?></p>

            <?php if(!empty($post['post_image'])): ?>
                <img src="uploads/<?php echo htmlspecialchars($post['post_image']); ?>" class="post-image">
            <?php endif; ?>
        </div>

        <!-- FOOTER -->
        <div class="post-footer">
            <form action="react.php" method="POST">
                <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                <button type="submit" class="footer-btn">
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
            $comments = mysqli_query($conn, "
                SELECT c.*, u.user_id, u.fullname, u.profile_pic 
                FROM comments c 
                JOIN users u ON c.user_id = u.user_id 
                WHERE c.post_id = $p_id 
                ORDER BY c.created_at ASC
            ");

            while($comment = mysqli_fetch_assoc($comments)):
            ?>
                <div class="comment">

                    <!-- CLICKABLE COMMENT PROFILE -->
                    <a href="profile.php?id=<?php echo $comment['user_id']; ?>">
                        <img src="uploads/<?php echo $comment['profile_pic'] ?: 'default-avatar.png'; ?>" class="avatar-sm">
                    </a>

                    <div class="comment-bubble">

                        <!-- CLICKABLE COMMENT NAME -->
                        <a href="profile.php?id=<?php echo $comment['user_id']; ?>">
                            <strong><?php echo htmlspecialchars($comment['fullname']); ?></strong>
                        </a>

                        <p><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                    </div>
                </div>
            <?php endwhile; ?>

            <!-- COMMENT INPUT -->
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

</body>
</html>
