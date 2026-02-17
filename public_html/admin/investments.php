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
$investment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle investment deletion
if ($action == 'delete' && $investment_id > 0) {
    $delete_stmt = $conn->prepare("DELETE FROM investments WHERE id = ?");
    $delete_stmt->bind_param("i", $investment_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Investment deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting investment!";
    }
    $delete_stmt->close();
    
    header("Location: investments.php");
    exit();
}

// Handle status change
if (isset($_POST['change_status'])) {
    $investment_id = intval($_POST['investment_id']);
    $new_status = $_POST['status'];
    
    $update_stmt = $conn->prepare("UPDATE investments SET status = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("si", $new_status, $investment_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Investment status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating investment status!";
    }
    $update_stmt->close();
    
    header("Location: investments.php");
    exit();
}

// Handle manual profit calculation
if (isset($_POST['calculate_profit'])) {
    $investment_id = intval($_POST['investment_id']);
    
    // Get investment details
    $inv_stmt = $conn->prepare("SELECT * FROM investments WHERE id = ?");
    $inv_stmt->bind_param("i", $investment_id);
    $inv_stmt->execute();
    $investment = $inv_stmt->get_result()->fetch_assoc();
    $inv_stmt->close();
    
    if ($investment) {
        // Calculate daily profit
        $daily_profit = ($investment['amount'] * $investment['profit_percentage']) / 100;
        
        // Update days completed and total profit
        $days_completed = $investment['days_completed'] + 1;
        $total_profit = $daily_profit * $days_completed;
        
        $update_stmt = $conn->prepare("UPDATE investments SET 
            days_completed = ?, 
            daily_profit = ?, 
            total_profit = ?,
            updated_at = NOW()
            WHERE id = ?");
        $update_stmt->bind_param("iddi", $days_completed, $daily_profit, $total_profit, $investment_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Profit calculated and updated! Daily profit: $" . number_format($daily_profit, 2);
        } else {
            $_SESSION['error_msg'] = "Error calculating profit!";
        }
        $update_stmt->close();
    }
    
    header("Location: investments.php");
    exit();
}

// Handle complete investment
if (isset($_POST['complete_investment'])) {
    $investment_id = intval($_POST['investment_id']);
    
    $update_stmt = $conn->prepare("UPDATE investments SET 
        status = 'completed', 
        end_date = NOW(),
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("i", $investment_id);
    
    if ($update_stmt->execute()) {
        // Add profit to user's wallet
        $get_profit_stmt = $conn->prepare("SELECT i.total_profit, i.user_id FROM investments i WHERE i.id = ?");
        $get_profit_stmt->bind_param("i", $investment_id);
        $get_profit_stmt->execute();
        $profit_result = $get_profit_stmt->get_result()->fetch_assoc();
        $get_profit_stmt->close();
        
        if ($profit_result) {
            // Update user's profit wallet
            $update_wallet = $conn->prepare("UPDATE wallets SET 
                profit_balance = profit_balance + ?,
                total_balance = total_balance + ?,
                updated_at = NOW()
                WHERE user_id = ? AND wallet_type = 'profit'");
            $update_wallet->bind_param("ddi", $profit_result['total_profit'], $profit_result['total_profit'], $profit_result['user_id']);
            $update_wallet->execute();
            $update_wallet->close();
            
            // Create transaction record
            $transaction_ref = 'INV-' . time() . '-' . rand(1000, 9999);
            $description = "Investment completed - Profit added to wallet";
            
            $trans_stmt = $conn->prepare("INSERT INTO transactions 
                (user_id, type, amount, description, balance_after, reference_id, status) 
                VALUES (?, 'profit', ?, ?, ?, ?, 'completed')");
            $trans_stmt->bind_param("idsss", $profit_result['user_id'], $profit_result['total_profit'], $description, $profit_result['total_profit'], $transaction_ref);
            $trans_stmt->execute();
            $trans_stmt->close();
        }
        
        $_SESSION['success_msg'] = "Investment marked as completed!";
    } else {
        $_SESSION['error_msg'] = "Error completing investment!";
    }
    $update_stmt->close();
    
    header("Location: investments.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$plan_filter = isset($_GET['plan']) ? $_GET['plan'] : '';
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ? OR i.reference_id LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND i.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($plan_filter) && $plan_filter != 'all') {
    $where_clause .= " AND i.plan_name = ?";
    $params[] = $plan_filter;
    $types .= 's';
}

if ($min_amount !== '') {
    $where_clause .= " AND i.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND i.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM investments i 
                JOIN users u ON i.user_id = u.id 
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_investments = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_investments / $limit);
$offset = ($page - 1) * $limit;

// Get investments with user details
$query = "SELECT i.*, 
          u.first_name, u.last_name, u.email, u.username, u.status as user_status,
          DATEDIFF(NOW(), i.start_date) as days_elapsed,
          DATEDIFF(i.end_date, NOW()) as days_remaining,
          (i.total_profit / i.amount * 100) as roi_percentage
          FROM investments i 
          JOIN users u ON i.user_id = u.id 
          $where_clause 
          ORDER BY i.created_at DESC 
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

$investments = [];
while ($row = $result->fetch_assoc()) {
    $investments[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_investments,
    SUM(amount) as total_amount,
    SUM(total_profit) as total_profit,
    AVG(profit_percentage) as avg_roi,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_investments,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_investments
    FROM investments";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get unique plans for filter dropdown
$plans_result = $conn->query("SELECT DISTINCT plan_name FROM investments WHERE plan_name != '' ORDER BY plan_name");
$plans = [];
while ($row = $plans_result->fetch_assoc()) {
    $plans[] = $row['plan_name'];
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
    <title>User Investments | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        
        .stat-icon.investments { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.amount { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.profit { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.active { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        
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
        
        /* Progress bars */
        .progress {
            background-color: rgba(0, 212, 255, 0.1);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }
        
        /* Investment cards */
        .investment-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .investment-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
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
    // Update sidebar to highlight investments
    $page_title = "User Investments Management";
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
                <h3 class="mb-0">User Investments Management</h3>
                <small class="text-muted">Manage all user investment activities</small>
            </div>
            <div>
                <a href="investment_plans.php" class="btn btn-outline-admin me-2">
                    <i class="fas fa-cogs me-2"></i> Manage Plans
                </a>
                <a href="transactions.php" class="btn btn-outline-admin">
                    <i class="fas fa-exchange-alt me-2"></i> View Transactions
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon investments">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_investments']); ?></div>
                    <div class="stat-label">Total Investments</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon amount">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_amount'], 2); ?></div>
                    <div class="stat-label">Total Invested Amount</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon profit">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_profit'], 2); ?></div>
                    <div class="stat-label">Total Profit Generated</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon active">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['active_investments']); ?></div>
                    <div class="stat-label">Active Investments</div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="investments.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search user or reference..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="plan">
                        <option value="all" <?php echo $plan_filter == 'all' ? 'selected' : ''; ?>>All Plans</option>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?php echo htmlspecialchars($plan); ?>" 
                                <?php echo $plan_filter == $plan ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($plan); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="min_amount" placeholder="Min Amount" 
                           value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="max_amount" placeholder="Max Amount" 
                           value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Investments Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Investment Details</th>
                            <th>Progress</th>
                            <th>Profit</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($investments)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-chart-line fa-2x mb-3 text-muted"></i>
                                <p class="text-muted">No investments found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($investments as $index => $inv): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3">
                                            <?php echo strtoupper(substr($inv['first_name'], 0, 1) . substr($inv['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($inv['first_name'] . ' ' . $inv['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($inv['email']); ?></small>
                                            <div class="small text-muted">Ref: <?php echo htmlspecialchars($inv['reference_id']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <div class="fw-bold"><?php echo htmlspecialchars($inv['plan_name']); ?></div>
                                        <div>Amount: <span class="fw-bold">$<?php echo number_format($inv['amount'], 2); ?></span></div>
                                        <div>Duration: <?php echo $inv['duration_days']; ?> days</div>
                                        <div>ROI: <?php echo $inv['profit_percentage']; ?>%</div>
                                        <div class="text-muted">Started: <?php echo date('M d, Y', strtotime($inv['start_date'])); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $progress = ($inv['days_completed'] / $inv['duration_days']) * 100;
                                    if ($progress > 100) $progress = 100;
                                    ?>
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span><?php echo $inv['days_completed']; ?> / <?php echo $inv['duration_days']; ?> days</span>
                                            <span><?php echo number_format($progress, 1); ?>%</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                    </div>
                                    <?php if ($inv['status'] == 'active'): ?>
                                    <div class="small text-muted">
                                        <?php if ($inv['days_remaining'] > 0): ?>
                                        <i class="fas fa-clock me-1"></i> Ends in <?php echo $inv['days_remaining']; ?> days
                                        <?php else: ?>
                                        <i class="fas fa-check-circle me-1 text-success"></i> Completed
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small">
                                        <div>Daily: <span class="fw-bold text-success">$<?php echo number_format($inv['daily_profit'], 2); ?></span></div>
                                        <div>Total: <span class="fw-bold text-primary">$<?php echo number_format($inv['total_profit'], 2); ?></span></div>
                                        <div class="text-muted">ROI: <?php echo number_format($inv['roi_percentage'], 2); ?>%</div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $inv['status'] == 'active' ? 'success' : 
                                               ($inv['status'] == 'completed' ? 'info' : 
                                               ($inv['status'] == 'cancelled' ? 'danger' : 'warning')); 
                                    ?>">
                                        <?php echo ucfirst($inv['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <?php if ($inv['status'] == 'active'): ?>
                                        <form method="POST" action="investments.php" class="d-inline">
                                            <input type="hidden" name="investment_id" value="<?php echo $inv['id']; ?>">
                                            <button type="submit" name="calculate_profit" class="btn btn-sm btn-outline-admin" 
                                                    title="Calculate Daily Profit">
                                                <i class="fas fa-calculator"></i>
                                            </button>
                                        </form>
                                        
                                        <form method="POST" action="investments.php" class="d-inline">
                                            <input type="hidden" name="investment_id" value="<?php echo $inv['id']; ?>">
                                            <button type="submit" name="complete_investment" class="btn btn-sm btn-outline-admin" 
                                                    title="Complete Investment">
                                                <i class="fas fa-check-circle"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-admin dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $inv['id']; ?>, 'active')">
                                                        <i class="fas fa-play text-success me-2"></i> Set Active
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $inv['id']; ?>, 'pending')">
                                                        <i class="fas fa-clock text-warning me-2"></i> Set Pending
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $inv['id']; ?>, 'completed')">
                                                        <i class="fas fa-check-circle text-info me-2"></i> Mark Completed
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="changeStatus(<?php echo $inv['id']; ?>, 'cancelled')">
                                                        <i class="fas fa-ban text-danger me-2"></i> Cancel
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#" 
                                                       onclick="confirmDelete(<?php echo $inv['id']; ?>, 'Investment #<?php echo $inv['reference_id']; ?>')">
                                                        <i class="fas fa-trash me-2"></i> Delete Investment
                                                    </a>
                                                </li>
                                            </ul>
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
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&plan=<?php echo urlencode($plan_filter); ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&plan=<?php echo urlencode($plan_filter); ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&plan=<?php echo urlencode($plan_filter); ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <!-- Summary -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Showing <?php echo count($investments); ?> of <?php echo $total_investments; ?> investments
                </div>
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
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
        
        // Function to change investment status
        function changeStatus(investmentId, status) {
            if (confirm(`Are you sure you want to change this investment's status to ${status}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'investments.php';
                
                const investmentIdInput = document.createElement('input');
                investmentIdInput.type = 'hidden';
                investmentIdInput.name = 'investment_id';
                investmentIdInput.value = investmentId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = status;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'change_status';
                actionInput.value = '1';
                
                form.appendChild(investmentIdInput);
                form.appendChild(statusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Function to confirm investment deletion
        function confirmDelete(investmentId, investmentName) {
            if (confirm(`Are you sure you want to delete "${investmentName}"? This action cannot be undone!`)) {
                window.location.href = `investments.php?action=delete&id=${investmentId}`;
            }
        }
        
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