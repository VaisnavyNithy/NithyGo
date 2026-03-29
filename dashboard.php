<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role']!='tourist') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

/* Categories */
$catRes = $conn->query("SELECT category, COUNT(*) as count FROM attractions GROUP BY category");

/* Attractions with avg_rating */
$attrRes = $conn->query("
SELECT a.*,
IFNULL(
    (SELECT AVG(rating) 
     FROM feedback f 
     WHERE f.attraction_id = a.attraction_id), 0
) as avg_rating
FROM attractions a
");

/* Itinerary */
$itRes = $conn->query("
SELECT i.*, a.*
FROM itinerary i
JOIN attractions a ON i.attraction_id=a.attraction_id
WHERE i.user_id=$user_id
ORDER BY i.position ASC
");

$itinerary=[];
while($row=$itRes->fetch_assoc()){
    $itinerary[]=$row;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Tourist Dashboard</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
body{margin:0;font-family:Arial;background:#f4f6f9;}
.navbar{background:#1e2a38;color:white;padding:12px;display:flex;justify-content:space-between;}
.container{padding:15px;margin-right:330px;}
.box{background:white;padding:15px;border-radius:10px;margin-bottom:20px;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px;}
.card{background:white;border-radius:10px;padding:10px;position:relative;}
.badge{position:absolute;top:8px;right:8px;background:red;color:white;font-size:12px;padding:3px 6px;border-radius:5px;}
.sidebar{position:fixed;right:0;top:55px;width:320px;height:100%;background:white;padding:10px;overflow:auto;}

.item{
background:#ddd;
margin:5px;
padding:5px;
display:flex;
justify-content:space-between;
align-items:center;
cursor:grab;
}

.item.dragging{opacity:0.5;}

.category-box{display:inline-block;padding:8px;margin:5px;border-radius:8px;color:white;}
.color-0{background:#3498db;}
.color-1{background:#e67e22;}
.color-2{background:#2ecc71;}
.color-3{background:#9b59b6;}
.color-4{background:#e74c3c;}
</style>
</head>

<body>

<div class="navbar">
<div>🌍 NithyGo Travel Planner</div>
<div>👤 <?php echo $user_name; ?></div>
 <a href="logout.php" style="color:white;text-decoration:none;margin-left:10px;">
Logout
</a>
</div>

<div class="container">

<div class="box">
<h3>Categories</h3>
<?php $i=0; while($c=$catRes->fetch_assoc()){ ?>
<div class="category-box color-<?php echo $i%5; ?>">
<?php echo $c['category']." (".$c['count'].")"; ?>
</div>
<?php $i++; } ?>
</div>

<div class="box">
<input type="text" id="search" placeholder="Search" onkeyup="filterAll()">

<select id="categoryFilter" onchange="filterAll()">
<option value="">All</option>
<?php
$cat2=$conn->query("SELECT category FROM attractions GROUP BY category");
while($c=$cat2->fetch_assoc()){
echo "<option>".$c['category']."</option>";
}
?>
</select>
</div>

<div class="box">
<h3>Attractions</h3>

<div class="grid">
<?php while($row=$attrRes->fetch_assoc()){ ?>

<div class="card attraction <?php echo $row['category']; ?>"
data-name="<?php echo strtolower($row['name']); ?>"
data-category="<?php echo $row['category']; ?>"
data-lat="<?php echo $row['latitude']; ?>"
data-lng="<?php echo $row['longitude']; ?>">

<?php if($row['popularity'] > 50){ ?>
<span class="badge">🔥 Popular</span>
<?php } ?>

<img src="uploads/<?php echo $row['image_url']; ?>" 
style="width:100%;height:120px;object-fit:cover;border-radius:8px;">

<h4><?php echo $row['name']; ?></h4>
<h5><?php echo $row['category'];?></h5>

<p>⭐ <?php echo round($row['avg_rating'],1); ?>/5</p>

<p>⏱ <?php echo $row['suggested_duration'] ?? 60; ?> Hours</p>

<button onclick="addPlace(
<?php echo $row['attraction_id']; ?>,
'<?php echo $row['name']; ?>',
'<?php echo $row['category']; ?>',
<?php echo $row['latitude']; ?>,
<?php echo $row['longitude']; ?>
)">Add</button>

<div style="margin-top:5px;">

<select id="rating_<?php echo $row['attraction_id']; ?>">
    <option value="">Rate</option>
    <option value="5">5</option>
    <option value="4">4</option>
    <option value="3">3</option>
    <option value="2">2</option>
    <option value="1">1</option>
</select>

<textarea 
id="comment_<?php echo $row['attraction_id']; ?>" 
placeholder="Write a comment..." 
style="width:100%;margin-top:5px;">
</textarea>

<button 
style="margin-top:5px;"
onclick="submitFeedback(<?php echo $row['attraction_id']; ?>)">
Submit
</button>

</div>

</div>

<?php } ?>
</div>
</div>

</div>

<div class="sidebar">

<div id="pdfContent">
<h3>Itinerary</h3>
<div id="list"></div>
<div id="stats"></div>
</div>

<button onclick="optimize()">Optimize</button>
<button onclick="clearIt()">Clear</button>
<button onclick="submitIt()">Save</button>
<button onclick="share()">Share</button>
<button onclick="exportPDF()">Export PDF</button>

<div id="recommend"></div>

<div id="map" style="height:200px;"></div>

</div>

<script>

let itinerary = <?php echo json_encode($itinerary); ?>;
let userLocation = null;

let map = L.map('map').setView([7.8,80.7],7);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

let polylineLayer = null;

const speeds = { tuk:25, car:50, bus:35, train:60 };

if(navigator.geolocation){
    navigator.geolocation.getCurrentPosition(pos=>{
        userLocation = {
            lat: pos.coords.latitude,
            lng: pos.coords.longitude
        };

        L.marker([userLocation.lat,userLocation.lng]).addTo(map)
        .bindPopup("You").openPopup();

        calculateStats();
        recommendPlaces();
    });
}

function submitFeedback(attraction_id){

    let rating = document.getElementById("rating_" + attraction_id).value;
    let comment = document.getElementById("comment_" + attraction_id).value;

    if(!rating){
        alert("Please select a rating");
        return;
    }

    fetch("submit_feedback.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({
            attraction_id: attraction_id,
            rating: rating,
            comment: comment
        })
    })
    .then(res => res.text())
    .then(data => {
        alert("Feedback submitted!");
        document.getElementById("comment_" + attraction_id).value = "";
    });
}

function distance(a,b){
    function rad(x){return x*Math.PI/180;}
    let R=6371;
    let dLat=rad(b.lat-a.lat);
    let dLon=rad(b.lng-a.lng);
    let x=Math.sin(dLat/2)**2 +
        Math.cos(rad(a.lat))*Math.cos(rad(b.lat))*Math.sin(dLon/2)**2;
    return 2*R*Math.atan2(Math.sqrt(x),Math.sqrt(1-x));
}

function calculateStats(){

    let totalDistance=0;
    let t={car:0,tuk:0,bus:0,train:0};

    let prev=userLocation;

    for(let i=0;i<itinerary.length;i++){

        if(prev){
            let d=distance(prev,{
                lat:itinerary[i].latitude,
                lng:itinerary[i].longitude
            });

            totalDistance+=d;

            t.car+=d/speeds.car;
            t.tuk+=d/speeds.tuk;
            t.bus+=d/speeds.bus;
            t.train+=d/speeds.train;
        }

        prev={lat:itinerary[i].latitude,lng:itinerary[i].longitude};
    }

    document.getElementById("stats").innerHTML=`
        <b>Total Distance:</b> ${totalDistance.toFixed(2)} km<br>
        🚗 Car: ${(t.car*60).toFixed(0)} mins<br>
        🛺 Tuk: ${(t.tuk*60).toFixed(0)} mins<br>
        🚌 Bus: ${(t.bus*60).toFixed(0)} mins<br>
        🚆 Train: ${(t.train*60).toFixed(0)} mins
    `;
}

function showDynamicRecommendations(index){

    let selected = itinerary[index];
    if(!selected) return;

    let recs=[];

    document.querySelectorAll(".attraction").forEach(el=>{

        let name = el.querySelector("h4").innerText;
        let cat = el.dataset.category;

        let lat = parseFloat(el.dataset.lat);
        let lng = parseFloat(el.dataset.lng);

        let d = distance(
            {lat:selected.latitude, lng:selected.longitude},
            {lat:lat, lng:lng}
        );

        let categoryScore = (cat === selected.category) ? 20 : 0;
        let proximityScore = (1/(d+1))*50;

        let score = proximityScore + categoryScore;

        recs.push({name,cat,d,score});
    });

    recs.sort((a,b)=>b.score-a.score);

    let html = `<h4>Near "${selected.name}"</h4>`;

    recs.slice(0,3).forEach(r=>{
        html += `
        <div class="item">
            ${r.name}<br>
            <small>${r.cat} | ${r.d.toFixed(2)} km</small>
        </div>`;
    });

    document.getElementById("recommend").innerHTML = html;
}

function render(){

    let list=document.getElementById("list");
    list.innerHTML="";
    let coords=[];

    itinerary.forEach((i,index)=>{

        let div=document.createElement("div");
        div.className="item";
        div.draggable=true;

       div.innerHTML=`
            <div onclick="showDynamicRecommendations(${index})" style="cursor:pointer;">
                ${i.name}
            </div>
            <div>
                <button onclick="moveUp(${index})">⬆</button>
                <button onclick="moveDown(${index})">⬇</button>
                <button onclick="removeItem(${index})">X</button>
            </div>
        `;

        list.appendChild(div);

        coords.push([i.latitude,i.longitude]);
    });

    if(polylineLayer){
        map.removeLayer(polylineLayer);
    }

    if(coords.length>1){
        polylineLayer = L.polyline(coords).addTo(map);
    }

    calculateStats();
    recommendPlaces();
}

function moveUp(index){
    if(index<=0) return;
    [itinerary[index-1],itinerary[index]]=[itinerary[index],itinerary[index-1]];
    render();
}

function moveDown(index){
    if(index>=itinerary.length-1) return;
    [itinerary[index+1],itinerary[index]]=[itinerary[index],itinerary[index+1]];
    render();
}

function addPlace(id,name,cat,lat,lng){
    itinerary.push({attraction_id:id,name:name,category:cat,latitude:lat,longitude:lng});
    fetch("add_itinerary.php?id="+id);
    render();
}

function removeItem(i){
    itinerary.splice(i,1);
    render();
}

function clearIt(){
    fetch("clear_itinerary.php").then(()=>{
        itinerary=[];
        render();
    });
}

function optimize(){
    if(!userLocation) return;

    let optimized=[];
    let remaining=[...itinerary];
    let current=userLocation;

    while(remaining.length){
        let nearestIndex=0;
        let min=Infinity;

        for(let i=0;i<remaining.length;i++){
            let d=distance(current,{
                lat:remaining[i].latitude,
                lng:remaining[i].longitude
            });

            if(d<min){
                min=d;
                nearestIndex=i;
            }
        }

        let next=remaining.splice(nearestIndex,1)[0];
        optimized.push(next);

        current={lat:next.latitude,lng:next.longitude};
    }

    itinerary=optimized;
    render();
}

function submitIt(){
    let data=itinerary.map((i,index)=>({id:i.attraction_id,position:index}));

    fetch("save_itinerary.php",{
        method:"POST",
        headers:{"Content-Type":"application/json"},
        body:JSON.stringify(data)
    }).then(()=>alert("Saved"));
}

function share(){
    let link=window.location.origin+"/share_itinerary.php?user=<?php echo $user_id; ?>";
    navigator.clipboard.writeText(link);
    alert("Copied");
}

function filterAll(){
    let text=document.getElementById("search").value.toLowerCase();
    let cat=document.getElementById("categoryFilter").value;

    document.querySelectorAll(".attraction").forEach(el=>{
        let name=el.dataset.name;
        let category=el.dataset.category;

        el.style.display=(name.includes(text)&&(!cat||category===cat))?"block":"none";
    });
}

function recommendPlaces(){

    if(!userLocation) return;

    let recs=[];

    document.querySelectorAll(".attraction").forEach(el=>{

        let name=el.querySelector("h4").innerText;
        let cat=el.dataset.category;

        let lat = parseFloat(el.dataset.lat);
        let lng = parseFloat(el.dataset.lng);

        let d=distance(userLocation,{lat:lat,lng:lng});

        let score=(1/(d+1))*50;

        recs.push({name,cat,d,score});
    });

    recs.sort((a,b)=>b.score-a.score);

    let html="<h4>Recommendations</h4>";
    recs.slice(0,5).forEach(r=>{
        html+=`<div class="item">
        ${r.name}<br>
        <small>${r.cat} | ${r.d.toFixed(2)} km</small>
        </div>`;
    });

    document.getElementById("recommend").innerHTML=html;
}

async function exportPDF(){

    const { jsPDF } = window.jspdf;
    let pdf = new jsPDF('p','mm','a4');

    let content = document.getElementById("pdfContent");
    let mapElement = document.getElementById("map");

    const canvas1 = await html2canvas(content);
    const img1 = canvas1.toDataURL("image/png");

    let width = pdf.internal.pageSize.getWidth();
    let height = canvas1.height * width / canvas1.width;

    pdf.addImage(img1,'PNG',0,10,width,height);

    pdf.addPage();

    const canvas2 = await html2canvas(mapElement);
    const img2 = canvas2.toDataURL("image/png");

    let mapHeight = canvas2.height * width / canvas2.width;

    pdf.addImage(img2,'PNG',0,10,width,mapHeight);

    pdf.save("itinerary.pdf");
}

render();

</script>

</body>
</html>
