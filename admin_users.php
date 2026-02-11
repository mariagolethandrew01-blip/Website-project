<?php
session_start();
require_once 'config.php';
requireAdmin();

// Handle user actions
$action_message = '';
$action_error = '';

if (isset($_POST['action'])) {
    $user_id = intval($_POST['user_id']);
    
    switch ($_POST['action']) {
        case 'promote':
            $new_role = $_POST['new_role'];
            if (promoteUser($conn, $user_id, $new_role)) {
                $action_message = "User promoted to $new_role successfully!";
            } else {
                $action_error = "Failed to promote user.";
            }
            break;
            
        case 'demote':
            if (demoteUser($conn, $user_id)) {
                $action_message = "User demoted to student successfully!";
            } else {
                $action_error = "Failed to demote user.";
            }
            break;
            
        case 'delete':
            if (deleteUser($conn, $user_id)) {
                $action_message = "User deleted successfully!";
            } else {
                $action_error = "Failed to delete user.";
            }
            break;
            
        case 'suspend':
            if (suspendUser($conn, $user_id)) {
                $action_message = "User suspended successfully!";
            } else {
                $action_error = "Failed to suspend user.";
            }
            break;
            
        case 'activate':
            if (activateUser($conn, $user_id)) {
                $action_message = "User activated successfully!";
            } else {
                $action_error = "Failed to activate user.";
            }
            break;
    }
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_users'])) {
    $selected_users = $_POST['selected_users'];
    $bulk_action = $_POST['bulk_action'];
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($selected_users as $user_id) {
        $user_id = intval($user_id);
        
        switch ($bulk_action) {
            case 'promote_student':
                if (promoteUser($conn, $user_id, 'student')) $success_count++;
                else $error_count++;
                break;
                
            case 'promote_instructor':
                if (promoteUser($conn, $user_id, 'instructor')) $success_count++;
                else $error_count++;
                break;
                
            case 'promote_admin':
                if (promoteUser($conn, $user_id, 'admin')) $success_count++;
                else $error_count++;
                break;
                
            case 'suspend':
                if (suspendUser($conn, $user_id)) $success_count++;
                else $error_count++;
                break;
                
            case 'activate':
                if (activateUser($conn, $user_id)) $success_count++;
                else $error_count++;
                break;
                
            case 'delete':
                if (deleteUser($conn, $user_id)) $success_count++;
                else $error_count++;
                break;
        }
    }
    
    if ($success_count > 0) {
        $action_message = "Bulk action completed: $success_count users processed successfully";
        if ($error_count > 0) {
            $action_message .= ", $error_count failed";
        }
    }
}

// Handle add user
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $action_error = "All required fields must be filled.";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $action_error = "Email or username already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $role);
            
            if ($stmt->execute()) {
                $action_message = "User added successfully!";
                
                // Send welcome email (optional)
                sendWelcomeEmail($email, $full_name, $username, $role);
                
                // Log activity
                logActivity($conn, $_SESSION['user_id'], 'add_user', "Added new user: $full_name ($email) as $role");
            } else {
                $action_error = "Failed to add user.";
            }
        }
    }
}

// Fetch users with filters
$filter_role = $_GET['role'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$search_term = $_GET['search'] ?? '';

// Build query
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM user_courses WHERE user_id = u.id) as course_count,
          (SELECT COUNT(*) FROM activity_logs WHERE user_id = u.id) as activity_count
          FROM users u WHERE 1=1";
$params = [];
$types = '';

if ($filter_role != 'all') {
    $query .= " AND u.role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

if ($filter_status != 'all') {
    $query .= " AND u.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if (!empty($search_term)) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $search_like = "%$search_term%";
    $params[] = $search_like;
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= 'sss';
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'students' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'],
    'instructors' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'instructor'")->fetch_assoc()['count'],
    'admins' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'],
    'active' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'],
    'suspended' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'suspended'")->fetch_assoc()['count'],
];

// Helper functions
function promoteUser($conn, $user_id, $new_role) {
    if ($user_id == $_SESSION['user_id']) {
        return false; // Cannot modify self
    }
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'promote_user', "Promoted user ID $user_id to $new_role");
        return true;
    }
    return false;
}

function demoteUser($conn, $user_id) {
    if ($user_id == $_SESSION['user_id']) {
        return false; // Cannot modify self
    }
    
    $stmt = $conn->prepare("UPDATE users SET role = 'student' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'demote_user', "Demoted user ID $user_id to student");
        return true;
    }
    return false;
}

