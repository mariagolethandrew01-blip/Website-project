<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$input = $_POST['session_id'] ?? '';
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Missing session id']);
    exit;
}

$session_id = $conn->real_escape_string($input);
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE user_sessions SET is_active = 0 WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("si", $session_id, $user_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to terminate session']);
}
exit;
?>