<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Check if user is super_admin (only super_admin can manage admin users)
$conn = getConnection();
$admin_id = $_SESSION['admin_id'];
$admin_check = $conn->prepare("SELECT role FROM admin_users WHERE id = ?");
$admin_check->bind_param("i", $admin_id);
$admin_check->execute();
$admin_result = $admin_check->get_result();
$admin_data = $admin_result->fetch_assoc();

if ($admin_data['role'] !== 'super_admin') {
    header('Location: dashboard');
    exit();
}

// Get database connection
$conn = getConnection();

// Handle form submissions
$message = '';
$message_type = '';

// Add new admin
if (isset($_POST['add_admin'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $conn->real_escape_string($_POST['role']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if email already exists
    $check_email = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $check_result = $check_email->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Email already exists!';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO admin_users (email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $email, $password, $full_name, $role, $status);
        
        if ($stmt->execute()) {
            $message = 'Admin user added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error adding admin user: ' . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    $check_email->close();
}

// Update admin
if (isset($_POST['update_admin'])) {
    $id = intval($_POST['admin_id']);
    $email = $conn->real_escape_string($_POST['email']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $role = $conn->real_escape_string($_POST['role']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if email already exists (excluding current admin)
    $check_email = $conn->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ?");
    $check_email->bind_param("si", $email, $id);
    $check_email->execute();
    $check_result = $check_email->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Email already exists!';
        $message_type = 'error';
    } else {
        // Build update query based on whether password is being changed
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin_users SET email = ?, password_hash = ?, full_name = ?, role = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $email, $password, $full_name, $role, $status, $id);
        } else {
            $stmt = $conn->prepare("UPDATE admin_users SET email = ?, full_name = ?, role = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $email, $full_name, $role, $status, $id);
        }
        
        if ($stmt->execute()) {
            $message = 'Admin user updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating admin user: ' . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    $check_email->close();
}

// Delete admin
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Prevent deleting yourself
    if ($id == $_SESSION['admin_id']) {
        $message = 'You cannot delete your own account!';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM admin_users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = 'Admin user deleted successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error deleting admin user: ' . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Get admin data for editing
$edit_admin = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_admin = $result->fetch_assoc();
    $stmt->close();
}

// Get all admin users
$query = "SELECT * FROM admin_users ORDER BY created_at DESC";
$result = $conn->query($query);
$admin_users = [];
while ($row = $result->fetch_assoc()) {
    $admin_users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admin Users | CapitalChainHub</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables for tables -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <style>
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --dark-bg: #0a0e17;
            --darker-bg: #050811;
            --card-bg: #0f1525;
            --text-color: #e0e0ff;
            --text-muted: #8a8aa3;
            --success-color: #00ff88;
            --warning-color: #ffaa00;
            --danger-color: #ff4d6d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-color);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            background-color: var(--darker-bg);
            min-height: 100vh;
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            border-right: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            position: sticky;
            top: 0;
            background-color: var(--darker-bg);
            z-index: 1;
        }
        
        .brand-logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .sidebar-menu {
            padding: 20px 0;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover,
        .menu-item.active {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            width: 24px;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        /* Top Navbar */
        .top-navbar {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        /* Cards */
        .stat-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
        }
        
        .form-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 25px;
        }
        
        .form-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-color);
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Tables */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            overflow-x: auto;
        }
        
        .table {
            color: var(--text-color);
            width: 100%;
            min-width: 800px;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            padding: 15px 12px;
            font-weight: 600;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            padding: 12px;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        /* Form Controls */
        .form-control, .form-select {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: rgba(0, 0, 0, 0.4);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        .form-label {
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        /* Status badges */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
        }
        
        .badge-success { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-warning { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-danger { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-info { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-primary { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
        /* Action buttons */
        .btn-admin {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
            color: white;
        }
        
        .btn-outline-admin {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-admin:hover {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
        }
        
        .btn-danger-admin {
            background: linear-gradient(90deg, var(--danger-color), #ff2a6d);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background: linear-gradient(90deg, #ff2a6d, var(--danger-color));
            color: white;
        }
        
        /* Message alerts */
        .alert-message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background-color: rgba(0, 255, 136, 0.1);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .alert-error {
            background-color: rgba(255, 77, 109, 0.1);
            border-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Mobile Toggle Button */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 101;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 99;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .top-navbar {
                margin-top: 60px;
            }
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 20px;
            }
            
            .main-content {
                padding: 15px;
            }
        }
        
        /* Page Loading Animation */
        .page-content {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Action buttons in table */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: nowrap;
        }
        
        .btn-icon {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            padding: 0;
        }
    </style>
</head>
<body>
    <!-- Sidebar Toggle for Mobile -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <?php include('layout/sidebar.php');?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php include('layout/navbar.php');?>
        
        <!-- Page Title -->
        <div class="top-navbar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0">Manage Admin Users</h3>
                    <p class="mb-0 text-muted">Add, edit, and delete administrator accounts</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo substr($_SESSION['admin_email'] ?? 'A', 0, 1); ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?php echo $_SESSION['admin_email'] ?? 'Admin'; ?></div>
                        <small class="text-muted">Super Admin</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Message Alert -->
        <?php if ($message): ?>
        <div class="alert-message alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
            <div class="d-flex align-items-center">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <span><?php echo $message; ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Add/Edit Admin Form -->
        <div class="form-container">
            <h4 class="form-title">
                <i class="fas fa-<?php echo $edit_admin ? 'edit' : 'user-plus'; ?> me-2"></i>
                <?php echo $edit_admin ? 'Edit Admin User' : 'Add New Admin User'; ?>
            </h4>
            
            <form method="POST" action="">
                <?php if ($edit_admin): ?>
                <input type="hidden" name="admin_id" value="<?php echo $edit_admin['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?php echo $edit_admin ? $edit_admin['full_name'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo $edit_admin ? $edit_admin['email'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">
                            Password <?php echo $edit_admin ? '(Leave blank to keep current)' : ''; ?>
                        </label>
                        <input type="password" class="form-control" id="password" name="password" 
                               <?php echo !$edit_admin ? 'required' : ''; ?>>
                        <small class="text-muted">Minimum 8 characters with letters and numbers</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               <?php echo !$edit_admin ? 'required' : ''; ?>>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="admin" <?php echo ($edit_admin && $edit_admin['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="editor" <?php echo ($edit_admin && $edit_admin['role'] == 'editor') ? 'selected' : ''; ?>>Editor</option>
                            <option value="super_admin" <?php echo ($edit_admin && $edit_admin['role'] == 'super_admin') ? 'selected' : ''; ?>>Super Admin</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($edit_admin && $edit_admin['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_admin && $edit_admin['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo ($edit_admin && $edit_admin['status'] == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3 mt-4">
                    <?php if ($edit_admin): ?>
                    <a href="admin_users.php" class="btn btn-outline-admin">
                        <i class="fas fa-times me-2"></i> Cancel
                    </a>
                    <button type="submit" name="update_admin" class="btn btn-admin">
                        <i class="fas fa-save me-2"></i> Update Admin
                    </button>
                    <?php else: ?>
                    <button type="submit" name="add_admin" class="btn btn-admin">
                        <i class="fas fa-plus me-2"></i> Add Admin User
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Admin Users Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">All Admin Users</h5>
                <div class="text-muted">
                    <i class="fas fa-users me-2"></i>
                    <?php echo count($admin_users); ?> admin users
                </div>
            </div>
            
            <table class="table dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admin_users as $admin): ?>
                    <tr>
                        <td><?php echo $admin['id']; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                    <?php echo substr($admin['full_name'], 0, 1); ?>
                                </div>
                                <?php echo htmlspecialchars($admin['full_name']); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $admin['role'] == 'super_admin' ? 'primary' : 
                                       ($admin['role'] == 'admin' ? 'info' : 'warning'); 
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $admin['role'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $admin['status'] == 'active' ? 'success' : 
                                       ($admin['status'] == 'inactive' ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo ucfirst($admin['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            echo $admin['last_login'] ? 
                                date('M d, Y H:i', strtotime($admin['last_login'])) : 
                                'Never';
                            ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="admin_users.php?edit=<?php echo $admin['id']; ?>" 
                                   class="btn btn-icon btn-outline-admin" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                <a href="admin_users.php?delete=<?php echo $admin['id']; ?>" 
                                   class="btn btn-icon btn-danger-admin" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this admin user? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn btn-icon btn-outline-admin" disabled title="Cannot delete yourself">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mainContent = document.getElementById('mainContent');
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });
        
        // Close sidebar when clicking overlay
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Password validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        function validatePassword() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords don't match");
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
        
        password.onchange = validatePassword;
        confirmPassword.onkeyup = validatePassword;
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            if (password.value && password.value.length < 8) {
                alert('Password must be at least 8 characters long');
                e.preventDefault();
                return false;
            }
            
            if (password.value && !/(?=.*[a-zA-Z])(?=.*[0-9])/.test(password.value)) {
                alert('Password must contain both letters and numbers');
                e.preventDefault();
                return false;
            }
        });
        
        // Initialize DataTables
        $(document).ready(function() {
            $('.dataTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "(filtered from _MAX_ total entries)",
                    zeroRecords: "No matching records found",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>