<?php
require_once 'config.php';
requireLogin();
?>

<?php include 'includes/header.php'; ?>

<div class="welcome-section">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
    <p>Continue your learning journey</p>
</div>

<div class="dashboard-cards">
    <div class="dashboard-card">
        <i class="fas fa-book"></i>
        <h3>5</h3>
        <p>Enrolled Courses</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-chart-line"></i>
        <h3>65%</h3>
        <p>Overall Progress</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-clock"></i>
        <h3>12h</h3>
        <p>Learning Time</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-certificate"></i>
        <h3>3</h3>
        <p>Certificates</p>
    </div>
</div>

<div class="card">
    <h2>Continue Learning</h2>
    <div class="course-grid">
        <?php
        // Fetch user's enrolled courses
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("
            SELECT c.*, uc.progress 
            FROM user_courses uc 
            JOIN courses c ON uc.course_id = c.id 
            WHERE uc.user_id = ? 
            LIMIT 3
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $courses = $stmt->get_result();
        
        if ($courses->num_rows > 0):
            while($course = $courses->fetch_assoc()):
        ?>
            <div class="course-card">
                <div class="course-image">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <div class="course-content">
                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                    <p><?php echo htmlspecialchars($course['description']); ?></p>
                    <div class="course-meta">
                        <span><i class="fas fa-user"></i> <?php echo $course['instructor']; ?></span>
                        <span><i class="fas fa-clock"></i> <?php echo $course['duration']; ?>h</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress" style="width: <?php echo $course['progress']; ?>%"></div>
                    </div>
                    <p>Progress: <?php echo $course['progress']; ?>%</p>
                    <a href="#" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                        Continue Course
                    </a>
                </div>
            </div>
        <?php 
            endwhile;
        else:
        ?>
            <p>You haven't enrolled in any courses yet. <a href="library.php">Browse our library</a></p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Recent Activity</h2>
    <div style="padding: 20px;">
        <div style="border-left: 3px solid #4a6fa5; padding-left: 20px; margin-bottom: 20px;">
            <h4>Completed "Introduction to PHP" lesson</h4>
            <p style="color: #666;">2 hours ago</p>
        </div>
        <div style="border-left: 3px solid #4fc3a1; padding-left: 20px; margin-bottom: 20px;">
            <h4>Started "Web Development" course</h4>
            <p style="color: #666;">1 day ago</p>
        </div>
        <div style="border-left: 3px solid #ffc107; padding-left: 20px;">
            <h4>Earned "JavaScript Basics" certificate</h4>
            <p style="color: #666;">3 days ago</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>