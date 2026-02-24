<?php
session_start();
$_SESSION = array();
session_destroy();

// Prevent back navigation after logout
header("Location: index.php");
exit;
?>