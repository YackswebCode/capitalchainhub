<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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
$plan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle plan deletion
if ($action == 'delete' && $plan_id > 0) {
    // Check if plan is being used
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM investments WHERE plan_name IN (SELECT name FROM investment_plans WHERE id = ?)");
    $check_stmt->bind_param("i", $plan_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['count'] > 0) {
        $_SESSION['error_msg'] = "Cannot delete plan! It is being used by active investments.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM investment_plans WHERE id = ?");
        $delete_stmt->bind_param("i", $plan_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Investment plan deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting investment plan!";
        }
        $delete_stmt->close();
    }
    
    header("Location: investment_plans.php");
    exit();
}

// Handle add/edit plan
if (isset($_POST['save_plan'])) {
    $name = trim($_POST['name']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = floatval($_POST['max_amount']);
    $roi_percentage = floatval($_POST['roi_percentage']);
    $duration_days = intval($_POST['duration_days']);
    $description = trim($_POST['description']);
    $investment_type = isset($_POST['investment_type']) ? trim($_POST['investment_type']) : 'crypto';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if editing existing plan or adding new
    $edit_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    
    // Validate required fields
    $errors = [];
    if (empty($name)) $errors[] = "Plan name is required";
    if ($min_amount <= 0) $errors[] = "Minimum amount must be greater than 0";
    if ($max_amount < $min_amount) $errors[] = "Maximum amount must be greater than or equal to minimum amount";
    if ($roi_percentage <= 0) $errors[] = "ROI percentage must be greater than 0";
    if ($duration_days <= 0) $errors[] = "Duration days must be greater than 0";
    if (!in_array($investment_type, ['crypto', 'estate'])) {
        $errors[] = "Invalid investment type selected";
    }
    
    // Check if plan name already exists (for new plans or when name is changed)
    if (empty($errors)) {
        $check_name = $conn->prepare("SELECT id FROM investment_plans WHERE name = ? AND id != ?");
        $check_name->bind_param("si", $name, $edit_id);
        $check_name->execute();
        $check_name_result = $check_name->get_result();
        
        if ($check_name_result->num_rows > 0) {
            $errors[] = "Plan name already exists!";
        }
        $check_name->close();
    }
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing plan - CORRECTED TYPE SPECIFIERS
            $update_stmt = $conn->prepare("UPDATE investment_plans SET 
                name = ?, 
                min_amount = ?, 
                max_amount = ?, 
                roi_percentage = ?, 
                duration_days = ?, 
                description = ?, 
                investment_type = ?,
                is_active = ?
                WHERE id = ?");
            // Changed from "sddddsisi" to "sdddssii" - investment_type is string (s), not integer (i)
            $update_stmt->bind_param("sdddsssii", $name, $min_amount, $max_amount, $roi_percentage, $duration_days, $description, $investment_type, $is_active, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Investment plan updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating investment plan!";
                // For debugging
                error_log("Update error: " . $update_stmt->error);
            }
            $update_stmt->close();
        } else {
            // Add new plan - CORRECTED TYPE SPECIFIERS
            $insert_stmt = $conn->prepare("INSERT INTO investment_plans 
                (name, min_amount, max_amount, roi_percentage, duration_days, description, investment_type, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            // Changed from "sddddsis" to "sdddssi" - investment_type is string (s), not integer (i)
            $insert_stmt->bind_param("sdddsssi", $name, $min_amount, $max_amount, $roi_percentage, $duration_days, $description, $investment_type, $is_active);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Investment plan added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding investment plan!";
                // For debugging
                error_log("Insert error: " . $insert_stmt->error);
            }
            $insert_stmt->close();
        }
        
        header("Location: investment_plans.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$min_roi = isset($_GET['min_roi']) ? floatval($_GET['min_roi']) : '';
$max_roi = isset($_GET['max_roi']) ? floatval($_GET['max_roi']) : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    if ($status_filter == 'active') {
        $where_clause .= " AND is_active = 1";
    } elseif ($status_filter == 'inactive') {
        $where_clause .= " AND is_active = 0";
    }
}

if (!empty($type_filter) && $type_filter != 'all') {
    $where_clause .= " AND investment_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if ($min_roi !== '') {
    $where_clause .= " AND roi_percentage >= ?";
    $params[] = $min_roi;
    $types .= 'd';
}

if ($max_roi !== '') {
    $where_clause .= " AND roi_percentage <= ?";
    $params[] = $max_roi;
    $types .= 'd';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM investment_plans $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_plans = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_plans / $limit);
$offset = ($page - 1) * $limit;

// Get investment plans
$query = "SELECT p.*, 
          (SELECT COUNT(*) FROM investments WHERE plan_name = p.name) as total_investments,
          (SELECT SUM(amount) FROM investments WHERE plan_name = p.name) as total_invested,
          (SELECT SUM(total_profit) FROM investments WHERE plan_name = p.name) as total_profit
          FROM investment_plans p 
          $where_clause 
          ORDER BY created_at DESC 
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$plans = [];
while ($row = $result->fetch_assoc()) {
    $plans[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_plans,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_plans,
    SUM(CASE WHEN investment_type = 'crypto' THEN 1 ELSE 0 END) as crypto_plans,
    SUM(CASE WHEN investment_type = 'estate' THEN 1 ELSE 0 END) as estate_plans,
    AVG(roi_percentage) as avg_roi,
    MIN(min_amount) as min_investment,
    MAX(max_amount) as max_investment
    FROM investment_plans";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get plan for editing if action is edit
$edit_plan = null;
if ($action == 'edit' && $plan_id > 0) {
    $edit_stmt = $conn->prepare("SELECT * FROM investment_plans WHERE id = ?");
    $edit_stmt->bind_param("i", $plan_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_plan = $edit_result->fetch_assoc();
    $edit_stmt->close();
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
    <title>Investment Plans | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --crypto-color: #00d4ff;
            --estate-color: #ffaa00;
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
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-icon.plans { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.active { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.roi { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.investment { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.crypto { background: rgba(0, 212, 255, 0.1); color: var(--crypto-color); }
        .stat-icon.estate { background: rgba(255, 170, 0, 0.1); color: var(--estate-color); }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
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
        .badge-crypto { background-color: rgba(0, 212, 255, 0.2); color: var(--crypto-color); }
        .badge-estate { background-color: rgba(255, 170, 0, 0.2); color: var(--estate-color); }
        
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
        .form-control, .form-select, .form-check-input {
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
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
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
        
        /* Plan cards */
        .plan-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .plan-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .plan-card.active {
            border-color: var(--success-color);
            background-color: rgba(0, 255, 136, 0.05);
        }
        
        .plan-card.crypto {
            border-left: 4px solid var(--crypto-color);
        }
        
        .plan-card.estate {
            border-left: 4px solid var(--estate-color);
        }
        
        .plan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .plan-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .plan-roi {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .plan-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        /* Investment type icon */
        .investment-type-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .type-crypto { background-color: rgba(0, 212, 255, 0.2); color: var(--crypto-color); }
        .type-estate { background-color: rgba(255, 170, 0, 0.2); color: var(--estate-color); }
        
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
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .plan-stats {
                flex-direction: column;
                gap: 10px;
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
    <?php 
    // Update sidebar to highlight investment plans
    $page_title = "Investment Plans Management";
    include('layout/sidebar.php'); 
    ?>
    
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
                <h3 class="mb-0">Investment Plans Management</h3>
                <small class="text-muted">Create and manage crypto & estate investment plans</small>
            </div>
            <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addPlanModal">
                <i class="fas fa-plus-circle me-2"></i> Add New Plan
            </button>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon plans">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_plans']); ?></div>
                    <div class="stat-label">Total Plans</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon active">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['active_plans']); ?></div>
                    <div class="stat-label">Active Plans</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon crypto">
                        <i class="fas fa-bitcoin"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['crypto_plans']); ?></div>
                    <div class="stat-label">Crypto Plans</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon estate">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['estate_plans']); ?></div>
                    <div class="stat-label">Estate Plans</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon roi">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['avg_roi'], 2); ?>%</div>
                    <div class="stat-label">Average ROI</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon investment">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['max_investment'], 2); ?></div>
                    <div class="stat-label">Max Investment Limit</div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="investment_plans.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search plans..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active Only</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="crypto" <?php echo $type_filter == 'crypto' ? 'selected' : ''; ?>>Crypto</option>
                        <option value="estate" <?php echo $type_filter == 'estate' ? 'selected' : ''; ?>>Estate</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="min_roi" placeholder="Min ROI %" 
                           value="<?php echo $min_roi !== '' ? $min_roi : ''; ?>" step="0.01" min="0" max="100">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="max_roi" placeholder="Max ROI %" 
                           value="<?php echo $max_roi !== '' ? $max_roi : ''; ?>" step="0.01" min="0" max="100">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="investment_plans.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Plans Grid View -->
        <div class="row">
            <?php if (empty($plans)): ?>
            <div class="col-12">
                <div class="table-container text-center py-5">
                    <i class="fas fa-layer-group fa-3x mb-3 text-muted"></i>
                    <h5 class="text-muted">No investment plans found</h5>
                    <p class="text-muted">Create your first investment plan to get started</p>
                    <button class="btn btn-admin mt-3" data-bs-toggle="modal" data-bs-target="#addPlanModal">
                        <i class="fas fa-plus-circle me-2"></i> Create Plan
                    </button>
                </div>
            </div>
            <?php else: ?>
                <?php foreach ($plans as $plan): ?>
                <div class="col-xl-4 col-lg-6 col-md-6">
                    <div class="plan-card <?php echo $plan['investment_type']; ?> <?php echo $plan['is_active'] ? 'active' : ''; ?>">
                        <div class="plan-header">
                            <div>
                                <div class="plan-title"><?php echo htmlspecialchars($plan['name']); ?></div>
                                <div class="d-flex align-items-center mt-1">
                                    <span class="investment-type-icon type-<?php echo $plan['investment_type']; ?>">
                                        <i class="fas fa-<?php echo $plan['investment_type'] == 'crypto' ? 'bitcoin' : 'home'; ?>"></i>
                                    </span>
                                    <span class="badge badge-<?php echo $plan['investment_type']; ?>">
                                        <?php echo ucfirst($plan['investment_type']); ?>
                                    </span>
                                    <span class="ms-2 badge badge-<?php echo $plan['is_active'] ? 'success' : 'warning'; ?>">
                                        <?php echo $plan['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="plan-roi"><?php echo $plan['roi_percentage']; ?>%</div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="text-muted small mb-2"><?php echo htmlspecialchars($plan['description']); ?></div>
                            <div class="d-flex justify-content-between small">
                                <div>
                                    <i class="fas fa-calendar-alt me-1 text-muted"></i>
                                    <?php echo $plan['duration_days']; ?> days
                                </div>
                                <div>
                                    <i class="fas fa-money-bill-wave me-1 text-muted"></i>
                                    <?php echo $plan['duration_days']; ?> days cycle
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="small text-muted mb-1">Investment Range</div>
                            <div class="d-flex justify-content-between">
                                <div class="text-success">$<?php echo number_format($plan['min_amount'], 2); ?></div>
                                <div class="text-muted">to</div>
                                <div class="text-primary">$<?php echo number_format($plan['max_amount'], 2); ?></div>
                            </div>
                        </div>
                        
                        <div class="plan-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $plan['total_investments'] ?: 0; ?></div>
                                <div class="stat-label">Investments</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">$<?php echo number_format($plan['total_invested'] ?: 0, 2); ?></div>
                                <div class="stat-label">Total Invested</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">$<?php echo number_format($plan['total_profit'] ?: 0, 2); ?></div>
                                <div class="stat-label">Total Profit</div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-sm btn-outline-admin flex-grow-1" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editPlanModal<?php echo $plan['id']; ?>">
                                <i class="fas fa-edit me-1"></i> Edit
                            </button>
                            
                            <?php if ($plan['is_active']): ?>
                            <form method="POST" action="investment_plans.php" class="d-inline">
                                <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                <input type="hidden" name="is_active" value="0">
                                <input type="hidden" name="name" value="<?php echo htmlspecialchars($plan['name']); ?>">
                                <input type="hidden" name="min_amount" value="<?php echo $plan['min_amount']; ?>">
                                <input type="hidden" name="max_amount" value="<?php echo $plan['max_amount']; ?>">
                                <input type="hidden" name="roi_percentage" value="<?php echo $plan['roi_percentage']; ?>">
                                <input type="hidden" name="duration_days" value="<?php echo $plan['duration_days']; ?>">
                                <input type="hidden" name="description" value="<?php echo htmlspecialchars($plan['description']); ?>">
                                <input type="hidden" name="investment_type" value="<?php echo $plan['investment_type']; ?>">
                                <button type="submit" name="save_plan" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Deactivate this plan?')">
                                    <i class="fas fa-toggle-on"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <form method="POST" action="investment_plans.php" class="d-inline">
                                <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                <input type="hidden" name="is_active" value="1">
                                <input type="hidden" name="name" value="<?php echo htmlspecialchars($plan['name']); ?>">
                                <input type="hidden" name="min_amount" value="<?php echo $plan['min_amount']; ?>">
                                <input type="hidden" name="max_amount" value="<?php echo $plan['max_amount']; ?>">
                                <input type="hidden" name="roi_percentage" value="<?php echo $plan['roi_percentage']; ?>">
                                <input type="hidden" name="duration_days" value="<?php echo $plan['duration_days']; ?>">
                                <input type="hidden" name="description" value="<?php echo htmlspecialchars($plan['description']); ?>">
                                <input type="hidden" name="investment_type" value="<?php echo $plan['investment_type']; ?>">
                                <button type="submit" name="save_plan" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Activate this plan?')">
                                    <i class="fas fa-toggle-off"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <button class="btn btn-sm btn-outline-admin" 
                                    onclick="confirmDelete(<?php echo $plan['id']; ?>, '<?php echo htmlspecialchars($plan['name']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        
                        <!-- Edit Modal for each plan -->
                        <div class="modal fade" id="editPlanModal<?php echo $plan['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Investment Plan</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="investment_plans.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Plan Name *</label>
                                                <input type="text" class="form-control" name="name" 
                                                       value="<?php echo htmlspecialchars($plan['name']); ?>" required>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Investment Type *</label>
                                                    <select class="form-select" name="investment_type" required>
                                                        <option value="crypto" <?php echo $plan['investment_type'] == 'crypto' ? 'selected' : ''; ?>>Crypto Investment</option>
                                                        <option value="estate" <?php echo $plan['investment_type'] == 'estate' ? 'selected' : ''; ?>>Estate Investment</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Duration (Days) *</label>
                                                    <input type="number" class="form-control" name="duration_days" 
                                                           value="<?php echo $plan['duration_days']; ?>" min="1" required>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Minimum Amount ($) *</label>
                                                    <input type="number" class="form-control" name="min_amount" 
                                                           value="<?php echo $plan['min_amount']; ?>" step="0.01" min="0" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Maximum Amount ($) *</label>
                                                    <input type="number" class="form-control" name="max_amount" 
                                                           value="<?php echo $plan['max_amount']; ?>" step="0.01" min="0" required>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">ROI Percentage (%) *</label>
                                                    <input type="number" class="form-control" name="roi_percentage" 
                                                           value="<?php echo $plan['roi_percentage']; ?>" step="0.01" min="0" max="100" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Status</label>
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive<?php echo $plan['id']; ?>"
                                                               <?php echo $plan['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="isActive<?php echo $plan['id']; ?>">
                                                            Active Plan
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($plan['description']); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="save_plan" class="btn btn-admin">Update Plan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="table-container mt-4">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&min_roi=<?php echo $min_roi; ?>&max_roi=<?php echo $max_roi; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&min_roi=<?php echo $min_roi; ?>&max_roi=<?php echo $max_roi; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&min_roi=<?php echo $min_roi; ?>&max_roi=<?php echo $max_roi; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            
            <!-- Summary -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Showing <?php echo count($plans); ?> of <?php echo $total_plans; ?> plans
                </div>
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Add Plan Modal -->
    <div class="modal fade" id="addPlanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Investment Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="investment_plans.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Plan Name *</label>
                            <input type="text" class="form-control" name="name" placeholder="e.g., Starter Plan" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Investment Type *</label>
                                <select class="form-select" name="investment_type" required>
                                    <option value="crypto">Crypto Investment</option>
                                    <option value="estate">Estate Investment</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Duration (Days) *</label>
                                <input type="number" class="form-control" name="duration_days" value="30" min="1" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Minimum Amount ($) *</label>
                                <input type="number" class="form-control" name="min_amount" value="100.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Maximum Amount ($) *</label>
                                <input type="number" class="form-control" name="max_amount" value="10000.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ROI Percentage (%) *</label>
                                <input type="number" class="form-control" name="roi_percentage" value="5.00" step="0.01" min="0" max="100" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                    <label class="form-check-label" for="isActive">
                                        Activate Plan Immediately
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Describe the plan features and benefits..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_plan" class="btn btn-admin">Create Plan</button>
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
        
        // Function to confirm plan deletion
        function confirmDelete(planId, planName) {
            if (confirm(`Are you sure you want to delete the plan "${planName}"? This action cannot be undone!`)) {
                window.location.href = `investment_plans.php?action=delete&id=${planId}`;
            }
        }
        
        // Auto-open edit modal if editing
        <?php if ($action == 'edit' && $edit_plan): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editPlanModal<?php echo $edit_plan['id']; ?>'));
            editModal.show();
        });
        <?php endif; ?>
        
        // Auto-open add modal if there's an add action
        <?php if ($action == 'add'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const addModal = new bootstrap.Modal(document.getElementById('addPlanModal'));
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
    </script>
</body>
</html>
<?php $conn->close(); ?>