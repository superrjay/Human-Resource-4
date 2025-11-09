<?php
// This file creates the default admin account
// Run this ONCE after creating the database

require_once 'config.php';

// Check if admin already exists
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username='admin'");
$exists = $stmt->fetch()['count'];

if ($exists > 0) {
    echo "Admin account already exists!<br>";
    echo "If you forgot the password, delete the admin user from the database and run this script again.";
    exit();
}

// Create admin account
$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$full_name = 'System Administrator';
$email = 'admin@hr4system.com';
$role = 'admin';

$stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$username, $hashed_password, $full_name, $email, $role]);

echo "<h2>Admin Account Created Successfully!</h2>";
echo "<p><strong>Username:</strong> admin</p>";
echo "<p><strong>Password:</strong> admin123</p>";
echo "<p><a href='login.php'>Go to Login Page</a></p>";
echo "<hr>";
echo "<p><strong>IMPORTANT:</strong> Delete this file (setup_admin.php) after use for security!</p>";
?>