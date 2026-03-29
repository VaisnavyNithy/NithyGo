<?php
session_start();
include('config.php');

$user_id = $_SESSION['user_id'];
$attraction_id = $_POST['attraction_id'];
$rating = $_POST['rating'];

$conn->query("
INSERT INTO ratings(user_id,attraction_id,rating)
VALUES($user_id,$attraction_id,$rating)
ON DUPLICATE KEY UPDATE rating=$rating
");
?>
