<?php
include 'db.php';

// Get latest row
$sql = "SELECT heart_bpm, tick_speed, body_temp, breathing, latitude, longitude, timestamp 
        FROM sensor_data 
        ORDER BY timestamp DESC 
        LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo json_encode($result->fetch_assoc());
} else {
    echo json_encode(["error" => "No data found"]);
}

$conn->close();
?>
