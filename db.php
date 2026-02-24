<?php
$servername = "localhost"; // change if needed
$username = "root";
$password = "";
$dbname = "tourette_watch";

// Connect to DB
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "DB connection failed"]));
}
?>