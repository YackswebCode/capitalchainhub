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

// Function to get counts from database
function getCount($conn, $table, $where = '') {
    $sql = "SELECT COUNT(*) as count FROM $table";
    if ($where) {
        $sql .= " WHERE $where";
    }
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['count'];
    }
    return 0;
}

// Function to get sum from database
function getSum($conn, $table, $column, $where = '') {
    $sql = "SELECT SUM($column) as total FROM $table";
    if ($where) {
        $sql .= " WHERE $where";
    }
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['total'] ? $row['total'] : 0;
    }
    return 0;
}

// Get statistics
$stats = [
    'total_users' => getCount($conn, 'users'),
    'active_users' => getCount($conn, 'users', "status = 'active'"),
    'pending_users' => getCount($conn, 'users', "status = 'pending'"),
    
    'total_investments' => getCount($conn, 'investments'),
    'active_investments' => getCount($conn, 'investments', "status = 'active'"),
    'investment_amount' => getSum($conn, 'investments', 'amount'),
    
    'total_deposits' => getCount($conn, 'deposits'),
    'pending_deposits' => getCount($conn, 'deposits', "status = 'pending'"),
    'deposit_amount' => getSum($conn, 'deposits', 'amount'),
    
    'total_withdrawals' => getCount($conn, 'withdrawals'),
    'pending_withdrawals' => getCount($conn, 'withdrawals', "status = 'pending'"),
    'withdrawal_amount' => getSum($conn, 'withdrawals', 'amount'),
    
    'total_cards' => getCount($conn, 'cards'),
    'active_cards' => getCount($conn, 'cards', "status = 'active'"),
    
    'total_loan_apps' => getCount($conn, 'loan_applications'),
    'pending_loan_apps' => getCount($conn, 'loan_applications', "status = 'pending'"),
    
    'total_contact_msgs' => getCount($conn, 'contact_messages'),
    'unread_contact_msgs' => getCount($conn, 'contact_messages', "status = 'new'"),
    
    'total_referrals' => getSum($conn, 'users', 'referral_count'),
    'referral_commission' => getSum($conn, 'referral_commissions', 'amount'),
    
    'total_transactions' => getCount($conn, 'transactions'),
    'today_transactions' => getCount($conn, 'transactions', "DATE(created_at) = CURDATE()"),
];

