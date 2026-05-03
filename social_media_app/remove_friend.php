<?php
require_once "db.php";

$my_id = $_SESSION['user_id'];
$other_id = (int) $_POST['user_id'];

$conn->query("
    DELETE FROM friends 
    WHERE (user_one=$my_id AND user_two=$other_id)
       OR (user_one=$other_id AND user_two=$my_id)
");

header("Location: profile.php?id=$other_id");
