<?php
include('config.php');

$user_id = $_GET['user'];

$res = $conn->query("
SELECT a.name,a.latitude,a.longitude
FROM itinerary i
JOIN attractions a ON i.attraction_id=a.attraction_id
WHERE i.user_id=$user_id
ORDER BY i.position ASC
");
?>

<h2>Shared Itinerary</h2>

<ul>
<?php while($row=$res->fetch_assoc()){ ?>
<li><?php echo $row['name']; ?></li>
<?php } ?>
</ul>
