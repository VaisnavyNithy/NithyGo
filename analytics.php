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
<title>Analytics Dashboard</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
body {
    font-family: Arial;
    margin: 0;
    background: #f4f6f9;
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
    margin-bottom: 25px;
}

.chart-box {
    width: 100%;
    max-width: 500px;
    height: 300px;
}

.flex {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

button {
    padding: 8px 12px;
    cursor: pointer;
}
</style>
</head>

<body>

<div class="navbar">📊 Analytics Dashboard</div>

<div class="container">

<!-- FILTER -->
<div class="card">
<h3>📅 Filter by Date</h3>
From: <input type="date" id="fromDate">
To: <input type="date" id="toDate">
<button onclick="loadTrend()">Apply</button>
<button onclick="exportPDF()">📄 Export PDF</button>
</div>

<!-- BAR CHART -->
<div class="card">
<h3>📊 Attraction Popularity</h3>
<div class="chart-box"><canvas id="barChart"></canvas></div>
</div>

<!-- PIE CHART -->
<div class="card">
<h3>🥧 Category Distribution</h3>
<div class="chart-box"><canvas id="pieChart"></canvas></div>
</div>

<!-- LINE CHART -->
<div class="card">
<h3>📈 Monthly Itinerary Trends</h3>
<div class="chart-box"><canvas id="lineChart"></canvas></div>
</div>

<!-- USER ACTIVITY -->
<div class="card">
<h3>👤 User Activity</h3>
<div class="chart-box"><canvas id="userChart"></canvas></div>
</div>

<!-- COMPARISON -->
<div class="card">
<h3>📊 Monthly Comparison</h3>
<div class="chart-box"><canvas id="compareChart"></canvas></div>
</div>

<!-- MAP -->
<div class="card">
<h3>📍 Map Analytics</h3>
<div id="map" style="height:400px;"></div>
</div>

</div>

<script>

// ================= BAR =================
var barLabels = [];
var barData = [];

<?php
$res = $conn->query("SELECT name, popularity FROM attractions");
while($row = $res->fetch_assoc()){
    echo "barLabels.push('".$row['name']."');";
    echo "barData.push(".$row['popularity'].");";
}
?>

new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: barLabels,
        datasets: [{ label: 'Popularity', data: barData }]
    }
});

// ================= PIE =================
var pieLabels = [];
var pieData = [];

<?php
$res = $conn->query("SELECT category, COUNT(*) as total FROM attractions GROUP BY category");
while($row = $res->fetch_assoc()){
    echo "pieLabels.push('".$row['category']."');";
    echo "pieData.push(".$row['total'].");";
}
?>

new Chart(document.getElementById('pieChart'), {
    type: 'pie',
    data: {
        labels: pieLabels,
        datasets: [{ data: pieData }]
    }
});

// ================= LINE (TREND) =================
let lineChart;

function loadTrend() {
    let from = document.getElementById("fromDate").value;
    let to = document.getElementById("toDate").value;

    fetch(`get_trend.php?from=${from}&to=${to}`)
    .then(res => res.json())
    .then(data => {

        if(lineChart) lineChart.destroy();

        lineChart = new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Itineraries',
                    data: data.values
                }]
            }
        });
    });
}

loadTrend();

// ================= USER ACTIVITY =================
var userLabels = [];
var userData = [];

<?php
$res = $conn->query("
SELECT users.name, COUNT(itinerary.id) as total
FROM users
LEFT JOIN itinerary ON users.user_id = itinerary.user_id
WHERE users.role='tourist'
GROUP BY users.user_id
");

while($row = $res->fetch_assoc()){
    echo "userLabels.push('".$row['name']."');";
    echo "userData.push(".$row['total'].");";
}
?>

new Chart(document.getElementById('userChart'), {
    type: 'bar',
    data: {
        labels: userLabels,
        datasets: [{
            label: 'Itineraries',
            data: userData
        }]
    }
});

// ================= COMPARISON =================
var currentMonth = 0;
var lastMonth = 0;

<?php
$current = $conn->query("
SELECT COUNT(*) as total 
FROM itinerary 
WHERE MONTH(Created_Date)=MONTH(CURDATE())
AND YEAR(Created_Date)=YEAR(CURDATE())
")->fetch_assoc();

$last = $conn->query("
SELECT COUNT(*) as total 
FROM itinerary 
WHERE MONTH(Created_Date)=MONTH(CURDATE()-INTERVAL 1 MONTH)
AND YEAR(Created_Date)=YEAR(CURDATE()-INTERVAL 1 MONTH)
")->fetch_assoc();

echo "currentMonth=".$current['total'].";";
echo "lastMonth=".$last['total'].";";
?>

new Chart(document.getElementById('compareChart'), {
    type: 'bar',
    data: {
        labels: ['Last Month', 'This Month'],
        datasets: [{
            label: 'Itineraries',
            data: [lastMonth, currentMonth]
        }]
    }
});

// ================= MAP =================
var map = L.map('map').setView([7.8731, 80.7718], 8);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

<?php
$res = $conn->query("SELECT name, latitude, longitude, popularity FROM attractions");

while($row = $res->fetch_assoc()){
    if($row['latitude'] && $row['longitude']){
        echo "
        L.marker([".$row['latitude'].", ".$row['longitude']."])
        .addTo(map)
        .bindPopup('".$row['name']."<br>Popularity: ".$row['popularity']."');
        ";
    }
}
?>

// ================= PDF EXPORT =================
function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    doc.text("Analytics Report", 10, 10);
    doc.text("Generated: " + new Date().toLocaleString(), 10, 20);

    doc.text("This report summarizes system analytics.", 10, 40);

    doc.save("analytics.pdf");
}

</script>

</body>
</html>
