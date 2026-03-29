<?php
include('config.php');

$categories = $_GET['categories'];
$catArr = explode(",", $categories);

$placeholders = implode(",", array_fill(0,count($catArr),"?"));

$sql = "SELECT * FROM attractions WHERE category IN ($placeholders) ORDER BY popularity DESC LIMIT 5";

$stmt = $conn->prepare($sql);

$types = str_repeat("s", count($catArr));
$stmt->bind_param($types, ...$catArr);

$stmt->execute();
$res = $stmt->get_result();

$data=[];
while($row=$res->fetch_assoc()){
    $data[]=$row;
}

echo json_encode($data);
?>