function deleteUser($conn, $user_id) {
    if ($user_id == $_SESSION['user_id']) {
        return false; // Cannot delete self
    }
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'delete_user', "Deleted user ID $user_id");
        return true;
    }
    return false;
}

function suspendUser($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'suspend_user', "Suspended user ID $user_id");
        return true;
    }
    return false;
}

function activateUser($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'activate_user', "Activated user ID $user_id");
        return true;
    }
    return false;
}

function sendWelcomeEmail($email, $name, $username, $role) {
    // In production, implement actual email sending
    // This is a placeholder function
    $subject = "Welcome to E-Learning Platform!";
    $message = "Hello $name,\n\n";
    $message .= "Your account has been created with the following details:\n";
    $message .= "Username: $username\n";
    $message .= "Role: $role\n\n";
    $message .= "Please login at: " . SITE_URL . "/login.php\n\n";
    $message .= "Best regards,\nE-Learning Team";
    
    // mail($email, $subject, $message);
    return true;
}

function logActivity($conn, $user_id, $activity_type, $details) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, activity_type, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $activity_type, $details, $ip_address, $user_agent);
    $stmt->execute();
}
?>

<?php include 'includes/header.php'; ?>

<div class="users-management-container">
    <!-- Header -->
    <div class="page-header">
        <div class="header-left">
            <h1>
                <i class="fas fa-users-cog"></i>
                User Management
            </h1>
            <p>Manage user accounts, roles, and permissions</p>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="showAddUserModal()">
                <i class="fas fa-user-plus"></i> Add New User
            </button>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($action_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $action_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($action_error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $action_error; ?>
        </div>
    <?php endif; ?>

    <!-- Quick Stats -->
    <div class="quick-stats-grid">
        <div class="stat-card total">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Users</p>
            </div>
        </div>
        
        <div class="stat-card students">
            <div class="stat-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['students']; ?></h3>
                <p>Students</p>
            </div>
        </div>
        
        <div class="stat-card instructors">
            <div class="stat-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['instructors']; ?></h3>
                <p>Instructors</p>
            </div>
        </div>
        
        <div class="stat-card admins">
            <div class="stat-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['admins']; ?></h3>
                <p>Administrators</p>
            </div>
        </div>
        
        <div class="stat-card active">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['active']; ?></h3>
                <p>Active Users</p>
            </div>
        </div>
        
        <div class="stat-card suspended">
            <div class="stat-icon">
                <i class="fas fa-user-slash"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['suspended']; ?></h3>
                <p>Suspended Users</p>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="filters-section">
        <form method="GET" action="" class="filters-form">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search_term); ?>">
                <button type="submit" class="btn-search">Search</button>
            </div>
            
            <div class="filter-controls">
                <div class="filter-group">
                    <label><i class="fas fa-user-tag"></i> Role:</label>
                    <select name="role" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_role == 'all' ? 'selected' : ''; ?>>All Roles</option>
                        <option value="student" <?php echo $filter_role == 'student' ? 'selected' : ''; ?>>Students</option>
                        <option value="instructor" <?php echo $filter_role == 'instructor' ? 'selected' : ''; ?>>Instructors</option>
                        <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>Administrators</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-toggle-on"></i> Status:</label>
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo $filter_status == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>
                
                <button type="button" onclick="location.href='admin_users.php'" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Reset Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Bulk Actions -->
    <div class="bulk-actions">
        <form method="POST" action="" id="bulkForm">
            <div class="bulk-controls">
                <div class="bulk-select-all">
                    <label class="checkbox-label">
                        <input type="checkbox" id="selectAll">
                        <span class="checkbox-custom"></span>
                        <span>Select All</span>
                    </label>
                </div>
                
                <select name="bulk_action" class="bulk-action-select">
                    <option value="">Bulk Actions</option>
                    <option value="promote_student">Promote to Student</option>
                    <option value="promote_instructor">Promote to Instructor</option>
                    <option value="promote_admin">Promote to Admin</option>
                    <option value="suspend">Suspend Users</option>
                    <option value="activate">Activate Users</option>
                    <option value="delete">Delete Users</option>
                </select>
                
                <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                    <i class="fas fa-play"></i> Apply
                </button>
            </div>

            <!-- Users Table -->
            <div class="users-table">
                <table>
                    <thead>
                        <tr>
                            <th width="50">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="selectAllRows">
                                    <span class="checkbox-custom"></span>
                                </label>
                            </th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Courses</th>
                            <th>Activity</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" class="user-checkbox">
                                        <span class="checkbox-custom"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="user-info">
                                            <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                            <p><?php echo $user['email']; ?></p>
                                            <small>@<?php echo $user['username']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge <?php echo $user['role']; ?>">
                                        <i class="fas fa-user-<?php echo $user['role'] == 'admin' ? 'shield' : ($user['role'] == 'instructor' ? 'tie' : 'graduate'); ?>"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['status']; ?>">
                                        <i class="fas fa-circle"></i>
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="course-count">
                                        <i class="fas fa-book"></i>
                                        <?php echo $user['course_count']; ?> courses
                                    </div>
                                </td>
                                <td>
                                    <div class="activity-count">
                                        <i class="fas fa-history"></i>
                                        <?php echo $user['activity_count']; ?> activities
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <div class="dropdown">
                                            <button class="btn-action">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dropdown-menu">
                                                <a href="profile.php?id=<?php echo $user['id']; ?>" class="dropdown-item">
                                                    <i class="fas fa-eye"></i> View Profile
                                                </a>
                                                <button onclick="showEditModal(<?php echo $user['id']; ?>)" class="dropdown-item">
                                                    <i class="fas fa-edit"></i> Edit User
                                                </button>
                                                
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <div class="dropdown-divider"></div>
                                                
                                                <?php if ($user['role'] != 'admin'): ?>
                                                <button onclick="promoteUser(<?php echo $user['id']; ?>, 'admin')" class="dropdown-item">
                                                    <i class="fas fa-user-shield"></i> Promote to Admin
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($user['role'] != 'instructor'): ?>
                                                <button onclick="promoteUser(<?php echo $user['id']; ?>, 'instructor')" class="dropdown-item">
                                                    <i class="fas fa-chalkboard-teacher"></i> Promote to Instructor
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($user['role'] != 'student'): ?>
                                                <button onclick="demoteUser(<?php echo $user['id']; ?>)" class="dropdown-item">
                                                    <i class="fas fa-user-graduate"></i> Demote to Student
                                                </button>
                                                <?php endif; ?>
                                                
                                                <div class="dropdown-divider"></div>
                                                
                                                <?php if ($user['status'] == 'active'): ?>
                                                <button onclick="suspendUser(<?php echo $user['id']; ?>)" class="dropdown-item text-warning">
                                                    <i class="fas fa-user-slash"></i> Suspend User
                                                </button>
                                                <?php else: ?>
                                                <button onclick="activateUser(<?php echo $user['id']; ?>)" class="dropdown-item text-success">
                                                    <i class="fas fa-user-check"></i> Activate User
                                                </button>
                                                <?php endif; ?>
                                                
                                                <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="dropdown-item text-danger">
                                                    <i class="fas fa-trash"></i> Delete User
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-user-slash"></i>
                                        <h4>No Users Found</h4>
                                        <p>No users match your search criteria.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    <!-- Pagination -->
    <div class="pagination">
        <button class="page-btn disabled">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="page-btn active">1</button>
        <button class="page-btn">2</button>
        <button class="page-btn">3</button>
        <span class="page-dots">...</span>
        <button class="page-btn">10</button>
        <button class="page-btn">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New User</h3>
            <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="" id="addUserForm">
                <input type="hidden" name="add_user" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                        <small>Minimum 8 characters</small>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="student">Student</option>
                        <option value="instructor">Instructor</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Send Welcome Email</label>
                    <label class="checkbox-label">
                        <input type="checkbox" name="send_welcome" checked>
                        <span class="checkbox-custom"></span>
                        <span>Send welcome email with login credentials</span>
                    </label>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button>
            <button class="btn btn-primary" onclick="document.getElementById('addUserForm').submit()">Add User</button>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit User</h3>
            <button class="modal-close" onclick="closeModal('editUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="editUserContent">
                Loading user data...
            </div>
        </div>
    </div>
</div>

<!-- Promotion Modal -->
<div id="promotionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-shield"></i> Promote User</h3>
            <button class="modal-close" onclick="closeModal('promotionModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="promotionMessage">Are you sure you want to promote this user?</p>
            <form method="POST" action="" id="promotionForm">
                <input type="hidden" name="user_id" id="promotionUserId">
                <input type="hidden" name="action" value="promote">
                <input type="hidden" name="new_role" id="newRole">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('promotionModal')">Cancel</button>
            <button class="btn btn-primary" onclick="document.getElementById('promotionForm').submit()">Confirm Promotion</button>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmation</h3>
            <button class="modal-close" onclick="closeModal('confirmationModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirmationMessage">Are you sure you want to perform this action?</p>
            <form method="POST" action="" id="confirmationForm">
                <input type="hidden" name="user_id" id="confirmationUserId">
                <input type="hidden" name="action" id="confirmationAction">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('confirmationModal')">Cancel</button>
            <button class="btn btn-danger" onclick="document.getElementById('confirmationForm').submit()">Confirm</button>
        </div>
    </div>
</div>

<style>
.users-management-container {
    padding: 20px;
    background: #f5f7fa;
    min-height: 100vh;
}

/* Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header-left h1 {
    display: flex;
    align-items: center;
    gap: 15px;
    color: #2c3e50;
    margin-bottom: 10px;
}

.header-left p {
    color: #6c757d;
    margin: 0;
}

/* Quick Stats */
.quick-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.stat-card.total {
    border-left: 5px solid #4a6fa5;
}

.stat-card.students {
    border-left: 5px solid #4fc3a1;
}

.stat-card.instructors {
    border-left: 5px solid #ffc107;
}

.stat-card.admins {
    border-left: 5px solid #dc3545;
}

.stat-card.active {
    border-left: 5px solid #28a745;
}

.stat-card.suspended {
    border-left: 5px solid #6c757d;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
}

.stat-card.total .stat-icon {
    background: rgba(74, 111, 165, 0.1);
    color: #4a6fa5;
}

.stat-card.students .stat-icon {
    background: rgba(79, 195, 161, 0.1);
    color: #4fc3a1;
}

.stat-card.instructors .stat-icon {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.stat-card.admins .stat-icon {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.stat-card.active .stat-icon {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.stat-card.suspended .stat-icon {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
}

.stat-content h3 {
    margin: 0 0 5px 0;
    color: #2c3e50;
    font-size: 2rem;
}

.stat-content p {
    margin: 0;
    color: #6c757d;
}

/* Filters */
.filters-section {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}

.search-box {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.search-box i {
    color: #6c757d;
    font-size: 1.2rem;
}

.search-box input {
    flex: 1;
    padding: 12px 20px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    font-size: 1rem;
}

.btn-search {
    padding: 12px 30px;
    background: #4a6fa5;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
}

.filter-controls {
    display: flex;
    gap: 20px;
    align-items: center;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-group label {
    color: #2c3e50;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-select {
    padding: 10px 15px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: white;
    min-width: 150px;
}

/* Bulk Actions */
.bulk-actions {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}

.bulk-controls {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
}

.bulk-select-all {
    display: flex;
    align-items: center;
    gap: 10px;
}

.bulk-action-select {
    padding: 10px 15px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: white;
    min-width: 200px;
}

/* Users Table */
.users-table {
    overflow-x: auto;
}

.users-table table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.users-table thead {
    background: #f8f9fa;
}

.users-table th {
    padding: 15px;
    text-align: left;
    color: #2c3e50;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.users-table td {
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
}

.users-table tr:hover {
    background: #f8f9fa;
}

/* User Cell */
.user-cell {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-avatar {
    width: 45px;
    height: 45px;
    background: #4a6fa5;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
}

.user-info h4 {
    margin: 0 0 5px 0;
    color: #2c3e50;
}

.user-info p {
    margin: 0 0 5px 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.user-info small {
    color: #adb5bd;
    font-size: 0.8rem;
}

/* Badges */
.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.role-badge.admin {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.role-badge.instructor {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.role-badge.student {
    background: rgba(79, 195, 161, 0.1);
    color: #4fc3a1;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-badge.active {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.status-badge.suspended {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
}

.status-badge.pending {
    background: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.status-badge i.fa-circle {
    font-size: 0.6rem;
}

.course-count, .activity-count {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #6c757d;
    font-size: 0.9rem;
}

.course-count i, .activity-count i {
    color: #4a6fa5;
}

/* Action Buttons */
.action-buttons {
    position: relative;
}

.btn-action {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    background: white;
    color: #6c757d;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.btn-action:hover {
    background: #f8f9fa;
    border-color: #4a6fa5;
    color: #4a6fa5;
}

.dropdown {
    position: relative;
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    min-width: 200px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    z-index: 100;
    display: none;
    border: 1px solid #dee2e6;
}

.dropdown:hover .dropdown-menu {
    display: block;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 15px;
    color: #2c3e50;
    text-decoration: none;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    transition: background-color 0.3s;
}

.dropdown-item:hover {
    background: #f8f9fa;
}

.dropdown-divider {
    height: 1px;
    background: #dee2e6;
    margin: 5px 0;
}

.dropdown-item.text-warning {
    color: #ffc107;
}

.dropdown-item.text-success {
    color: #28a745;
}

.dropdown-item.text-danger {
    color: #dc3545;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 30px;
}

.page-btn {
    width: 40px;
    height: 40px;
    border: 1px solid #dee2e6;
    background: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
}

.page-btn:hover:not(.disabled):not(.active) {
    border-color: #4a6fa5;
    color: #4a6fa5;
}

.page-btn.active {
    background: #4a6fa5;
    color: white;
    border-color: #4a6fa5;
}

.page-btn.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.page-dots {
    display: flex;
    align-items: center;
    padding: 0 10px;
    color: #6c757d;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    color: #dee2e6;
    margin-bottom: 15px;
}

.empty-state h4 {
    margin: 0 0 10px 0;
    color: #6c757d;
}

.empty-state p {
    margin: 0;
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

/* Form Styles in Modal */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 500;
}

.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    font-size: 1rem;
}

.form-control:focus {
    outline: none;
    border-color: #4a6fa5;
    box-shadow: 0 0 0 3px rgba(74, 111, 165, 0.1);
}

/* Checkbox */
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

/* Responsive */
@media (max-width: 1024px) {
    .quick-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        gap: 20px;
        align-items: flex-start;
    }
    
    .filter-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .bulk-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .quick-stats-grid {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        width: 95%;
        margin: 10px;
    }
}
</style>

<script>
// Select all checkboxes
document.getElementById('selectAll').addEventListener('change', function(e) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = e.target.checked;
    });
});

document.getElementById('selectAllRows').addEventListener('change', function(e) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = e.target.checked;
    });
});

// Bulk action confirmation
function confirmBulkAction() {
    const selectedCount = document.querySelectorAll('.user-checkbox:checked').length;
    const action = document.querySelector('.bulk-action-select').value;
    
    if (selectedCount === 0) {
        alert('Please select at least one user.');
        return false;
    }
    
    if (!action) {
        alert('Please select a bulk action.');
        return false;
    }
    
    let message = '';
    switch(action) {
        case 'delete':
            message = `Are you sure you want to delete ${selectedCount} user(s)? This action cannot be undone.`;
            break;
        case 'suspend':
            message = `Are you sure you want to suspend ${selectedCount} user(s)?`;
            break;
        case 'activate':
            message = `Are you sure you want to activate ${selectedCount} user(s)?`;
            break;
        default:
            message = `Are you sure you want to perform this action on ${selectedCount} user(s)?`;
    }
    
    return confirm(message);
}

// Modal functions
function showAddUserModal() {
    document.getElementById('addUserModal').style.display = 'flex';
}

function showEditModal(userId) {
    fetch('get_user.php?id=' + userId)
        .then(response => response.text())
        .then(html => {
            document.getElementById('editUserContent').innerHTML = html;
            document.getElementById('editUserModal').style.display = 'flex';
        });
}

function showPromotionModal(userId, newRole) {
    document.getElementById('promotionUserId').value = userId;
    document.getElementById('newRole').value = newRole;
    
    const roleNames = {
        'admin': 'Administrator',
        'instructor': 'Instructor',
        'student': 'Student'
    };
    
    document.getElementById('promotionMessage').textContent = 
        `Are you sure you want to promote this user to ${roleNames[newRole]}?`;
    
    document.getElementById('promotionModal').style.display = 'flex';
}

function showConfirmationModal(userId, action, message) {
    document.getElementById('confirmationUserId').value = userId;
    document.getElementById('confirmationAction').value = action;
    document.getElementById('confirmationMessage').textContent = message;
    document.getElementById('confirmationModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Action functions
function promoteUser(userId, newRole) {
    showPromotionModal(userId, newRole);
}

function demoteUser(userId) {
    showConfirmationModal(userId, 'demote', 'Are you sure you want to demote this user to student?');
}

function deleteUser(userId) {
    showConfirmationModal(userId, 'delete', 'Are you sure you want to delete this user? This action cannot be undone.');
}

function suspendUser(userId) {
    showConfirmationModal(userId, 'suspend', 'Are you sure you want to suspend this user?');
}

function activateUser(userId) {
    showConfirmationModal(userId, 'activate', 'Are you sure you want to activate this user?');
}

// Password validation
document.getElementById('addUserForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('password');
    const confirmPassword = document.querySelector('input[name="confirm_password"]');
    
    if (password.value.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long.');
        return;
    }
    
    if (password.value !== confirmPassword.value) {
        e.preventDefault();
        alert('Passwords do not match.');
        return;
    }
});

// Search with Enter key
document.querySelector('input[name="search"]').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        this.form.submit();
    }
});

// Export functionality
function exportUsers(format = 'csv') {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    window.open('export_users.php?' + params.toString(), '_blank');
}
</script>

<?php include 'includes/footer.php'; ?>