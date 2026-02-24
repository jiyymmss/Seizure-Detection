<div class="navbar">
    <div>
        <a href="admin_manage_users.php">Manage Users</a>
        <a href="view_history.php">View History</a>
    </div>
    <div>
        <span style="color: white;">Welcome, <?= htmlspecialchars($_SESSION["username"]) ?></span>
        <a href="logout.php">Logout</a>
    </div>
</div>
