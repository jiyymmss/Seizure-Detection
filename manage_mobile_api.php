<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

include 'db.php';

$user_id = $_SESSION['user_id'];

// Fetch existing mobile number
$stmt = $conn->prepare("SELECT mobile_number FROM mobile_api_settings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile_number = trim($_POST['mobile_number']);

    if ($data) {
        $stmt = $conn->prepare("UPDATE mobile_api_settings SET mobile_number = ? WHERE user_id = ?");
        $stmt->bind_param("si", $mobile_number, $user_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO mobile_api_settings (user_id, mobile_number) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $mobile_number);
    }

    if ($stmt->execute()) {
        header("Location: dashboard.php");
        exit;
    } else {
        $msg = "Error: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Mobile Number</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f4f4f4; 
            padding: 20px; 
        }

        .container { 
            position: relative;
            max-width: 500px; 
            margin: auto; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            text-decoration: none;
            font-size: 20px;
            color: #888;
            font-weight: bold;
        }

        .close-btn:hover {
            color: red;
        }

        input { 
            width: 100%; 
            padding: 10px; 
            margin: 10px 0; 
        }

        button { 
            background: #4CAF50; 
            color: white; 
            padding: 10px; 
            border: none; 
            cursor: pointer; 
            width: 100%; 
        }

        button:hover { 
            background: #45a049; 
        }

        .error { 
            color: red; 
        }
    </style>
</head>
<body>

<div class="container">

    <!-- X Exit Button -->
    <a href="dashboard.php" class="close-btn">✖</a>

    <h2>Manage Mobile Number</h2>

    <?php if (isset($msg)): ?>
        <p class="error"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Mobile Number (63)</label>
        <input type="number" 
               name="mobile_number" 
               value="<?= htmlspecialchars($data['mobile_number'] ?? '') ?>" 
               required>

        <button type="submit">
            <?= $data ? 'Update' : 'Save' ?> Number
        </button>
    </form>
</div>

</body>
</html>
