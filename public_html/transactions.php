<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get transactions from database
require_once 'config/database.php';
$conn = getConnection();

// Get filter parameters
$type = $_GET['type'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for transactions
$query = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$user['id']];
$param_types = "i";

// Add type filter
if ($type != 'all') {
    $query .= " AND type = ?";
    $params[] = $type;
    $param_types .= "s";
}

// Add status filter
if ($status != 'all') {
    $query .= " AND status = ?";
    $params[] = $status;
    $param_types .= "s";
}

// Add date range filter
if ($date_from) {
    $query .= " AND DATE(created_at) >= ?";
    $params[] = $date_from;
    $param_types .= "s";
}

if ($date_to) {
    $query .= " AND DATE(created_at) <= ?";
    $params[] = $date_to;
    $param_types .= "s";
}

// Add search filter
if ($search) {
    $query .= " AND (reference_id LIKE ? OR description LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= "ss";
}

// Add ordering
$query .= " ORDER BY created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);

if ($params) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$transactions = [];

while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

// Get statistics - WITH THE SAME FILTERS
$stats_query = "SELECT 
    COALESCE(SUM(CASE WHEN type = 'deposit' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_deposits,
    COALESCE(SUM(CASE WHEN type = 'withdrawal' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_withdrawals,
    COALESCE(SUM(CASE WHEN type = 'profit' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_profits,
    COALESCE(SUM(CASE WHEN type = 'bonus' AND status = 'completed' THEN amount ELSE 0 END), 0) as total_bonuses,
    COUNT(*) as total_transactions
    FROM transactions 
    WHERE user_id = ?";

$stats_params = [$user['id']];
$stats_param_types = "i";

// Build WHERE clause for stats query based on filters
$stats_where = [];

// Add type filter to stats
if ($type != 'all') {
    $stats_where[] = "type = ?";
    $stats_params[] = $type;
    $stats_param_types .= "s";
}

// Add status filter to stats (note: stats only show completed, so we need to handle this differently)
if ($status != 'all') {
    $stats_where[] = "status = ?";
    $stats_params[] = $status;
    $stats_param_types .= "s";
} else {
    // If status is 'all', we should include all statuses in the stats
    // But note: the SUM calculations in stats_query already filter for 'completed' status
    // So for stats, we want to show completed transactions only in the sums
    // Let's add a condition to include only completed transactions in the sums
    // We'll modify the stats_query to handle this
}

// Add date range filter to stats
if ($date_from) {
    $stats_where[] = "DATE(created_at) >= ?";
    $stats_params[] = $date_from;
    $stats_param_types .= "s";
}

if ($date_to) {
    $stats_where[] = "DATE(created_at) <= ?";
    $stats_params[] = $date_to;
    $stats_param_types .= "s";
}

// Add search filter to stats
if ($search) {
    $stats_where[] = "(reference_id LIKE ? OR description LIKE ?)";
    $search_term = "%{$search}%";
    $stats_params[] = $search_term;
    $stats_params[] = $search_term;
    $stats_param_types .= "ss";
}

// Construct final stats query with all filters
if (count($stats_where) > 0) {
    $stats_query .= " AND " . implode(" AND ", $stats_where);
}

// Prepare and execute stats query
$stmt = $conn->prepare($stats_query);

if ($stats_params) {
    $stmt->bind_param($stats_param_types, ...$stats_params);
}

$stmt->execute();
$stats_result = $stmt->get_result();
$stats = $stats_result->fetch_assoc();

$stmt->close();
//$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --dark-bg: #0a0e17;
            --darker-bg: #050811;
            --card-bg: #0f1525;
            --text-color: #e0e0ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-color);
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 30%, rgba(119, 0, 255, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 80% 70%, rgba(0, 212, 255, 0.1) 0%, transparent 50%);
            z-index: -1;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
        }

        .glow-text {
            text-shadow: 0 0 10px var(--primary-color), 0 0 20px var(--primary-color);
        }

        /* Navbar */
        .navbar {
            background-color: rgba(10, 14, 23, 0.9);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }

        .navbar-brand {
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 28px;
            color: var(--primary-color) !important;
        }

        .nav-link {
            color: var(--text-color) !important;
            font-weight: 500;
            margin: 0 10px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary-color) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* Sidebar Toggle Button */
        .sidebar-toggle {
            display: none;
            background: transparent;
            border: none;
            color: var(--primary-color);
            font-size: 24px;
            margin-right: 15px;
            cursor: pointer;
        }

        /* Sidebar Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1040;
            backdrop-filter: blur(5px);
        }

        /* Transactions Layout */
        .transactions-container {
            padding: 30px 0;
        }

        /* Filters */
        .filters-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .filter-btn {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 8px 16px;
            color: var(--text-color);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }

        .filter-btn:hover, .filter-btn.active {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
        }

        .export-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .export-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Transactions Table */
        .transactions-table-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }

        .transactions-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            color: var(--text-color);
            font-weight: 500;
        }

        .transactions-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .transactions-table tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-right: 10px;
        }

        .transaction-type.deposit .transaction-icon {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.2), rgba(0, 212, 255, 0.1));
            color: var(--primary-color);
        }

        .transaction-type.withdrawal .transaction-icon {
            background: linear-gradient(135deg, rgba(255, 0, 204, 0.2), rgba(255, 0, 204, 0.1));
            color: var(--accent-color);
        }

        .transaction-type.investment .transaction-icon {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.2), rgba(119, 0, 255, 0.1));
            color: var(--secondary-color);
        }

        .transaction-type.profit .transaction-icon {
            background: linear-gradient(135deg, rgba(0, 255, 136, 0.2), rgba(0, 255, 136, 0.1));
            color: #00ff88;
        }

        .transaction-type.bonus .transaction-icon {
            background: linear-gradient(135deg, rgba(255, 165, 0, 0.2), rgba(255, 165, 0, 0.1));
            color: #ffa500;
        }

        .transaction-type.transfer .transaction-icon {
            background: linear-gradient(135deg, rgba(147, 51, 234, 0.2), rgba(147, 51, 234, 0.1));
            color: #9333ea;
        }

        .transaction-amount.positive {
            color: #00ff88;
            font-weight: 600;
        }

        .transaction-amount.negative {
            color: #ff5555;
            font-weight: 600;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-completed {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
        }

        .status-pending {
            background-color: rgba(255, 200, 0, 0.2);
            color: #ffcc00;
        }

        .status-rejected, .status-failed {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        /* Pagination */
        .pagination {
            justify-content: center;
            margin-top: 30px;
        }

        .page-link {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--text-color);
            margin: 0 5px;
            border-radius: 8px;
        }

        .page-link:hover {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-color: var(--primary-color);
        }

        /* Stats Cards */
        .stats-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }

        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Dashboard Layout */
        .dashboard-container {
            padding: 30px 0;
        }

        .sidebar {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
            z-index: 1030;
        }

        .sidebar-item {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--text-color);
        }

        .sidebar-item:hover, .sidebar-item.active {
            background: linear-gradient(90deg, rgba(0, 212, 255, 0.1), transparent);
            border-left: 4px solid var(--primary-color);
        }

        .sidebar-icon {
            width: 30px;
            margin-right: 15px;
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            align-items: center;
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
        }

        .btn-apply {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-apply:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Search Box */
        .search-box {
            position: relative;
        }

        .search-input {
            width: 100%;
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 10px 15px 10px 40px;
            color: var(--text-color);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-color);
        }

        /* Progress Bar */
        .progress-crypto {
            height: 10px;
            border-radius: 5px;
            background-color: rgba(0, 212, 255, 0.2);
            margin: 15px 0;
            overflow: hidden;
        }

        .progress-bar-crypto {
            height: 100%;
            border-radius: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
        }

        .empty-state-icon {
            font-size: 4rem;
            color: var(--primary-color);
            opacity: 0.5;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }
            
            .sidebar-col {
                position: fixed;
                top: 0;
                left: -300px;
                height: 100vh;
                width: 280px;
                padding: 20px;
                z-index: 1050;
                overflow-y: auto;
                transition: left 0.3s ease;
                background-color: var(--card-bg);
                border-radius: 0 16px 16px 0;
                border-left: none;
            }
            
            .sidebar-col.active {
                left: 0;
                box-shadow: 0 0 30px rgba(0, 212, 255, 0.2);
            }
            
            .sidebar-overlay.active {
                display: block;
            }
            
            .main-content {
                width: 100%;
                transition: all 0.3s ease;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
            
            .transactions-table {
                display: block;
                overflow-x: auto;
            }
            
            .stats-number {
                font-size: 1.5rem;
            }
        }

        @media (min-width: 769px) {
            .sidebar-col {
                position: sticky;
                top: 20px;
                height: fit-content;
            }
        }
    </style>
