<?php
include('config.php');

$id = $_GET['id'];

/* FETCH DATA */
$stmt = $conn->prepare("SELECT * FROM attractions WHERE attraction_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

/* UPDATE */
if(isset($_POST['update'])) {

    $imageName = $data['image_url'];

    // If new image uploaded
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir);

        $imageName = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $targetDir . $imageName);
    }

    $stmt = $conn->prepare("UPDATE attractions SET 
    name=?, category=?, description=?, opening_hours=?, suggested_duration=?, latitude=?, longitude=?, entry_fee=?, contact=?, image_url=? 
    WHERE attraction_id=?");

    $stmt->bind_param("ssssiddsssi",
        $_POST['name'],
        $_POST['category'],
        $_POST['description'],
        $_POST['opening_hours'],
        $_POST['suggested_duration'],
        $_POST['latitude'],
        $_POST['longitude'],
        $_POST['entry_fee'],
        $_POST['contact'],
        $imageName,
        $id
    );

    $stmt->execute();
    header("Location: manage_attractions.php");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Attraction</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>

<style>
body { font-family: Arial; background:#f4f6f9; }
.container { max-width:900px; margin:auto; background:white; padding:20px; border-radius:10px; }
input, textarea { width:100%; padding:8px; margin-bottom:10px; }
#map { height:300px; margin-bottom:10px; }
img { width:100%; margin-top:10px; border-radius:8px; }
</style>
</head>

<body>

<div class="container">

<h2>Edit Attraction</h2>

<form method="POST" enctype="multipart/form-data">
Name:

<input type="text" name="name" value="<?php echo $data['name']; ?>" required>
Category:
<input type="text" name="category" value="<?php echo $data['category']; ?>">
Description:
<textarea name="description"><?php echo $data['description']; ?></textarea>
Opening Hours:
<input type="text" name="opening_hours" value="<?php echo $data['opening_hours']; ?>">
Suggested Duration
<input type="number" name="suggested_duration" value="<?php echo $data['suggested_duration']; ?>">
Preview the map and select the required location
<div id="map"></div>
Latitude:
<input type="text" id="latitude" name="latitude" value="<?php echo $data['latitude']; ?>" readonly>
Longitude:
<input type="text" id="longitude" name="longitude" value="<?php echo $data['longitude']; ?>" readonly>
Entryfee:
<input type="text" name="entry_fee" value="<?php echo $data['entry_fee']; ?>">
Contact Number:
<input type="text" name="contact" value="<?php echo $data['contact']; ?>">

<!-- CURRENT IMAGE -->
<p>Current Image:</p>
<img src="uploads/<?php echo $data['image_url']; ?>">

<!-- NEW IMAGE -->
<p>Update Image:</p>
<input type="file" name="image" onchange="preview(event)">

<img id="preview" style="display:none;">

<br><br>
<button name="update">Update</button>

</form>

</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
let lat = <?php echo $data['latitude']; ?>;
let lng = <?php echo $data['longitude']; ?>;

let map = L.map('map').setView([lat, lng], 12);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([lat, lng], {draggable:true}).addTo(map);

function updateInputs(lat, lng){
    document.getElementById("latitude").value = lat;
    document.getElementById("longitude").value = lng;
}

marker.on('dragend', function(e){
    let pos = marker.getLatLng();
    updateInputs(pos.lat, pos.lng);
});

map.on('click', function(e){
    marker.setLatLng(e.latlng);
    updateInputs(e.latlng.lat, e.latlng.lng);
});

/* IMAGE PREVIEW */
function preview(event){
    let reader = new FileReader();
    reader.onload = function(){
        let img = document.getElementById("preview");
        img.src = reader.result;
        img.style.display = "block";
    }
    reader.readAsDataURL(event.target.files[0]);
}
</script>

</body>
</html>
