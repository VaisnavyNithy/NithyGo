<?php
session_start();
include('config.php');

$user_id = $_SESSION['user_id'];
$id = $_GET['id'];

$conn->query("INSERT INTO itinerary(user_id,attraction_id,position)
VALUES($user_id,$id,1)");
?>
