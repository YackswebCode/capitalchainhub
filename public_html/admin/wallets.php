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
$wallet_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// Handle wallet deletion
if ($action == 'delete' && $wallet_id > 0) {
    $delete_stmt = $conn->prepare("DELETE FROM wallets WHERE id = ?");
    $delete_stmt->bind_param("i", $wallet_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Wallet deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting wallet!";
    }
    $delete_stmt->close();
    
    header("Location: wallets.php");
    exit();
}

// Handle wallet update
if (isset($_POST['update_wallet'])) {
    $wallet_id = intval($_POST['wallet_id']);
    $deposit_balance = floatval($_POST['deposit_balance']);
    $profit_balance = floatval($_POST['profit_balance']);
    
    // Calculate total balance
    $total_balance = $deposit_balance + $profit_balance;
    
    $update_stmt = $conn->prepare("UPDATE wallets SET 
        deposit_balance = ?, 
        profit_balance = ?, 
        total_balance = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("dddi", $deposit_balance, $profit_balance, $total_balance, $wallet_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Wallet updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating wallet!";
    }
    $update_stmt->close();
    
    header("Location: wallets.php");
    exit();
}

// Handle add new wallet
if (isset($_POST['add_wallet'])) {
    $user_id = intval($_POST['user_id']);
    $wallet_type = $_POST['wallet_type'];
    $deposit_balance = floatval($_POST['deposit_balance']);
    $profit_balance = floatval($_POST['profit_balance']);
    $total_balance = $deposit_balance + $profit_balance;
    
    // Check if user already has this wallet type
    $check_stmt = $conn->prepare("SELECT id FROM wallets WHERE user_id = ? AND wallet_type = ?");
    $check_stmt->bind_param("is", $user_id, $wallet_type);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error_msg'] = "User already has a $wallet_type wallet!";
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO wallets 
            (user_id, wallet_type, deposit_balance, profit_balance, total_balance, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())");
        $insert_stmt->bind_param("isddd", $user_id, $wallet_type, $deposit_balance, $profit_balance, $total_balance);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success_msg'] = "Wallet added successfully!";
            
            // Update user's card counts if needed
            if ($wallet_type == 'deposit') {
                $conn->query("UPDATE users SET total_cards = total_cards + 1 WHERE id = $user_id");
            }
        } else {
            $_SESSION['error_msg'] = "Error adding wallet!";
        }
        $insert_stmt->close();
    }
    $check_stmt->close();
    
    header("Location: wallets.php");
    exit();
}

