<?php
session_start();

// Check if logged in and role is admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'admin') {
    header("Location: index.php");
    exit;
}
include 'db.php';

// Add user
if (isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = $_POST['password']; // no hashing
    $role = $_POST['role'];
    $conn->query("INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')");
}

// Edit user
if (isset($_POST['edit_user'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    $conn->query("UPDATE users SET username='$username', password='$password', role='$role' WHERE id=$id");
}

// Delete user
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM users WHERE id=$id");
}

// Fetch ALL users
$users = $conn->query("SELECT * FROM users ORDER BY id ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .navbar { background: #333; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: white; margin-right: 15px; text-decoration: none; }
        .container { max-width: 1100px; margin: 20px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; }
        form { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        input, select, button { padding: 8px; border-radius: 4px; border: 1px solid #ccc; }
        button { background: #007bff; color: white; border: none; cursor: pointer; }
        button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 10px; }
        th { background: #f0f0f0; }
        tr:nth-child(even) { background: #fafafa; }
        .action-btn { background: #28a745; color: white; border: none; padding: 5px 10px; cursor: pointer; text-decoration: none; border-radius: 4px; }
        .delete-btn { background: #dc3545; }
    </style>
</head>
<body>

<?php
include 'navbar.php';
?>
<div class="container">
    <h2>Manage Users</h2>

    <!-- Add User Form -->
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="text" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="user">User</option>
            <option value="admin">Admin</option>
        </select>
        <button type="submit" name="add_user">Add User</button>
    </form>

    <!-- Users Table -->
    <table id="usersTable" class="display">
    <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Password</th>
            <th>Role</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($users->num_rows > 0): ?>
            <?php while ($row = $users->fetch_assoc()): ?>
                <tr>
                    <form method="POST">
                        <td><?= $row['id'] ?></td>
                        <td><input type="text" name="username" value="<?= htmlspecialchars($row['username']) ?>"></td>
                        <td><input type="text" name="password" value="<?= htmlspecialchars($row['password']) ?>"></td>
                        <td>
                            <select name="role">
                                <option value="user" <?= $row['role'] == 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= $row['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </td>
                        <td>
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit" name="edit_user" class="action-btn">Save</button>
                            <a href="?delete=<?= $row['id'] ?>" class="action-btn delete-btn" onclick="return confirm('Delete this user?')">Delete</a>
                        </td>
                    </form>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" style="text-align:center;">No users found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
$('#usersTable').DataTable({
    pageLength: 10,
    order: [[0, 'asc']],
    responsive: true,
    columnDefs: [
        {
            targets: 3, // Role column index
            render: function (data, type, row) {
                if (type === 'filter' || type === 'sort') {
                    // If it's a select, get the selected option's text
                    var div = document.createElement("div");
                    div.innerHTML = data;
                    var select = div.querySelector("select");
                    return select ? select.options[select.selectedIndex].text : data;
                }
                return data; // For display, return as is
            }
        }
    ]
});
</script>

</body>
</html>
