<?php
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);

require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get user's wallet data from database
require_once 'config/database.php';
$conn = getConnection();

// Fetch user's KYC status
$kyc_stmt = $conn->prepare("SELECT kyc_status, rejection_reason FROM user_kyc WHERE user_id = ?");
$kyc_stmt->bind_param("i", $user['id']);
$kyc_stmt->execute();
$kyc_result = $kyc_stmt->get_result();
$kyc = $kyc_result->fetch_assoc();
$kyc_stmt->close();

// Get user's currency (default to USD if not set)
//$user_currency = !empty($user['currency']) ? $user['currency'] : 'USD';

// Fetch user's wallet balance
// Fetch user's wallet balance
$users_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$users_stmt->bind_param("i", $user['id']);
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users = $users_result->fetch_assoc();
$user_currency = $users['currency'];
$user_balance = $users['user_balance'];
$profit_balance = $users['profit_balance'];

// Fetch user's wallet balance
$wallet_stmt = $conn->prepare("SELECT * FROM wallets WHERE user_id = ?");
$wallet_stmt->bind_param("i", $user['id']);
$wallet_stmt->execute();
$wallet_result = $wallet_stmt->get_result();
$wallet = $wallet_result->fetch_assoc();

// Fetch active investments
$investments_stmt = $conn->prepare("
    SELECT * FROM investments 
    WHERE user_id = ? AND status = 'active'
    ORDER BY created_at DESC
");
$investments_stmt->bind_param("i", $user['id']);
$investments_stmt->execute();
$investments_result = $investments_stmt->get_result();
$total_investments = 0;
$active_investments = [];
while ($investment = $investments_result->fetch_assoc()) {
    $active_investments[] = $investment;
    $total_investments += $investment['amount'];
}

// Fetch recent transactions (limit to 10)
$transactions_stmt = $conn->prepare("
    SELECT * FROM transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$transactions_stmt->bind_param("i", $user['id']);
$transactions_stmt->execute();
$transactions_result = $transactions_stmt->get_result();
$recent_transactions = [];
while ($transaction = $transactions_result->fetch_assoc()) {
    $recent_transactions[] = $transaction;
}

// Calculate total portfolio value (wallet balance + total investments)
$portfolio_value = ($users['user_balance'] ?? 0) + ($users['profit_balance'] ?? 0) + $total_investments;

// Get exchange rates for user's currency if not USD
$usd_to_user_rate = 1.0; // Default 1:1 for USD
$user_to_usd_rate = 1.0; // Default 1:1 for USD
$exchange_rate_found = false;

if ($user_currency !== 'USD') {
    // Try to get direct USD to user currency rate
    $rate_stmt = $conn->prepare("
        SELECT rate, fee_percentage 
        FROM exchange_rates 
        WHERE from_currency = 'USD' 
        AND to_currency = ? 
        AND status = 'active'
    ");
    $rate_stmt->bind_param("s", $user_currency);
    $rate_stmt->execute();
    $rate_result = $rate_stmt->get_result();
    
    if ($rate_result->num_rows > 0) {
        $rate_data = $rate_result->fetch_assoc();
        $usd_to_user_rate = $rate_data['rate'];
        $user_to_usd_rate = 1 / $usd_to_user_rate; // Calculate reverse rate
        $exchange_rate_found = true;
    } else {
        // Try to get user currency to USD rate and invert
        $reverse_rate_stmt = $conn->prepare("
            SELECT rate, fee_percentage 
            FROM exchange_rates 
            WHERE from_currency = ? 
            AND to_currency = 'USD' 
            AND status = 'active'
        ");
        $reverse_rate_stmt->bind_param("s", $user_currency);
        $reverse_rate_stmt->execute();
        $reverse_rate_result = $reverse_rate_stmt->get_result();
        
        if ($reverse_rate_result->num_rows > 0) {
            $reverse_rate_data = $reverse_rate_result->fetch_assoc();
            $user_to_usd_rate = $reverse_rate_data['rate'];
            $usd_to_user_rate = 1 / $user_to_usd_rate; // Calculate direct rate
            $exchange_rate_found = true;
        }
        $reverse_rate_stmt->close();
    }
    $rate_stmt->close();
}

// Convert USD amounts to user's currency
$profit_balance_usd = $users['profit_balance'] ?? 0;
$portfolio_value_usd = $portfolio_value;

$deposit_balance_user = $user_balance * $usd_to_user_rate;
$profit_balance_user = $profit_balance_usd * $usd_to_user_rate;
$portfolio_value_user = $portfolio_value_usd * $usd_to_user_rate;

// Get currency symbol
$currency_symbols = [
    'USD'  => '$',
    'GBP'  => '£',
    'MXN'  => '$',
    'ZAR'  => 'R',
    'BWP'  => 'P',
    'ZiG'  => 'ZiG',
    'INR'  => '₹',
    'AUD'  => '$',
    'CNY'  => '¥',
    'ZMW'  => 'K',
    'CAD'  => '$',
    'PEN'  => 'S/',
    'HNL'  => 'L',
    'VED'  => 'Bs.',
    'PKR'  => '₨',
    'IRR'  => '﷼',
    'BRL'  => 'R$',
    'ILS'  => '₪',
    'BDT'  => '৳',
    'LSL'  => 'L',

    // Crypto
    'USDT' => '$',
    'USDC' => '$',
    'BTC'  => '₿'
];

$user_currency_symbol = $currency_symbols[$user_currency] ?? $user_currency;

// Close connections
$wallet_stmt->close();
$investments_stmt->close();
$transactions_stmt->close();
//$conn->close();

// Determine KYC status message and action
$kyc_status = $kyc['kyc_status'] ?? 'not_submitted';
$kyc_message = '';
$kyc_action = '';
$kyc_alert_class = '';
$kyc_icon = '';

switch ($kyc_status) {
    case 'not_submitted':
        $kyc_message = 'You have not submitted your KYC documents. Complete KYC verification to unlock full platform access.';
        $kyc_action = 'Complete KYC Verification';
        $kyc_alert_class = 'alert-warning';
        $kyc_icon = 'fas fa-exclamation-triangle';
        break;
    case 'pending':
        $kyc_message = 'Your KYC verification is under review. Please allow 1-3 business days for processing.';
        $kyc_action = '';
        $kyc_alert_class = 'alert-info';
        $kyc_icon = 'fas fa-clock';
        break;
    case 'approved':
        $kyc_message = 'Your KYC verification has been approved. You have full access to all platform features.';
        $kyc_action = '';
        $kyc_alert_class = 'alert-success';
        $kyc_icon = 'fas fa-check-circle';
        break;
    case 'rejected':
        $kyc_message = 'Your KYC verification was rejected. Reason: ' . htmlspecialchars($kyc['rejection_reason'] ?? 'Please check the provided information.');
        $kyc_action = 'Update KYC Information';
        $kyc_alert_class = 'alert-danger';
        $kyc_icon = 'fas fa-times-circle';
        break;
    case 'requires_update':
        $kyc_message = 'Your KYC information requires an update. Please review and update your documents.';
        $kyc_action = 'Update KYC Information';
        $kyc_alert_class = 'alert-warning';
        $kyc_icon = 'fas fa-exclamation-circle';
        break;
    default:
        $kyc_message = 'KYC status not found. Please complete your verification.';
        $kyc_action = 'Complete KYC Verification';
        $kyc_alert_class = 'alert-warning';
        $kyc_icon = 'fas fa-exclamation-triangle';
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - capitalchainhub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js for portfolio visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Dashboard Cards */
        .dashboard-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.05), rgba(119, 0, 255, 0.05));
            z-index: -1;
        }

        .dashboard-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.1);
        }

        .wallet-card {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .profit-card {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.1), rgba(20, 0, 40, 0.8));
            border: 1px solid rgba(119, 0, 255, 0.3);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* KYC Status Banner */
        .kyc-banner {
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-left: 5px solid;
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .kyc-banner-info {
            flex: 1;
        }

        .kyc-banner-icon {
            font-size: 28px;
            margin-right: 20px;
        }

        .kyc-banner h5 {
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .kyc-status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .kyc-status-not_submitted {
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border-left-color: #ffc107;
        }

        .kyc-status-pending {
            background-color: rgba(13, 110, 253, 0.2);
            color: #0d6efd;
            border-left-color: #0d6efd;
        }

        .kyc-status-approved {
            background-color: rgba(25, 135, 84, 0.2);
            color: #198754;
            border-left-color: #198754;
        }

        .kyc-status-rejected {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border-left-color: #dc3545;
        }

        .kyc-status-requires_update {
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border-left-color: #ffc107;
        }

        /* Currency Conversion Styles */
        .currency-badge {
            font-size: 0.8rem;
            padding: 3px 8px;
            border-radius: 4px;
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
            margin-left: 5px;
            display: inline-block;
        }

        .converted-amount {
            font-size: 0.85rem;
            color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 5px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .currency-info-badge {
            font-size: 0.75rem;
            padding: 2px 6px;
            border-radius: 3px;
            background-color: rgba(255, 0, 204, 0.1);
            color: var(--accent-color);
        }

        /* Portfolio Chart */
        .portfolio-chart-container {
            height: 300px;
            position: relative;
        }

        .chart-legend {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            margin: 5px 15px;
        }

        .legend-color {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            margin-right: 8px;
        }

        .legend-color.starter {
            background-color: var(--primary-color);
        }

        .legend-color.premium {
            background-color: var(--secondary-color);
        }

        .legend-color.vip {
            background-color: var(--accent-color);
        }

        /* Activity Table */
        .activity-table {
            width: 100%;
            border-collapse: collapse;
        }

        .activity-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--);
            font-weight: 500;
        }

        .activity-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .activity-table tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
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

        .status-failed {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }

        .quick-action-btn {
            flex: 1;
            min-width: 120px;
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 10px;
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-color);
        }

        .quick-action-btn:hover {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
            transform: translateY(-3px);
        }

        .quick-action-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-size: 18px;
        }

        /* Currency Info Panel */
        .currency-info-panel {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            border: 1px solid rgba(0, 212, 255, 0.1);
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
            
            .main-content.shifted {
                margin-left: 0;
            }
            
            .quick-action-btn {
                min-width: calc(50% - 15px);
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .kyc-banner {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .kyc-banner-icon {
                margin-right: 0;
                margin-bottom: 10px;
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
                    <!-- KYC Status Banner -->
                    <?php if ($kyc_status !== 'approved'): ?>
                    <div class="kyc-banner kyc-status-<?php echo $kyc_status; ?>">
                        <div class="d-flex align-items-center w-100">
                            <div class="kyc-banner-icon">
                                <i class="<?php echo $kyc_icon; ?>"></i>
                            </div>
                            <div class="kyc-banner-info">
                                <h5 class="mb-2">
                                    <span class="kyc-status-badge kyc-status-<?php echo $kyc_status; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $kyc_status)); ?>
                                    </span>
                                    KYC Verification Status
                                </h5>
                                <p class="mb-0"><?php echo $kyc_message; ?></p>
                                <?php if (!empty($kyc['rejection_reason']) && $kyc_status == 'rejected'): ?>
                                    <div class="mt-2">
                                        <small class="text-light">
                                            <strong>Rejection Reason:</strong> <?php echo htmlspecialchars($kyc['rejection_reason']); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($kyc_action)): ?>
                            <div class="kyc-banner-action">
                                <a href="settings.php#kyc-section" class="btn btn-primary">
                                    <i class="fas fa-id-card me-2"></i>
                                    <?php echo $kyc_action; ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row mb-4">
                        <div class="col">
                            <h2 class="glow-text">Investment Dashboard</h2>
                            <p class="">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! Here's your investment overview.</p>
                            
                            <!-- Currency Information -->
                            <div class="currency-info-panel">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <small class="text-info">
                                            <i class="fas fa-globe me-1"></i>
                                            <strong>Your Currency:</strong> 
                                            <span class="badge bg-primary ms-1"><?php echo $user_currency; ?></span>
                                        </small>
                                        <?php if($user_currency !== 'USD'): ?>
                                            <?php if($exchange_rate_found): ?>
                                                <small class="text-success ms-3">
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    <strong>Rate:</strong> 
                                                    1 USD = <?php echo number_format($usd_to_user_rate, 4); ?> <?php echo $user_currency; ?>
                                                </small>
                                            <?php else: ?>
                                                <small class="text-warning ms-3">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    No exchange rate found. Showing USD equivalent.
                                                </small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            All amounts in <?php echo $user_currency; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stats Row -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="dashboard-card wallet-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Deposit Wallet 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                        </p>
                                        <h2 class="stat-number">
                                            <?php echo $user_currency_symbol; ?><?php echo number_format($deposit_balance_user, 2); ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD'): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($deposit_balance_usd, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <?php if(($wallet['deposit_balance'] ?? 0) > 0): ?>
                                            <small class="text-success"><i class="fas fa-arrow-up"></i> Ready for investment</small>
                                        <?php else: ?>
                                            <small class="text-warning"><i class="fas fa-exclamation-circle"></i> No funds available</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="wallet-icon">
                                        <i class="fas fa-wallet fa-2x" style="color: var(--primary-color);"></i>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="wallet#deposit" class="btn btn-sm btn-outline-light me-2">Deposit</a>
                                    <a href="wallet#transfer" class="btn btn-sm btn-outline-light">Wallets</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="dashboard-card profit-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Profit Wallet 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                        </p>
                                        <h2 class="stat-number">
                                            <?php echo $user_currency_symbol; ?><?php echo number_format($profit_balance_user, 2); ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD'): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($profit_balance_usd, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <?php if(($wallet['profit_balance'] ?? 0) > 0): ?>
                                            <small class="text-success"><i class="fas fa-arrow-up"></i> Available for withdrawal</small>
                                        <?php else: ?>
                                            <small class="text-warning"><i class="fas fa-chart-line"></i> No profits yet</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="wallet-icon">
                                        <i class="fas fa-chart-line fa-2x" style="color: var(--secondary-color);"></i>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="wallet#withdraw" class="btn btn-sm btn-outline-light me-2">Withdraw</a>
                                    <a href="investments" class="btn btn-sm btn-outline-light">Reinvest</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="dashboard-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Total Portfolio Value 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                        </p>
                                        <h2 class="stat-number">
                                            <?php echo $user_currency_symbol; ?><?php echo number_format($portfolio_value_user, 2); ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD'): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($portfolio_value_usd, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <small class="text-info"><i class="fas fa-chart-pie"></i> Includes deposits, profits, and investments</small>
                                    </div>
                                    <div class="wallet-icon">
                                        <i class="fas fa-chart-pie fa-2x" style="color: var(--accent-color);"></i>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="investments" class="btn btn-sm btn-outline-light">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Portfolio Chart -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="dashboard-card">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0">Portfolio Distribution</h4>
                                    <span class="currency-info-badge">
                                        <i class="fas fa-chart-pie me-1"></i>
                                        Values in <?php echo $user_currency; ?>
                                    </span>
                                </div>
                                <div class="portfolio-chart-container">
                                    <canvas id="portfolioChart"></canvas>
                                </div>
                                <div class="chart-legend" id="portfolioLegend">
                                    <!-- Dynamic legend will be inserted here by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="dashboard-card">
                                <h4 class="mb-3">Quick Actions</h4>
                                <div class="quick-actions">
                                    <a href="investments#crypto" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fab fa-bitcoin"></i>
                                        </div>
                                        <span>Invest in Crypto</span>
                                    </a>
                                    
                                    <a href="investments#realestate" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fas fa-building"></i>
                                        </div>
                                        <span>Real Estate</span>
                                    </a>
                                    
                                    <a href="wallet#withdraw" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fas fa-money-bill-wave"></i>
                                        </div>
                                        <span>Withdraw Funds</span>
                                    </a>
                                    
                                    <a href="cards" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fas fa-credit-card"></i>
                                        </div>
                                        <span>Request Card</span>
                                    </a>
                                    
                                    <a href="loans" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fas fa-hand-holding-usd"></i>
                                        </div>
                                        <span>Apply for Loan</span>
                                    </a>
                                    
                                    <a href="referrals" class="quick-action-btn">
                                        <div class="quick-action-icon">
                                            <i class="fas fa-user-plus"></i>
                                        </div>
                                        <span>Invite Friends</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="row">
                        <div class="col-12">
                            <div class="dashboard-card">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0">Recent Activity</h4>
                                    <div>
                                        <span class="currency-info-badge me-2">
                                            <i class="fas fa-exchange-alt me-1"></i>
                                            <?php echo $user_currency; ?>
                                        </span>
                                        <a href="transactions" class="btn btn-sm btn-outline-light">View All</a>
                                    </div>
                                </div>
                                
                                <div class="table-responsive">
                                    <table class="activity-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Transaction</th>
                                                <th>Amount</th>
                                              
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(empty($recent_transactions)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center py-4">
                                                        <i class="fas fa-exchange-alt fa-2x mb-2"></i>
                                                        <p>No transactions yet</p>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach($recent_transactions as $transaction): 
                                                    // Convert transaction amount if needed
                                                    $transaction_amount = $transaction['amount'];
                                                    if($user_currency !== 'USD') {
                                                        $transaction_amount = $transaction['amount'] * $usd_to_user_rate;
                                                    }
                                                    $converted_amount_display = '';
                                                    if($user_currency !== 'USD') {
                                                        $converted_amount_display = '<br><small class="text-muted">≈ $' . number_format($transaction['amount'], 2) . ' USD</small>';
                                                    }
                                                ?>
                                                    <tr>
                                                        <td><?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="quick-action-icon me-3" style="width: 30px; height: 30px; font-size: 14px;">
                                                                    <?php 
                                                                    $icon = 'fas fa-exchange-alt';
                                                                    $color = 'var(--primary-color)';
                                                                    
                                                                    switch($transaction['type']) {
                                                                        case 'deposit':
                                                                            $icon = 'fas fa-wallet';
                                                                            $color = '#00ff88';
                                                                            break;
                                                                        case 'withdrawal':
                                                                            $icon = 'fas fa-money-bill-wave';
                                                                            $color = '#ff5555';
                                                                            break;
                                                                        case 'investment':
                                                                            $icon = 'fas fa-chart-line';
                                                                            $color = 'var(--primary-color)';
                                                                            break;
                                                                        case 'profit':
                                                                            $icon = 'fas fa-coins';
                                                                            $color = '#ffcc00';
                                                                            break;
                                                                        case 'bonus':
                                                                            $icon = 'fas fa-gift';
                                                                            $color = '#ff00cc';
                                                                            break;
                                                                    }
                                                                    ?>
                                                                    <i class="<?php echo $icon; ?>"></i>
                                                                </div>
                                                                <div>
                                                                    <div><?php echo ucfirst($transaction['type']); ?></div>
                                                                    <small class=""><?php echo htmlspecialchars($transaction['description'] ?? 'Transaction'); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="<?php echo $transaction['type'] === 'withdrawal' ? 'text-danger' : 'text-success'; ?>">
                                                            <strong>
                                                                <?php echo ($transaction['type'] === 'deposit' || $transaction['type'] === 'profit' || $transaction['type'] === 'bonus') ? '+' : '-'; ?>
                                                                <?php echo $user_currency_symbol; ?><?php echo number_format($transaction_amount, 2); ?>
                                                            </strong>
                                                            <?php echo $converted_amount_display; ?>
                                                        </td>
                                                   
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

       <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Initialize portfolio chart with dynamic data
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('portfolioChart').getContext('2d');
            const legendContainer = document.getElementById('portfolioLegend');
            
            // Portfolio data in USD
            const depositBalanceUSD = <?php echo $wallet['deposit_balance'] ?? 0; ?>;
            const profitBalanceUSD = <?php echo $wallet['profit_balance'] ?? 0; ?>;
            const totalInvestmentsUSD = <?php echo $total_investments; ?>;
            
            // Convert to user's currency for chart
            const exchangeRate = <?php echo $usd_to_user_rate; ?>;
            const userCurrencySymbol = '<?php echo $user_currency_symbol; ?>';
            const userCurrency = '<?php echo $user_currency; ?>';
            
            const depositBalanceUser = depositBalanceUSD * exchangeRate;
            const profitBalanceUser = profitBalanceUSD * exchangeRate;
            const totalInvestmentsUser = totalInvestmentsUSD * exchangeRate;
            
            // Portfolio data for chart
            const portfolioData = {
                'Deposit Wallet': depositBalanceUser,
                'Profit Wallet': profitBalanceUser,
                'Active Investments': totalInvestmentsUser
            };
            
            // Filter out zero values
            const filteredData = Object.entries(portfolioData).filter(([key, value]) => value > 0);
            
            if (filteredData.length === 0) {
                // Hide chart and show message
                document.querySelector('.portfolio-chart-container').innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-chart-pie fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                        <p>No portfolio data available yet</p>
                        <a href="wallet#deposit" class="btn btn-sm btn-outline-light mt-2">Make your first deposit</a>
                    </div>
                `;
                return;
            }
            
            const labels = filteredData.map(([key]) => key);
            const data = filteredData.map(([, value]) => value);
            const totalValue = data.reduce((a, b) => a + b, 0);
            
            // Colors for each segment
            const colors = [
                'rgba(0, 212, 255, 0.8)',  // Deposit Wallet
                'rgba(119, 0, 255, 0.8)',   // Profit Wallet
                'rgba(255, 0, 204, 0.8)'    // Active Investments
            ];
            
            // Create gradients for chart
            const gradients = colors.map((color, index) => {
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, color);
                gradient.addColorStop(1, color.replace('0.8', '0.1'));
                return gradient;
            });
            
            // Create legend
            const legendClasses = ['starter', 'premium', 'vip'];
            legendContainer.innerHTML = '';
            filteredData.forEach(([label, value], index) => {
                const percentage = ((value / totalValue) * 100).toFixed(1);
                const usdValue = value / exchangeRate;
                const legendItem = document.createElement('div');
                legendItem.className = 'legend-item';
                legendItem.innerHTML = `
                    <div class="legend-color ${legendClasses[index]}"></div>
                    <span>
                        ${label}: 
                        ${userCurrencySymbol}${value.toFixed(2)} 
                        (${percentage}%)
                        <?php if($user_currency !== 'USD'): ?>
                            <br><small class="text-muted">≈ $${usdValue.toFixed(2)} USD</small>
                        <?php endif; ?>
                    </span>
                `;
                legendContainer.appendChild(legendItem);
            });
            
            const portfolioChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: gradients.slice(0, filteredData.length),
                        borderColor: colors.slice(0, filteredData.length),
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    const usdValue = value / exchangeRate;
                                    
                                    let label = `${context.label}: ${userCurrencySymbol}${value.toFixed(2)} (${percentage}%)`;
                                    
                                    <?php if($user_currency !== 'USD'): ?>
                                        label += `\n≈ $${usdValue.toFixed(2)} USD`;
                                    <?php endif; ?>
                                    
                                    return label;
                                }
                            }
                        }
                    },
                    cutout: '70%'
                }
            });
            
            // Update wallet values with animation
            function animateValue(element, start, end, duration, isCurrency = true) {
                let startTimestamp = null;
                const step = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    const value = progress * (end - start) + start;
                    
                    if (isCurrency) {
                        element.textContent = `${userCurrencySymbol}${value.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                    } else {
                        element.textContent = value.toFixed(2);
                    }
                    
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
            }
            
            // Animate the stat numbers on page load
            setTimeout(() => {
                const statNumbers = document.querySelectorAll('.stat-number');
                statNumbers.forEach(stat => {
                    const currentText = stat.textContent;
                    const value = parseFloat(currentText.replace(userCurrencySymbol, '').replace(',', ''));
                    if (!isNaN(value)) {
                        stat.textContent = userCurrencySymbol + '0.00';
                        animateValue(stat, 0, value, 1500, true);
                    }
                });
            }, 500);
            
            // Auto-dismiss KYC banner after 10 seconds if approved (optional)
            const kycBanner = document.querySelector('.kyc-banner');
            if (kycBanner && <?php echo $kyc_status === 'approved' ? 'true' : 'false'; ?>) {
                setTimeout(() => {
                    kycBanner.style.transition = 'opacity 0.5s ease';
                    kycBanner.style.opacity = '0';
                    setTimeout(() => {
                        kycBanner.style.display = 'none';
                    }, 500);
                }, 10000);
            }
        }); // End of portfolio chart DOMContentLoaded

        // Sidebar Toggle Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarCol = document.getElementById('sidebarCol');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            // Toggle sidebar on button click
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebarCol.classList.toggle('active');
                    sidebarOverlay.classList.toggle('active');
                });
            }
            
            // Close sidebar when clicking on overlay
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
            
            // Add currency conversion info to chart if not USD
            <?php if($user_currency !== 'USD'): ?>
            setTimeout(() => {
                const chartContainer = document.querySelector('.portfolio-chart-container');
                if (chartContainer) {
                    const infoDiv = document.createElement('div');
                    infoDiv.className = 'text-center mt-2';
                    infoDiv.innerHTML = `
                        <small class="text-info">
                            <i class="fas fa-info-circle me-1"></i>
                            Chart values converted from USD at rate: 1 USD = <?php echo number_format($usd_to_user_rate, 4); ?> <?php echo $user_currency; ?>
                        </small>
                    `;
                    chartContainer.parentNode.insertBefore(infoDiv, chartContainer.nextSibling);
                }
            }, 1000);
            <?php endif; ?>
        }); // End of sidebar toggle DOMContentLoaded
    </script>
</body>
</html>
</body>
</html>