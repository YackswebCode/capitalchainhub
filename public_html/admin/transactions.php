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

// Handle transaction deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $transaction_id = intval($_GET['id']);
    
    // Verify transaction exists
    $check_stmt = $conn->prepare("SELECT id FROM transactions WHERE id = ?");
    $check_stmt->bind_param("i", $transaction_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Delete transaction
        $delete_stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
        $delete_stmt->bind_param("i", $transaction_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Transaction deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting transaction!";
        }
        $delete_stmt->close();
    } else {
        $_SESSION['error_msg'] = "Transaction not found!";
    }
    
    $check_stmt->close();
    
    // Redirect back with current filters
    $redirect_url = "transactions.php";
    if (isset($_GET['page'])) {
        $redirect_url .= "?page=" . intval($_GET['page']);
    }
    header("Location: $redirect_url");
    exit();
}

// Handle bulk deletion
if (isset($_POST['bulk_delete']) && isset($_POST['selected_transactions'])) {
    $selected_ids = $_POST['selected_transactions'];
    $deleted_count = 0;
    
    foreach ($selected_ids as $id) {
        $id = intval($id);
        $delete_stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
        $delete_stmt->bind_param("i", $id);
        if ($delete_stmt->execute()) {
            $deleted_count++;
        }
        $delete_stmt->close();
    }
    
    if ($deleted_count > 0) {
        $_SESSION['success_msg'] = "Successfully deleted $deleted_count transaction(s)!";
    } else {
        $_SESSION['error_msg'] = "No transactions were deleted!";
    }
    
    header("Location: transactions.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (t.reference_id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ? OR t.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($type_filter) && $type_filter != 'all') {
    $where_clause .= " AND t.type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND t.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(t.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(t.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($min_amount !== '') {
    $where_clause .= " AND t.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND t.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM transactions t 
                LEFT JOIN users u ON t.user_id = u.id 
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_transactions = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 25;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_transactions / $limit);
$offset = ($page - 1) * $limit;

// Get transactions with user details
$query = "SELECT t.*, 
          u.first_name, u.last_name, u.email, u.username, u.status as user_status,
          DATE(t.created_at) as transaction_date,
          TIME(t.created_at) as transaction_time
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          $where_clause 
          ORDER BY t.created_at DESC 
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

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_transactions,
    SUM(amount) as total_amount,
    AVG(amount) as avg_amount,
    SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
    SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
    SUM(CASE WHEN type = 'investment' THEN amount ELSE 0 END) as total_investments,
    SUM(CASE WHEN type = 'profit' THEN amount ELSE 0 END) as total_profits,
    SUM(CASE WHEN type = 'bonus' THEN amount ELSE 0 END) as total_bonuses,
    SUM(CASE WHEN type = 'transfer' THEN amount ELSE 0 END) as total_transfers,
    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_transactions,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_transactions,
    COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_transactions,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_transactions
    FROM transactions";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get unique transaction types for filter dropdown
$types_result = $conn->query("SELECT DISTINCT type FROM transactions WHERE type != '' ORDER BY type");
$transaction_types = [];
while ($row = $types_result->fetch_assoc()) {
    $transaction_types[] = $row['type'];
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
    <title>Transactions History | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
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
        
        .stat-icon.total { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.amount { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.deposit { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.withdrawal { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.investment { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.profit { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        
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
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            padding: 12px 15px;
            font-weight: 600;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
            padding: 12px 15px;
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
        
        /* Transaction type badges */
        .badge-deposit { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-withdrawal { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-investment { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-profit { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-bonus { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        .badge-transfer { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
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
        
        .btn-danger-admin {
            background-color: rgba(255, 77, 109, 0.2);
            border: 1px solid rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
            padding: 5px 10px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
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
        
        /* Amount colors */
        .amount-positive {
            color: var(--success-color);
            font-weight: 600;
        }
        
        .amount-negative {
            color: var(--danger-color);
            font-weight: 600;
        }
        
        .amount-neutral {
            color: var(--text-color);
            font-weight: 600;
        }
        
        /* Bulk actions */
        .bulk-actions-container {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Checkbox styling */
        .form-check-input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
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
            
            .stat-number {
                font-size: 1.5rem;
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
        
        /* Transaction details */
        .transaction-details {
            background-color: rgba(15, 21, 37, 0.5);
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            border-left: 3px solid var(--primary-color);
        }
        
        /* DataTable custom styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: var(--text-color) !important;
        }
        
        .dataTables_wrapper .dataTables_filter input {
            background-color: rgba(15, 21, 37, 0.7) !important;
            border-color: rgba(0, 212, 255, 0.2) !important;
            color: var(--text-color) !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background-color: rgba(15, 21, 37, 0.7) !important;
            border-color: rgba(0, 212, 255, 0.2) !important;
            color: var(--text-color) !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background-color: var(--primary-color) !important;
            color: white !important;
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
    // Update sidebar to highlight transactions
    $page_title = "Transactions Management";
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
                <h3 class="mb-0">Transactions History</h3>
                <small class="text-muted">View and manage all system transactions</small>
            </div>
            <div>
                <a href="investments.php" class="btn btn-outline-admin me-2">
                    <i class="fas fa-chart-line me-2"></i> Investments
                </a>
                <a href="investment_plans.php" class="btn btn-outline-admin">
                    <i class="fas fa-cogs me-2"></i> Investment Plans
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_transactions']); ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon amount">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_amount'], 2); ?></div>
                    <div class="stat-label">Total Amount</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon deposit">
                        <i class="fas fa-download"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_deposits'], 2); ?></div>
                    <div class="stat-label">Total Deposits</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon withdrawal">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_withdrawals'], 2); ?></div>
                    <div class="stat-label">Total Withdrawals</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon investment">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_investments'], 2); ?></div>
                    <div class="stat-label">Total Investments</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon profit">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_profits'], 2); ?></div>
                    <div class="stat-label">Total Profits</div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="transactions.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search reference or user..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <?php foreach ($transaction_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>" 
                                <?php echo $type_filter == $type ? 'selected' : ''; ?>>
                                <?php echo ucfirst($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_from" placeholder="From Date" 
                           value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_to" placeholder="To Date" 
                           value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
            </form>
            
            <!-- Amount Range Filter -->
            <div class="row g-3 mt-2">
                <div class="col-md-3">
                    <input type="number" class="form-control" name="min_amount" placeholder="Min Amount" 
                           value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01" min="0">
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" name="max_amount" placeholder="Max Amount" 
                           value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01" min="0">
                </div>
                <div class="col-md-6">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-outline-admin flex-grow-1">
                            <i class="fas fa-filter me-2"></i> Filter Amount
                        </button>
                        <a href="transactions.php" class="btn btn-outline-admin">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bulk Actions -->
        <div class="bulk-actions-container">
            <form method="POST" action="transactions.php" id="bulkForm">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label text-muted" for="selectAll">
                            Select All
                        </label>
                    </div>
                    <div>
                        <button type="button" class="btn btn-danger-admin" onclick="confirmBulkDelete()">
                            <i class="fas fa-trash me-2"></i> Delete Selected
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Transactions Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover" id="transactionsTable">
                    <thead>
                        <tr>
                            <th width="30">
                                <input type="checkbox" class="form-check-input" id="checkAll">
                            </th>
                            <th>#</th>
                            <th>Transaction Details</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Date & Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <i class="fas fa-exchange-alt fa-2x mb-3 text-muted"></i>
                                <p class="text-muted">No transactions found</p>
                                <?php if ($search || $type_filter || $status_filter || $date_from || $date_to || $min_amount !== '' || $max_amount !== ''): ?>
                                    <a href="transactions.php" class="btn btn-outline-admin mt-2">
                                        <i class="fas fa-redo me-2"></i> Clear Filters
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $index => $trans): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input transaction-checkbox" 
                                           name="selected_transactions[]" value="<?php echo $trans['id']; ?>">
                                </td>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td>
                                    <div>
                                        <div class="fw-bold">Ref: <?php echo htmlspecialchars($trans['reference_id']); ?></div>
                                        <?php if (!empty($trans['description'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($trans['description']); ?></small>
                                        <?php endif; ?>
                                        <div class="small text-muted mt-1">
                                            Balance After: <span class="fw-bold">$<?php echo number_format($trans['balance_after'], 2); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($trans['user_id'] && !empty($trans['first_name'])): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-2">
                                            <?php echo strtoupper(substr($trans['first_name'], 0, 1) . substr($trans['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="small fw-bold"><?php echo htmlspecialchars($trans['first_name'] . ' ' . $trans['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($trans['email']); ?></small>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted">User Deleted</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="amount-<?php 
                                        echo $trans['type'] == 'deposit' || $trans['type'] == 'profit' || $trans['type'] == 'bonus' ? 'positive' : 
                                               ($trans['type'] == 'withdrawal' || $trans['type'] == 'investment' ? 'negative' : 'neutral'); 
                                    ?>">
                                        <?php echo ($trans['type'] == 'deposit' || $trans['type'] == 'profit' || $trans['type'] == 'bonus') ? '+' : ''; ?>
                                        $<?php echo number_format($trans['amount'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $trans['type']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $trans['type'] == 'deposit' ? 'download' : 
                                                   ($trans['type'] == 'withdrawal' ? 'upload' : 
                                                   ($trans['type'] == 'investment' ? 'chart-line' : 
                                                   ($trans['type'] == 'profit' ? 'coins' : 
                                                   ($trans['type'] == 'bonus' ? 'gift' : 'exchange-alt')))); 
                                        ?> me-1"></i>
                                        <?php echo ucfirst($trans['type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $trans['status'] == 'completed' ? 'success' : 
                                               ($trans['status'] == 'pending' ? 'warning' : 
                                               ($trans['status'] == 'failed' ? 'danger' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($trans['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></div>
                                        <div class="text-muted"><?php echo date('h:i A', strtotime($trans['created_at'])); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-admin" 
                                                onclick="viewTransactionDetails(<?php echo $trans['id']; ?>)"
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger-admin" 
                                                onclick="confirmDelete(<?php echo $trans['id']; ?>, '<?php echo htmlspecialchars($trans['reference_id']); ?>')"
                                                title="Delete Transaction">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            
            <!-- Summary -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Showing <?php echo count($transactions); ?> of <?php echo $total_transactions; ?> transactions
                </div>
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Transaction Details Modal -->
    <div class="modal fade" id="transactionDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transaction Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="transactionDetailsContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger-admin" id="deleteFromModal">
                        <i class="fas fa-trash me-2"></i> Delete Transaction
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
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
        
        // Select All checkbox functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.transaction-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            document.getElementById('checkAll').checked = this.checked;
        });
        
        document.getElementById('checkAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.transaction-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            document.getElementById('selectAll').checked = this.checked;
        });
        
        // Function to confirm single transaction deletion
        function confirmDelete(transactionId, referenceId) {
            if (confirm(`Are you sure you want to delete transaction "${referenceId}"? This action cannot be undone!`)) {
                window.location.href = `transactions.php?action=delete&id=${transactionId}`;
            }
        }
        
        // Function to confirm bulk deletion
        function confirmBulkDelete() {
            const selectedCheckboxes = document.querySelectorAll('.transaction-checkbox:checked');
            if (selectedCheckboxes.length === 0) {
                alert('Please select at least one transaction to delete.');
                return;
            }
            
            if (confirm(`Are you sure you want to delete ${selectedCheckboxes.length} selected transaction(s)? This action cannot be undone!`)) {
                document.getElementById('bulkForm').submit();
            }
        }
        
        // Function to view transaction details via AJAX
        function viewTransactionDetails(transactionId) {
            // Show loading
            document.getElementById('transactionDetailsContent').innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading transaction details...</p>
                </div>
            `;
            
            // Fetch transaction details
            fetch(`controller/get_transaction_details.php?id=${transactionId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('transactionDetailsContent').innerHTML = data;
                    
                    // Set up delete button in modal
                    document.getElementById('deleteFromModal').onclick = function() {
                        const referenceId = document.querySelector('#transactionDetailsContent .reference-id').textContent;
                        if (confirm(`Are you sure you want to delete transaction "${referenceId}"? This action cannot be undone!`)) {
                            window.location.href = `transactions.php?action=delete&id=${transactionId}`;
                        }
                    };
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('transactionDetailsModal'));
                    modal.show();
                })
                .catch(error => {
                    document.getElementById('transactionDetailsContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            Error loading transaction details. Please try again.
                        </div>
                    `;
                    const modal = new bootstrap.Modal(document.getElementById('transactionDetailsModal'));
                    modal.show();
                });
        }
        
        // Initialize DataTable for better table functionality
        $(document).ready(function() {
            $('#transactionsTable').DataTable({
                paging: false,
                searching: false,
                info: false,
                ordering: true,
                responsive: true,
                language: {
                    emptyTable: "No transactions found",
                    zeroRecords: "No matching transactions found"
                }
            });
            
            // Keep pagination functionality while using DataTable
            $('.dataTables_length').remove();
            $('.dataTables_filter').remove();
            $('.dataTables_info').remove();
            $('.dataTables_paginate').remove();
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Export functionality (if needed in future)
        function exportToCSV() {
            // This function can be implemented for CSV export
            alert('Export functionality will be implemented in a future update.');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>