// Get recent activities
$recentActivities = [];
$query = "SELECT * FROM transactions ORDER BY created_at DESC LIMIT 10";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $recentActivities[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CapitalChainHub</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js for graphs -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
            overflow-y: auto; /* Add scrolling to sidebar */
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
            max-height: calc(100vh - 100px); /* Limit height for scrolling */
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
        
        .stat-icon.users { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.investments { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.deposits { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.withdrawals { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .stat-icon.cards { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.loans { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        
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
        
        .stat-change {
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-change.up { color: var(--success-color); }
        .stat-change.warning { color: var(--warning-color); }
        .stat-change.success { color: var(--success-color); }
        
        /* Charts */
        .chart-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            height: 350px;
        }
        
        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-color);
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
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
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
            .stat-number {
                font-size: 1.5rem;
            }
            
            .chart-container {
                height: 300px;
            }
            
            .main-content {
                padding: 15px;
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
        
        /* Page Loading Animation */
        .page-content {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
        
        <!-- Statistics Cards -->
        <div class="row">
            <!-- Users Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change up">
                            <i class="fas fa-arrow-up"></i>
                            <?php echo number_format($stats['active_users']); ?> Active
                        </div>
                        <div class="stat-change warning">
                            <?php echo number_format($stats['pending_users']); ?> Pending
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Investments Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon investments">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_investments']); ?></div>
                    <div class="stat-label">Total Investments</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change up">
                            <i class="fas fa-arrow-up"></i>
                            $<?php echo number_format($stats['investment_amount'], 2); ?>
                        </div>
                        <div class="stat-change success">
                            <?php echo number_format($stats['active_investments']); ?> Active
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Deposits Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon deposits">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_deposits']); ?></div>
                    <div class="stat-label">Total Deposits</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change up">
                            <i class="fas fa-arrow-up"></i>
                            $<?php echo number_format($stats['deposit_amount'], 2); ?>
                        </div>
                        <div class="stat-change warning">
                            <?php echo number_format($stats['pending_deposits']); ?> Pending
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Withdrawals Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon withdrawals">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_withdrawals']); ?></div>
                    <div class="stat-label">Total Withdrawals</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change up">
                            <i class="fas fa-arrow-up"></i>
                            $<?php echo number_format($stats['withdrawal_amount'], 2); ?>
                        </div>
                        <div class="stat-change warning">
                            <?php echo number_format($stats['pending_withdrawals']); ?> Pending
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Cards Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon cards">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_cards']); ?></div>
                    <div class="stat-label">Issued Cards</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change success">
                            <?php echo number_format($stats['active_cards']); ?> Active
                        </div>
                        <div>
                            <span class="badge badge-info">Manage</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Loans Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon loans">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_loan_apps']); ?></div>
                    <div class="stat-label">Loan Applications</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change warning">
                            <?php echo number_format($stats['pending_loan_apps']); ?> Pending
                        </div>
                        <div>
                            <span class="badge badge-info">Review</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Referrals Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_referrals']); ?></div>
                    <div class="stat-label">Total Referrals</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change up">
                            <i class="fas fa-arrow-up"></i>
                            $<?php echo number_format($stats['referral_commission'], 2); ?>
                        </div>
                        <div>
                            <span class="badge badge-primary">Commission</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Support Stats -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon cards">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_contact_msgs']); ?></div>
                    <div class="stat-label">Support Messages</div>
                    <div class="d-flex justify-content-between">
                        <div class="stat-change warning">
                            <?php echo number_format($stats['unread_contact_msgs']); ?> Unread
                        </div>
                        <div>
                            <span class="badge badge-info">Respond</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Recent Activity -->
        <div class="row mt-4">
            <!-- Chart -->
            <div class="col-xl-8">
                <div class="chart-container">
                    <div class="chart-title">Transactions Overview</div>
                    <canvas id="transactionsChart"></canvas>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="col-xl-4">
                <div class="table-container">
                    <h5 class="mb-3">Recent Transactions</h5>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivities as $activity): ?>
                                <tr>
                                    <td>
                                        <i class="fas fa-<?php 
                                            echo $activity['type'] == 'deposit' ? 'arrow-down text-success' : 
                                                   ($activity['type'] == 'withdrawal' ? 'arrow-up text-danger' : 
                                                   ($activity['type'] == 'investment' ? 'chart-line text-primary' : 'gift text-warning')); 
                                        ?> me-2"></i>
                                        <?php echo ucfirst($activity['type']); ?>
                                    </td>
                                    <td>$<?php echo number_format($activity['amount'], 2); ?></td>
                                 
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="table-container">
                    <h5 class="mb-3">Quick Actions</h5>
                    <div class="row">
                        <div class="col-md-3 col-6 mb-3">
                            <a href="users.php" class="btn btn-admin w-100">
                                <i class="fas fa-user-plus me-2"></i> Add User
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="deposits.php?filter=pending" class="btn btn-outline-admin w-100">
                                <i class="fas fa-check-circle me-2"></i> Approve Deposits
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="withdrawals.php?filter=pending" class="btn btn-outline-admin w-100">
                                <i class="fas fa-check-circle me-2"></i> Approve Withdrawals
                            </a>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <a href="contact_messages.php" class="btn btn-outline-admin w-100">
                                <i class="fas fa-reply me-2"></i> Reply Messages
                            </a>
                        </div>
                    </div>
                </div>
            </div>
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
        // Get CSS variables for chart colors
        function getCssVariable(name) {
            return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        }
        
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
        
        // Close sidebar when clicking a menu item on mobile
        document.querySelectorAll('.menu-item, .submenu-item').forEach(item => {
            item.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                }
            });
        });
        
        // Transactions Chart
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('transactionsChart').getContext('2d');
            
            // Get colors from CSS variables
            const primaryColor = getCssVariable('--primary-color');
            const successColor = getCssVariable('--success-color');
            const dangerColor = getCssVariable('--danger-color');
            const textColor = getCssVariable('--text-color');
            const textMuted = getCssVariable('--text-muted');
            
            const transactionsChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                    datasets: [{
                        label: 'Deposits',
                        data: [12000, 19000, 15000, 25000, 22000, 30000, 28000],
                        borderColor: successColor,
                        backgroundColor: 'rgba(0, 255, 136, 0.1)',
                        tension: 0.4,
                        fill: true
                    }, {
                        label: 'Withdrawals',
                        data: [8000, 12000, 10000, 18000, 15000, 22000, 20000],
                        borderColor: dangerColor,
                        backgroundColor: 'rgba(255, 77, 109, 0.1)',
                        tension: 0.4,
                        fill: true
                    }, {
                        label: 'Investments',
                        data: [15000, 22000, 18000, 30000, 28000, 35000, 32000],
                        borderColor: primaryColor,
                        backgroundColor: 'rgba(0, 212, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: textColor,
                                padding: 20
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 21, 37, 0.9)',
                            titleColor: textColor,
                            bodyColor: textColor,
                            borderColor: primaryColor,
                            borderWidth: 1
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: textMuted,
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            },
                            title: {
                                display: true,
                                text: 'Amount ($)',
                                color: textMuted
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: textMuted
                            }
                        }
                    }
                }
            });
            
            // Initialize DataTables if any table has class 'dataTable'
            if (document.querySelector('.dataTable')) {
                $('.dataTable').DataTable({
                    pageLength: 10,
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
            }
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