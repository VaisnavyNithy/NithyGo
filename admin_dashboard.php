<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// COUNTS
$attractions = $conn->query("SELECT COUNT(*) as total FROM attractions")->fetch_assoc();
$categories  = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc();
$users       = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='tourist'")->fetch_assoc();

// RATINGS DATA
$ratingsCount = $conn->query("SELECT COUNT(*) as total FROM ratings")->fetch_assoc();
$avgRating = $conn->query("SELECT AVG(rating) as avg_rating FROM ratings")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    margin: 0;
    font-family: Arial;
    background: #f4f6f9;
}

.sidebar {
    width: 220px;
    height: 100vh;
    background: #1e2a38;
    position: fixed;
    top: 0;
    left: 0;
    color: white;
    padding-top: 20px;
}

.sidebar a {
    display: block;
    color: white;
    padding: 12px 20px;
    text-decoration: none;
}

.sidebar a:hover {
    background: #34495e;
}

.main {
    margin-left: 220px;
}

.topbar {
    background: #fff;
    padding: 15px;
    border-bottom: 1px solid #ddd;
}

.container {
    padding: 20px;
}

.cards {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.card-box {
    flex: 1;
    padding: 15px;
    border-radius: 10px;
    color: white;
    text-align: center;
    min-width: 180px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-top: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    border: 1px solid #ddd;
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

<!-- SIDEBAR -->
<div class="sidebar">
    <h2 style="text-align:center;">Admin</h2>
    <a href="admin_dashboard.php">🏠 Dashboard</a>
    <a href="manage_attractions.php">🏞️Attractions</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="ratings_admin.php">⭐ Ratings</a>
    <a href="analytics.php">📊 Analytics</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="main">

<div class="topbar">
    <h2>Admin Dashboard- NithyGo Tourist Planner System</h2>
</div>

<div class="container">

<!-- CARDS -->
<div class="cards">
    <div class="card-box" style="background:#4facfe;">
        <h3>Attractions</h3>
        <h1><?php echo $attractions['total']; ?></h1>
    </div>

    <div class="card-box" style="background:#00c9a7;">
        <h3>Categories</h3>
        <h1><?php echo $categories['total']; ?></h1>
    </div>

    <div class="card-box" style="background:#00c9a2;">
        <h3>Tourist Users</h3>
        <h1><?php echo $users['total']; ?></h1>
    </div>

    <!-- RATINGS SUMMARY -->
    <div class="card-box" style="background:#ff9f43;">
        <h3>Ratings</h3>
        <h1><?php echo $ratingsCount['total']; ?></h1>
        <p>
            Avg:
            <?php echo round($avgRating['avg_rating'], 2); ?> ⭐
        </p>
    </div>
</div>

<!-- TOP RATED ATTRACTIONS -->
<div class="card">
<h2>🏆 Top Rated Attractions</h2>

<table>
<tr>
<th>Attraction</th>
<th>Average Rating</th>
</tr>

<?php
$sql = "
SELECT attractions.name, AVG(ratings.rating) as avg_rating
FROM ratings
JOIN attractions ON attractions.attraction_id = ratings.attraction_id
GROUP BY ratings.attraction_id
ORDER BY avg_rating DESC
LIMIT 5
";

$res = $conn->query($sql);

while($row = $res->fetch_assoc()){
?>
<tr>
<td><?php echo $row['name']; ?></td>
<td><?php echo round($row['avg_rating'],2); ?> ⭐</td>
</tr>
<?php } ?>

</table>
</div>

<!-- RATING DISTRIBUTION CHART -->
<div class="card">
<h2>📊 Rating Distribution</h2>
<canvas id="ratingChart" style="max-width:500px;"></canvas>
</div>

</div>
</div>

<script>

// Rating distribution data
var ratingLabels = ["1", "2", "3", "4", "5"];
var ratingData = [];

// Fetch counts for each rating
<?php
for($i=1;$i<=5;$i++){
    $res = $conn->query("SELECT COUNT(*) as total FROM ratings WHERE rating=$i");
    $row = $res->fetch_assoc();
    echo "ratingData.push(".$row['total'].");";
}
?>

new Chart(document.getElementById('ratingChart'), {
    type: 'bar',
    data: {
        labels: ratingLabels,
        datasets: [{
            label: 'Number of Ratings',
            data: ratingData
        }]
    }
});

</script>

</body>
</html>