// Handle transfer between wallets
if (isset($_POST['transfer_funds'])) {
    $source_wallet_id = intval($_POST['source_wallet_id']);
    $target_wallet_id = intval($_POST['target_wallet_id']);
    $amount = floatval($_POST['transfer_amount']);
    $transfer_type = $_POST['transfer_type'];
    
    // Get source wallet details
    $source_stmt = $conn->prepare("SELECT * FROM wallets WHERE id = ?");
    $source_stmt->bind_param("i", $source_wallet_id);
    $source_stmt->execute();
    $source_wallet = $source_stmt->get_result()->fetch_assoc();
    $source_stmt->close();
    
    // Get target wallet details
    $target_stmt = $conn->prepare("SELECT * FROM wallets WHERE id = ?");
    $target_stmt->bind_param("i", $target_wallet_id);
    $target_stmt->execute();
    $target_wallet = $target_stmt->get_result()->fetch_assoc();
    $target_stmt->close();
    
    // Validate transfer
    $errors = [];
    if ($amount <= 0) {
        $errors[] = "Amount must be greater than 0";
    }
    
    if ($transfer_type == 'deposit_to_profit') {
        if ($source_wallet['deposit_balance'] < $amount) {
            $errors[] = "Insufficient deposit balance";
        }
    } else {
        if ($source_wallet['profit_balance'] < $amount) {
            $errors[] = "Insufficient profit balance";
        }
    }
    
    if (empty($errors)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            if ($transfer_type == 'deposit_to_profit') {
                // Deduct from deposit, add to profit
                $conn->query("UPDATE wallets SET deposit_balance = deposit_balance - $amount, 
                            total_balance = total_balance - $amount WHERE id = $source_wallet_id");
                $conn->query("UPDATE wallets SET profit_balance = profit_balance + $amount, 
                            total_balance = total_balance + $amount WHERE id = $target_wallet_id");
            } else {
                // Deduct from profit, add to deposit
                $conn->query("UPDATE wallets SET profit_balance = profit_balance - $amount, 
                            total_balance = total_balance - $amount WHERE id = $source_wallet_id");
                $conn->query("UPDATE wallets SET deposit_balance = deposit_balance + $amount, 
                            total_balance = total_balance + $amount WHERE id = $target_wallet_id");
            }
            
            // Create transaction record
            $transaction_ref = 'TRF-' . time() . '-' . rand(1000, 9999);
            $user_id = $source_wallet['user_id'];
            $description = "Funds transfer between wallets";
            
            $trans_stmt = $conn->prepare("INSERT INTO transactions 
                (user_id, type, amount, description, balance_after, reference_id, status) 
                VALUES (?, 'transfer', ?, ?, ?, ?, 'completed')");
            $trans_stmt->bind_param("idsss", $user_id, $amount, $description, $total_balance, $transaction_ref);
            $trans_stmt->execute();
            $trans_stmt->close();
            
            $conn->commit();
            $_SESSION['success_msg'] = "Funds transferred successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_msg'] = "Transfer failed: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
    
    header("Location: wallets.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$wallet_type_filter = isset($_GET['wallet_type']) ? $_GET['wallet_type'] : '';
$min_balance = isset($_GET['min_balance']) ? floatval($_GET['min_balance']) : '';
$max_balance = isset($_GET['max_balance']) ? floatval($_GET['max_balance']) : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if (!empty($wallet_type_filter) && $wallet_type_filter != 'all') {
    $where_clause .= " AND w.wallet_type = ?";
    $params[] = $wallet_type_filter;
    $types .= 's';
}

if ($min_balance !== '') {
    $where_clause .= " AND w.total_balance >= ?";
    $params[] = $min_balance;
    $types .= 'd';
}

if ($max_balance !== '') {
    $where_clause .= " AND w.total_balance <= ?";
    $params[] = $max_balance;
    $types .= 'd';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM wallets w 
                JOIN users u ON w.user_id = u.id 
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_wallets = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_wallets / $limit);
$offset = ($page - 1) * $limit;

// Get wallets with user details
$query = "SELECT w.*, 
          u.first_name, u.last_name, u.email, u.username, u.status as user_status,
          (SELECT COUNT(*) FROM cards WHERE user_id = u.id AND status = 'active') as active_cards,
          (SELECT COUNT(*) FROM investments WHERE user_id = u.id AND status = 'active') as active_investments
          FROM wallets w 
          JOIN users u ON w.user_id = u.id 
          $where_clause 
          ORDER BY w.updated_at DESC 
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

$wallets = [];
while ($row = $result->fetch_assoc()) {
    $wallets[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_wallets,
    SUM(deposit_balance) as total_deposit,
    SUM(profit_balance) as total_profit,
    SUM(total_balance) as total_balance,
    AVG(total_balance) as avg_balance
    FROM wallets";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get users for dropdown
$users_result = $conn->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, email FROM users WHERE status = 'active' ORDER BY first_name");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

// Get wallet for editing if action is edit
$edit_wallet = null;
if ($action == 'edit' && $wallet_id > 0) {
    $edit_stmt = $conn->prepare("SELECT w.*, u.first_name, u.last_name, u.email 
                                FROM wallets w 
                                JOIN users u ON w.user_id = u.id 
                                WHERE w.id = ?");
    $edit_stmt->bind_param("i", $wallet_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_wallet = $edit_result->fetch_assoc();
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
    <title>User Wallets | Admin Dashboard</title>
    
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
        
        .stat-icon.wallets { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.deposit { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.profit { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.total { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        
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
        
        /* Balance indicators */
        .balance-badge {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
        }
        
        .balance-deposit { background-color: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .balance-profit { background-color: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .balance-total { background-color: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        
        /* Wallet type indicators */
        .wallet-type-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .wallet-deposit { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .wallet-profit { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        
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
                <h3 class="mb-0">User Wallets Management</h3>
                <small class="text-muted">Manage all user wallets and balances</small>
            </div>
            <div>
                <button class="btn btn-outline-admin me-2" data-bs-toggle="modal" data-bs-target="#transferModal">
                    <i class="fas fa-exchange-alt me-2"></i> Transfer Funds
                </button>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addWalletModal">
                    <i class="fas fa-wallet me-2"></i> Add New Wallet
                </button>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon wallets">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_wallets']); ?></div>
                    <div class="stat-label">Total Wallets</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon deposit">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_deposit'], 2); ?></div>
                    <div class="stat-label">Total Deposit Balance</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon profit">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_profit'], 2); ?></div>
                    <div class="stat-label">Total Profit Balance</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_balance'], 2); ?></div>
                    <div class="stat-label">Total Combined Balance</div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="wallets.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search users..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="wallet_type">
                        <option value="all" <?php echo $wallet_type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="deposit" <?php echo $wallet_type_filter == 'deposit' ? 'selected' : ''; ?>>Deposit</option>
                        <option value="profit" <?php echo $wallet_type_filter == 'profit' ? 'selected' : ''; ?>>Profit</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="min_balance" placeholder="Min Balance" 
                           value="<?php echo $min_balance !== '' ? $min_balance : ''; ?>" step="0.01">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" name="max_balance" placeholder="Max Balance" 
                           value="<?php echo $max_balance !== '' ? $max_balance : ''; ?>" step="0.01">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="wallets.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Wallets Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Wallet Type</th>
                            <th>Deposit Balance</th>
                            <th>Profit Balance</th>
                            <th>Total Balance</th>
                            <th>User Stats</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($wallets)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <i class="fas fa-wallet fa-2x mb-3 text-muted"></i>
                                <p class="text-muted">No wallets found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($wallets as $index => $wallet): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3">
                                            <?php echo strtoupper(substr($wallet['first_name'], 0, 1) . substr($wallet['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($wallet['email']); ?></small>
                                            <div>
                                                <span class="badge badge-<?php echo $wallet['user_status'] == 'active' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($wallet['user_status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="wallet-type-badge wallet-<?php echo $wallet['wallet_type']; ?>">
                                        <i class="fas fa-<?php echo $wallet['wallet_type'] == 'deposit' ? 'money-bill-wave' : 'chart-line'; ?> me-1"></i>
                                        <?php echo ucfirst($wallet['wallet_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="balance-badge balance-deposit">
                                        $<?php echo number_format($wallet['deposit_balance'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="balance-badge balance-profit">
                                        $<?php echo number_format($wallet['profit_balance'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="balance-badge balance-total">
                                        $<?php echo number_format($wallet['total_balance'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><i class="fas fa-credit-card text-primary me-1"></i> Cards: <?php echo $wallet['active_cards']; ?> active</div>
                                        <div><i class="fas fa-chart-line text-success me-1"></i> Investments: <?php echo $wallet['active_investments']; ?> active</div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($wallet['updated_at'])); ?><br>
                                    <small class="text-muted"><?php echo date('h:i A', strtotime($wallet['updated_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-admin" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editWalletModal<?php echo $wallet['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-admin dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="transferToWallet(<?php echo $wallet['id']; ?>, '<?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?>')">
                                                        <i class="fas fa-exchange-alt me-2"></i> Transfer To
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#" 
                                                       onclick="transferFromWallet(<?php echo $wallet['id']; ?>, '<?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?>')">
                                                        <i class="fas fa-exchange-alt me-2"></i> Transfer From
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="#" 
                                                       onclick="confirmDelete(<?php echo $wallet['id']; ?>, '<?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?>')">
                                                        <i class="fas fa-trash me-2"></i> Delete Wallet
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                        
        
                                    </div>
                                    
                                    <!-- Edit Modal for each wallet -->
                                    <div class="modal fade" id="editWalletModal<?php echo $wallet['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Wallet Balance</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="wallets.php">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="wallet_id" value="<?php echo $wallet['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">User</label>
                                                            <input type="text" class="form-control" 
                                                                   value="<?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?>" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Wallet Type</label>
                                                            <input type="text" class="form-control" 
                                                                   value="<?php echo ucfirst($wallet['wallet_type']); ?>" readonly>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Deposit Balance ($)</label>
                                                                <input type="number" class="form-control" name="deposit_balance" 
                                                                       value="<?php echo $wallet['deposit_balance']; ?>" step="0.01" min="0" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Profit Balance ($)</label>
                                                                <input type="number" class="form-control" name="profit_balance" 
                                                                       value="<?php echo $wallet['profit_balance']; ?>" step="0.01" min="0" required>
                                                            </div>
                                                        </div>
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle me-2"></i> Total balance will be calculated automatically.
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_wallet" class="btn btn-admin">Update Balance</button>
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
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&wallet_type=<?php echo $wallet_type_filter; ?>&min_balance=<?php echo $min_balance; ?>&max_balance=<?php echo $max_balance; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&wallet_type=<?php echo $wallet_type_filter; ?>&min_balance=<?php echo $min_balance; ?>&max_balance=<?php echo $max_balance; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&wallet_type=<?php echo $wallet_type_filter; ?>&min_balance=<?php echo $min_balance; ?>&max_balance=<?php echo $max_balance; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <!-- Summary -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Showing <?php echo count($wallets); ?> of <?php echo $total_wallets; ?> wallets
                </div>
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Wallet Modal -->
    <div class="modal fade" id="addWalletModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Wallet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="wallets.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select User *</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Choose a user...</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Wallet Type *</label>
                            <select class="form-select" name="wallet_type" required>
                                <option value="deposit">Deposit Wallet</option>
                                <option value="profit">Profit Wallet</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Initial Deposit Balance ($)</label>
                                <input type="number" class="form-control" name="deposit_balance" value="0.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Initial Profit Balance ($)</label>
                                <input type="number" class="form-control" name="profit_balance" value="0.00" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_wallet" class="btn btn-admin">Add Wallet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Transfer Funds Modal -->
    <div class="modal fade" id="transferModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transfer Funds Between Wallets</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="wallets.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Transfer Type *</label>
                                <select class="form-select" name="transfer_type" id="transferType" required>
                                    <option value="deposit_to_profit">Deposit → Profit</option>
                                    <option value="profit_to_deposit">Profit → Deposit</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Amount ($) *</label>
                                <input type="number" class="form-control" name="transfer_amount" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">From User/Wallet *</label>
                            <select class="form-select" name="source_wallet_id" id="sourceWallet" required>
                                <option value="">Select source wallet...</option>
                                <?php foreach ($wallets as $wallet): ?>
                                <option value="<?php echo $wallet['id']; ?>" 
                                        data-type="<?php echo $wallet['wallet_type']; ?>"
                                        data-balance="<?php echo $wallet['wallet_type'] == 'deposit' ? $wallet['deposit_balance'] : $wallet['profit_balance']; ?>">
                                    <?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?> 
                                    (<?php echo ucfirst($wallet['wallet_type']); ?>: $<?php echo number_format($wallet['wallet_type'] == 'deposit' ? $wallet['deposit_balance'] : $wallet['profit_balance'], 2); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">To User/Wallet *</label>
                            <select class="form-select" name="target_wallet_id" id="targetWallet" required>
                                <option value="">Select target wallet...</option>
                                <?php foreach ($wallets as $wallet): ?>
                                <option value="<?php echo $wallet['id']; ?>" 
                                        data-type="<?php echo $wallet['wallet_type']; ?>">
                                    <?php echo htmlspecialchars($wallet['first_name'] . ' ' . $wallet['last_name']); ?> 
                                    (<?php echo ucfirst($wallet['wallet_type']); ?> Wallet)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> 
                            <span id="transferInfo">Transfer funds from deposit to profit wallet.</span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="transfer_funds" class="btn btn-admin">Transfer Funds</button>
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
        
        // Function to confirm wallet deletion
        function confirmDelete(walletId, userName) {
            if (confirm(`Are you sure you want to delete the wallet for "${userName}"? This action cannot be undone!`)) {
                window.location.href = `wallets.php?action=delete&id=${walletId}`;
            }
        }
        
        // Function to set up transfer from wallet
        function transferFromWallet(walletId, userName) {
            const transferModal = new bootstrap.Modal(document.getElementById('transferModal'));
            document.getElementById('sourceWallet').value = walletId;
            transferModal.show();
        }
        
        // Function to set up transfer to wallet
        function transferToWallet(walletId, userName) {
            const transferModal = new bootstrap.Modal(document.getElementById('transferModal'));
            document.getElementById('targetWallet').value = walletId;
            transferModal.show();
        }
        
        // Update transfer info based on type
        document.getElementById('transferType').addEventListener('change', function() {
            const transferInfo = document.getElementById('transferInfo');
            if (this.value === 'deposit_to_profit') {
                transferInfo.textContent = 'Transfer funds from deposit to profit wallet.';
            } else {
                transferInfo.textContent = 'Transfer funds from profit to deposit wallet.';
            }
        });
        
        // Filter source wallets based on transfer type
        document.getElementById('transferType').addEventListener('change', function() {
            const transferType = this.value;
            const sourceWallet = document.getElementById('sourceWallet');
            const options = sourceWallet.options;
            
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                if (option.value) {
                    const walletType = option.getAttribute('data-type');
                    if (transferType === 'deposit_to_profit' && walletType !== 'deposit') {
                        option.style.display = 'none';
                        option.disabled = true;
                    } else if (transferType === 'profit_to_deposit' && walletType !== 'profit') {
                        option.style.display = 'none';
                        option.disabled = true;
                    } else {
                        option.style.display = 'block';
                        option.disabled = false;
                    }
                }
            }
            
            // Reset selection
            sourceWallet.value = '';
        });
        
        // Filter target wallets based on transfer type
        document.getElementById('transferType').addEventListener('change', function() {
            const transferType = this.value;
            const targetWallet = document.getElementById('targetWallet');
            const options = targetWallet.options;
            
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                if (option.value) {
                    const walletType = option.getAttribute('data-type');
                    if (transferType === 'deposit_to_profit' && walletType !== 'profit') {
                        option.style.display = 'none';
                        option.disabled = true;
                    } else if (transferType === 'profit_to_deposit' && walletType !== 'deposit') {
                        option.style.display = 'none';
                        option.disabled = true;
                    } else {
                        option.style.display = 'block';
                        option.disabled = false;
                    }
                }
            }
            
            // Reset selection
            targetWallet.value = '';
        });
        
        // Auto-open edit modal if editing
        <?php if ($action == 'edit' && $edit_wallet): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editWalletModal<?php echo $edit_wallet['id']; ?>'));
            editModal.show();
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