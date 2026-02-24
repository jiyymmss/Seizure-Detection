<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Health & Location Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

    <style>
        /* Global Style */
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            background: #f8f9fb;
            color: #333;
        }

        /* Navbar */
        nav {
            background: linear-gradient(90deg, #4cafef, #007bff);
            padding: 15px 20px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        nav .brand {
            font-weight: bold;
            font-size: 1.4em;
            letter-spacing: 0.5px;
        }
        nav .right {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        nav a {
            background: rgba(255, 255, 255, 0.15);
            padding: 6px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            transition: 0.3s ease;
        }
        nav a:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Cards Container */
        #stats {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            padding: 20px;
            gap: 20px;
        }

        /* Cards */
        .card {
            flex: 1;
            min-width: 200px;
            max-width: 280px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .card h3 {
            margin-bottom: 10px;
            font-size: 1.1em;
            font-weight: 600;
            color: #555;
        }
        .value {
            font-size: 2em;
            font-weight: bold;
        }

        /* Color-coded Cards */
        #cardBpm {
            border-top: 5px solid #ff4d4d;
        }
        #cardTick {
            border-top: 5px solid #ff9900;
        }
        #cardTemp {
            border-top: 5px solid #4caf50;
        }

        /* Map */
        #map {
            height: 400px;
            margin: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        /* Alert Flash */
        .alert {
            animation: flash 1s infinite alternate;
        }
        @keyframes flash {
            from { background-color: white; }
            to { background-color: #ffe6e6; }
        }
    </style>
</head>
<body>

<nav>
    <div class="brand">Seizure Monitoring</div>
    <div class="right">
        <div class="dropdown">
            <button class="dropbtn">⚙ Settings ▼</button>
            <div class="dropdown-content">
                <a href="manage_mobile_api.php" class="settings-link">📱 Manage Mobile</a>
                <a href="#" id="editLimitBtn" class="settings-link">📏 Edit Limit</a>

            </div>
        </div>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
        <a href="logout.php">Logout</a>
    </div>
</nav>

 <style>
        /* Navbar */
        nav {
            background: linear-gradient(90deg, #4cafef, #007bff);
            padding: 15px 20px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        nav .brand {
            font-weight: bold;
            font-size: 1.4em;
            letter-spacing: 0.5px;
        }
        nav .right {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        nav a {
            text-decoration: none;
            color: white;
            transition: 0.3s ease;
        }
        nav a:hover {
            opacity: 0.85;
        }

        /* Dropdown */
        .dropdown {
            position: relative;
            display: inline-block;
        }
        .dropbtn {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        .dropbtn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 240px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0px 4px 12px rgba(0,0,0,0.15);
            z-index: 1;
        }
        .dropdown-content .settings-link {
            display: block;
            padding: 12px 16px;
            color: #333;
            font-size: 14px;
            transition: background 0.3s ease, padding-left 0.3s ease;
        }
        .dropdown-content .settings-link:hover {
            background-color: #f1f5ff;
            padding-left: 20px;
        }
        .dropdown:hover .dropdown-content {
            display: block;
        }

        /* Page content */
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 500px; 
            margin: 50px auto; 
            background: white; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2 { margin-top: 0; color: #333; }
        input {
            width: 100%; 
            padding: 10px; 
            margin: 8px 0 15px; 
            border: 1px solid #ccc; 
            border-radius: 6px;
        }
        button {
            padding: 10px 15px; 
            background: #007bff; 
            color: white; 
            border: none; 
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover { background: #0056b3; }
        .msg { color: green; margin-bottom: 10px; }
    </style>


<div id="stats">
    <div class="card" id="cardBpm">
        <h3>Heart BPM</h3>
        <p class="value" id="heartBpm">--</p>
    </div>
    <div class="card" id="cardBreath" style="border-top:5px solid #9c27b0;">
    <h3>Breathing Rate</h3>
    <p class="value" id="breathRate">--</p>
    </div>

    <div class="card" id="cardTick">
        <h3>Movement Speed</h3>
        <p class="value" id="tickSpeed">--</p>
    </div>
    <div class="card" id="cardTemp">
        <h3>Body Temp</h3>
        <p class="value" id="bodyTemp">--</p>
    </div>
</div>

<div id="map"></div>

<audio id="alertSound" src="beep.mp3" preload="auto"></audio>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
let map = L.map('map').setView([0, 0], 2);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([0, 0]).addTo(map);
let bpmHistory = [], tickHistory = [];
let alertActive = false, beepInterval = null;

function animateValue(id, start, end) {
    let obj = document.getElementById(id);
    let startTime = null;

    function step(timestamp) {
        if (!startTime) startTime = timestamp;
        let progress = Math.min((timestamp - startTime) / 500, 1);
        let value = start + (end - start) * progress;

        if (id === 'bodyTemp') {
            obj.innerText = value.toFixed(1) + ' °C';
        } 
        else if (id === 'tickSpeed') {
            obj.innerText = value.toFixed(2) + ' speed/s';
        } 
        else if (id === 'breathRate') {   
            obj.innerText = Math.round(value) + ' /min';
        } 
        else {
            obj.innerText = Math.round(value) + ' BPM'; // heart rate
        }

        if (progress < 1) requestAnimationFrame(step);
    }

    requestAnimationFrame(step);
}


function startBeep() {
    let sound = document.getElementById('alertSound');
    sound.play();
    beepInterval = setInterval(() => {
        sound.currentTime = 0;
        sound.play();
    }, 2000);

    // Send SMS alert
    fetch('send_sms.php')
        .then(res => res.text())
        .then(txt => console.log('SMS sent:', txt))
        .catch(err => console.error('SMS error:', err));
}

function stopBeep() {
    clearInterval(beepInterval);
    beepInterval = null;
}

function checkAlert() {
    if (bpmHistory.length < 5 || tickHistory.length < 5) return false;
    let bpmRising = bpmHistory.every((val, i, arr) => i === 0 || val > arr[i - 1]);
    let tickRising = tickHistory.every((val, i, arr) => i === 0 || val > arr[i - 1]);

    if (bpmRising && tickRising) {
        document.getElementById('cardBpm').classList.add('alert');
        document.getElementById('cardTick').classList.add('alert');
        if (!alertActive) { alertActive = true; startBeep(); }
    } else {
        document.getElementById('cardBpm').classList.remove('alert');
        document.getElementById('cardTick').classList.remove('alert');
        if (alertActive) { stopBeep(); alertActive = false; }
    }
}
async function fetchData() {
    try {
        let res = await fetch('get_data.php');
        let data = await res.json();
        console.log(data);

        if (!data.error) {
            // Heart BPM
            let currentBpm = parseInt(document.getElementById('heartBpm').innerText) || 0;
            let newBpm = Number(data.heart_bpm) || 0;
            animateValue('heartBpm', currentBpm, newBpm);
            bpmHistory.push(newBpm);
            if (bpmHistory.length > 5) bpmHistory.shift();

            // Breathing Rate
            let currentBreath = parseInt(document.getElementById('breathRate').innerText) || 0;
            let newBreath = Number(data.breathing) || 0;
            animateValue('breathRate', currentBreath, newBreath);

            // Tick Speed
            let currentTick = parseFloat(document.getElementById('tickSpeed').innerText) || 0;
            let newTick = Number(data.tick_speed) || 0;
            animateValue('tickSpeed', currentTick, newTick);
            tickHistory.push(newTick);
            if (tickHistory.length > 5) tickHistory.shift();

            // Body Temperature
            let currentTemp = parseFloat(document.getElementById('bodyTemp').innerText) || 0;
            let newTemp = Number(data.body_temp) || 0;
            animateValue('bodyTemp', currentTemp, newTemp);

            // GPS
            if (data.latitude && data.longitude) {
                let lat = parseFloat(data.latitude);
                let lon = parseFloat(data.longitude);
                marker.setLatLng([lat, lon]);
                map.setView([lat, lon], 15);
            }

            checkAlert();
        }
    } catch (err) {
        console.error('Error fetching data:', err);
    }
}

fetchData();
setInterval(fetchData, 5000);
</script>
<script>
document.getElementById("editLimitBtn").onclick = function() {
    document.getElementById("limitModal").style.display = "block";
    fetch('get_limit.php')
        .then(res => res.json())
        .then(limit => {
            document.getElementById('bpmLimit').value = limit.bpm;
            document.getElementById('tickLimit').value = limit.tick;
        });
};

document.querySelector(".close").onclick = function() {
    document.getElementById("limitModal").style.display = "none";
};

window.onclick = function(event) {
    if (event.target == document.getElementById("limitModal")) {
        document.getElementById("limitModal").style.display = "none";
    }
};
</script>

<!-- Edit Limit Modal -->
<div id="limitModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Edit Trigger Limit</h2>
        <form id="limitForm">
            <label for="bpmLimit">BPM Limit:</label>
            <input type="number" id="bpmLimit" name="bpmLimit" required>
            <label for="tickLimit">Seizure Limit:</label>
            <input type="number" id="tickLimit" name="tickLimit" step="0.01" required>
            <button type="submit">Save</button>
        </form>
        <p id="limitMsg" style="color:green; display:none;">Saved!</p>
    </div>
</div>

<script>
document.getElementById("limitForm").onsubmit = function(e) {
    e.preventDefault();
    fetch('save_limit.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.text())
    .then(resp => {
        if (resp.trim() === "success") {
            document.getElementById("limitMsg").style.display = "block";
            setTimeout(() => {
                document.getElementById("limitModal").style.display = "none";
                document.getElementById("limitMsg").style.display = "none";
            }, 1000);
        } else {
            alert("Failed to save: " + resp);
        }
    });
};
</script>

<style>
.modal {
    display: none; 
    position: fixed; 
    z-index: 1000; 
    left: 0; top: 0; 
    width: 100%; height: 100%;
    background-color: rgba(0,0,0,0.5);
}
.modal-content {
    background: white; 
    margin: 10% auto; 
    padding: 20px; 
    border-radius: 10px; 
    width: 300px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}
.close {
    float: right; 
    font-size: 22px; 
    cursor: pointer;
}
</style>
</body>
</html>
