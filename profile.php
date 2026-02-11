<?php
require_once 'config.php';
requireLogin();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
    $stmt->bind_param("ssi", $full_name, $email, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $message = "Profile updated successfully!";
    } else {
        $error = "Failed to update profile";
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<?php include 'includes/header.php'; ?>

<div class="profile-header">
    <div class="profile-avatar">
        <i class="fas fa-user"></i>
    </div>
    <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
    <p><?php echo htmlspecialchars($user['email']); ?></p>
    <p><span class="badge"><?php echo ucfirst($user['role']); ?></span></p>
</div>

<div class="row">
    <div class="col">
        <div class="card">
            <h2>Profile Information</h2>
            
            <?php if (isset($message)): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" 
                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" class="form-control" 
                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    <small>Username cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label>Account Type</label>
                    <input type="text" class="form-control" 
                           value="<?php echo ucfirst($user['role']); ?>" disabled>
                </div>
                
                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" class="form-control" 
                           value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" disabled>
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>
    </div>
    
    <div class="col">
        <div class="card">
            <h2>Learning Statistics</h2>
            <div class="profile-info">
                <div class="info-card">
                    <h3>Total Courses</h3>
                    <p style="font-size: 2rem; color: #4a6fa5;">5</p>
                </div>
                
                <div class="info-card">
                    <h3>Completed</h3>
                    <p style="font-size: 2rem; color: #4fc3a1;">3</p>
                </div>
                
                <div class="info-card">
                    <h3>In Progress</h3>
                    <p style="font-size: 2rem; color: #ffc107;">2</p>
                </div>
                
                <div class="info-card">
                    <h3>Learning Hours</h3>
                    <p style="font-size: 2rem; color: #dc3545;">42</p>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h2>Certificates</h2>
            <div style="padding: 20px;">
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
                    <h4>Web Development Certificate</h4>
                    <p>Issued: June 15, 2024</p>
                    <a href="#" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Download
                    </a>
                </div>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
                    <h4>JavaScript Fundamentals</h4>
                    <p>Issued: May 28, 2024</p>
                    <a href="#" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Download
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>