</head>
<body>
    <?php include("layout/navbar.php");?>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <div class="container">
            <div class="row">
                <?php include("layout/sidebar.php");?>
        
                <!-- Main Content -->
                <div class="col-lg-9 main-content" id="mainContent">
                    <div class="row mb-4">
                        <div class="col">
                            <h2 class="glow-text">Transaction History</h2>
                            <p class="">Searchable, filterable list of all your activities</p>
                        </div>
                    </div>
                    
                    <!-- Stats Row -->
                    <div class="row mb-4">
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo number_format($stats['total_deposits'], 2); ?></div>
                                <small class="">Total Deposits</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo number_format($stats['total_withdrawals'], 2); ?></div>
                                <small class="">Total Withdrawals</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo number_format($stats['total_profits'], 2); ?></div>
                                <small class="">Investment Profits</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo number_format($stats['total_bonuses'], 2); ?></div>
                                <small class="">Bonus Earnings</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters Card -->
                    <div class="filters-card">
                        <form id="filterForm" method="GET">
                            <div class="row align-items-center">
                                <div class="col-lg-8">
                                    <div class="filter-group">
                                        <a href="?type=all&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'all') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'all')">All Transactions</a>
                                        <a href="?type=deposit&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'deposit') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'deposit')">Deposits</a>
                                        <a href="?type=withdrawal&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'withdrawal') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'withdrawal')">Withdrawals</a>
                                        <a href="?type=investment&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'investment') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'investment')">Investments</a>
                                        <a href="?type=profit&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'profit') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'profit')">Profits</a>
                                        <a href="?type=bonus&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="filter-btn <?php echo ($type == 'bonus') ? 'active' : ''; ?>" 
                                           onclick="return applyFilter('type', 'bonus')">Bonuses</a>
                                    </div>
                                </div>
                                <div class="col-lg-4 mt-3 mt-lg-0">
                                    <div class="search-box">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" class="search-input" name="search" placeholder="Search transactions..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-md-8">
                                    <div class="filter-group">
                                        <span class="me-2">Date Range:</span>
                                        <input type="date" class="form-control-sm bg-dark text-light border-secondary" 
                                               id="dateFrom" name="date_from" value="<?php echo $date_from; ?>">
                                        <span class="mx-2">to</span>
                                        <input type="date" class="form-control-sm bg-dark text-light border-secondary" 
                                               id="dateTo" name="date_to" value="<?php echo $date_to; ?>">
                                        <button type="button" class="filter-btn" id="applyDate">Apply</button>
                                        <?php if ($date_from || $date_to): ?>
                                            <a href="?type=<?php echo $type; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" 
                                               class="filter-btn">Clear Dates</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-4 mt-3 mt-md-0 text-md-end">
                                    <a href="export_transactions?type=<?php echo $type; ?>&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>&format=pdf" 
                                       class="export-btn me-2" target="_blank">
                                        <i class="fas fa-file-pdf me-2"></i>Export PDF
                                    </a>
                                    <a href="export_transactions?type=<?php echo $type; ?>&status=<?php echo $status; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>&format=csv" 
                                       class="export-btn" target="_blank">
                                        <i class="fas fa-file-csv me-2"></i>Export CSV
                                    </a>
                                </div>
                            </div>
                            
                            <input type="hidden" name="type" id="filterType" value="<?php echo $type; ?>">
                            <input type="hidden" name="status" id="filterStatus" value="<?php echo $status; ?>">
                        </form>
                    </div>
                    
                    <!-- Transactions Table -->
                    <div class="transactions-table-container">
                        <?php if (empty($transactions)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                <h4 class="mb-3">No Transactions Found</h4>
                                <p class="">No transactions match your current filters. Try adjusting your search criteria.</p>
                                <a href="transactions.php" class="btn btn-primary">
                                    <i class="fas fa-redo me-2"></i>Clear All Filters
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="transactions-table">
                                    <thead>
                                        <tr>
                                            <th>Date & Time</th>
                                            <th>Transaction</th>
                                            <th>Amount</th>
                                            <th>Balance After</th>
                                            <th>Reference</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <?php
                                            // Determine icon and class based on type
                                            $icon_class = '';
                                            $transaction_class = '';
                                            switch ($transaction['type']) {
                                                case 'deposit':
                                                    $icon_class = 'fas fa-money-bill-wave';
                                                    $transaction_class = 'deposit';
                                                    break;
                                                case 'withdrawal':
                                                    $icon_class = 'fas fa-hand-holding-usd';
                                                    $transaction_class = 'withdrawal';
                                                    break;
                                                case 'investment':
                                                    $icon_class = 'fas fa-chart-line';
                                                    $transaction_class = 'investment';
                                                    break;
                                                case 'profit':
                                                    $icon_class = 'fas fa-coins';
                                                    $transaction_class = 'profit';
                                                    break;
                                                case 'bonus':
                                                    $icon_class = 'fas fa-gift';
                                                    $transaction_class = 'bonus';
                                                    break;
                                                case 'transfer':
                                                    $icon_class = 'fas fa-exchange-alt';
                                                    $transaction_class = 'transfer';
                                                    break;
                                                default:
                                                    $icon_class = 'fas fa-exchange-alt';
                                                    $transaction_class = 'deposit';
                                            }
                                            
                                            // Determine amount class
                                            $amount_class = 'positive';
                                            if (in_array($transaction['type'], ['withdrawal', 'investment'])) {
                                                $amount_class = 'negative';
                                            }
                                            
                                            // Format amount with sign
                                            $amount_sign = '';
                                            if (in_array($transaction['type'], ['deposit', 'profit', 'bonus'])) {
                                                $amount_sign = '+';
                                            } elseif (in_array($transaction['type'], ['withdrawal', 'investment'])) {
                                                $amount_sign = '-';
                                            }
                                            
                                         
                                            // Format date
                                            $date = date('M d, Y', strtotime($transaction['created_at']));
                                            $time = date('H:i', strtotime($transaction['created_at']));
                                            ?>
                                            <tr class="transaction-type <?php echo $transaction_class; ?>" 
                                                data-type="<?php echo $transaction['type']; ?>"
                                                data-status="<?php echo $transaction['status']; ?>">
                                                <td>
                                                    <div><?php echo $time; ?></div>
                                                    <small class=""><?php echo $date; ?></small>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="transaction-icon">
                                                            <i class="<?php echo $icon_class; ?>"></i>
                                                        </div>
                                                        <div>
                                                            <div><?php echo htmlspecialchars(ucfirst($transaction['type'])); ?></div>
                                                            <small class=""><?php echo htmlspecialchars($transaction['description']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="transaction-amount <?php echo $amount_class; ?>">
                                                    <?php echo $amount_sign; ?>$<?php echo number_format($transaction['amount'], 2); ?>
                                                </td>
                                                <td>
                                                    $<?php echo number_format($transaction['balance_after'], 2); ?>
                                                </td>
                                                <td>
                                                    <small class=""><?php echo $transaction['reference_id']; ?></small>
                                                    <br>
                                                    <small class="text-muted">#<?php echo $transaction['id']; ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <nav aria-label="Transaction pagination">
                                <ul class="pagination">
                                    <li class="page-item disabled">
                                        <a class="page-link" href="#" tabindex="-1">Previous</a>
                                    </li>
                                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                                    <li class="page-item">
                                        <a class="page-link" href="#">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Export Note -->
                    <div class="alert alert-info mt-4" style="background-color: rgba(0, 212, 255, 0.1); border-color: rgba(0, 212, 255, 0.3); color: var(--primary-color);">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Tax Reporting:</strong> Use the export feature to download your transaction history for tax reporting purposes. All exports include transaction dates, amounts, types, and reference numbers.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar Toggle Functionality
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarCol = document.getElementById('sidebarCol');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebarCol.classList.toggle('active');
                    sidebarOverlay.classList.toggle('active');
                });
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                });
            }
            
            // Close sidebar when clicking on sidebar items (for mobile)
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            sidebarItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebarCol.classList.remove('active');
                        sidebarOverlay.classList.remove('active');
                    }
                });
            });
            
            // Close sidebar on window resize if screen becomes larger
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                }
            });
            
            // Search functionality
            const searchInput = document.querySelector('.search-input');
            if (searchInput) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        document.getElementById('filterForm').submit();
                    }
                });
            }
            
            // Apply date range filter
            const applyDateBtn = document.getElementById('applyDate');
            if (applyDateBtn) {
                applyDateBtn.addEventListener('click', function() {
                    document.getElementById('filterForm').submit();
                });
            }
            
            // Set default dates (last 30 days) if not set
            const dateFrom = document.getElementById('dateFrom');
            const dateTo = document.getElementById('dateTo');
            
            if (dateFrom && !dateFrom.value) {
                const today = new Date();
                const thirtyDaysAgo = new Date();
                thirtyDaysAgo.setDate(today.getDate() - 30);
                
                dateFrom.value = thirtyDaysAgo.toISOString().split('T')[0];
                dateTo.value = today.toISOString().split('T')[0];
            }
            
            // Export buttons loading state
            const exportButtons = document.querySelectorAll('.export-btn');
            exportButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Save original text
                    const originalText = this.innerHTML;
                    
                    // Show loading state
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
                    this.disabled = true;
                    
                    // Reset after 3 seconds (in case download doesn't start)
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                    }, 3000);
                });
            });
        });
        
        function applyFilter(filterName, filterValue) {
            if (filterName === 'type') {
                document.getElementById('filterType').value = filterValue;
            } else if (filterName === 'status') {
                document.getElementById('filterStatus').value = filterValue;
            }
            document.getElementById('filterForm').submit();
            return false;
        }
    </script>
</body>
</html>