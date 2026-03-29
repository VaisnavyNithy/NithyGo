<?php
include('config.php');
session_start();

$user_id = $_SESSION['user_id'];

$sql = "
SELECT a.*,
(SELECT AVG(rating) FROM feedback f WHERE f.attraction_id=a.attraction_id) as avg_rating
FROM attractions a
ORDER BY avg_rating DESC, popularity DESC
LIMIT 5
";

$res = $conn->query($sql);

$data=[];
while($row=$res->fetch_assoc()){
    $data[]=$row;
}

echo json_encode($data);
?>
