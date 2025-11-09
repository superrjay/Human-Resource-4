<?php
// This file checks if user is logged in and has correct role
session_start();

function checkAuth($required_role = null) {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    // Check role if specified
    if ($required_role && $_SESSION['role'] != $required_role) {
        header('Location: ../login.php');
        exit();
    }
}

function checkHRUser() {
    checkAuth('hr_user');
}

function checkAdmin() {
    checkAuth('admin');
}
?>