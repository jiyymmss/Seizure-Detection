<?php
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'admin') {
    header("Location: index.php");
    exit;
}

include 'db.php';

// Fetch users for dropdown
$users_result = $conn->query("SELECT id, username FROM users");

// Default filter values
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$sql = "SELECT s.id, u.username, s.heart_bpm, s.tick_speed, s.body_temp, s.breathing, s.latitude, s.longitude, s.timestamp
        FROM sensor_data s
        JOIN users u ON s.user_id = u.id
        WHERE 1=1";


$params = [];
$types  = "";

// Filter by user
if ($user_id !== '') {
    $sql .= " AND s.user_id = ?";
    $params[] = (int)$user_id; // force int
    $types .= "i";
}

// Filter by date range
if (!empty($start_date) && !empty($end_date)) {
    $sql .= " AND s.timestamp BETWEEN ? AND ?";
    $params[] = $start_date . ":00";
    $params[] = $end_date . ":00";
    $types .= "ss";
}

$sql .= " ORDER BY s.timestamp DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>View History</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <style> 
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
        }
        .navbar {
            background: #333;
            padding: 15px;
            display: flex;
            justify-content: space-between;
        }
        .navbar a {
            color: white;
            margin-right: 15px;
            text-decoration: none;
        }
        .container {
            max-width: 1100px;
            margin: 20px auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        select, input, button {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>View User History</h2>
    <form method="GET">
        <select name="user_id">
            <option value="">Select User</option>
            <?php while ($row = $users_result->fetch_assoc()): ?>
                <option value="<?= $row['id'] ?>" <?= ($row['id'] == $user_id) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['username']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <input type="datetime-local" name="start_date" value="<?= $start_date ?>">
        <input type="datetime-local" name="end_date" value="<?= $end_date ?>">
        <button type="submit">Filter</button>
    </form>

    <table id="historyTable" class="display">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Heart BPM</th>
                <th>Breathing Rate</th> 
                <th>Seizure</th>
                <th>Body Temp</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Timestamp</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= $row['heart_bpm'] ?></td>
                    <td><?= $row['breathing'] ?></td> <!-- new -->
                    <td><?= $row['tick_speed'] ?></td>
                    <td><?= $row['body_temp'] ?></td>
                    <td><?= $row['latitude'] ?></td>
                    <td><?= $row['longitude'] ?></td>
                    <td><?= $row['timestamp'] ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>

    </table>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function() {
    $('#historyTable').DataTable({
        "pageLength": 10
    });
});
</script>

</body>
</html>
