<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// FILTERS
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$ratingFilter = $_GET['rating'] ?? '';
$attractionFilter = $_GET['attraction'] ?? '';

// BASE QUERY
$sql = "
SELECT ratings.*, users.name AS user_name, attractions.name AS attraction_name
FROM ratings
JOIN users ON users.user_id = ratings.user_id
JOIN attractions ON attractions.attraction_id = ratings.attraction_id
WHERE 1
";

if ($from) {
    $sql .= " AND DATE(ratings.created_at) >= '$from'";
}
if ($to) {
    $sql .= " AND DATE(ratings.created_at) <= '$to'";
}
if ($ratingFilter) {
    $sql .= " AND ratings.rating = '$ratingFilter'";
}
if ($attractionFilter) {
    $sql .= " AND attractions.name LIKE '%$attractionFilter%'";
}

$sql .= " ORDER BY ratings.created_at DESC";

$res = $conn->query($sql);

// SUMMARY DATA
$totalRatings = $conn->query("SELECT COUNT(*) as total FROM ratings")->fetch_assoc();
$avgRating = $conn->query("SELECT AVG(rating) as avg_rating FROM ratings")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Ratings Admin</title>

<style>
body {
    font-family: Arial;
    background: #f4f6f9;
    margin: 0;
}

.container {
    padding: 20px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.summary {
    display: flex;
    gap: 20px;
}

.box {
    flex: 1;
    background: #1e2a38;
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}

input, select {
    padding: 8px;
    margin: 5px;
}

button {
    padding: 8px 12px;
    background: #007bff;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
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
</style>

</head>

<body>

<div class="container">

<h2>⭐ Ratings Management</h2>

<!-- SUMMARY -->
<div class="summary">
    <div class="box">
        <h3>Total Ratings</h3>
        <h2><?php echo $totalRatings['total']; ?></h2>
    </div>

    <div class="box">
        <h3>Average Rating</h3>
        <h2><?php echo round($avgRating['avg_rating'], 2); ?></h2>
    </div>
</div>

<!-- FILTERS -->
<div class="card">
<form method="GET">
    From: <input type="date" name="from" value="<?php echo $from; ?>">
    To: <input type="date" name="to" value="<?php echo $to; ?>">

    Rating:
    <select name="rating">
        <option value="">All</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
    </select>

    Attraction:
    <input type="text" name="attraction" placeholder="Search attraction" value="<?php echo $attractionFilter; ?>">

    <button type="submit">Filter</button>
</form>
</div>

<!-- TABLE -->
<div class="card">
<h3>Ratings List</h3>

<table>
<tr>
<th>User</th>
<th>Attraction</th>
<th>Rating</th>
<th>Review</th>
<th>Date</th>
</tr>

<?php while($row = $res->fetch_assoc()){ ?>
<tr>
<td><?php echo $row['user_name']; ?></td>
<td><?php echo $row['attraction_name']; ?></td>
<td><?php echo $row['rating']; ?> ⭐</td>
<td><?php echo $row['review']; ?></td>
<td><?php echo $row['created_at']; ?></td>
</tr>
<?php } ?>

</table>

</div>

</div>

</body>
</html>
