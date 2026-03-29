<?php
session_start();
include('config.php');

$user_id=$_SESSION['user_id'];
$aid=$_POST['attraction_id'];
$msg=$_POST['message'];

$conn->query("
INSERT INTO feedback(user_id,attraction_id,message)
VALUES($user_id,$aid,'$msg')
");

header("Location: dashboard.php");
?>
