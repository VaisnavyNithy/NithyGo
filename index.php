<?php
$conn = new mysqli("localhost", "root", "", "nithy_go");

// Fetch categories
$categories = [];
$catResult = $conn->query("SELECT name FROM categories");
while($row = $catResult->fetch_assoc()) {
    $categories[] = $row;
}

// Fetch attractions
$attractions = [];
$attrResult = $conn->query("SELECT name, latitude, longitude, image_url, popularity FROM attractions");
while($row = $attrResult->fetch_assoc()) {
    $row['image_url'] = 'uploads/' . $row['image_url'];
    $attractions[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>NithyGo</title>
    <meta charset="UTF-8">

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

    <style>
        body { margin: 0; font-family: Arial; }

        .feature-cards {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; padding: 20px;
        }
        .feature-card {
            width: 220px; background: #3498db; color: white; padding: 20px;
            border-radius: 10px; text-align: center; transition: transform 0.3s, box-shadow 0.3s;
        }
        .feature-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .feature-card h3 { margin-bottom: 10px; }
        .feature-card p { font-size: 14px; }

        .navbar { background: #2c3e50; color: white; padding: 15px; display: flex; justify-content: space-between; }
        .navbar a { color: white; margin: 0 10px; text-decoration: none; }

        .hero {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/welcome.png') center/cover no-repeat;
            height: 400px; display: flex; flex-direction: column; justify-content: center; align-items: center;
            color: white; text-align: center;
        }
        .hero input { padding: 10px; width: 300px; border-radius: 5px; border: none; }

        h2 { text-align: center; margin-top: 30px; }

        .category-cards, .attraction-cards { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; padding: 20px; }

        .cat-card {
            width: 180px; padding: 20px; text-align: center; border-radius: 10px; cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s; color: white;
        }
        .cat-card:hover { transform: translateY(-5px); box-shadow: 0 7px 15px rgba(0,0,0,0.3); filter: brightness(1.1); }

        .attr-card {
            position: relative; width: 200px; height: 220px; overflow: hidden; background: #ecf0f1;
            border-radius: 10px; text-align: center; cursor: pointer; transition: transform 0.3s, box-shadow 0.3s;
        }
        .attr-card img { width: 100%; height: 130px; object-fit: cover; display: block; background: #ccc; opacity: 0; transition: opacity 0.3s ease; }
        .attr-card img.loaded { opacity: 1; }
        .attr-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

        .popular-badge {
            position: absolute; top: 10px; left: 10px; background: #e74c3c; color: white;
            padding: 5px 10px; font-size: 12px; font-weight: bold; border-radius: 5px; z-index: 2;
        }

        #map { width: 100%; height: 500px; }

        .footer { background: #2c3e50; color: white; text-align: center; padding: 15px; }

        /* ===== CHATBOT STYLES ===== */
        #chat-toggle {
            position: fixed; bottom: 30px; right: 30px;
            background: #2c3e50; color: white; border: none;
            border-radius: 50px; padding: 14px 20px; font-size: 16px;
            cursor: pointer; z-index: 9999;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            display: flex; align-items: center; gap: 8px;
            transition: background 0.3s;
        }
        #chat-toggle:hover { background: #3498db; }

        #chat-window {
            position: fixed; bottom: 90px; right: 30px;
            width: 340px; height: 480px; background: white;
            border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            display: none; flex-direction: column; z-index: 9998; overflow: hidden;
        }
        #chat-header {
            background: #2c3e50; color: white; padding: 15px 20px;
            font-weight: bold; font-size: 15px; display: flex; align-items: center; gap: 10px;
        }
        #chat-header .dot { width: 10px; height: 10px; background: #2ecc71; border-radius: 50%; display: inline-block; }
        #chat-messages { flex: 1; overflow-y: auto; padding: 15px; display: flex; flex-direction: column; gap: 10px; }

        .msg { max-width: 80%; padding: 10px 14px; border-radius: 12px; font-size: 14px; line-height: 1.4; word-wrap: break-word; }
        .msg.bot { background: #ecf0f1; color: #2c3e50; align-self: flex-start; border-bottom-left-radius: 3px; }
        .msg.user { background: #3498db; color: white; align-self: flex-end; border-bottom-right-radius: 3px; }
        .msg.typing { background: #ecf0f1; color: #999; font-style: italic; align-self: flex-start; }

        #chat-input-area { display: flex; border-top: 1px solid #eee; padding: 10px; gap: 8px; }
        #chat-input { flex: 1; border: 1px solid #ddd; border-radius: 20px; padding: 10px 15px; font-size: 14px; outline: none; }
        #chat-input:focus { border-color: #3498db; }
        #chat-send {
            background: #3498db; color: white; border: none; border-radius: 50%;
            width: 40px; height: 40px; cursor: pointer; font-size: 18px;
            display: flex; align-items: center; justify-content: center; transition: background 0.2s;
        }
        #chat-send:hover { background: #2c3e50; }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div>
        <a href="#">Home</a>
        <a href="login.html">Login</a>
        <a href="register.html">Register</a>
        <h1>NITHYGO LOCAL TOURIST DAY-VISIT PLANNER AND INFORMATION SYSTEM</h1>
    </div>
</div>

<!-- Hero -->
<div class="hero"></div>

<h2>Features of NithyGo</h2>
<div class="feature-cards">
    <div class="feature-card"><h3>Itinerary Planner</h3><p>Reorder your stops easily</p></div>
    <div class="feature-card"><h3>Distance & Time Calculation</h3><p>Know how far and how long</p></div>
    <div class="feature-card"><h3>Popularity Info</h3><p>See which places are trending</p></div>
    <div class="feature-card"><h3>Route Optimization</h3><p>Get the fastest path</p></div>
    <div class="feature-card"><h3>Suggested Time by Vehicle</h3><p>Plan your schedule smartly</p></div>
    <div class="feature-card"><h3>Ratings</h3><p>Check reviews and ratings</p></div>
    <div class="feature-card"><h3>Dynamic Recommendations</h3><p>Personalized suggestions for you</p></div>
</div>

<?php
$colors = ['#1abc9c','#e67e22','#9b59b6','#e74c3c','#3498db','#f1c40f','#2ecc71'];
?>
<h2>Categories</h2>
<div class="category-cards">
<?php $i = 0; foreach($categories as $cat): $color = $colors[$i % count($colors)]; ?>
    <div class="cat-card" style="background: <?= $color ?>;">
        <h3><?= $cat['name'] ?></h3>
    </div>
<?php $i++; endforeach; ?>
</div>

<!-- Map -->
<div id="map"></div>

<!-- Attractions -->
<h2>Popular Attractions</h2>
<div class="attraction-cards">
<?php foreach($attractions as $attr): ?>
    <div class="attr-card">
        <?php if($attr['popularity'] > 50): ?>
            <div class="popular-badge">Most Popular</div>
        <?php endif; ?>
        <img src="<?= $attr['image_url'] ?>" loading="lazy" onerror="this.src='assets/default.png';">
        <h3><?= $attr['name'] ?></h3>
    </div>
<?php endforeach; ?>
</div>

<!-- Footer -->
<div class="footer">
    <p>© 2026 NithyGo</p>
</div>

<!-- ===== CHATBOT WIDGET ===== -->
<button id="chat-toggle" onclick="toggleChat()">
    🤖 <span>NithyBot</span>
</button>

<div id="chat-window">
    <div id="chat-header">
        <span class="dot"></span> NithyBot — Your Travel Assistant
    </div>
    <div id="chat-messages">
        <div class="msg bot">👋 Hi! I'm NithyBot. Ask me anything about local attractions, day trips, or places to visit!</div>
    </div>
    <div id="chat-input-area">
        <input id="chat-input" type="text" placeholder="Ask about attractions..." onkeydown="if(event.key==='Enter') sendMessage()" />
        <button id="chat-send" onclick="sendMessage()">➤</button>
    </div>
</div>

<script>
// Map
const attractions = <?php echo json_encode($attractions); ?>;
const map = L.map('map').setView([6.9271, 79.8612], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
attractions.forEach(attr => {
    const marker = L.marker([attr.latitude, attr.longitude]).addTo(map);
    marker.bindPopup(`<b>${attr.name}</b><br><img src="${attr.image_url}" width="120">`);
});

document.querySelectorAll(".attr-card img").forEach(img => {
    img.onload = () => img.classList.add("loaded");
});

// Chatbot
function toggleChat() {
    const win = document.getElementById('chat-window');
    win.style.display = win.style.display === 'flex' ? 'none' : 'flex';
    if (win.style.display === 'flex') document.getElementById('chat-input').focus();
}

async function sendMessage() {
    const input = document.getElementById('chat-input');
    const messages = document.getElementById('chat-messages');
    const text = input.value.trim();
    if (!text) return;

    messages.innerHTML += `<div class="msg user">${escapeHtml(text)}</div>`;
    input.value = '';
    messages.scrollTop = messages.scrollHeight;

    const typingId = 'typing-' + Date.now();
    messages.innerHTML += `<div class="msg typing" id="${typingId}">NithyBot is typing...</div>`;
    messages.scrollTop = messages.scrollHeight;

    try {
        const res = await fetch('chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text })
        });
        const data = await res.json();
        document.getElementById(typingId)?.remove();
        messages.innerHTML += `<div class="msg bot">${escapeHtml(data.reply)}</div>`;
    } catch (e) {
        document.getElementById(typingId)?.remove();
        messages.innerHTML += `<div class="msg bot">⚠️ Sorry, something went wrong. Please try again.</div>`;
    }

    messages.scrollTop = messages.scrollHeight;
}

function escapeHtml(text) {
    return text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

</body>
</html>