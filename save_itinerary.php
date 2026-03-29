<?php
session_start();
include('config.php');

$user_id = $_SESSION['user_id'];

$data = json_decode(file_get_contents("php://input"), true);

$conn->query("DELETE FROM itinerary WHERE user_id=$user_id");

foreach($data as $item){
    $id = $item['id'];
    $pos = $item['position'];

    $conn->query("
    INSERT INTO itinerary(user_id,attraction_id,position)
    VALUES($user_id,$id,$pos)
    ");
}
?>
