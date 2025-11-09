<?php
require_once '../auth_check.php';
checkAdmin();
require_once '../config.php';

// Handle Create
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_user'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
    try {
        $stmt->execute([$username, $password, $full_name, $email, $role]);
        $message = "User created successfully!";
    } catch (PDOException $e) {
        $error = "Error: Username already exists!";
    }
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    // Update password only if provided
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, role=?, status=?, password=? WHERE user_id=?");
        $stmt->execute([$full_name, $email, $role, $status, $password, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, role=?, status=? WHERE user_id=?");
        $stmt->execute([$full_name, $email, $role, $status, $user_id]);
    }
    
    $message = "User updated successfully!";
}

// Handle Delete
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    // Prevent deleting yourself
    if ($user_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id=?");
        $stmt->execute([$user_id]);
        $message = "User deleted successfully!";
    } else {
        $error = "You cannot delete your own account!";
    }
}

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll();

// Get user for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users - Admin</title>
</head>
<body>
    <h1>User Management (CRUD)</h1>
    <p><a href="index.php">← Back to Admin Dashboard</a> | <a href="../logout.php">Logout</a></p>
    
    <?php if (isset($message)): ?>
        <p style="color: green;"><strong><?php echo $message; ?></strong></p>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <p style="color: red;"><strong><?php echo $error; ?></strong></p>
    <?php endif; ?>
    
    <hr>
    
    <?php if ($edit_user): ?>
        <h2>Edit User</h2>
        <form method="POST">
            <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
            <table>
                <tr>
                    <td>Username:</td>
                    <td><strong><?php echo $edit_user['username']; ?></strong> (cannot be changed)</td>
                </tr>
                <tr>
                    <td>Full Name:</td>
                    <td><input type="text" name="full_name" value="<?php echo $edit_user['full_name']; ?>" required></td>
                </tr>
                <tr>
                    <td>Email:</td>
                    <td><input type="email" name="email" value="<?php echo $edit_user['email']; ?>"></td>
                </tr>
                <tr>
                    <td>Role:</td>
                    <td>
                        <select name="role" required>
                            <option value="admin" <?php echo $edit_user['role']=='admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="hr_user" <?php echo $edit_user['role']=='hr_user' ? 'selected' : ''; ?>>HR User</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Status:</td>
                    <td>
                        <select name="status" required>
                            <option value="Active" <?php echo $edit_user['status']=='Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo $edit_user['status']=='Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>New Password:</td>
                    <td><input type="password" name="password" placeholder="Leave blank to keep current"></td>
                </tr>
                <tr>
                    <td colspan="2">
                        <button type="submit" name="update_user">Update User</button>
                        <a href="users.php">Cancel</a>
                    </td>
                </tr>
            </table>
        </form>
    <?php else: ?>
        <h2>Create New User</h2>
        <form method="POST">
            <table>
                <tr>
                    <td>Username:</td>
                    <td><input type="text" name="username" required></td>
                </tr>
                <tr>
                    <td>Password:</td>
                    <td><input type="password" name="password" required></td>
                </tr>
                <tr>
                    <td>Full Name:</td>
                    <td><input type="text" name="full_name" required></td>
                </tr>
                <tr>
                    <td>Email:</td>
                    <td><input type="email" name="email"></td>
                </tr>
                <tr>
                    <td>Role:</td>
                    <td>
                        <select name="role" required>
                            <option value="hr_user">HR User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <button type="submit" name="create_user">Create User</button>
                    </td>
                </tr>
            </table>
        </form>
    <?php endif; ?>
    
    <hr>
    
    <h2>All Users</h2>
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo $user['user_id']; ?></td>
                <td><?php echo $user['username']; ?></td>
                <td><?php echo $user['full_name']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><strong><?php echo strtoupper($user['role']); ?></strong></td>
                <td><?php echo $user['status']; ?></td>
                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                <td>
                    <a href="users.php?edit=<?php echo $user['user_id']; ?>">Edit</a>
                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                        | <a href="users.php?delete=<?php echo $user['user_id']; ?>" 
                             onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>