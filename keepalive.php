<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    // Update last activity timestamp
    $_SESSION['last_activity'] = time();
    
    // Log keep-alive in database (optional)
    if (isset($conn)) {
        $stmt = $conn->prepare("INSERT INTO keepalive_logs (user_id, session_id) VALUES (?, ?) 
                                ON DUPLICATE KEY UPDATE last_active = CURRENT_TIMESTAMP");
        $stmt->bind_param("is", $_SESSION['user_id'], );
        $stmt->execute();
    }
    
    echo json_encode(['status' => 'success', 'timestamp' => date('Y-m-d H:i:s')]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
}
?>