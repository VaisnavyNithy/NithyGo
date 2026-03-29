<?php
include('config.php');

$id = $_GET['id'];

$conn->query("UPDATE attractions SET popularity = popularity + 1 WHERE attraction_id = $id");
?>
