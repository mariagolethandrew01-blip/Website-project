<?php
session_start();
require_once 'config.php';
requireLogin();

// Check if user has permission to manage courses
$can_manage_courses = isset($_SESSION['role']) && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'instructor');

// Get course ID from URL
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch course details
$course = null;
if ($course_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc();
    
    if (!$course) {
        header("Location: library.php");
        exit();
    }
}

// Handle file upload
$upload_message = '';
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_material'])) {
    if ($can_manage_courses) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $material_type = $_POST['material_type'];
        $is_public = isset($_POST['is_public']) ? 1 : 0;
        
        // File upload handling
        if (isset($_FILES['file']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['file'];
            
            // Validate file
            $allowed_types = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'ppt' => 'application/vnd.ms-powerpoint',
                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'xls' => 'application/vnd.ms-excel',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'zip' => 'application/zip',
                'mp4' => 'video/mp4',
                'mp3' => 'audio/mpeg',
                'jpg' => 'image/jpeg',
                'png' => 'image/png',
                'txt' => 'text/plain'
            ];
            
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $file_type = $file['type'];
            $file_size = $file['size'];
            
            // Check if file type is allowed
            if (!in_array($file_ext, array_keys($allowed_types)) || !in_array($file_type, array_values($allowed_types))) {
                $upload_error = "File type not allowed. Allowed types: PDF, DOC, PPT, XLS, ZIP, MP4, MP3, JPG, PNG, TXT";
            } 
            // Check file size (max 50MB)
            elseif ($file_size > 50 * 1024 * 1024) {
                $upload_error = "File size too large. Maximum size is 50MB.";
            } else {
                // Generate unique filename
                $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $file['name']);
                $upload_path = 'uploads/courses/' . $course_id . '/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_path)) {
                    mkdir($upload_path, 0777, true);
                }
                
                $target_file = $upload_path . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO course_materials (course_id, title, description, file_path, file_type, file_size, material_type, is_public, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssissi", $course_id, $title, $description, $target_file, $file_type, $file_size, $material_type, $is_public, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $upload_message = "File uploaded successfully!";
                        
                        // Log activity
                        logActivity($conn, $_SESSION['user_id'], 'upload_material', "Uploaded '$title' to course ID $course_id");
                    } else {
                        $upload_error = "Failed to save file information to database.";
                        // Delete uploaded file
                        unlink($target_file);
                    }
                } else {
                    $upload_error = "Failed to upload file. Please try again.";
                }
            }
        } else {
            $upload_error = "Please select a file to upload.";
        }
    } else {
        $upload_error = "You don't have permission to upload materials.";
    }
}

