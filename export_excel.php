<?php
include('config.php');

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=itinerary.xls");

echo "User\tAttraction\tDate\n";

$sql = "
SELECT users.name, attractions.name AS attraction, itinerary.Created_Date
FROM itinerary
JOIN users ON users.user_id = itinerary.user_id
JOIN attractions ON attractions.attraction_id = itinerary.attraction_id
WHERE 1
";

if($from){
    $sql .= " AND itinerary.Created_Date >= '$from'";
}
if($to){
    $sql .= " AND itinerary.Created_Date <= '$to'";
}

$res = $conn->query($sql);

while($row = $res->fetch_assoc()){
    echo $row['name']."\t".$row['attraction']."\t".$row['Created_Date']."\n";
}
?>
