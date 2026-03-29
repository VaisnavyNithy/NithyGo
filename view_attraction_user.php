<?php
include('config.php');

$id = $_GET['id'];
$res = $conn->query("SELECT * FROM attractions WHERE attraction_id=$id");
$row = $res->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title><?php echo $row['name']; ?></title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>

<style>
body { font-family:Arial; margin:0; }

.container { padding:20px; }

img {
    width:100%;
    max-height:300px;
    object-fit:cover;
}

#map {
    height:300px;
    margin-top:20px;
}
</style>
</head>

<body>

<div class="container">

<h2><?php echo $row['name']; ?></h2>

<img src="uploads/<?php echo $row['image_url']; ?>">

<p><?php echo $row['description']; ?></p>

<p><b>Category:</b> <?php echo $row['category']; ?></p>
<p><b>Opening Hours:</b> <?php echo $row['opening_hours']; ?></p>
<p><b>Entry Fee:</b> <?php echo $row['entry_fee']; ?></p>

<div id="map"></div>

<br>

<a target="_blank"
href="https://www.google.com/maps?q=<?php echo $row['latitude']; ?>,<?php echo $row['longitude']; ?>">
Get Directions
</a>

</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
let lat = <?php echo $row['latitude']; ?>;
let lng = <?php echo $row['longitude']; ?>;

let map = L.map('map').setView([lat, lng], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png')
.addTo(map);

L.marker([lat, lng]).addTo(map);
</script>

</body>
</html>