// Handle file deletion
if (isset($_GET['delete_file'])) {
    $file_id = intval($_GET['delete_file']);
    
    if ($can_manage_courses) {
        // Get file info
        $stmt = $conn->prepare("SELECT * FROM course_materials WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $file = $stmt->get_result()->fetch_assoc();
        
        if ($file && $file['course_id'] == $course_id) {
            // Delete file from server
            if (file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
            
            // Delete from database
            $stmt = $conn->prepare("DELETE FROM course_materials WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            
            if ($stmt->execute()) {
                $upload_message = "File deleted successfully!";
                
                // Log activity
                logActivity($conn, $_SESSION['user_id'], 'delete_material', "Deleted '{$file['title']}' from course ID $course_id");
            }
        }
    }
    
    header("Location: course.php?id=$course_id");
    exit();
}

// Fetch course materials
$materials = [];
if ($course_id > 0) {
    $stmt = $conn->prepare("
        SELECT cm.*, u.full_name as uploader_name 
        FROM course_materials cm 
        LEFT JOIN users u ON cm.uploaded_by = u.id 
        WHERE cm.course_id = ? 
        ORDER BY cm.uploaded_at DESC
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $materials = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Fetch enrolled students
$enrolled_students = [];
if ($course_id > 0 && $can_manage_courses) {
    $stmt = $conn->prepare("
        SELECT u.id, u.full_name, u.email, u.username, uc.enrolled_at, uc.progress 
        FROM user_courses uc 
        JOIN users u ON uc.user_id = u.id 
        WHERE uc.course_id = ? 
        ORDER BY uc.enrolled_at DESC
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $enrolled_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Fetch course statistics
$course_stats = [];
if ($course_id > 0 && $can_manage_courses) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT uc.user_id) as total_students,
            AVG(uc.progress) as avg_progress,
            COUNT(cm.id) as total_materials,
            (SELECT COUNT(*) FROM course_assignments WHERE course_id = ?) as total_assignments,
            (SELECT COUNT(*) FROM course_quizzes WHERE course_id = ?) as total_quizzes
        FROM user_courses uc 
        LEFT JOIN course_materials cm ON uc.course_id = cm.course_id 
        WHERE uc.course_id = ?
    ");
    $stmt->bind_param("iii", $course_id, $course_id, $course_id);
    $stmt->execute();
    $course_stats = $stmt->get_result()->fetch_assoc();
}

// Function to log activity
function logActivity($conn, $user_id, $activity_type, $details) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, activity_type, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $activity_type, $details, $ip_address, $user_agent);
    $stmt->execute();
}

// Function to format file size
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Function to get file icon
function getFileIcon($file_type) {
    $icons = [
        'pdf' => 'fas fa-file-pdf',
        'doc' => 'fas fa-file-word',
        'docx' => 'fas fa-file-word',
        'ppt' => 'fas fa-file-powerpoint',
        'pptx' => 'fas fa-file-powerpoint',
        'xls' => 'fas fa-file-excel',
        'xlsx' => 'fas fa-file-excel',
        'zip' => 'fas fa-file-archive',
        'mp4' => 'fas fa-file-video',
        'mp3' => 'fas fa-file-audio',
        'jpg' => 'fas fa-file-image',
        'png' => 'fas fa-file-image',
        'txt' => 'fas fa-file-alt',
        'default' => 'fas fa-file'
    ];
    
    $extension = strtolower(pathinfo($file_type, PATHINFO_EXTENSION));
    return $icons[$extension] ?? $icons['default'];
}
?>

<?php include 'includes/header.php'; ?>

<div class="course-management-container">
    <!-- Course Header -->
    <div class="course-header">
        <div class="breadcrumb">
            <a href="library.php"><i class="fas fa-book"></i> Courses</a>
            <span class="separator">/</span>
            <a href="library.php">All Courses</a>
            <span class="separator">/</span>
            <span><?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></span>
        </div>
        
        <div class="course-title-section">
            <div class="course-title-left">
                <h1>
                    <i class="fas fa-book-open"></i>
                    <?php echo htmlspecialchars($course['title'] ?? 'Course Management'); ?>
                </h1>
                <p><?php echo htmlspecialchars($course['description'] ?? ''); ?></p>
            </div>
            
            <div class="course-title-right">
                <?php if ($course): ?>
                <div class="course-meta">
                    <span class="meta-item">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($course['instructor']); ?>
                    </span>
                    <span class="meta-item">
                        <i class="fas fa-clock"></i>
                        <?php echo $course['duration']; ?> hours
                    </span>
                    <span class="meta-item">
                        <i class="fas fa-tag"></i>
                        <?php echo $course['category']; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($upload_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $upload_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($upload_error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $upload_error; ?>
        </div>
    <?php endif; ?>

    <div class="course-management-content">
        <!-- Left Sidebar -->
        <aside class="course-sidebar">
            <div class="sidebar-section">
                <h3><i class="fas fa-cog"></i> Course Actions</h3>
                <ul class="sidebar-nav">
                    <li class="active">
                        <a href="#materials">
                            <i class="fas fa-file-alt"></i> Course Materials
                        </a>
                    </li>
                    <li>
                        <a href="#students">
                            <i class="fas fa-users"></i> Enrolled Students
                            <?php if (!empty($enrolled_students)): ?>
                            <span class="badge"><?php echo count($enrolled_students); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="#statistics">
                            <i class="fas fa-chart-bar"></i> Statistics
                        </a>
                    </li>
                    <li>
                        <a href="#settings">
                            <i class="fas fa-sliders-h"></i> Course Settings
                        </a>
                    </li>
                </ul>
            </div>

            <?php if ($course_stats): ?>
            <div class="sidebar-section">
                <h3><i class="fas fa-chart-line"></i> Quick Stats</h3>
                <div class="quick-stats">
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <div>
                            <h4><?php echo $course_stats['total_students'] ?? 0; ?></h4>
                            <p>Students</p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-tasks"></i>
                        <div>
                            <h4><?php echo round($course_stats['avg_progress'] ?? 0, 1); ?>%</h4>
                            <p>Avg Progress</p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-file"></i>
                        <div>
                            <h4><?php echo $course_stats['total_materials'] ?? 0; ?></h4>
                            <p>Materials</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="sidebar-section">
                <h3><i class="fas fa-info-circle"></i> Course Info</h3>
                <div class="course-info">
                    <?php if ($course): ?>
                    <div class="info-item">
                        <i class="fas fa-calendar"></i>
                        <div>
                            <small>Created</small>
                            <p><?php echo date('M d, Y', strtotime($course['created_at'])); ?></p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-dollar-sign"></i>
                        <div>
                            <small>Price</small>
                            <p>$<?php echo number_format($course['price'], 2); ?></p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-chart-pie"></i>
                        <div>
                            <small>Category</small>
                            <p><?php echo $course['category']; ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="course-main-content">
            <!-- File Upload Section -->
            <section id="materials" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-cloud-upload-alt"></i> Upload Course Material</h2>
                    <p>Add new files, videos, or documents to the course</p>
                </div>

                <?php if ($can_manage_courses): ?>
                <div class="upload-card">
                    <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="title"><i class="fas fa-heading"></i> Material Title *</label>
                                <input type="text" id="title" name="title" class="form-control" required placeholder="Enter material title">
                            </div>
                            <div class="form-group">
                                <label for="material_type"><i class="fas fa-tag"></i> Material Type</label>
                                <select id="material_type" name="material_type" class="form-control">
                                    <option value="document">Document</option>
                                    <option value="video">Video</option>
                                    <option value="audio">Audio</option>
                                    <option value="presentation">Presentation</option>
                                    <option value="assignment">Assignment</option>
                                    <option value="quiz">Quiz</option>
                                    <option value="resource">Additional Resource</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description"><i class="fas fa-align-left"></i> Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3" placeholder="Brief description of the material"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="file"><i class="fas fa-file-upload"></i> Select File *</label>
                            <div class="file-upload-wrapper">
                                <input type="file" id="file" name="file" class="file-input" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.mp4,.mp3,.jpg,.jpeg,.png,.txt">
                                <div class="file-upload-area">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Drag & drop files here or click to browse</p>
                                    <small>Max file size: 50MB</small>
                                </div>
                                <div id="filePreview" class="file-preview"></div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_public" checked>
                                    <span class="checkbox-custom"></span>
                                    <span>Make material public (visible to all enrolled students)</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="upload_material" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Material
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Clear Form
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    You don't have permission to upload materials. Only instructors and administrators can manage course content.
                </div>
                <?php endif; ?>

                <!-- Materials List -->
                <div class="materials-list-section">
                    <div class="section-header">
                        <h3><i class="fas fa-folder-open"></i> Course Materials</h3>
                        <p>All uploaded materials for this course</p>
                    </div>

                    <?php if (!empty($materials)): ?>
                    <div class="materials-grid">
                        <?php foreach ($materials as $material): ?>
                        <div class="material-card">
                            <div class="material-icon">
                                <i class="<?php echo getFileIcon($material['file_path']); ?>"></i>
                            </div>
                            <div class="material-content">
                                <div class="material-header">
                                    <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                                    <span class="material-badge <?php echo $material['material_type']; ?>">
                                        <?php echo ucfirst($material['material_type']); ?>
                                    </span>
                                </div>
                                <p class="material-description"><?php echo htmlspecialchars($material['description']); ?></p>
                                <div class="material-meta">
                                    <span><i class="fas fa-user"></i> <?php echo $material['uploader_name']; ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($material['uploaded_at'])); ?></span>
                                    <span><i class="fas fa-weight-hanging"></i> <?php echo formatFileSize($material['file_size']); ?></span>
                                    <?php if ($material['is_public']): ?>
                                    <span class="public-badge"><i class="fas fa-eye"></i> Public</span>
                                    <?php else: ?>
                                    <span class="private-badge"><i class="fas fa-eye-slash"></i> Private</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="material-actions">
                                <a href="<?php echo $material['file_path']; ?>" class="btn-action btn-download" download>
                                    <i class="fas fa-download"></i>
                                </a>
                                <a href="<?php echo $material['file_path']; ?>" target="_blank" class="btn-action btn-view">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                                <?php if ($can_manage_courses): ?>
                                <a href="course.php?id=<?php echo $course_id; ?>&delete_file=<?php echo $material['id']; ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this material?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h4>No Materials Yet</h4>
                        <p>No materials have been uploaded for this course yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Students Section -->
            <?php if ($can_manage_courses): ?>
            <section id="students" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> Enrolled Students</h2>
                    <p>Manage students enrolled in this course</p>
                </div>

                <?php if (!empty($enrolled_students)): ?>
                <div class="students-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Progress</th>
                                <th>Enrolled Date</th>
                                <th>Last Activity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_students as $student): ?>
                            <tr>
                                <td>
                                    <div class="student-cell">
                                        <div class="student-avatar">
                                            <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="student-info">
                                            <h5><?php echo htmlspecialchars($student['full_name']); ?></h5>
                                            <p><?php echo $student['email']; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="progress-wrapper">
                                        <div class="progress-label"><?php echo $student['progress']; ?>%</div>
                                        <div class="progress-bar">
                                            <div class="progress" style="width: <?php echo $student['progress']; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($student['enrolled_at'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($student['enrolled_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-message" onclick="messageStudent(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                        <button class="btn-action btn-view" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-action btn-remove" 
                                                onclick="removeStudent(<?php echo $student['id']; ?>, <?php echo $course_id; ?>)">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="student-actions">
                    <button onclick="exportStudentList()" class="btn btn-outline">
                        <i class="fas fa-file-export"></i> Export List
                    </button>
                    <button onclick="sendBulkMessage()" class="btn btn-primary">
                        <i class="fas fa-bullhorn"></i> Send Announcement
                    </button>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h4>No Students Enrolled</h4>
                    <p>No students have enrolled in this course yet.</p>
                </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Statistics Section -->
            <?php if ($can_manage_courses): ?>
            <section id="statistics" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-bar"></i> Course Statistics</h2>
                    <p>Analytics and insights for this course</p>
                </div>

                <div class="statistics-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $course_stats['total_students'] ?? 0; ?></h3>
                            <p>Total Students</p>
                            <span class="stat-change positive">
                                <i class="fas fa-arrow-up"></i> 12% from last month
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo round($course_stats['avg_progress'] ?? 0, 1); ?>%</h3>
                            <p>Average Progress</p>
                            <span class="stat-change positive">
                                <i class="fas fa-arrow-up"></i> 5% increase
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-file"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $course_stats['total_materials'] ?? 0; ?></h3>
                            <p>Course Materials</p>
                            <span class="stat-change positive">
                                <i class="fas fa-plus"></i> <?php echo count($materials); ?> active
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-content">
                            <h3>4.8</h3>
                            <p>Average Rating</p>
                            <div class="stars">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= 4 ? 'filled' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="charts-section">
                    <div class="chart-card">
                        <h4><i class="fas fa-chart-line"></i> Student Progress Over Time</h4>
                        <div class="chart-container">
                            <canvas id="progressChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card">
                        <h4><i class="fas fa-chart-pie"></i> Material Types Distribution</h4>
                        <div class="chart-container">
                            <canvas id="materialsChart"></canvas>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- Settings Section -->
            <section id="settings" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-sliders-h"></i> Course Settings</h2>
                    <p>Configure course preferences and access</p>
                </div>

                <?php if ($can_manage_courses): ?>
                <div class="settings-form">
                    <form method="POST" action="update_course.php">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                        
                        <div class="form-group">
                            <label for="course_status"><i class="fas fa-toggle-on"></i> Course Status</label>
                            <select id="course_status" name="status" class="form-control">
                                <option value="active" <?php echo ($course['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="draft" <?php echo ($course['status'] ?? 'active') == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="archived" <?php echo ($course['status'] ?? 'active') == 'archived' ? 'selected' : ''; ?>>Archived</option>
                                <option value="maintenance" <?php echo ($course['status'] ?? 'active') == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="access_level"><i class="fas fa-lock"></i> Access Level</label>
                            <select id="access_level" name="access_level" class="form-control">
                                <option value="public" <?php echo ($course['access_level'] ?? 'public') == 'public' ? 'selected' : ''; ?>>Public - Anyone can enroll</option>
                                <option value="private" <?php echo ($course['access_level'] ?? 'public') == 'private' ? 'selected' : ''; ?>>Private - Invitation only</option>
                                <option value="restricted" <?php echo ($course['access_level'] ?? 'public') == 'restricted' ? 'selected' : ''; ?>>Restricted - Approval required</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="allow_downloads" <?php echo ($course['allow_downloads'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Allow students to download materials</span>
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="enable_discussions" <?php echo ($course['enable_discussions'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Enable discussion forum</span>
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="enable_certificate" <?php echo ($course['enable_certificate'] ?? 1) ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Enable certificate upon completion</span>
                            </label>
                        </div>

                        <div class="form-group">
                            <label for="completion_requirements"><i class="fas fa-flag-checkered"></i> Completion Requirements</label>
                            <textarea id="completion_requirements" name="completion_requirements" class="form-control" rows="3" placeholder="Minimum requirements to complete the course"><?php echo htmlspecialchars($course['completion_requirements'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                            <button type="button" onclick="resetSettings()" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Reset to Default
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    You don't have permission to modify course settings. Only instructors and administrators can manage course settings.
                </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<!-- Modals -->
<div id="messageModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-envelope"></i> Send Message</h3>
            <button class="modal-close" onclick="closeModal('messageModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="messageForm">
                <input type="hidden" id="studentId" name="student_id">
                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" class="form-control" name="subject" required>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea class="form-control" name="message" rows="5" required></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('messageModal')">Cancel</button>
            <button class="btn btn-primary" onclick="sendMessage()">Send Message</button>
        </div>
    </div>
</div>

<style>
.course-management-container {
    padding: 20px;
    background: #f5f7fa;
    min-height: 100vh;
}

.course-header {
    margin-bottom: 30px;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #6c757d;
    margin-bottom: 20px;
    font-size: 0.9rem;
}

.breadcrumb a {
    color: #4a6fa5;
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.separator {
    color: #dee2e6;
}

.course-title-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 30px;
    margin-bottom: 30px;
}

.course-title-left h1 {
    margin: 0 0 10px 0;
    color: #2c3e50;
    display: flex;
    align-items: center;
    gap: 15px;
}

.course-title-left p {
    color: #6c757d;
    margin: 0;
    max-width: 600px;
}

.course-meta {
    display: flex;
    flex-direction: column;
    gap: 8px;
    background: white;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #6c757d;
    font-size: 0.9rem;
}

.meta-item i {
    color: #4a6fa5;
    width: 20px;
}

.course-management-content {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 30px;
}

/* Sidebar */
.course-sidebar {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    align-self: start;
}

.sidebar-section {
    margin-bottom: 30px;
}

.sidebar-section:last-child {
    margin-bottom: 0;
}

.sidebar-section h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
    margin-bottom: 20px;
    font-size: 1.1rem;
}

.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-nav li {
    margin-bottom: 5px;
}

.sidebar-nav li a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 15px;
    color: #6c757d;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s;
}

.sidebar-nav li a:hover {
    background: #f8f9fa;
    color: #4a6fa5;
}

.sidebar-nav li.active a {
    background: rgba(74, 111, 165, 0.1);
    color: #4a6fa5;
    font-weight: 500;
}

.sidebar-nav li a i {
    margin-right: 10px;
    font-size: 1rem;
    width: 20px;
}

.badge {
    background: #4fc3a1;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.7rem;
    font-weight: 600;
}

.quick-stats {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
}

.stat-item i {
    width: 40px;
    height: 40px;
    background: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4a6fa5;
    font-size: 1.2rem;
}

.stat-item h4 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.5rem;
}

.stat-item p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.course-info {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 12px;
}

.info-item i {
    width: 35px;
    height: 35px;
    background: #f8f9fa;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4a6fa5;
    font-size: 1rem;
}

.info-item div small {
    display: block;
    color: #6c757d;
    font-size: 0.8rem;
    margin-bottom: 2px;
}

.info-item div p {
    margin: 0;
    color: #2c3e50;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Main Content */
.course-main-content {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.content-section {
    margin-bottom: 50px;
}

.content-section:last-child {
    margin-bottom: 0;
}

.section-header {
    margin-bottom: 30px;
}

.section-header h2 {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #2c3e50;
    margin-bottom: 10px;
}

.section-header p {
    color: #6c757d;
    margin: 0;
}

/* Upload Form */
.upload-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 40px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 500;
}

.form-group label i {
    color: #4a6fa5;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #4a6fa5;
    box-shadow: 0 0 0 3px rgba(74, 111, 165, 0.1);
}

textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

.file-upload-wrapper {
    position: relative;
}

.file-input {
    position: absolute;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

.file-upload-area {
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    padding: 40px 20px;
    text-align: center;
    transition: border-color 0.3s;
    background: white;
}

.file-upload-area:hover {
    border-color: #4a6fa5;
}

.file-upload-area i {
    font-size: 3rem;
    color: #6c757d;
    margin-bottom: 15px;
}

.file-upload-area p {
    margin: 0 0 10px 0;
    color: #2c3e50;
}

.file-upload-area small {
    color: #6c757d;
}

.file-preview {
    margin-top: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    display: none;
}

.file-preview.show {
    display: block;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
}

.checkbox-label input {
    display: none;
}

.checkbox-custom {
    width: 20px;
    height: 20px;
    border: 2px solid #dee2e6;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.checkbox-label input:checked + .checkbox-custom {
    background: #4a6fa5;
    border-color: #4a6fa5;
}

.checkbox-label input:checked + .checkbox-custom::after {
    content: '✓';
    color: white;
    font-size: 12px;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.btn {
    padding: 12px 30px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}

.btn-primary {
    background: #4a6fa5;
    color: white;
}

.btn-primary:hover {
    background: #166088;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
}

.btn-outline {
    background: transparent;
    color: #4a6fa5;
    border: 2px solid #4a6fa5;
}

.btn-outline:hover {
    background: #4a6fa5;
    color: white;
}

/* Materials Grid */
.materials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.material-card {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    gap: 20px;
    transition: all 0.3s;
}

.material-card:hover {
    border-color: #4a6fa5;
    box-shadow: 0 5px 15px rgba(74, 111, 165, 0.1);
}

.material-icon {
    width: 60px;
    height: 60px;
    background: #f8f9fa;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4a6fa5;
    font-size: 1.8rem;
}

.material-content {
    flex: 1;
}

.material-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
}

.material-header h4 {
    margin: 0;
    color: #2c3e50;
    font-size: 1.1rem;
}

.material-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}

.material-badge.document {
    background: rgba(74, 111, 165, 0.1);
    color: #4a6fa5;
}

.material-badge.video {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.material-badge.audio {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.material-description {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.5;
}

.material-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    font-size: 0.8rem;
    color: #6c757d;
}

.material-meta span {
    display: flex;
    align-items: center;
    gap: 5px;
}

.public-badge {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
    padding: 2px 8px;
    border-radius: 10px;
}

.private-badge {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
    padding: 2px 8px;
    border-radius: 10px;
}

.material-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn-action {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1rem;
}

.btn-download {
    background: rgba(79, 195, 161, 0.1);
    color: #4fc3a1;
}

.btn-download:hover {
    background: #4fc3a1;
    color: white;
}

.btn-view {
    background: rgba(74, 111, 165, 0.1);
    color: #4a6fa5;
}

.btn-view:hover {
    background: #4a6fa5;
    color: white;
}

.btn-delete {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.btn-delete:hover {
    background: #dc3545;
    color: white;
}

/* Students Table */
.students-table {
    overflow-x: auto;
    margin-bottom: 30px;
}

.students-table table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.students-table thead {
    background: #f8f9fa;
}

.students-table th {
    padding: 15px;
    text-align: left;
    color: #2c3e50;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.students-table td {
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
}

.students-table tr:hover {
    background: #f8f9fa;
}

.student-cell {
    display: flex;
    align-items: center;
    gap: 15px;
}

.student-avatar {
    width: 40px;
    height: 40px;
    background: #4a6fa5;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1rem;
}

.student-info h5 {
    margin: 0 0 5px 0;
    color: #2c3e50;
}

.student-info p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.progress-wrapper {
    min-width: 150px;
}

.progress-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.progress-bar {
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
}

.progress {
    height: 100%;
    background: #4fc3a1;
    border-radius: 4px;
    transition: width 0.3s;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-message {
    background: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.btn-message:hover {
    background: #17a2b8;
    color: white;
}

.btn-remove {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.btn-remove:hover {
    background: #dc3545;
    color: white;
}

.student-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
}

/* Statistics */
.statistics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.stat-card {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: all 0.3s;
}

.stat-card:hover {
    border-color: #4a6fa5;
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(74, 111, 165, 0.1);
}

.stat-icon {
    width: 70px;
    height: 70px;
    background: rgba(74, 111, 165, 0.1);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4a6fa5;
    font-size: 2rem;
}

.stat-content h3 {
    margin: 0 0 5px 0;
    color: #2c3e50;
    font-size: 2rem;
}

.stat-content p {
    margin: 0 0 10px 0;
    color: #6c757d;
}

.stat-change {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.8rem;
}

.stat-change.positive {
    color: #4fc3a1;
}

.stars {
    display: flex;
    gap: 2px;
}

.stars i {
    color: #dee2e6;
    font-size: 0.9rem;
}

.stars i.filled {
    color: #ffc107;
}

.charts-section {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
}

.chart-card {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 12px;
    padding: 25px;
}

.chart-card h4 {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
    margin-bottom: 20px;
}

.chart-container {
    height: 300px;
    position: relative;
}

/* Settings */
.settings-form {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 30px;
}

/* Empty States */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    color: #dee2e6;
    margin-bottom: 20px;
}

.empty-state h4 {
    color: #6c757d;
    margin-bottom: 10px;
}

/* Alerts */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.alert-success {
    background: rgba(40, 167, 69, 0.1);
    border-left: 4px solid #28a745;
    color: #155724;
}

.alert-danger {
    background: rgba(220, 53, 69, 0.1);
    border-left: 4px solid #dc3545;
    color: #721c24;
}

.alert-warning {
    background: rgba(255, 193, 7, 0.1);
    border-left: 4px solid #ffc107;
    color: #856404;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 15px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid #dee2e6;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #6c757d;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.modal-close:hover {
    background: #f8f9fa;
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid #dee2e6;
    display: flex;
    justify-content: flex-end;
    gap: 15px;
}

/* Responsive */
@media (max-width: 1024px) {
    .course-management-content {
        grid-template-columns: 1fr;
    }
    
    .course-sidebar {
        display: none;
    }
    
    .charts-section {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .materials-grid {
        grid-template-columns: 1fr;
    }
    
    .statistics-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .course-title-section {
        flex-direction: column;
        gap: 20px;
    }
}

@media (max-width: 576px) {
    .statistics-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
// File upload preview
document.getElementById('file').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('filePreview');
    
    if (file) {
        preview.innerHTML = `
            <div class="file-info">
                <i class="${getFileIcon(file.name)}"></i>
                <div>
                    <h5>${file.name}</h5>
                    <p>${formatFileSize(file.size)} • ${file.type}</p>
                </div>
            </div>
        `;
        preview.classList.add('show');
    } else {
        preview.classList.remove('show');
    }
});

function getFileIcon(filename) {
    const extension = filename.split('.').pop().toLowerCase();
    const icons = {
        'pdf': 'fas fa-file-pdf',
        'doc': 'fas fa-file-word',
        'docx': 'fas fa-file-word',
        'ppt': 'fas fa-file-powerpoint',
        'pptx': 'fas fa-file-powerpoint',
        'xls': 'fas fa-file-excel',
        'xlsx': 'fas fa-file-excel',
        'zip': 'fas fa-file-archive',
        'mp4': 'fas fa-file-video',
        'mp3': 'fas fa-file-audio',
        'jpg': 'fas fa-file-image',
        'jpeg': 'fas fa-file-image',
        'png': 'fas fa-file-image',
        'txt': 'fas fa-file-alt',
    };
    return icons[extension] || 'fas fa-file';
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Drag and drop file upload
const fileUploadArea = document.querySelector('.file-upload-area');
const fileInput = document.getElementById('file');

fileUploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = '#4a6fa5';
    fileUploadArea.style.backgroundColor = '#f8f9fa';
});

fileUploadArea.addEventListener('dragleave', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = '#dee2e6';
    fileUploadArea.style.backgroundColor = 'white';
});

fileUploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = '#dee2e6';
    fileUploadArea.style.backgroundColor = 'white';
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        
        // Trigger change event
        const event = new Event('change', { bubbles: true });
        fileInput.dispatchEvent(event);
    }
});

// Modal functions
function messageStudent(studentId) {
    document.getElementById('studentId').value = studentId;
    document.getElementById('messageModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function sendMessage() {
    const form = document.getElementById('messageForm');
    const formData = new FormData(form);
    
    fetch('send_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Message sent successfully!');
            closeModal('messageModal');
            form.reset();
        } else {
            alert('Failed to send message: ' + data.error);
        }
    })
    .catch(error => {
        alert('Error sending message: ' + error);
    });
}

function viewStudent(studentId) {
    window.open('profile.php?id=' + studentId, '_blank');
}

function removeStudent(studentId, courseId) {
    if (confirm('Are you sure you want to remove this student from the course?')) {
        fetch('remove_student.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                student_id: studentId,
                course_id: courseId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Student removed successfully!');
                location.reload();
            } else {
                alert('Failed to remove student: ' + data.error);
            }
        });
    }
}

function exportStudentList() {
    window.open('export_students.php?course_id=<?php echo $course_id; ?>', '_blank');
}

function sendBulkMessage() {
    // Implement bulk message functionality
    alert('Bulk message feature coming soon!');
}

function resetSettings() {
    if (confirm('Are you sure you want to reset all settings to default?')) {
        document.querySelector('.settings-form form').reset();
    }
}

// Charts
document.addEventListener('DOMContentLoaded', function() {
    // Progress Chart
    const progressCtx = document.getElementById('progressChart');
    if (progressCtx) {
        new Chart(progressCtx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6'],
                datasets: [{
                    label: 'Average Progress',
                    data: [15, 28, 42, 55, 68, 82],
                    borderColor: '#4a6fa5',
                    backgroundColor: 'rgba(74, 111, 165, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Materials Chart
    const materialsCtx = document.getElementById('materialsChart');
    if (materialsCtx) {
        new Chart(materialsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Documents', 'Videos', 'Presentations', 'Assignments', 'Quizzes'],
                datasets: [{
                    data: [35, 25, 15, 15, 10],
                    backgroundColor: [
                        '#4a6fa5',
                        '#4fc3a1',
                        '#ffc107',
                        '#17a2b8',
                        '#dc3545'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },
                cutout: '60%'
            }
        });
    }
});

// Form validation
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('file');
    const titleInput = document.getElementById('title');
    
    if (!fileInput.files.length) {
        e.preventDefault();
        alert('Please select a file to upload.');
        return;
    }
    
    if (!titleInput.value.trim()) {
        e.preventDefault();
        alert('Please enter a title for the material.');
        return;
    }
    
    // Show loading
    const submitBtn = e.target.querySelector('[name="upload_material"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
    submitBtn.disabled = true;
});
</script>

<?php include 'includes/footer.php'; ?>