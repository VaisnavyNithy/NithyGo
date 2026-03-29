<?php
include('config.php');

$id = $_GET['id'];

/* If confirmed */
if(isset($_POST['confirm_delete'])) {

    $stmt = $conn->prepare("DELETE FROM attractions WHERE attraction_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: manage_attractions.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Delete Attraction</title>

<style>
body { font-family: Arial; background:#f4f6f9; text-align:center; }
.box {
    background:white;
    padding:30px;
    margin:100px auto;
    width:400px;
    border-radius:10px;
}
button {
    padding:10px 15px;
    border:none;
    border-radius:5px;
    cursor:pointer;
    margin:10px;
}
.confirm { background:red; color:white; }
.cancel { background:gray; color:white; text-decoration:none; }
</style>
</head>

<body>

<div class="box">
<h2>⚠️ Confirm Delete</h2>
<p>Are you sure you want to delete this attraction?</p>

<form method="POST">
    <button name="confirm_delete" class="confirm">Yes, Delete</button>
</form>

<br>

<a href="manage_attractions.php" class="cancel">
    Cancel
</a>

</div>

</body>
</html>
