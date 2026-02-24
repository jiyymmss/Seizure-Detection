<?php
include 'db.php';

$_POST = array_merge($_POST, $_GET);

$user_id     = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
$heartbeat   = isset($_POST['heartbeat']) && $_POST['heartbeat'] !== '' ? (int) $_POST['heartbeat'] : null;
$breathing   = isset($_POST['breathing']) && $_POST['breathing'] !== '' ? (int) $_POST['breathing'] : null;
$speed       = isset($_POST['speed']) && $_POST['speed'] !== '' ? (float) $_POST['speed'] : null;
$temperature = isset($_POST['temperature']) && $_POST['temperature'] !== '' ? (float) $_POST['temperature'] : null;
$latitude    = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
$longitude   = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo "ERROR: User ID does not exist.";
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Ensure all nulls are handled
foreach (['heartbeat','breathing','speed','temperature','latitude','longitude'] as $var) {
    if (${$var} === null) {
        ${$var} = null;
    }
}

// Insert data
$sql = "INSERT INTO sensor_data (user_id, heart_bpm, breathing, tick_speed, body_temp, latitude, longitude) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "iiidddd",
    $user_id,
    $heartbeat,
    $breathing,
    $speed,
    $temperature,
    $latitude,
    $longitude
);

if ($stmt->execute()) {
    echo "OK: Data inserted";

    // Check for alerts
    $stmt2 = $conn->prepare("SELECT mobile_number FROM mobile_api_settings WHERE user_id = ?");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($row = $result2->fetch_assoc()) {
        $phone  = $row['mobile_number'];
       

        if (($heartbeat !== null && $heartbeat > 120) || 
            ($breathing !== null && $breathing > 20) ||  // alert for high breathing rate
            ($speed !== null && $speed > 15)) {

            $message = "ALERT! Possible Seizure Detected! Check dashboard.";

            $apiKey = "2ba79fec8270b921f47270b9e6792463-acac00af-3e6e-4d0e-962d-ced41d42381c";
            $baseUrl = "https://nd8182.api.infobip.com"; // example: https://abcd123.api.infobip.com

            $data = [
                "messages" => [
                    [
                        "from" => "HealthSys",
                        "destinations" => [
                            ["to" => $phone]
                        ],
                        "text" => $message
                    ]
                ]
            ];

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $baseUrl . "/sms/2/text/advanced");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: App " . $apiKey,
                "Content-Type: application/json",
                "Accept: application/json"
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                error_log("Infobip SMS error: " . curl_error($ch));
            } else {
                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($httpcode != 200) {
                    error_log("Infobip API returned status $httpcode. Response: " . $response);
                }
            }

            curl_close($ch);

        }
    }
    $stmt2->close();

} else {
    echo "ERROR: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
