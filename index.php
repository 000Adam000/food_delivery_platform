<?php
session_start();

// If logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    header("Location: $role/dashboard.php");
    exit;
}

// Otherwise redirect to login
header('Location: auth/login.php');
exit;
?>