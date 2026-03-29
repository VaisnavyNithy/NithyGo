<?php
include('config.php');

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM attractions WHERE attraction_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>View Attraction</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>

<style>
body { font-family: Arial; background:#f4f6f9; margin:0; }
.container { padding:20px; }
.card {
    background:white;
    padding:20px;
    border-radius:10px;
    max-width:900px;
    margin:auto;
}
img { max-width:100%; border-radius:8px; }
#map { height:300px; margin-top:15px; border-radius:8px; }
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2><?php echo $data['name']; ?></h2>

<p><b>Category:</b> <?php echo $data['category']; ?></p>

<?php if($data['image_url']) { ?>
<img src="uploads/<?php echo $data['image_url']; ?>">
<?php } ?>

<p><?php echo $data['description']; ?></p>

<p><b>Opening Hours:</b> <?php echo $data['opening_hours']; ?></p>
<p><b>Duration:</b> <?php echo $data['suggested_duration']; ?> hrs</p>
<p><b>Entry Fee:</b> <?php echo $data['entry_fee']; ?></p>
<p><b>Contact:</b> <?php echo $data['contact']; ?></p>

<h3>Location</h3>
<div id="map"></div>

</div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
let lat = <?php echo $data['latitude']; ?>;
let lng = <?php echo $data['longitude']; ?>;

let map = L.map('map').setView([lat, lng], 12);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

L.marker([lat, lng]).addTo(map);
</script>

</body>
</html>
