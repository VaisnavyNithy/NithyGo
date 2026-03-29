<?php
session_start();
include('config.php');

$user_id=$_SESSION['user_id'];

$conn->query("DELETE FROM itinerary WHERE user_id=$user_id");
?>
