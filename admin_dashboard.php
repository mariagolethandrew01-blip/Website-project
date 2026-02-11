<?php
require_once 'config.php';
requireAdmin();

// Fetch statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_courses = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$total_enrollments = $conn->query("SELECT COUNT(*) as count FROM user_courses")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(price) as total FROM courses c 
                              JOIN user_courses uc ON c.id = uc.course_id")->fetch_assoc()['total'] ?? 0;

// Recent users
$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
?>

<?php include 'includes/header.php'; ?>

<h1>Admin Dashboard</h1>
<p>Welcome, Administrator. Here's an overview of the platform.</p>

<div class="dashboard-cards">
    <div class="dashboard-card">
        <i class="fas fa-users"></i>
        <h3><?php echo $total_users; ?></h3>
        <p>Total Users</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-book"></i>
        <h3><?php echo $total_courses; ?></h3>
        <p>Total Courses</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-graduation-cap"></i>
        <h3><?php echo $total_enrollments; ?></h3>
        <p>Enrollments</p>
    </div>
    
    <div class="dashboard-card">
        <i class="fas fa-dollar-sign"></i>
        <h3>$<?php echo number_format($total_revenue, 2); ?></h3>
        <p>Total Revenue</p>
    </div>
</div>

<div class="row">
    <div class="col">
        <div class="card">
            <h2>Recent Users</h2>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background-color: #f8f9fa;">
                            <th style="padding: 12px; text-align: left;">Name</th>
                            <th style="padding: 12px; text-align: left;">Email</th>
                            <th style="padding: 12px; text-align: left;">Role</th>
                            <th style="padding: 12px; text-align: left;">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($user = $recent_users->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px;"><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td style="padding: 12px;">
                                <span style="background-color: <?php echo $user['role'] == 'admin' ? '#4a6fa5' : '#4fc3a1'; ?>; 
                                      color: white; padding: 4px 8px; border-radius: 3px; font-size: 0.875rem;">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td style="padding: 12px;"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col">
        <div class="card">
            <h2>Quick Actions</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                <a href="#" class="btn btn-primary" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-plus"></i> Add Course
                </a>
                <a href="#" class="btn btn-success" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
                <a href="charting.php" class="btn btn-warning" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-chart-line"></i> View Analytics
                </a>
                <a href="#" class="btn btn-danger" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </div>
            
            <div style="margin-top: 30px;">
                <h3>System Status</h3>
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Server Load</span>
                        <span style="font-weight: bold; color: #4fc3a1;">Normal</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Database</span>
                        <span style="font-weight: bold; color: #4fc3a1;">Connected</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Last Backup</span>
                        <span>June 30, 2024</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 20px;">
    <h2>Course Management</h2>
    <div style="overflow-x: auto; margin-top: 20px;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f8f9fa;">
                    <th style="padding: 12px; text-align: left;">Course</th>
                    <th style="padding: 12px; text-align: left;">Instructor</th>
                    <th style="padding: 12px; text-align: left;">Enrollments</th>
                    <th style="padding: 12px; text-align: left;">Price</th>
                    <th style="padding: 12px; text-align: left;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $courses = $conn->query("SELECT c.*, COUNT(uc.id) as enrollment_count 
                                        FROM courses c 
                                        LEFT JOIN user_courses uc ON c.id = uc.course_id 
                                        GROUP BY c.id 
                                        LIMIT 5");
                while($course = $courses->fetch_assoc()): 
                ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 12px;"><?php echo htmlspecialchars($course['title']); ?></td>
                    <td style="padding: 12px;"><?php echo $course['instructor']; ?></td>
                    <td style="padding: 12px;"><?php echo $course['enrollment_count']; ?></td>
                    <td style="padding: 12px;">$<?php echo number_format($course['price'], 2); ?></td>
                    <td style="padding: 12px;">
                        <a href="#" class="btn btn-sm btn-primary" style="padding: 5px 10px; font-size: 0.875rem;">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-danger" style="padding: 5px 10px; font-size: 0.875rem;">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>