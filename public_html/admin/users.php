<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Get database connection
$conn = getConnection();

// Handle form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle delete action
if ($action == 'delete' && $user_id > 0) {
    // Check if user exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Delete user
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $delete_stmt->bind_param("i", $user_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "User deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting user!";
        }
        $delete_stmt->close();
    }
    $check_stmt->close();
    
    header("Location: users.php");
    exit();
}

// Handle user status change
if (isset($_POST['change_status']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $new_status = $_POST['status'];
    
    $update_stmt = $conn->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("si", $new_status, $user_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "User status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating user status!";
    }
    $update_stmt->close();
    
    header("Location: users.php");
    exit();
}

// Handle KYC approval/rejection
if (isset($_POST['kyc_action']) && isset($_POST['kyc_id'])) {
    $kyc_id = intval($_POST['kyc_id']);
    $kyc_action = $_POST['kyc_action'];
    $rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';
    
    if ($kyc_action == 'approve') {
        $update_stmt = $conn->prepare("UPDATE user_kyc SET 
            kyc_status = 'approved', 
            reviewed_at = NOW(), 
            reviewer_id = ?, 
            rejection_reason = NULL 
            WHERE id = ?");
        $update_stmt->bind_param("ii", $_SESSION['admin_id'], $kyc_id);
    } else if ($kyc_action == 'reject') {
        $update_stmt = $conn->prepare("UPDATE user_kyc SET 
            kyc_status = 'rejected', 
            reviewed_at = NOW(), 
            reviewer_id = ?, 
            rejection_reason = ? 
            WHERE id = ?");
        $update_stmt->bind_param("isi", $_SESSION['admin_id'], $rejection_reason, $kyc_id);
    } else if ($kyc_action == 'request_update') {
        $update_stmt = $conn->prepare("UPDATE user_kyc SET 
            kyc_status = 'requires_update', 
            reviewed_at = NOW(), 
            reviewer_id = ?, 
            rejection_reason = ? 
            WHERE id = ?");
        $update_stmt->bind_param("isi", $_SESSION['admin_id'], $rejection_reason, $kyc_id);
    }
    
    if (isset($update_stmt) && $update_stmt->execute()) {
        $_SESSION['success_msg'] = "KYC " . $kyc_action . "d successfully!";
    } else {
        $_SESSION['error_msg'] = "Error processing KYC action!";
    }
    
    if (isset($update_stmt)) {
        $update_stmt->close();
    }
    
    header("Location: users.php");
    exit();
}

// Handle user level update
if (isset($_POST['update_level']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $new_level = intval($_POST['level']);
    
    // Validate level (1-12)
    if ($new_level < 1 || $new_level > 12) {
        $_SESSION['error_msg'] = "Level must be between 1 and 12!";
    } else {
        $update_stmt = $conn->prepare("UPDATE users SET level = ?, updated_at = NOW() WHERE id = ?");
        $update_stmt->bind_param("ii", $new_level, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "User level updated to " . $new_level . " successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating user level!";
        }
        $update_stmt->close();
    }
    
    header("Location: users.php");
    exit();
}

// Handle add/edit user form submission
if (isset($_POST['save_user'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $country = trim($_POST['country']);
    $username = trim($_POST['username']);
    $status = trim($_POST['status']);
    $currency = trim($_POST['currency']);
    $level = isset($_POST['level']) ? intval($_POST['level']) : 1;
    
    // Check if editing existing user or adding new
    $edit_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    
    // Validate required fields
    $errors = [];
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($username)) $errors[] = "Username is required";
    if ($level < 1 || $level > 12) $errors[] = "Level must be between 1 and 12";
    
    // Check if email already exists (for new users or when email is changed)
    if (empty($errors)) {
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $email, $edit_id);
        $check_email->execute();
        $check_email_result = $check_email->get_result();
        
        if ($check_email_result->num_rows > 0) {
            $errors[] = "Email already exists!";
        }
        $check_email->close();
    }
    
    // Check if username already exists
    if (empty($errors)) {
        $check_username = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_username->bind_param("si", $username, $edit_id);
        $check_username->execute();
        $check_username_result = $check_username->get_result();
        
        if ($check_username_result->num_rows > 0) {
            $errors[] = "Username already exists!";
        }
        $check_username->close();
    }
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing user
            $update_stmt = $conn->prepare("UPDATE users SET 
                first_name = ?, 
                last_name = ?, 
                email = ?, 
                phone = ?, 
                country = ?, 
                currency = ?,
                username = ?, 
                status = ?,
                level = ?,
                updated_at = NOW()
                WHERE id = ?");
            $update_stmt->bind_param("ssssssssii", $first_name, $last_name, $email, $phone, $country, $currency, $username, $status, $level, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "User updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating user!";
            }
            $update_stmt->close();
        } else {
            $referral_code = "CCH-" . rand(000000,999999);
            $email_verified = 1;
            // Add new user - generate a random password
            $temp_password = bin2hex(random_bytes(8)); // Generate random password
            $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
            
            $insert_stmt = $conn->prepare("INSERT INTO users 
                (first_name, last_name, email, phone, country, currency, username, password, referral_code, email_verified, status, level, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $insert_stmt->bind_param("sssssssssssi", $first_name, $last_name, $email, $phone, $country, $currency, $username, $hashed_password, $referral_code, $email_verified, $status, $level);
            
            if ($insert_stmt->execute()) {
                $new_user_id = $insert_stmt->insert_id;
                $_SESSION['success_msg'] = "User added successfully! Temporary password: $temp_password";
            } else {
                $_SESSION['error_msg'] = "Error adding user!";
            }
            $insert_stmt->close();
        }
        
        header("Location: users.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// ========== Handle Fund User (Main Balance) ==========
if (isset($_POST['fund_user']) && isset($_POST['user_id']) && isset($_POST['amount'])) {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    
    if ($amount <= 0) {
        $_SESSION['error_msg'] = "Amount must be greater than zero.";
    } else {
        // Update user balance (add amount)
        $update_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance + ? WHERE id = ?");
        $update_stmt->bind_param("di", $amount, $user_id);
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Successfully funded $" . number_format($amount, 2) . " to user account.";
        } else {
            $_SESSION['error_msg'] = "Error updating balance.";
        }
        $update_stmt->close();
    }
    header("Location: users.php");
    exit();
}

// ========== Handle Deduct User (Main Balance) ==========
if (isset($_POST['deduct_user']) && isset($_POST['user_id']) && isset($_POST['amount'])) {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    
    if ($amount <= 0) {
        $_SESSION['error_msg'] = "Amount must be greater than zero.";
    } else {
        // First check current balance
        $check_stmt = $conn->prepare("SELECT user_balance FROM users WHERE id = ?");
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $user = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($user && $user['user_balance'] >= $amount) {
            $update_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance - ? WHERE id = ?");
            $update_stmt->bind_param("di", $amount, $user_id);
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Successfully deducted $" . number_format($amount, 2) . " from user account.";
            } else {
                $_SESSION['error_msg'] = "Error updating balance.";
            }
            $update_stmt->close();
        } else {
            $_SESSION['error_msg'] = "Insufficient balance. User has $" . number_format($user['user_balance'], 2);
        }
    }
    header("Location: users.php");
    exit();
}

// ========== NEW: Handle Fund Profit Balance ==========
if (isset($_POST['fund_profit']) && isset($_POST['user_id']) && isset($_POST['amount'])) {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    
    if ($amount <= 0) {
        $_SESSION['error_msg'] = "Amount must be greater than zero.";
    } else {
        // Update profit balance (add amount)
        $update_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance + ? WHERE id = ?");
        $update_stmt->bind_param("di", $amount, $user_id);
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Successfully funded $" . number_format($amount, 2) . " to user profit balance.";
        } else {
            $_SESSION['error_msg'] = "Error updating profit balance.";
        }
        $update_stmt->close();
    }
    header("Location: users.php");
    exit();
}

// ========== NEW: Handle Deduct Profit Balance ==========
if (isset($_POST['deduct_profit']) && isset($_POST['user_id']) && isset($_POST['amount'])) {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    
    if ($amount <= 0) {
        $_SESSION['error_msg'] = "Amount must be greater than zero.";
    } else {
        // First check current profit balance
        $check_stmt = $conn->prepare("SELECT profit_balance FROM users WHERE id = ?");
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $user = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($user && $user['profit_balance'] >= $amount) {
            $update_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance - ? WHERE id = ?");
            $update_stmt->bind_param("di", $amount, $user_id);
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Successfully deducted $" . number_format($amount, 2) . " from user profit balance.";
            } else {
                $_SESSION['error_msg'] = "Error updating profit balance.";
            }
            $update_stmt->close();
        } else {
            $_SESSION['error_msg'] = "Insufficient profit balance. User has $" . number_format($user['profit_balance'], 2);
        }
    }
    header("Location: users.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$country_filter = isset($_GET['country']) ? $_GET['country'] : '';
$kyc_filter = isset($_GET['kyc_status']) ? $_GET['kyc_status'] : '';
$level_filter = isset($_GET['level']) ? intval($_GET['level']) : 0;

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND u.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($country_filter) && $country_filter != 'all') {
    $where_clause .= " AND u.country = ?";
    $params[] = $country_filter;
    $types .= 's';
}

if ($level_filter > 0) {
    $where_clause .= " AND u.level = ?";
    $params[] = $level_filter;
    $types .= 'i';
}

// Handle KYC filter
$kyc_join = "";
if (!empty($kyc_filter) && $kyc_filter != 'all') {
    if ($kyc_filter == 'not_submitted') {
        $where_clause .= " AND (k.kyc_status IS NULL OR k.kyc_status = 'not_submitted')";
    } else {
        $where_clause .= " AND k.kyc_status = ?";
        $params[] = $kyc_filter;
        $types .= 's';
    }
    $kyc_join = "LEFT JOIN user_kyc k ON u.id = k.user_id";
} else {
    $kyc_join = "LEFT JOIN user_kyc k ON u.id = k.user_id";
}

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT u.id) as total FROM users u $kyc_join $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_users / $limit);
$offset = ($page - 1) * $limit;

// Get users with pagination and KYC info
$query = "SELECT u.*, 
                 k.kyc_status,
                 k.document_type,
                 k.submitted_at as kyc_submitted,
                 k.reviewed_at as kyc_reviewed,
                 k.rejection_reason,
                 k.id as kyc_id
          FROM users u 
          $kyc_join 
          $where_clause 
          GROUP BY u.id 
          ORDER BY u.created_at DESC 
          LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    // If no KYC record, set default status
    if (is_null($row['kyc_status'])) {
        $row['kyc_status'] = 'not_submitted';
    }
    $users[] = $row;
}

// Get unique countries for filter dropdown
$countries_result = $conn->query("SELECT DISTINCT country FROM users WHERE country != '' ORDER BY country");
$countries = [];
while ($row = $countries_result->fetch_assoc()) {
    $countries[] = $row['country'];
}

// Get KYC statistics
$kyc_stats_query = "SELECT 
    COUNT(DISTINCT CASE WHEN k.kyc_status = 'approved' THEN u.id END) as approved,
    COUNT(DISTINCT CASE WHEN k.kyc_status = 'pending' THEN u.id END) as pending,
    COUNT(DISTINCT CASE WHEN k.kyc_status = 'rejected' THEN u.id END) as rejected,
    COUNT(DISTINCT CASE WHEN k.kyc_status = 'requires_update' THEN u.id END) as requires_update,
    COUNT(DISTINCT CASE WHEN k.kyc_status IS NULL OR k.kyc_status = 'not_submitted' THEN u.id END) as not_submitted
    FROM users u
    LEFT JOIN user_kyc k ON u.id = k.user_id";
$kyc_stats_result = $conn->query($kyc_stats_query);
$kyc_stats = $kyc_stats_result->fetch_assoc();

// Get user for editing if action is edit
$edit_user = null;
if ($action == 'edit' && $user_id > 0) {
    $edit_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $edit_stmt->bind_param("i", $user_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_user = $edit_result->fetch_assoc();
    $edit_stmt->close();
}

// Get user KYC details if viewing KYC
$kyc_details = null;
if ($action == 'view_kyc' && $user_id > 0) {
    $kyc_stmt = $conn->prepare("SELECT * FROM user_kyc WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 1");
    $kyc_stmt->bind_param("i", $user_id);
    $kyc_stmt->execute();
    $kyc_result = $kyc_stmt->get_result();
    $kyc_details = $kyc_result->fetch_assoc();
    $kyc_stmt->close();
}

// Store messages for display
$success_msg = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$error_msg = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';

// Clear messages after displaying
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management | Admin Dashboard</title>
    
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
            --info-color: #00d4ff;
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
        
        .menu-item .fa-chevron-down {
            margin-left: auto;
            transition: transform 0.3s;
        }
        
        .menu-item[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        
        .submenu {
            padding-left: 40px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .submenu-item {
            padding: 8px 20px;
            color: var(--text-muted);
            text-decoration: none;
            display: block;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .submenu-item:hover {
            color: var(--primary-color);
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
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.1);
            border-color: rgba(0, 212, 255, 0.3);
        }
        
        /* KYC Stats Cards */
        .kyc-stat-card {
            border-left: 4px solid;
            padding-left: 15px;
        }
        
        .kyc-approved { border-left-color: var(--success-color); }
        .kyc-pending { border-left-color: var(--warning-color); }
        .kyc-rejected { border-left-color: var(--danger-color); }
        .kyc-requires-update { border-left-color: var(--info-color); }
        .kyc-not-submitted { border-left-color: var(--text-muted); }
        
        /* Tables */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .table {
            color: var(--text-color);
            width: 100%;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        /* Status badges */
        .badge {
            padding: 5px 10px;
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
        .badge-secondary { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
        /* KYC Status Badges */
        .kyc-badge-approved { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .kyc-badge-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .kyc-badge-rejected { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .kyc-badge-requires-update { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .kyc-badge-not-submitted { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
        /* Level Badges */
        .level-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: bold;
            min-width: 40px;
            text-align: center;
        }
        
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
        
        .btn-sm-admin {
            padding: 5px 10px;
            font-size: 0.85rem;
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
        
        /* Form controls */
        .form-control, .form-select {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: rgba(15, 21, 37, 0.9);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        /* Alert messages */
        .alert-success {
            background-color: rgba(0, 255, 136, 0.2);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(255, 77, 109, 0.2);
            border-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        /* Image preview in modal */
        .kyc-image-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 10px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .kyc-image-preview:hover {
            transform: scale(1.02);
        }
        
        /* Level progress bar */
        .level-progress {
            height: 8px;
            background-color: rgba(0, 212, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .level-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 4px;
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
            .main-content {
                padding: 15px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .kyc-stats .col-md-2 {
                margin-bottom: 15px;
            }
        }
        
        /* Custom scrollbar for sidebar */
        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(0, 212, 255, 0.1);
            border-radius: 10px;
        }
        
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        /* Modal styling */
        .modal-content {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        /* Action dropdown */
        .action-dropdown .btn {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        
        /* Pagination */
        .page-link {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .page-item.disabled .page-link {
            background-color: rgba(15, 21, 37, 0.3);
            color: var(--text-muted);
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
    
    <!-- Sidebar -->
    <?php include('layout/sidebar.php'); ?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <?php include('layout/navbar.php'); ?>
        
        <!-- Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0">Users Management</h3>
                <small class="text-muted">Manage all registered users & KYC verification</small>
            </div>
            <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-2"></i> Add New User
            </button>
        </div>
        
        <!-- KYC Statistics -->
        <div class="row kyc-stats mb-4">
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card kyc-stat-card kyc-approved">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $kyc_stats['approved'] ?? 0; ?></h4>
                            <small class="text-muted">Approved KYC</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card kyc-stat-card kyc-pending">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $kyc_stats['pending'] ?? 0; ?></h4>
                            <small class="text-muted">Pending KYC</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card kyc-stat-card kyc-rejected">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-times-circle fa-2x text-danger"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $kyc_stats['rejected'] ?? 0; ?></h4>
                            <small class="text-muted">Rejected KYC</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card kyc-stat-card kyc-requires-update">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-exclamation-circle fa-2x text-info"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $kyc_stats['requires_update'] ?? 0; ?></h4>
                            <small class="text-muted">Requires Update</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card kyc-stat-card kyc-not-submitted">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-file-upload fa-2x text-muted"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $kyc_stats['not_submitted'] ?? 0; ?></h4>
                            <small class="text-muted">Not Submitted</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-users fa-2x text-primary"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo $total_users; ?></h4>
                            <small class="text-muted">Total Users</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="users.php" class="row g-3">
                <div class="col-md-2">
                    <input type="text" class="form-control" name="search" placeholder="Search users..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="country">
                        <option value="all" <?php echo $country_filter == 'all' ? 'selected' : ''; ?>>All Countries</option>
                        <?php foreach ($countries as $country): ?>
                            <option value="<?php echo htmlspecialchars($country); ?>" 
                                <?php echo $country_filter == $country ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($country); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="kyc_status">
                        <option value="all" <?php echo $kyc_filter == 'all' ? 'selected' : ''; ?>>All KYC Status</option>
                        <option value="not_submitted" <?php echo $kyc_filter == 'not_submitted' ? 'selected' : ''; ?>>Not Submitted</option>
                        <option value="pending" <?php echo $kyc_filter == 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                        <option value="approved" <?php echo $kyc_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $kyc_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="requires_update" <?php echo $kyc_filter == 'requires_update' ? 'selected' : ''; ?>>Requires Update</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="level">
                        <option value="0" <?php echo $level_filter == 0 ? 'selected' : ''; ?>>All Levels</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $level_filter == $i ? 'selected' : ''; ?>>
                                Level <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="users.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-admin w-100" onclick="exportUsers()">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Balance</th>
                            <th>Profit Balance</th>  <!-- NEW COLUMN -->
                            <th>Status</th>
                            <th>KYC Status</th>
                            <th>Level</th>
                            <th>Referrals</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-4">  <!-- Updated colspan -->
                                <i class="fas fa-users fa-2x mb-3 text-muted"></i>
                                <p class="text-muted">No users found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3">
                                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><i class="fas fa-envelope me-2 text-muted"></i> <?php echo htmlspecialchars($user['email']); ?></div>
                                    <div><i class="fas fa-phone me-2 text-muted"></i> <?php echo htmlspecialchars($user['phone']); ?></div>
                                    <div><i class="fas fa-globe me-2 text-muted"></i> <?php echo htmlspecialchars($user['country']); ?></div>
                                </td>
                                <td>
                                    <span class="fw-bold">$<?php echo number_format($user['user_balance'], 2); ?></span>
                                </td>
                                <td>
                                    <span class="fw-bold">$<?php echo number_format($user['profit_balance'], 2); ?></span> <!-- NEW CELL -->
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $user['status'] == 'active' ? 'success' : 
                                               ($user['status'] == 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                    <?php if ($user['email_verified']): ?>
                                        <span class="badge badge-info mt-1">Verified</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge kyc-badge-<?php echo str_replace('_', '-', $user['kyc_status']); ?>">
                                        <?php 
                                        $kyc_status_display = [
                                            'not_submitted' => 'Not Submitted',
                                            'pending' => 'Pending Review',
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'requires_update' => 'Requires Update'
                                        ];
                                        echo $kyc_status_display[$user['kyc_status']] ?? ucfirst($user['kyc_status']);
                                        ?>
                                    </span>
                                    <?php if ($user['kyc_status'] == 'pending'): ?>
                                        <button class="btn btn-sm btn-outline-admin mt-1" 
                                                onclick="reviewKYC(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-eye me-1"></i> Review
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="badge level-badge me-2">L<?php echo $user['level']; ?></span>
                                        <div class="flex-grow-1">
                                            <div class="level-progress">
                                                <div class="level-progress-bar" style="width: <?php echo ($user['level'] / 12) * 100; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-center">
                                        <div class="fw-bold"><?php echo $user['referral_count']; ?></div>
                                        <small class="text-muted">Referrals</small>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?><br>
                                    <small class="text-muted"><?php echo date('h:i A', strtotime($user['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <!-- KYC Action Button -->
                                        <?php if ($user['kyc_status'] == 'pending' || $user['kyc_status'] == 'requires_update'): ?>
                                        <button class="btn btn-sm btn-outline-admin" 
                                                onclick="reviewKYC(<?php echo $user['id']; ?>)"
                                                title="Review KYC">
                                            <i class="fas fa-id-card"></i>
                                        </button>
                                        <?php endif; ?>
                                        
                                        <!-- Edit Button -->
                                        <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-outline-admin" 
                                           data-bs-toggle="modal" 
                                           data-bs-target="#editUserModal<?php echo $user['id']; ?>"
                                           title="Edit User">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <!-- Level Update Button -->
                                        <button class="btn btn-sm btn-outline-admin" 
                                                onclick="updateLevel(<?php echo $user['id']; ?>, <?php echo $user['level']; ?>)"
                                                title="Update Level">
                                            <i class="fas fa-chart-line"></i>
                                        </button>
                                        
                                        <!-- Actions Dropdown -->
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-admin dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown" title="More Actions">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $user['id']; ?>, 'active')">
                                                        <i class="fas fa-check-circle text-success me-2"></i> Set Active
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $user['id']; ?>, 'pending')">
                                                        <i class="fas fa-clock text-warning me-2"></i> Set Pending
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $user['id']; ?>, 'suspended')">
                                                        <i class="fas fa-ban text-danger me-2"></i> Suspend
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <!-- Existing fund/deduct for main balance -->
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="openFundModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                        <i class="fas fa-plus-circle text-success me-2"></i> Fund Account
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="openDeductModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>', <?php echo $user['user_balance']; ?>)">
                                                        <i class="fas fa-minus-circle text-danger me-2"></i> Deduct Account
                                                    </a>
                                                </li>
                                                <!-- NEW: Fund/Deduct Profit Balance -->
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="openProfitFundModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                        <i class="fas fa-plus-circle text-success me-2"></i> Fund Profit
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="openProfitDeductModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>', <?php echo $user['profit_balance']; ?>)">
                                                        <i class="fas fa-minus-circle text-danger me-2"></i> Deduct Profit
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#" 
                                                       onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                        <i class="fas fa-trash me-2"></i> Delete User
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <!-- Edit Modal for each user -->
                                    <div class="modal fade" id="editUserModal<?php echo $user['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit User</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="users.php">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">First Name</label>
                                                                <input type="text" class="form-control" name="first_name" 
                                                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Last Name</label>
                                                                <input type="text" class="form-control" name="last_name" 
                                                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Email</label>
                                                                <input type="email" class="form-control" name="email" 
                                                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Phone</label>
                                                                <input type="text" class="form-control" name="phone" 
                                                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Country</label>
                                                                <input type="text" class="form-control" name="country" 
                                                                       value="<?php echo htmlspecialchars($user['country']); ?>">
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Username</label>
                                                                <input type="text" class="form-control" name="username" 
                                                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Status</label>
                                                                <select class="form-select" name="status" required>
                                                                    <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                                    <option value="pending" <?php echo $user['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                                    <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Level (1-12)</label>
                                                                <select class="form-select" name="level" required>
                                                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                                                        <option value="<?php echo $i; ?>" <?php echo $user['level'] == $i ? 'selected' : ''; ?>>
                                                                            Level <?php echo $i; ?>
                                                                        </option>
                                                                    <?php endfor; ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Currency</label>
                                                                <select class="form-select" name="currency">
                                                                    <option value="USD" <?php echo $user['currency'] == 'USD' ? 'selected' : ''; ?>>USD</option>
                                                                    <option value="EUR" <?php echo $user['currency'] == 'EUR' ? 'selected' : ''; ?>>EUR</option>
                                                                    <option value="GBP" <?php echo $user['currency'] == 'GBP' ? 'selected' : ''; ?>>GBP</option>
                                                                    <option value="CAD" <?php echo $user['currency'] == 'CAD' ? 'selected' : ''; ?>>CAD</option>
                                                                    <option value="AUD" <?php echo $user['currency'] == 'AUD' ? 'selected' : ''; ?>>AUD</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Account Created</label>
                                                                <input type="text" class="form-control" 
                                                                       value="<?php echo date('F j, Y, g:i a', strtotime($user['created_at'])); ?>" readonly>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="save_user" class="btn btn-admin">Update User</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&country=<?php echo urlencode($country_filter); ?>&kyc_status=<?php echo $kyc_filter; ?>&level=<?php echo $level_filter; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&country=<?php echo urlencode($country_filter); ?>&kyc_status=<?php echo $kyc_filter; ?>&level=<?php echo $level_filter; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&country=<?php echo urlencode($country_filter); ?>&kyc_status=<?php echo $kyc_filter; ?>&level=<?php echo $level_filter; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <!-- Summary -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Showing <?php echo count($users); ?> of <?php echo $total_users; ?> users
                </div>
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="text" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Country</label>
                                <input type="text" class="form-control" name="country">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status *</label>
                                <select class="form-select" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="pending" selected>Pending</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Level (1-12) *</label>
                                <select class="form-select" name="level" required>
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $i == 1 ? 'selected' : ''; ?>>
                                            Level <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Currency</label>
                                <select class="form-select" name="currency">
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                    <option value="GBP">GBP</option>
                                    <option value="CAD">CAD</option>
                                    <option value="AUD">AUD</option>
                                </select>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i> A random password will be generated and displayed after creation.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_user" class="btn btn-admin">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Fund User (Main Balance) Modal -->
    <div class="modal fade" id="fundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Fund User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="fundUserId">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" id="fundUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> This will add the amount to the user's main balance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="fund_user" class="btn btn-admin">Fund Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Deduct User (Main Balance) Modal -->
    <div class="modal fade" id="deductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Deduct from User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="deductUserId">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" id="deductUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Balance</label>
                            <input type="text" class="form-control" id="deductCurrentBalance" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount to Deduct ($)</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i> Ensure the user has sufficient balance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="deduct_user" class="btn btn-admin">Deduct</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- NEW: Fund Profit Balance Modal -->
    <div class="modal fade" id="profitFundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Fund User Profit Balance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="profitFundUserId">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" id="profitFundUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> This will add the amount to the user's profit balance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="fund_profit" class="btn btn-admin">Fund Profit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- NEW: Deduct Profit Balance Modal -->
    <div class="modal fade" id="profitDeductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Deduct from User Profit Balance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="profitDeductUserId">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" id="profitDeductUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Profit Balance</label>
                            <input type="text" class="form-control" id="profitDeductCurrentBalance" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount to Deduct ($)</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i> Ensure the user has sufficient profit balance.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="deduct_profit" class="btn btn-admin">Deduct</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- KYC Review Modal -->
    <div class="modal fade" id="kycReviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Review KYC Submission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="kycReviewContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Level Update Modal -->
    <div class="modal fade" id="levelUpdateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update User Level</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="users.php">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="levelUserId">
                        <input type="hidden" name="update_level" value="1">
                        <div class="mb-3">
                            <label class="form-label">Select Level (1-12)</label>
                            <select class="form-select" name="level" id="userLevelSelect" required>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>">Level <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> Level determines user privileges and limits.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-admin">Update Level</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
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
        
        // Function to change user status
        function changeStatus(userId, status) {
            if (confirm(`Are you sure you want to change this user's status to ${status}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'users.php';
                
                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = status;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'change_status';
                actionInput.value = '1';
                
                form.appendChild(userIdInput);
                form.appendChild(statusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Function to confirm user deletion
        function confirmDelete(userId, userName) {
            if (confirm(`Are you sure you want to delete the user "${userName}"? This action cannot be undone!`)) {
                window.location.href = `users.php?action=delete&id=${userId}`;
            }
        }
        
        // Open Fund Modal (Main Balance)
        function openFundModal(userId, userName) {
            document.getElementById('fundUserId').value = userId;
            document.getElementById('fundUserName').value = userName;
            const fundModal = new bootstrap.Modal(document.getElementById('fundModal'));
            fundModal.show();
        }
        
        // Open Deduct Modal (Main Balance)
        function openDeductModal(userId, userName, currentBalance) {
            document.getElementById('deductUserId').value = userId;
            document.getElementById('deductUserName').value = userName;
            document.getElementById('deductCurrentBalance').value = '$' + currentBalance.toFixed(2);
            const deductModal = new bootstrap.Modal(document.getElementById('deductModal'));
            deductModal.show();
        }
        
        // NEW: Open Fund Profit Modal
        function openProfitFundModal(userId, userName) {
            document.getElementById('profitFundUserId').value = userId;
            document.getElementById('profitFundUserName').value = userName;
            const profitFundModal = new bootstrap.Modal(document.getElementById('profitFundModal'));
            profitFundModal.show();
        }
        
        // NEW: Open Deduct Profit Modal
        function openProfitDeductModal(userId, userName, currentProfitBalance) {
            document.getElementById('profitDeductUserId').value = userId;
            document.getElementById('profitDeductUserName').value = userName;
            document.getElementById('profitDeductCurrentBalance').value = '$' + currentProfitBalance.toFixed(2);
            const profitDeductModal = new bootstrap.Modal(document.getElementById('profitDeductModal'));
            profitDeductModal.show();
        }
        
        // Function to review KYC
        function reviewKYC(userId) {
            // Show loading state
            document.getElementById('kycReviewContent').innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Loading KYC details...</p>
                </div>
            `;
            
            // Fetch KYC details via AJAX
            $.ajax({
                url: 'get_kyc_details.php',
                type: 'GET',
                data: { user_id: userId },
                success: function(response) {
                    document.getElementById('kycReviewContent').innerHTML = response;
                    const kycModal = new bootstrap.Modal(document.getElementById('kycReviewModal'));
                    kycModal.show();
                },
                error: function() {
                    document.getElementById('kycReviewContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i> Error loading KYC details. Please try again.
                        </div>
                    `;
                    const kycModal = new bootstrap.Modal(document.getElementById('kycReviewModal'));
                    kycModal.show();
                }
            });
        }
        
        // Function to update user level
        function updateLevel(userId, currentLevel) {
            document.getElementById('levelUserId').value = userId;
            document.getElementById('userLevelSelect').value = currentLevel;
            const levelModal = new bootstrap.Modal(document.getElementById('levelUpdateModal'));
            levelModal.show();
        }
        
        // Function to view user details
        function viewUserDetails(userId) {
            window.location.href = `user_details.php?id=${userId}`;
        }
        
        // Function to export users to CSV
        function exportUsers() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            window.location.href = `users.php?${params.toString()}`;
        }
        
        // Auto-open edit modal if editing
        <?php if ($action == 'edit' && $edit_user): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editUserModal<?php echo $edit_user['id']; ?>'));
            editModal.show();
        });
        <?php endif; ?>
        
        // Auto-open add modal if there's an add action
        <?php if ($action == 'add'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const addModal = new bootstrap.Modal(document.getElementById('addUserModal'));
            addModal.show();
        });
        <?php endif; ?>
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Image preview function for KYC modal
        function previewImage(imageUrl, title) {
            const modalHtml = `
                <div class="modal fade" id="imagePreviewModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">${title}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body text-center">
                                <img src="${imageUrl}" class="img-fluid" alt="${title}" style="max-height: 70vh;">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('imagePreviewModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            // Add new modal to body
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Show modal
            const imageModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
            imageModal.show();
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>