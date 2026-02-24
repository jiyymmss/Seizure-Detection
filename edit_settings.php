<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'admin') {
    header("Location: index.php");
    exit;
}
include 'db.php';

$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mobile = trim($_POST['mobile']);
    $api_key = trim($_POST['api_key']);

    $stmt = $conn->prepare("UPDATE system_settings SET mobile_number=?, api_key=? WHERE id=1");
    $stmt->bind_param("ss", $mobile, $api_key);
    if ($stmt->execute()) {
        $message = "Settings updated successfully!";
    } else {
        $message = "Error updating settings.";
    }
    $stmt->close();
}

$res = $conn->query("SELECT mobile_number, api_key FROM system_settings WHERE id=1");
$row = $res->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Mobile Number & API Key</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; }
        .container {
            max-width: 500px; margin: 50px auto; background: white; padding: 25px; 
            border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2 { margin-top: 0; color: #333; }
        input {
            width: 100%; padding: 10px; margin: 8px 0 15px; border: 1px solid #ccc; border-radius: 6px;
        }
        button {
            padding: 10px 15px; background: #007bff; color: white; border: none; border-radius: 6px;
            cursor: pointer;
        }
        button:hover { background: #0056b3; }
        .msg { color: green; margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit Mobile Number & API Key</h2>
    <?php if($message) echo "<div class='msg'>$message</div>"; ?>
    <form method="POST">
        <label>Mobile Number</label>
        <input type="text" name="mobile" value="<?= htmlspecialchars($row['mobile_number']) ?>" required>
        <label>API Key</label>
        <input type="text" name="api_key" value="<?= htmlspecialchars($row['api_key']) ?>" required>
        <button type="submit">Save Changes</button>
    </form>
</div>
</body>
</html>
