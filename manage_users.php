<?php
session_start();
include('config.php');
include("header.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Users</title>

<style>
body {
    font-family: Arial;
    background: #f4f6f9;
    margin: 0;
}

.navbar {
    background: #1e2a38;
    color: white;
    padding: 12px 20px;
}

.container {
    padding: 20px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 10px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th, td {
    border: 1px solid #ccc;
    padding: 8px;
    text-align: center;
}

th {
    background: #1e2a38;
    color: white;
}

input {
    padding: 8px;
    margin-bottom: 10px;
    width: 250px;
}

button {
    padding: 5px 10px;
    cursor: pointer;
}

.pagination {
    margin-top: 15px;
}
</style>

</head>

<body>

<div class="navbar">👥 Manage Users</div>

<div class="container">

<div class="card">

<h2>Tourist Users</h2>

<input type="text" id="searchUser" placeholder="Search users...">

<table id="userTable">
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Status</th>
<th>Actions</th>
</tr>

<?php
// Pagination
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Fetch users
$res = $conn->query("SELECT * FROM users WHERE role='tourist' LIMIT $start, $limit");

while($row = $res->fetch_assoc()){
?>
<tr>
<td><?php echo $row['user_id']; ?></td>
<td><?php echo $row['name']; ?></td>
<td><?php echo $row['email']; ?></td>
<td><?php echo $row['status'] ?? 'active'; ?></td>

<td>
<a href="view_user.php?id=<?php echo $row['user_id']; ?>">👁</a> |
<a href="edit_user.php?id=<?php echo $row['user_id']; ?>">✏</a> |
<a href="delete_user.php?id=<?php echo $row['user_id']; ?>" onclick="return confirm('Delete user?')">❌</a> |
<a href="block_user.php?id=<?php echo $row['user_id']; ?>">🚫</a>
</td>

</tr>
<?php } ?>

</table>

<!-- Pagination -->
<div class="pagination">
<?php
$total = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='tourist'")->fetch_assoc()['total'];
$pages = ceil($total / $limit);

for($i=1; $i<=$pages; $i++){
    echo "<a href='manage_users.php?page=$i'> $i </a> ";
}
?>
</div>

</div>
</div>

<script>
// SEARCH FILTER
document.getElementById("searchUser").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#userTable tr");

    rows.forEach((row, index) => {
        if(index === 0) return;
        row.style.display = row.textContent.toLowerCase().includes(filter) ? "" : "none";
    });
});
</script>

</body>
</html>
