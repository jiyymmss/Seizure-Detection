<?php
session_start();
require "db.php";

// Ensure the user is logged in
if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

// Fetch the latest BPM and Tick Speed from vitals_data for this user
$stmt = $conn->prepare("
    SELECT bpm, tick_speed 
    FROM vitals_data 
    WHERE user_id = ? 
    ORDER BY timestamp DESC 
    LIMIT 1
");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$stmt->bind_result($bpm, $tick);
$stmt->fetch();
$stmt->close();

// Return the latest values
echo json_encode([
    "bpm"  => $bpm,
    "tick" => $tick
]);
?>
