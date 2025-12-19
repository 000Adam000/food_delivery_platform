<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['notification_id'])) {
    http_response_code(400);
    exit;
}

$user_id = $_SESSION['user_id'];
$notification_id = $_POST['notification_id'];

$stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_id = ?");
$stmt->bind_param("ii", $notification_id, $user_id);
$stmt->execute();

echo json_encode(['success' => true]);
?>