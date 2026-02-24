<?php
session_start();
require "db.php";

// Must be logged in
if (!isset($_SESSION["user_id"])) {
    echo "not_logged_in";
    exit;
}

// Check POST data
if (!isset($_POST["bpmLimit"]) || !isset($_POST["tickLimit"])) {
    echo "missing_data";
    exit;
}

$bpm = (int) $_POST["bpmLimit"];
$tick = (float) $_POST["tickLimit"];

$stmt = $conn->prepare("UPDATE users SET bpm_limit=?, tick_limit=? WHERE id=?");
$stmt->bind_param("idi", $bpm, $tick, $_SESSION["user_id"]);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}

$stmt->close();
$conn->close();
?>
