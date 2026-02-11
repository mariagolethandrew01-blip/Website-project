<?php
session_start();
require_once 'config.php';
requireLogin();

// Handle document upload
$upload_message = '';
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['document'])) {
    $course_id = intval($_POST['course_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (!$course_id || !$title) {
        $upload_error = "Course and title are required.";
    } else {
        $document = $_FILES['document'];
        
        // Validate file
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!in_array($document['type'], $allowed_types)) {
            $upload_error = "Only PDF, DOC, DOCX, XLS, XLSX, and TXT files are allowed.";
        } elseif ($document['size'] > $max_size) {
            $upload_error = "File size must be less than 10MB.";
        } else {
            // Generate unique filename
            $extension = pathinfo($document['name'], PATHINFO_EXTENSION);
            $filename = 'doc_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $upload_path = 'uploads/documents/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            
            $target_file = $upload_path . $filename;
            
            if (move_uploaded_file($document['tmp_name'], $target_file)) {
                // Insert into database
                $stmt = $conn->prepare("INSERT INTO files (filename, filepath, filetype, filesize, uploaded_by) VALUES (?, ?, ?, ?, ?)");
                $file_type = $document['type'];
                $file_size = $document['size'];
                $stmt->bind_param("sssii", $filename, $target_file, $file_type, $file_size, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $upload_message = "Document uploaded successfully!";
                } else {
                    $upload_error = "Failed to save document to database.";
                    unlink($target_file);
                }
            } else {
                $upload_error = "Failed to upload document.";
            }
        }
    }
}

// Redirect back with message
if ($upload_message) {
    $_SESSION['upload_message'] = $upload_message;
} elseif ($upload_error) {
    $_SESSION['upload_error'] = $upload_error;
}

header('Location: ' . ($_POST['redirect_url'] ?? 'course.php'));
exit;
?>