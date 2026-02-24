<?php
session_start();
require "db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit;
}

$stmt = $conn->prepare("SELECT bpm_limit, tick_limit FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$stmt->bind_result($bpm, $tick);
$stmt->fetch();
$stmt->close();

echo json_encode([
    "bpm"  => $bpm,
    "tick" => $tick
]);
