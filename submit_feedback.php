<?php
session_start();
include('config.php');

$data = json_decode(file_get_contents("php://input"), true);

$user_id = $_SESSION['user_id'];
$attraction_id = $data['attraction_id'];
$rating = $data['rating'];
$comment = $data['comment'];

$stmt = $conn->prepare("INSERT INTO ratings (user_id, attraction_id, rating, review) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $user_id, $attraction_id, $rating, $comment);

$stmt->execute();

echo "success";
?>
