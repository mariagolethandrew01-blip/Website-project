<?php
session_start();
require_once 'config.php';
requireLogin();

// Handle settings updates
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile settings
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $bio = trim($_POST['bio']);
        $phone = trim($_POST['phone']);
        $location = trim($_POST['location']);
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, bio = ?, phone = ?, location = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $full_name, $email, $bio, $phone, $location, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                // Update session data
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                $success_message = "Profile updated successfully!";
                
                // Log activity
                logActivity($conn, $_SESSION['user_id'], 'update_profile', 'Updated profile settings');
            } else {
                $error_message = "Failed to update profile.";
            }
        }
    }
    
    elseif (isset($_POST['change_password'])) {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Get current password hash
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (password_verify($current_password, $result['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 8) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success_message = "Password changed successfully!";
                        
                        // Send email notification
                        sendPasswordChangeEmail($_SESSION['email'], $_SESSION['full_name']);
                        
                        // Log activity
                        logActivity($conn, $_SESSION['user_id'], 'change_password', 'Changed password');
                    } else {
                        $error_message = "Failed to change password.";
                    }
                } else {
                    $error_message = "New password must be at least 8 characters long.";
                }
            } else {
                $error_message = "New passwords do not match.";
            }
        } else {
            $error_message = "Current password is incorrect.";
        }
    }
    
    elseif (isset($_POST['update_notifications'])) {
        // Update notification settings
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $course_updates = isset($_POST['course_updates']) ? 1 : 0;
        $assignment_reminders = isset($_POST['assignment_reminders']) ? 1 : 0;
        $promotional_emails = isset($_POST['promotional_emails']) ? 1 : 0;
        $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
        
        $stmt = $conn->prepare("
            INSERT INTO user_settings (user_id, email_notifications, course_updates, assignment_reminders, promotional_emails, push_notifications) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            email_notifications = VALUES(email_notifications),
            course_updates = VALUES(course_updates),
            assignment_reminders = VALUES(assignment_reminders),
            promotional_emails = VALUES(promotional_emails),
            push_notifications = VALUES(push_notifications),
            updated_at = NOW()
        ");
        
        $stmt->bind_param("iiiiii", $_SESSION['user_id'], $email_notifications, $course_updates, $assignment_reminders, $promotional_emails, $push_notifications);
        
        if ($stmt->execute()) {
            $success_message = "Notification settings updated!";
            
            // Log activity
            logActivity($conn, $_SESSION['user_id'], 'update_notifications', 'Updated notification settings');
        } else {
            $error_message = "Failed to update notification settings.";
        }
    }
    
    elseif (isset($_POST['update_privacy'])) {
        // Update privacy settings
        $profile_visibility = $_POST['profile_visibility'];
        $show_email = isset($_POST['show_email']) ? 1 : 0;
        $show_courses = isset($_POST['show_courses']) ? 1 : 0;
        $show_progress = isset($_POST['show_progress']) ? 1 : 0;
        $data_sharing = isset($_POST['data_sharing']) ? 1 : 0;
        
        $stmt = $conn->prepare("
            INSERT INTO user_settings (user_id, profile_visibility, show_email, show_courses, show_progress, data_sharing) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            profile_visibility = VALUES(profile_visibility),
            show_email = VALUES(show_email),
            show_courses = VALUES(show_courses),
            show_progress = VALUES(show_progress),
            data_sharing = VALUES(data_sharing),
            updated_at = NOW()
        ");
        
        $stmt->bind_param("isiiii", $_SESSION['user_id'], $profile_visibility, $show_email, $show_courses, $show_progress, $data_sharing);
        
        if ($stmt->execute()) {
            $success_message = "Privacy settings updated!";
            
            // Log activity
            logActivity($conn, $_SESSION['user_id'], 'update_privacy', 'Updated privacy settings');
        } else {
            $error_message = "Failed to update privacy settings.";
        }
    }
    
    elseif (isset($_POST['update_security'])) {
        // Update security settings
        $two_factor_auth = isset($_POST['two_factor_auth']) ? 1 : 0;
        $login_alerts = isset($_POST['login_alerts']) ? 1 : 0;
        $session_timeout = intval($_POST['session_timeout']);
        $auto_logout = isset($_POST['auto_logout']) ? 1 : 0;
        
        $stmt = $conn->prepare("
            INSERT INTO user_settings (user_id, two_factor_auth, login_alerts, session_timeout, auto_logout) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            two_factor_auth = VALUES(two_factor_auth),
            login_alerts = VALUES(login_alerts),
            session_timeout = VALUES(session_timeout),
            auto_logout = VALUES(auto_logout),
            updated_at = NOW()
        ");
        
        $stmt->bind_param("iiiii", $_SESSION['user_id'], $two_factor_auth, $login_alerts, $session_timeout, $auto_logout);
        
        if ($stmt->execute()) {
            $success_message = "Security settings updated!";
            
            // Log activity
            logActivity($conn, $_SESSION['user_id'], 'update_security', 'Updated security settings');
        } else {
            $error_message = "Failed to update security settings.";
        }
    }
    
    elseif (isset($_POST['update_system_settings']) && isAdmin()) {
        // Update system settings (admin only)
        $site_title = trim($_POST['site_title']);
        $site_email = trim($_POST['site_email']);
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        $registration_enabled = isset($_POST['registration_enabled']) ? 1 : 0;
        $email_verification = isset($_POST['email_verification']) ? 1 : 0;
        $max_file_size = intval($_POST['max_file_size']);
        
        // Update system settings in database
        $settings = [
            'site_title' => $site_title,
            'site_email' => $site_email,
            'maintenance_mode' => $maintenance_mode,
            'registration_enabled' => $registration_enabled,
            'email_verification' => $email_verification,
            'max_file_size' => $max_file_size
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("
                INSERT INTO system_settings (setting_key, setting_value) 
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }
        
        $success_message = "System settings updated!";
        
        // Log activity
        logActivity($conn, $_SESSION['user_id'], 'update_system_settings', 'Updated system settings');
    }
    
    elseif (isset($_POST['upload_avatar'])) {
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
            $avatar = $_FILES['avatar'];
            
            // Validate image
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($avatar['type'], $allowed_types)) {
                $error_message = "Only JPG, PNG, and GIF images are allowed.";
            } elseif ($avatar['size'] > $max_size) {
                $error_message = "Image size must be less than 2MB.";
            } else {
                // Generate unique filename
                $extension = pathinfo($avatar['name'], PATHINFO_EXTENSION);
                $filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $extension;
                $upload_path = 'uploads/avatars/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_path)) {
                    mkdir($upload_path, 0777, true);
                }
                
                $target_file = $upload_path . $filename;
                
                if (move_uploaded_file($avatar['tmp_name'], $target_file)) {
                    // Delete old avatar if exists
                    $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result()->fetch_assoc();
                    
                    if ($result['avatar'] && file_exists($result['avatar'])) {
                        unlink($result['avatar']);
                    }
                    
                    // Update database
                    $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->bind_param("si", $target_file, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $_SESSION['avatar'] = $target_file;
                        $success_message = "Avatar updated successfully!";
                        
                        // Log activity
                        logActivity($conn, $_SESSION['user_id'], 'update_avatar', 'Updated profile avatar');
                    } else {
                        $error_message = "Failed to update avatar.";
                        unlink($target_file);
                    }
                } else {
                    $error_message = "Failed to upload avatar.";
                }
            }
        } else {
            $error_message = "Please select an image to upload.";
        }
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch user settings
$settings = [];
$stmt = $conn->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $settings = $result->fetch_assoc();
}

// Fetch system settings (for admin)
$system_settings = [];
if (isAdmin()) {
    $result = $conn->query("SELECT * FROM system_settings");
    while ($row = $result->fetch_assoc()) {
        $system_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Fetch activity logs
$activity_logs = [];
$stmt = $conn->prepare("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY timestamp DESC LIMIT 10");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$activity_logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Helper functions
function logActivity($conn, $user_id, $activity_type, $details) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, activity_type, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $activity_type, $details, $ip_address, $user_agent);
    $stmt->execute();
}

function sendPasswordChangeEmail($email, $name) {
    // In production, implement actual email sending
    $subject = "Password Changed - E-Learning Platform";
    $message = "Hello $name,\n\n";
    $message .= "Your password has been successfully changed.\n";
    $message .= "If you didn't make this change, please contact support immediately.\n\n";
    $message .= "Best regards,\nE-Learning Team";
    
    // mail($email, $subject, $message);
    return true;
}

// Return a friendly device name from a user agent string
function getDeviceName($user_agent) {
    $ua = strtolower($user_agent ?? '');
    if (strpos($ua, 'iphone') !== false) return 'iPhone';
    if (strpos($ua, 'ipad') !== false) return 'iPad';
    if (strpos($ua, 'android') !== false) return 'Android Device';
    if (strpos($ua, 'windows') !== false) return 'Windows PC';
    if (strpos($ua, 'macintosh') !== false || strpos($ua, 'mac os') !== false) return 'Mac';
    if (strpos($ua, 'linux') !== false) return 'Linux Device';
    return 'Unknown Device';
}

?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="../css/style.css">

<div class="settings-container">
    <!-- Header -->
    <div class="settings-header">
        <h1>
            <i class="fas fa-cog"></i>
            Settings
        </h1>
        <p>Manage your account preferences and settings</p>
    </div>

    <!-- Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <div class="settings-layout">
        <!-- Sidebar Navigation -->
        <aside class="settings-sidebar">
            <div class="user-profile-card">
                <div class="profile-avatar">
                    <?php if ($user['avatar']): ?>
                        <img src="<?php echo $user['avatar']; ?>" alt="Profile Avatar">
                    <?php else: ?>
                        <div class="avatar-initials">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <button class="avatar-upload" onclick="document.getElementById('avatarInput').click()">
                        <i class="fas fa-camera"></i>
                    </button>
                    <form method="POST" action="" enctype="multipart/form-data" style="display: none;">
                        <input type="file" id="avatarInput" name="avatar" accept="image/*" onchange="this.form.submit()">
                        <input type="hidden" name="upload_avatar" value="1">
                    </form>
                </div>
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <p><?php echo $user['email']; ?></p>
                    <span class="user-role"><?php echo ucfirst($user['role']); ?></span>
                </div>
            </div>

            <nav class="settings-nav">
                <ul>
                    <li class="active">
                        <a href="#profile">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <a href="#security">
                            <i class="fas fa-shield-alt"></i>
                            <span>Security</span>
                        </a>
                    </li>
                    <li>
                        <a href="#notifications">
                            <i class="fas fa-bell"></i>
                            <span>Notifications</span>
                        </a>
                    </li>
                    <li>
                        <a href="#privacy">
                            <i class="fas fa-lock"></i>
                            <span>Privacy</span>
                        </a>
                    </li>
                    <li>
                        <a href="#account">
                            <i class="fas fa-user-cog"></i>
                            <span>Account</span>
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                    <li>
                        <a href="#system">
                            <i class="fas fa-server"></i>
                            <span>System Settings</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="settings-content">
            <!-- Profile Settings -->
            <section id="profile" class="settings-section active">
                <div class="section-header">
                    <h2><i class="fas fa-user"></i> Profile Settings</h2>
                    <p>Update your personal information and preferences</p>
                </div>

                <form method="POST" action="" class="settings-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" class="form-control" value="<?php echo $user['username']; ?>" disabled>
                            <small>Username cannot be changed</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $user['email']; ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" class="form-control" rows="4" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <!-- Security Settings -->
            <section id="security" class="settings-section">
                <div class="section-header">
                    <h2><i class="fas fa-shield-alt"></i> Security Settings</h2>
                    <p>Manage your account security and authentication</p>
                </div>

                <!-- Change Password -->
                <div class="security-card">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                    <form method="POST" action="" class="settings-form">
                        <div class="form-group">
                            <label>Current Password *</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>New Password *</label>
                                <input type="password" name="new_password" class="form-control" required>
                                <small>Minimum 8 characters</small>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password *</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security Preferences -->
                <div class="security-card">
                    <h3><i class="fas fa-user-shield"></i> Security Preferences</h3>
                    <form method="POST" action="" class="settings-form">
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="two_factor_auth" <?php echo $settings['two_factor_auth'] ?? 0 ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Enable Two-Factor Authentication</span>
                            </label>
                            <small>Add an extra layer of security to your account</small>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="login_alerts" <?php echo $settings['login_alerts'] ?? 1 ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Send login alerts</span>
                            </label>
                            <small>Get notified of new sign-ins to your account</small>
                        </div>

                        <div class="form-group">
                            <label>Session Timeout</label>
                            <select name="session_timeout" class="form-control">
                                <option value="15" <?php echo ($settings['session_timeout'] ?? 30) == 15 ? 'selected' : ''; ?>>15 minutes</option>
                                <option value="30" <?php echo ($settings['session_timeout'] ?? 30) == 30 ? 'selected' : ''; ?>>30 minutes</option>
                                <option value="60" <?php echo ($settings['session_timeout'] ?? 30) == 60 ? 'selected' : ''; ?>>1 hour</option>
                                <option value="120" <?php echo ($settings['session_timeout'] ?? 30) == 120 ? 'selected' : ''; ?>>2 hours</option>
                                <option value="240" <?php echo ($settings['session_timeout'] ?? 30) == 240 ? 'selected' : ''; ?>>4 hours</option>
                            </select>
                            <small>Automatically logout after period of inactivity</small>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="auto_logout" <?php echo $settings['auto_logout'] ?? 1 ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Enable auto-logout on browser close</span>
                            </label>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_security" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Security Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Active Sessions -->
                <div class="security-card">
                    <h3><i class="fas fa-laptop"></i> Active Sessions</h3>
                    <div class="sessions-list">
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM user_sessions WHERE user_id = ? AND is_active = 1 ORDER BY last_activity DESC");
                        $stmt->bind_param("i", $_SESSION['user_id']);
                        $stmt->execute();
                        $sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        
                        if (!empty($sessions)):
                        ?>
                        <?php foreach ($sessions as $session): ?>
                        <div class="session-item <?php echo $session['session_id'] == session_id() ? 'current-session' : ''; ?>">
                            <div class="session-icon">
                                <i class="fas fa-<?php echo strpos($session['user_agent'], 'Mobile') !== false ? 'mobile-alt' : 'laptop'; ?>"></i>
                            </div>
                            <div class="session-info">
                                <h4><?php echo getDeviceName($session['user_agent']); ?></h4>
                                <p>IP: <?php echo $session['ip_address']; ?></p>
                                <small>Last active: <?php echo date('M d, H:i', strtotime($session['last_activity'])); ?></small>
                            </div>
                            <?php if ($session['session_id'] != session_id()): ?>
                            <button class="btn btn-sm btn-danger" onclick="terminateSession('<?php echo $session['session_id']; ?>')">
                                Terminate
                            </button>
                            <?php else: ?>
                            <span class="badge current">Current</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-slash"></i>
                            <p>No active sessions found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Notification Settings -->
            <section id="notifications" class="settings-section">
                <div class="section-header">
                    <h2><i class="fas fa-bell"></i> Notification Settings</h2>
                    <p>Configure how and when you receive notifications</p>
                </div>

                <form method="POST" action="" class="settings-form">
                    <div class="notification-category">
                        <h3><i class="fas fa-envelope"></i> Email Notifications</h3>
                        
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="email_notifications" <?php echo $settings['email_notifications'] ?? 1 ? 'checked' : ''; ?>>
                                <span class="checkbox-custom"></span>
                                <span>Enable email notifications</span>
                            </label>
                            <small>Receive important updates via email</small>
                        </div>

                        <div class="form-group"></div>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>

<script>
// Sidebar navigation
document.querySelectorAll('.settings-nav a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const target = this.getAttribute('href');
        
        // Hide all sections
        document.querySelectorAll('.settings-section').forEach(section => {
            section.classList.remove('active');
        });
        
        // Remove active class from nav items
        document.querySelectorAll('.settings-nav li').forEach(li => {
            li.classList.remove('active');
        });
        
        // Show target section
        if (target === '#profile') {
            document.getElementById('profile').classList.add('active');
        } else {
            document.querySelector(target)?.classList.add('active');
        }
        
        // Add active class to clicked nav item
        this.parentElement.classList.add('active');
    });
});

// Terminate session function
function terminateSession(sessionId) {
    if (confirm('Are you sure you want to terminate this session?')) {
        const formData = new FormData();
        formData.append('session_id', sessionId);
        
        fetch('terminate_session.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Session terminated successfully');
                location.reload();
            } else {
                alert('Failed to terminate session: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error terminating session');
        });
    }
}

// Initialize sidebar on page load
window.addEventListener('load', function() {
    const profileLink = document.querySelector('a[href="#profile"]');
    if (profileLink) {
        profileLink.parentElement.classList.add('active');
    }
});
</script>

<?php include 'includes/footer.php'; ?>