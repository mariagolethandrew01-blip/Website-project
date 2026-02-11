<?php
require_once 'config.php';
requireLogin();

// Fetch all courses
$courses_result = $conn->query("SELECT * FROM courses");
?>

<?php include 'includes/header.php'; ?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Course Library</h2>
        <div style="display: flex; gap: 10px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Search courses..." 
                   onkeyup="searchCourses()" style="width: 300px;">
            <select class="form-control" style="width: 200px;">
                <option>All Categories</option>
                <option>Technology</option>
                <option>Business</option>
                <option>Design</option>
                <option>Science</option>
            </select>
        </div>
    </div>
    
    <div class="course-grid">
        <?php while($course = $courses_result->fetch_assoc()): ?>
        <div class="course-card">
            <div class="course-image" style="background-color: <?php echo getRandomColor(); ?>;">
                <i class="fas <?php echo getCourseIcon($course['category']); ?>"></i>
            </div>
            <div class="course-content">
                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                <p><?php echo htmlspecialchars($course['description']); ?></p>
                <div class="course-meta">
                    <span><i class="fas fa-user"></i> <?php echo $course['instructor']; ?></span>
                    <span><i class="fas fa-clock"></i> <?php echo $course['duration']; ?>h</span>
                </div>
                <div class="course-meta">
                    <span><i class="fas fa-tag"></i> <?php echo $course['category']; ?></span>
                    <span style="font-weight: bold; color: #4a6fa5;">
                        $<?php echo number_format($course['price'], 2); ?>
                    </span>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <a href="#" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-info-circle"></i> Details
                    </a>
                    <a href="#" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-shopping-cart"></i> Enroll
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="card">
    <h2>Popular Categories</h2>
    <div class="row" style="margin-top: 20px;">
        <div class="col">
            <div style="background: #e3f2fd; padding: 20px; border-radius: 10px; text-align: center;">
                <i class="fas fa-laptop-code" style="font-size: 2rem; color: #4a6fa5;"></i>
                <h3>Technology</h3>
                <p>25 courses</p>
            </div>
        </div>
        <div class="col">
            <div style="background: #e8f5e9; padding: 20px; border-radius: 10px; text-align: center;">
                <i class="fas fa-chart-line" style="font-size: 2rem; color: #4fc3a1;"></i>
                <h3>Business</h3>
                <p>18 courses</p>
            </div>
        </div>
        <div class="col">
            <div style="background: #fff3e0; padding: 20px; border-radius: 10px; text-align: center;">
                <i class="fas fa-paint-brush" style="font-size: 2rem; color: #ff9800;"></i>
                <h3>Design</h3>
                <p>15 courses</p>
            </div>
        </div>
        <div class="col">
            <div style="background: #f3e5f5; padding: 20px; border-radius: 10px; text-align: center;">
                <i class="fas fa-flask" style="font-size: 2rem; color: #9c27b0;"></i>
                <h3>Science</h3>
                <p>12 courses</p>
            </div>
        </div>
    </div>
</div>

<?php 
function getRandomColor() {
    $colors = ['#4a6fa5', '#166088', '#4fc3a1', '#ff9800', '#9c27b0'];
    return $colors[array_rand($colors)];
}

function getCourseIcon($category) {
    $icons = [
        'Technology' => 'fa-laptop-code',
        'Business' => 'fa-chart-line',
        'Design' => 'fa-paint-brush',
        'Science' => 'fa-flask',
        'Data Science' => 'fa-database'
    ];
    return $icons[$category] ?? 'fa-book';
}
?>

<?php include 'includes/footer.php'; ?>