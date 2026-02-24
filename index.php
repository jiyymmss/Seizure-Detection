<?php
session_start();
include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($id, $db_password, $role);

    if ($stmt->fetch()) {
        if ($password === $db_password) {
            // ✅ Store ID in session so you can use it anywhere
            $_SESSION["loggedin"] = true;
            $_SESSION["user_id"] = $id; // <-- Added line
            $_SESSION["username"] = $username;
            $_SESSION["role"] = $role;

            if ($role === 'admin') {
                header("Location: admin_manage_users.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "User not found.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(120deg, #89f7fe, #66a6ff);
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            background: white;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 350px;
        }
        .login-container h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }
        .login-container input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            transition: 0.3s;
        }
        .login-container input:focus {
            border-color: #66a6ff;
            box-shadow: 0 0 8px rgba(102,166,255,0.4);
        }
        .login-container button {
            width: 100%;
            padding: 12px;
            background: #66a6ff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
        }
        .login-container button:hover {
            background: #4a90e2;
        }
        .login-container p {
            text-align: center;
            font-size: 14px;
        }
        .login-container a {
            color: #4a90e2;
            text-decoration: none;
        }
        .login-container a:hover {
            text-decoration: underline;
        }
        .error {
            color: red;
            font-size: 13px;
            text-align: center;
            margin-bottom: 10px;
        }
        .success {
            color: green;
            font-size: 13px;
            text-align: center;
            margin-bottom: 10px;
        }

        @media (max-width: 600px) {
            .login-container {
                padding: 40px 30px;
                max-width: 90%;
                font-size: 16px;
            }
            .login-container input,
            .login-container button {
                padding: 14px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <?php
        if ($message) {
            if (strpos($message, 'successfully') !== false) {
                echo "<div class='success'>$message</div>";
            } else {
                echo "<div class='error'>$message</div>";
            }
        }
        ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <p><a href="register.php">Create Account</a></p>
    </div>
</body>
</html>
