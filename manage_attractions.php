<?php
include('config.php');
include('header.php');

/* FETCH CATEGORIES */
$categories = $conn->query("SELECT * FROM categories");

/* INSERT */
if (isset($_POST['submit'])) {

    $imageName = "";

    if (!empty($_FILES['image']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir);

        $imageName = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $targetDir . $imageName);
    }

    $stmt = $conn->prepare("INSERT INTO attractions 
    (name, category, description, opening_hours, suggested_duration, latitude, longitude, entry_fee, contact, image_url)
    VALUES (?,?,?,?,?,?,?,?,?,?)");

    $stmt->bind_param("ssssiddsss",
        $_POST['name'],
        $_POST['category'],
        $_POST['description'],
        $_POST['opening_hours'],
        $_POST['suggested_duration'],
        $_POST['latitude'],
        $_POST['longitude'],
        $_POST['entry_fee'],
        $_POST['contact'],
        $imageName
    );

    $stmt->execute();
    header("Location: manage_attractions.php");
    exit();
}

/* FETCH DATA */
$result = $conn->query("SELECT * FROM attractions");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Attractions</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
body { font-family: Arial; margin:0; background:#f4f6f9; }

/* HEADER */
.header {
    background:#1e3c72;
    color:white;
    padding:15px;
    display:flex;
    justify-content:space-between;
    flex-wrap:wrap;
}

.buttons {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.add-btn {
    padding:8px 12px;
    border:none;
    border-radius:5px;
    cursor:pointer;
    color:white;
    background:#28a745;
}

.container { padding:20px; }

/* TABLE */
table {
    width:100%;
    border-collapse:collapse;
    background:white;
}

th, td {
    padding:10px;
    border-bottom:1px solid #ddd;
}

th {
    background:#007bff;
    color:white;
}

/* MODAL FIXED */
.modal {
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.6);

    overflow-y:auto; /* ✅ FIX */
    padding:20px 0;
}

.modal-content {
    background:white;
    width:95%;
    max-width:1100px;
    margin:auto;
    padding:20px;
    border-radius:10px;

    max-height:90vh;     /* ✅ FIX */
    overflow-y:auto;     /* ✅ FIX */
}

/* GRID */
.form-grid {
    display:flex;
    gap:20px;
    flex-wrap:wrap;
}

.form-grid > div {
    flex:1;
    min-width:300px;
}

/* INPUTS */
input, select, textarea {
    width:100%;
    padding:8px;
    margin-bottom:10px;
}

/* MAP */
#map {
    height:300px;
    margin-bottom:10px;
}

/* IMAGE */
img.preview {
    width:100%;
    margin-top:10px;
}

/* CLOSE BUTTON */
.close-btn {
    float:right;
    cursor:pointer;
    font-size:18px;
}
</style>
</head>

<body>

<!-- HEADER -->
<div class="header">

<h2>🏝 NithyGo Admin Panel</h2>

<div class="buttons">

<button class="add-btn" onclick="openModal()">+ Add</button>

<button class="add-btn" style="background:#007bff;" onclick="printPage()">🖨 Print</button>

<button class="add-btn" style="background:#6f42c1;" onclick="downloadPDF()">⬇ PDF</button>

<a href="analytics.php">
<button class="add-btn" style="background:#17a2b8;">📊 Analytics</button>
</a>

</div>
</div>

<!-- TABLE -->
<div class="container" id="reportSection">

<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Category</th>
<th>Image</th>
<th>Actions</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>
<tr>
<td><?php echo $row['attraction_id']; ?></td>
<td><?php echo $row['name']; ?></td>
<td><?php echo $row['category']; ?></td>
<td>
<?php if($row['image_url']) { ?>
<img src="uploads/<?php echo $row['image_url']; ?>" width="60">
<?php } ?>
</td>
<td>
<a href="view_attractions.php?id=<?php echo $row['attraction_id']; ?>">View</a> |
<a href="edit_attractions.php?id=<?php echo $row['attraction_id']; ?>">Edit</a> |
<a href="delete_attractions.php?id=<?php echo $row['attraction_id']; ?>" onclick="return confirm('Delete this attraction?')">Delete</a>
</td>
</tr>
<?php } ?>

</table>

</div>

<!-- MODAL -->
<div id="modal" class="modal">
<div class="modal-content">

<span class="close-btn" onclick="closeModal()">✖</span>

<h2>Add Attraction</h2>

<form method="POST" enctype="multipart/form-data">

<div class="form-grid">

<div>
<input type="text" name="name" placeholder="Name" required>

<select name="category">
<option value="">Select Category</option>
<?php while($cat = $categories->fetch_assoc()) { ?>
<option value="<?php echo $cat['name']; ?>"><?php echo $cat['name']; ?></option>
<?php } ?>
</select>

<textarea name="description" placeholder="Description"></textarea>

<input type="text" name="opening_hours" placeholder="Opening Hours">
<input type="number" name="suggested_duration" placeholder="Duration">
</div>

<div>

<input type="text" id="searchBox" placeholder="Search location">

<div id="map"></div>

<input type="text" id="latitude" name="latitude" readonly required>
<input type="text" id="longitude" name="longitude" readonly required>

<input type="text" name="entry_fee" placeholder="Entry Fee">
<input type="text" name="contact" placeholder="Contact">

<input type="file" name="image" onchange="preview(event)">
<img id="preview" class="preview" style="display:none;">

</div>

</div>

<button name="submit" class="add-btn">Save</button>

</form>

</div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
function openModal(){
    document.getElementById("modal").style.display="block";
}

function closeModal(){
    document.getElementById("modal").style.display="none";
}

/* CLICK OUTSIDE CLOSE */
window.onclick = function(event){
    let modal = document.getElementById("modal");
    if(event.target == modal){
        modal.style.display="none";
    }
}

/* IMAGE PREVIEW */
function preview(e){
let reader=new FileReader();
reader.onload=function(){
let img=document.getElementById("preview");
img.src=reader.result;
img.style.display="block";
}
reader.readAsDataURL(e.target.files[0]);
}

/* PRINT */
function printPage(){
    window.print();
}

/* PDF */
function downloadPDF(){
let element=document.getElementById("reportSection");
html2pdf().from(element).save("attractions.pdf");
}

/* MAP */
let map=L.map('map').setView([7.8,80.7],7);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

let marker=L.marker([7.8,80.7],{draggable:true}).addTo(map);

function update(lat,lng){
document.getElementById("latitude").value=lat;
document.getElementById("longitude").value=lng;
}

marker.on('dragend',()=>update(marker.getLatLng().lat,marker.getLatLng().lng));

map.on('click',e=>{
marker.setLatLng(e.latlng);
update(e.latlng.lat,e.latlng.lng);
});

update(7.8,80.7);

/* SEARCH */
document.getElementById("searchBox").addEventListener("keypress",function(e){
if(e.key==="Enter"){
e.preventDefault();
fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${this.value}`)
.then(res=>res.json())
.then(data=>{
if(data.length){
map.setView([data[0].lat,data[0].lon],12);
marker.setLatLng([data[0].lat,data[0].lon]);
update(data[0].lat,data[0].lon);
}
});
}
});
</script>

</body>
</html>
