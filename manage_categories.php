<?php
include('config.php');
include('header.php');

/* ADD */
if(isset($_POST['add'])){
    $name = $_POST['name'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?,?)");
    $stmt->bind_param("ss", $name, $desc);
    $stmt->execute();

    header("Location: manage_categories.php");
    exit();
}

/* UPDATE */
if(isset($_POST['update'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE category_id=?");
    $stmt->bind_param("ssi", $name, $desc, $id);
    $stmt->execute();

    header("Location: manage_categories.php");
    exit();
}

/* DELETE */
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $conn->query("DELETE FROM categories WHERE category_id=$id");

    header("Location: manage_categories.php");
    exit();
}

/* FETCH */
$result = $conn->query("
SELECT c.*, COUNT(a.attraction_id) as total
FROM categories c
LEFT JOIN attractions a ON c.name = a.category
GROUP BY c.category_id
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Categories</title>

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

.buttons { display:flex; gap:10px; }

.btn {
    padding:8px 12px;
    border:none;
    border-radius:5px;
    color:white;
    cursor:pointer;
}

.add { background:#28a745; }
.print { background:#007bff; }
.pdf { background:#6f42c1; }

/* CONTENT */
.container { padding:20px; }

/* CARDS */
.cards {
    display:flex;
    gap:20px;
    flex-wrap:wrap;
}

.card {
    background:white;
    padding:20px;
    border-radius:10px;
    flex:1;
    min-width:200px;
    text-align:center;
    box-shadow:0 4px 10px rgba(0,0,0,0.1);
}

/* TABLE */
table {
    width:100%;
    background:white;
    border-collapse:collapse;
    margin-top:20px;
}

th, td {
    padding:10px;
    border-bottom:1px solid #ddd;
}

th {
    background:#007bff;
    color:white;
}

/* BUTTONS */
.action-btn {
    padding:5px 10px;
    border-radius:5px;
    border:none;
    cursor:pointer;
    color:white;
}

.edit { background:#ffc107; color:black; }
.delete { background:#dc3545; }

/* MODAL FIXED */
.modal {
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.6);

    /* 🔥 IMPORTANT FIX */
    pointer-events:none;

    z-index:9999;
}

.modal.active {
    display:block;
    pointer-events:auto;
}

.modal-content {
    background:white;
    width:90%;
    max-width:500px;
    margin:80px auto;
    padding:20px;
    border-radius:10px;
}

input, textarea {
    width:100%;
    padding:8px;
    margin-bottom:10px;
}

.close {
    float:right;
    cursor:pointer;
    font-size:18px;
}
</style>
</head>

<body>

<!-- HEADER -->
<div class="header">
<h2>📂 Manage Categories</h2>

<div class="buttons">


<button class="btn add" onclick="openAdd()">+ Add</button>
<button class="btn print" onclick="printPage()">🖨 Print</button>
<button class="btn pdf" onclick="downloadPDF()">⬇ PDF</button>
</div>
</div>

<div class="container" id="report">

<!-- CARDS -->
<div class="cards">
<?php
$res2 = $conn->query("
SELECT c.name, COUNT(a.attraction_id) as total
FROM categories c
LEFT JOIN attractions a ON c.name = a.category
GROUP BY c.name
");

while($c = $res2->fetch_assoc()) {
?>
<div class="card">
<h3><?php echo $c['name']; ?></h3>
<p><?php echo $c['total']; ?> Attractions</p>
</div>
<?php } ?>
</div>

<!-- TABLE -->
<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Description</th>

<th>Total</th>
<th>Actions</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>
<tr>
<td><?php echo $row['category_id']; ?></td>
<td><?php echo $row['name']; ?></td>
<td><?php echo $row['description']; ?></td>

<td><?php echo $row['total']; ?></td>
<td>

<button class="action-btn edit"
onclick="openEdit(
<?php echo $row['category_id']; ?>,
`<?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?>`,
`<?php echo htmlspecialchars($row['description'], ENT_QUOTES); ?>`
)">
Edit
</button>

<button class="action-btn delete"
onclick="confirmDelete(<?php echo $row['category_id']; ?>)">
Delete
</button>

</td>
</tr>
<?php } ?>

</table>

</div>

<!-- ADD MODAL -->
<div id="addModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeAdd()">✖</span>

<h3>Add Category</h3>

<form method="POST">
<input type="text" name="name" placeholder="Category Name" required>
<textarea name="description" placeholder="Description"></textarea>
<button type="submit" name="add" class="btn add">Save</button>
</form>

</div>
</div>

<!-- EDIT MODAL -->
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeEdit()">✖</span>

<h3>Edit Category</h3>

<form method="POST">
<input type="hidden" name="id" id="edit_id">
<input type="text" name="name" id="edit_name" required>
<textarea name="description" id="edit_desc"></textarea>
<button type="submit" name="update" class="btn add">Update</button>
</form>

</div>
</div>

<script>
/* OPEN CLOSE MODAL */
function openAdd(){
    document.getElementById("addModal").classList.add("active");
}

function closeAdd(){
    document.getElementById("addModal").classList.remove("active");
}

function openEdit(id,name,desc){
    document.getElementById("edit_id").value=id;
    document.getElementById("edit_name").value=name;
    document.getElementById("edit_desc").value=desc;

    document.getElementById("editModal").classList.add("active");
}

function closeEdit(){
    document.getElementById("editModal").classList.remove("active");
}

/* DELETE */
function confirmDelete(id){
    if(confirm("Are you sure you want to delete this category?")){
        window.location.href="manage_categories.php?delete="+id;
    }
}

/* CLICK OUTSIDE CLOSE */
window.onclick=function(e){
    if(e.target.classList.contains("modal")){
        e.target.classList.remove("active");
    }
}

/* PRINT */
function printPage(){
    window.print();
}

/* PDF */
function downloadPDF(){
let element=document.getElementById("report");
html2pdf().from(element).save("categories.pdf");
}
</script>

</body>
</html>
