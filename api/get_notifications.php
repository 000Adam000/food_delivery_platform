<?php
session_start();
include '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get unread count
$unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = FALSE")->fetch_assoc()['count'];

// Get recent notifications
$notifications = $conn->query("
    SELECT * FROM notifications 
    WHERE user_id = $user_id 
    ORDER BY created_at DESC 
    LIMIT 10
");

$notif_array = [];
while ($notif = $notifications->fetch_assoc()) {
    $notif_array[] = $notif;
}

echo json_encode([
    'unread_count' => $unread_count,
    'notifications' => $notif_array
]);
?>