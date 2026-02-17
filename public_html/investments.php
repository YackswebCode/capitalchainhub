<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get investment plans from database
require_once 'config/database.php';
$conn = getConnection();

// Fetch active investment plans
$stmt = $conn->prepare("SELECT * FROM investment_plans WHERE is_active = 1 ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
$investment_plans = [];
while ($row = $result->fetch_assoc()) {
    $investment_plans[] = $row;
}
$stmt->close();

// Get user's balance from users table
$stmt = $conn->prepare("SELECT user_balance, profit_balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$user_balance = $result->fetch_assoc();
$deposit_balance = number_format($user_balance['user_balance'] ?? 0, 2);
$profit_balance = number_format($user_balance['profit_balance'] ?? 0, 2);
$stmt->close();

// Fetch user's investments with profit calculation
$stmt = $conn->prepare("SELECT i.*, p.name as plan_name_original, p.investment_type,
                       DATEDIFF(CURDATE(), i.start_date) as days_passed,
                       CASE 
                           WHEN i.status = 'active' AND CURDATE() >= i.start_date 
                           THEN LEAST(DATEDIFF(CURDATE(), i.start_date), i.duration_days)
                           ELSE 0 
                       END as effective_days_completed,
                       CASE 
                           WHEN i.next_profit_date IS NOT NULL AND CURDATE() >= i.next_profit_date 
                           THEN 1 
                           ELSE 0 
                       END as profit_available
                       FROM investments i 
                       LEFT JOIN investment_plans p ON i.plan_name = p.name
                       WHERE i.user_id = ? 
                       ORDER BY i.created_at DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$my_investments = [];
while ($row = $result->fetch_assoc()) {
    // Calculate available profit based on days passed and daily profit
    $daily_profit = $row['daily_profit'] ?? ($row['amount'] * ($row['profit_percentage'] / 100)) / $row['duration_days'];
    $available_profit = $daily_profit * $row['effective_days_completed'];
    $claimed_profit = $row['claimed_profit'] ?? 0;
    $row['available_profit'] = max(0, $available_profit - $claimed_profit);
    $row['daily_profit_amount'] = $daily_profit;
    $row['next_profit_date'] = $row['next_profit_date'] ?? date('Y-m-d', strtotime($row['start_date'] . ' +1 day'));
    // Ensure investment_type is set
    $row['investment_type'] = $row['investment_type'] ?? 'crypto';
    $my_investments[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investments - CapitalChainHub</title>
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
            --crypto-color: #00d4ff;
            --estate-color: #ffaa00;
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

        /* Investments Page */
        .investments-container {
            padding: 40px 0;
        }

        .page-header {
            margin-bottom: 40px;
            text-align: center;
        }

        .page-header h1 {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        /* Investment Tabs */
        .investment-tabs {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            flex-wrap: wrap;
        }

        .investment-tab {
            padding: 15px 30px;
            background: transparent;
            border: none;
            color: var(--text-color);
            font-weight: 600;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .investment-tab:hover {
            color: var(--primary-color);
        }

        .investment-tab.active {
            color: var(--primary-color);
        }

        .investment-tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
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

        /* Investment Plans */
        .plan-card {
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 100%;
        }

        .plan-card.crypto {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .plan-card.estate {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.1), rgba(20, 0, 40, 0.8));
            border: 1px solid rgba(119, 0, 255, 0.3);
        }

        .plan-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .plan-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .plan-badge.crypto {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--crypto-color);
        }

        .plan-badge.estate {
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
        }

        .plan-badge.high-yield {
            background-color: rgba(255, 0, 204, 0.2);
            color: var(--accent-color);
        }

        .plan-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }

        .plan-icon.crypto {
            background: linear-gradient(135deg, var(--crypto-color), var(--secondary-color));
        }

        .plan-icon.estate {
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
        }

        .plan-details {
            margin: 20px 0;
        }

        .plan-detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .plan-detail-item:last-child {
            border-bottom: none;
        }

        .plan-detail-label {
            color: rgba(255, 255, 255, 0.7);
        }

        .plan-detail-value {
            font-weight: 600;
        }

        .btn-invest {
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
            cursor: pointer;
        }

        .btn-invest:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Property Gallery */
        .property-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .property-image {
            border-radius: 10px;
            overflow: hidden;
            height: 120px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .property-image:hover img {
            transform: scale(1.1);
        }

        /* Investment Modal */
        .investment-modal .modal-content {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 16px;
        }

        .investment-modal .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .investment-modal .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .investment-modal .btn-close {
            filter: invert(1);
        }

        /* Calculator */
        .calculator-container {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }

        .calculator-result {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(119, 0, 255, 0.1));
            border-radius: 12px;
            margin-top: 20px;
        }

        .calculator-result h3 {
            font-size: 2.5rem;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Alert Messages */
        .alert-message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .alert-success {
            background-color: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: #00ff88;
        }

        .alert-danger {
            background-color: rgba(255, 0, 68, 0.1);
            border: 1px solid rgba(255, 0, 68, 0.3);
            color: #ff4455;
        }

        .alert-info {
            background-color: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--primary-color);
        }

        /* Status badges */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .status-completed {
            background-color: rgba(0, 123, 255, 0.1);
            color: #007bff;
            border: 1px solid rgba(0, 123, 255, 0.3);
        }

        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .status-cancelled {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        /* Investment type badges */
        .type-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .type-badge.crypto {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--crypto-color);
            border: 1px solid rgba(0, 212, 255, 0.3);
        }
        
        .type-badge.estate {
            background-color: rgba(255, 170, 0, 0.2);
            color: var(--estate-color);
            border: 1px solid rgba(255, 170, 0, 0.3);
        }

        /* Profit Claim Button */
        .btn-claim-profit {
            background: linear-gradient(135deg, #00ff88, #00cc66);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-claim-profit:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 255, 136, 0.3);
        }

        .btn-claim-profit:disabled {
            background: linear-gradient(135deg, #666, #888);
            cursor: not-allowed;
            opacity: 0.6;
        }

        .profit-available-badge {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid rgba(0, 255, 136, 0.3);
        }

        /* Toast container */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1060;
        }

        .toast {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid rgba(0, 212, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .toast-header {
            background-color: transparent;
            color: var(--text-color);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .toast-header .btn-close {
            filter: invert(1);
        }

        .toast-body {
            color: var(--text-color);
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
            
            .investment-tab {
                padding: 10px 15px;
                font-size: 14px;
            }
            
            .plan-card {
                padding: 20px;
            }
            
            .property-gallery {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }
            
            .table-responsive {
                font-size: 0.85rem;
            }
            
            .toast-container {
                top: 10px;
                right: 10px;
                width: calc(100% - 20px);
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
    
    <!-- Toast Container for notifications -->
    <div class="toast-container" id="toastContainer"></div>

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
                            <h1>Investment Opportunities</h1>
                            <p class="lead">Diversify your portfolio with our curated selection of investment plans</p>
                        </div>
                    </div>
    
                    <!-- All Plans Tab -->
                    <div class="tab-content active" id="all-plans-tab">
                        <?php if (empty($investment_plans)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                <h4 class="mb-3">No Investment Plans Available</h4>
                                <p class="">Check back later for new investment opportunities.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($investment_plans as $plan): ?>
                                    <?php 
                                    $investment_type = $plan['investment_type'] ?? 'crypto';
                                    $icon_class = 'fas fa-chart-line';
                                    $badge_class = 'crypto';
                                    $plan_card_class = 'crypto';
                                    
                                    if ($investment_type == 'estate') {
                                        $icon_class = 'fas fa-building';
                                        $badge_class = 'estate';
                                        $plan_card_class = 'estate';
                                    } elseif ($investment_type == 'crypto') {
                                        $icon_class = 'fab fa-bitcoin';
                                        $badge_class = 'crypto';
                                        $plan_card_class = 'crypto';
                                    }
                                    
                                    $daily_roi = ($plan['roi_percentage'] / $plan['duration_days']);
                                    ?>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="plan-card <?php echo $plan_card_class; ?>">
                                            <span class="plan-badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($investment_type); ?> Investment
                                            </span>
                                            <div class="plan-icon <?php echo $plan_card_class; ?>">
                                                <i class="<?php echo $icon_class; ?>"></i>
                                            </div>
                                            <h4><?php echo htmlspecialchars($plan['name']); ?></h4>
                                            <p class=""><?php echo htmlspecialchars($plan['description'] ?? 'High yield investment plan'); ?></p>
                                            
                                            <div class="plan-details">
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Investment Type</span>
                                                    <span class="plan-detail-value">
                                                        <span class="type-badge <?php echo $investment_type; ?>">
                                                            <?php echo ucfirst($investment_type); ?>
                                                        </span>
                                                    </span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Min Investment</span>
                                                    <span class="plan-detail-value">$<?php echo number_format($plan['min_amount'], 2); ?></span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Max Investment</span>
                                                    <span class="plan-detail-value">$<?php echo number_format($plan['max_amount'], 2); ?></span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Duration</span>
                                                    <span class="plan-detail-value"><?php echo $plan['duration_days']; ?> Days</span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Daily ROI</span>
                                                    <span class="plan-detail-value text-success"><?php echo number_format($daily_roi, 3); ?>%</span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Total ROI</span>
                                                    <span class="plan-detail-value text-success"><?php echo number_format($plan['roi_percentage'], 2); ?>%</span>
                                                </div>
                                            </div>
                                            
                                            <button class="btn-invest invest-now-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#investModal"
                                                    data-plan-id="<?php echo $plan['id']; ?>"
                                                    data-plan-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                                    data-investment-type="<?php echo $investment_type; ?>"
                                                    data-min-amount="<?php echo $plan['min_amount']; ?>"
                                                    data-max-amount="<?php echo $plan['max_amount']; ?>"
                                                    data-duration="<?php echo $plan['duration_days']; ?>"
                                                    data-roi="<?php echo $plan['roi_percentage']; ?>"
                                                    data-daily-roi="<?php echo number_format($daily_roi, 3); ?>">
                                                <i class="fas fa-arrow-right me-2"></i>Invest Now
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- My Investments Tab -->
                    <div class="tab-content" id="my-investments-tab">
                        <?php if (empty($my_investments)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-chart-pie fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                <h4 class="mb-3">No Active Investments</h4>
                                <p class="">You haven't made any investments yet.</p>
                                <button class="btn btn-primary" onclick="switchToAllPlans()">
                                    <i class="fas fa-arrow-right me-2"></i>Browse Plans
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="plan-card">
                                        <h4 class="mb-4">Active Investments</h4>
                                        
                                        <div class="table-responsive">
                                            <table class="table table-dark table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Investment</th>
                                                        <th>Type</th>
                                                        <th>Amount</th>
                                                        <th>Start Date</th>
                                                        <th>Progress</th>
                                                        <th>Daily Profit</th>
                                                        <th>Available Profit</th>
                                                        <th>Next Claim</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($my_investments as $investment): ?>
                                                        <?php 
                                                        $days_completed = $investment['days_completed'] ?? 0;
                                                        $duration = $investment['duration_days'];
                                                        $progress_percentage = ($duration > 0) ? min(100, ($days_completed / $duration) * 100) : 0;
                                                        $end_date = $investment['end_date'] ? date('M d, Y', strtotime($investment['end_date'])) : 'N/A';
                                                        $start_date = date('M d, Y', strtotime($investment['start_date']));
                                                        $available_profit = $investment['available_profit'];
                                                        $daily_profit = $investment['daily_profit_amount'];
                                                        $investment_type = $investment['investment_type'] ?? 'crypto';
                                                        
                                                        // Determine if profit can be claimed (using PHP date comparison)
                                                        $next_profit_ts = strtotime($investment['next_profit_date']);
                                                        $can_claim = ($available_profit > 0) && ($next_profit_ts <= time());
                                                        $next_claim_display = date('M d', $next_profit_ts);
                                                        
                                                        // Status badge
                                                        $status_badge = '';
                                                        switch ($investment['status']) {
                                                            case 'active':
                                                                $status_badge = '<span class="status-badge status-active">Active</span>';
                                                                break;
                                                            case 'completed':
                                                                $status_badge = '<span class="status-badge status-completed">Completed</span>';
                                                                break;
                                                            case 'pending':
                                                                $status_badge = '<span class="status-badge status-pending">Pending</span>';
                                                                break;
                                                            case 'cancelled':
                                                                $status_badge = '<span class="status-badge status-cancelled">Cancelled</span>';
                                                                break;
                                                            default:
                                                                $status_badge = '<span class="status-badge status-pending">Pending</span>';
                                                        }
                                                        ?>
                                                        <tr>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="plan-icon <?php echo $investment_type; ?> me-3" style="width: 40px; height: 40px; font-size: 16px;">
                                                                        <i class="fas fa-<?php echo $investment_type == 'estate' ? 'building' : 'chart-line'; ?>"></i>
                                                                    </div>
                                                                    <div>
                                                                        <div><?php echo htmlspecialchars($investment['plan_name_original'] ?? $investment['plan_name']); ?></div>
                                                                        <small class=""><?php echo $investment['profit_percentage']; ?>% ROI</small>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="type-badge <?php echo $investment_type; ?>">
                                                                    <?php echo ucfirst($investment_type); ?>
                                                                </span>
                                                            </td>
                                                            <td>$<?php echo number_format($investment['amount'], 2); ?></td>
                                                            <td><?php echo $start_date; ?></td>
                                                            <td>
                                                                <div class="progress" style="height: 8px;">
                                                                    <div class="progress-bar bg-success" style="width: <?php echo $progress_percentage; ?>%"></div>
                                                                </div>
                                                                <small><?php echo $days_completed; ?>/<?php echo $duration; ?> days</small>
                                                            </td>
                                                            <td class="text-success">+$<?php echo number_format($daily_profit, 2); ?>/day</td>
                                                            <td>
                                                                <?php if ($available_profit > 0): ?>
                                                                    <span class="profit-available-badge">
                                                                        $<?php echo number_format($available_profit, 2); ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="">$<?php echo number_format($available_profit, 2); ?></span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <?php if ($investment['status'] == 'active'): ?>
                                                                    <small><?php echo $next_claim_display; ?></small>
                                                                <?php else: ?>
                                                                    <small>-</small>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?php echo $status_badge; ?></td>
                                                            <td>
                                                                <!-- View button removed -->
                                                                <button class="btn-claim-profit" 
                                                                        onclick="claimProfit(<?php echo $investment['id']; ?>, <?php echo $available_profit; ?>)" 
                                                                        <?php echo !$can_claim ? 'disabled' : ''; ?>
                                                                        title="<?php echo $can_claim ? 'Claim your profit' : 'Profit not available yet'; ?>">
                                                                    <i class="fas fa-coins me-1"></i>Claim
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12">
                                    <div class="plan-card">
                                        <h4 class="mb-4">Investment Summary</h4>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <div class="plan-icon crypto mx-auto mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                                                        <i class="fas fa-wallet"></i>
                                                    </div>
                                                    <h5>Total Invested</h5>
                                                    <?php 
                                                    $total_invested = array_sum(array_column($my_investments, 'amount'));
                                                    ?>
                                                    <h3 class="text-primary">$<?php echo number_format($total_invested, 2); ?></h3>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <div class="plan-icon estate mx-auto mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                                                        <i class="fas fa-chart-line"></i>
                                                    </div>
                                                    <h5>Available Profit</h5>
                                                    <?php 
                                                    $total_available_profit = 0;
                                                    foreach ($my_investments as $inv) {
                                                        $total_available_profit += $inv['available_profit'];
                                                    }
                                                    ?>
                                                    <h3 class="text-success">$<?php echo number_format($total_available_profit, 2); ?></h3>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <div class="plan-icon crypto mx-auto mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                                                        <i class="fas fa-file-contract"></i>
                                                    </div>
                                                    <h5>Active Plans</h5>
                                                    <?php 
                                                    $active_count = 0;
                                                    foreach ($my_investments as $inv) {
                                                        if ($inv['status'] === 'active') {
                                                            $active_count++;
                                                        }
                                                    }
                                                    ?>
                                                    <h3 class="text-warning"><?php echo $active_count; ?></h3>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <div class="plan-icon estate mx-auto mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                                                        <i class="fas fa-trophy"></i>
                                                    </div>
                                                    <h5>Total Profit Balance</h5>
                                                    <h3 class="text-info">$<?php echo $profit_balance; ?></h3>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Investment Modal -->
        <div class="modal fade investment-modal" id="investModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title glow-text" id="modalPlanTitle">Invest in Plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="investmentForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Investment Amount ($)</label>
                                        <input type="number" class="form-control" id="investmentAmount" 
                                               min="0" step="0.01" value="1000" required>
                                        <div class="form-text" id="amountRange">Minimum: $0, Maximum: $0</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Account Balance</label>
                                        <div class="alert alert-info">
                                            <i class="fas fa-wallet me-2"></i>
                                            Available Balance: <strong>$<?php echo $deposit_balance; ?></strong>
                                        </div>
                                        <div class="form-text">Funds will be deducted from your account balance</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Investment Type</label>
                                        <div class="alert" id="investmentTypeAlert" style="padding: 10px; border-radius: 8px;">
                                            <i class="fas fa-tag me-2"></i>
                                            <strong id="investmentTypeText">Crypto Investment</strong>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Auto-Compound</label>
                                        <select class="form-control" id="compoundSelection">
                                            <option value="none">No Auto-Compound</option>
                                            <option value="weekly">Weekly Compound</option>
                                            <option value="monthly">Monthly Compound</option>
                                        </select>
                                        <div class="form-text">Automatically reinvest your earnings for compound growth</div>
                                    </div>
                                    
                                    <input type="hidden" id="selectedPlanId" name="plan_id" value="">
                                    <input type="hidden" id="selectedPlanName" name="plan_name" value="">
                                    <input type="hidden" id="selectedPlanDuration" name="duration" value="">
                                    <input type="hidden" id="selectedPlanRoi" name="roi_percentage" value="">
                                    <input type="hidden" id="selectedPlanType" name="investment_type" value="">
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="calculator-container">
                                        <h5 class="mb-3">Investment Summary</h5>
                                        
                                        <div class="plan-details">
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Plan</span>
                                                <span class="plan-detail-value" id="summaryPlan">-</span>
                                            </div>
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Type</span>
                                                <span class="plan-detail-value">
                                                    <span class="type-badge" id="summaryType">-</span>
                                                </span>
                                            </div>
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Duration</span>
                                                <span class="plan-detail-value" id="summaryDuration">- Days</span>
                                            </div>
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Daily ROI</span>
                                                <span class="plan-detail-value text-success" id="summaryDailyROI">0%</span>
                                            </div>
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Daily Profit</span>
                                                <span class="plan-detail-value text-success" id="summaryDailyProfit">$0.00</span>
                                            </div>
                                            <div class="plan-detail-item">
                                                <span class="plan-detail-label">Total ROI</span>
                                                <span class="plan-detail-value text-success" id="summaryTotalROI">0%</span>
                                            </div>
                                        </div>
                                        
                                        <div class="calculator-result">
                                            <small class="">Estimated Total Return</small>
                                            <h3 id="estimatedReturn">$0.00</h3>
                                            <p class="mb-0">Principal: <span id="principalAmount">$0.00</span> + Profit: <span id="profitAmount" class="text-success">$0.00</span></p>
                                        </div>
                                         <br>
                                        <!-- Alert Messages (inside modal) -->
                                        <div class="alert-message" id="alertMessage"></div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-invest" id="confirmInvestment">Confirm Investment</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Global variables
        let selectedPlan = null;
        let userBalance = parseFloat('<?php echo $deposit_balance; ?>'.replace(/,/g, ''));

        // Toast container
        const toastContainer = document.getElementById('toastContainer');

        // Function to show a Bootstrap toast
        function showToast(message, type = 'success') {
            const toastId = 'toast-' + Date.now();
            const bgColor = type === 'success' ? '#00ff88' : '#ff4455';
            const textColor = '#000';
            
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: ${bgColor}; color: ${textColor};">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            const toastElement = document.getElementById(toastId);
            const toast = new bootstrap.Toast(toastElement, { delay: 5000 });
            toast.show();
            
            // Remove from DOM after hidden
            toastElement.addEventListener('hidden.bs.toast', () => {
                toastElement.remove();
            });
        }

        // Sidebar Toggle Functionality
        document.addEventListener('DOMContentLoaded', function() {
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
            
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            sidebarItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebarCol.classList.remove('active');
                        sidebarOverlay.classList.remove('active');
                    }
                });
            });
            
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                }
            });
            
            // Tab switching
            const tabs = document.querySelectorAll('.investment-tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    tab.classList.add('active');
                    const tabId = tab.getAttribute('data-tab');
                    document.getElementById(`${tabId}-tab`).classList.add('active');
                });
            });
            
            // Modal setup
            const investModal = document.getElementById('investModal');
            if (investModal) {
                investModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (button) {
                        selectedPlan = {
                            id: button.getAttribute('data-plan-id'),
                            name: button.getAttribute('data-plan-name'),
                            investment_type: button.getAttribute('data-investment-type'),
                            min_amount: parseFloat(button.getAttribute('data-min-amount')),
                            max_amount: parseFloat(button.getAttribute('data-max-amount')),
                            duration: parseInt(button.getAttribute('data-duration')),
                            roi: parseFloat(button.getAttribute('data-roi')),
                            daily_roi: parseFloat(button.getAttribute('data-daily-roi'))
                        };
                        
                        document.getElementById('modalPlanTitle').textContent = `Invest in ${selectedPlan.name}`;
                        document.getElementById('summaryPlan').textContent = selectedPlan.name;
                        document.getElementById('summaryDuration').textContent = `${selectedPlan.duration} Days`;
                        document.getElementById('summaryDailyROI').textContent = `${selectedPlan.daily_roi.toFixed(3)}%`;
                        document.getElementById('summaryTotalROI').textContent = `${selectedPlan.roi.toFixed(2)}%`;
                        
                        const investmentTypeText = document.getElementById('investmentTypeText');
                        const investmentTypeAlert = document.getElementById('investmentTypeAlert');
                        const summaryType = document.getElementById('summaryType');
                        
                        if (selectedPlan.investment_type === 'crypto') {
                            investmentTypeText.textContent = 'Crypto Investment';
                            investmentTypeAlert.className = 'alert alert-info';
                            summaryType.textContent = 'Crypto';
                            summaryType.className = 'type-badge crypto';
                        } else if (selectedPlan.investment_type === 'estate') {
                            investmentTypeText.textContent = 'Real Estate Investment';
                            investmentTypeAlert.className = 'alert alert-warning';
                            summaryType.textContent = 'Estate';
                            summaryType.className = 'type-badge estate';
                        }
                        
                        const investmentAmount = document.getElementById('investmentAmount');
                        investmentAmount.min = selectedPlan.min_amount;
                        investmentAmount.max = selectedPlan.max_amount;
                        investmentAmount.value = selectedPlan.min_amount;
                        document.getElementById('amountRange').textContent = `Minimum: $${selectedPlan.min_amount.toFixed(2)}, Maximum: $${selectedPlan.max_amount.toFixed(2)}`;
                        
                        document.getElementById('selectedPlanId').value = selectedPlan.id;
                        document.getElementById('selectedPlanName').value = selectedPlan.name;
                        document.getElementById('selectedPlanDuration').value = selectedPlan.duration;
                        document.getElementById('selectedPlanRoi').value = selectedPlan.roi;
                        document.getElementById('selectedPlanType').value = selectedPlan.investment_type;
                        
                        calculateReturn();
                    }
                });
            }
            
            const investmentAmountInput = document.getElementById('investmentAmount');
            if (investmentAmountInput) {
                investmentAmountInput.addEventListener('input', calculateReturn);
            }
            
            function calculateReturn() {
                if (!selectedPlan) return;
                const amount = parseFloat(investmentAmountInput.value) || 0;
                
                if (amount < selectedPlan.min_amount || amount > selectedPlan.max_amount) {
                    investmentAmountInput.classList.add('is-invalid');
                    return;
                } else {
                    investmentAmountInput.classList.remove('is-invalid');
                }
                
                const totalProfit = amount * (selectedPlan.roi / 100);
                const dailyProfit = totalProfit / selectedPlan.duration;
                const total = amount + totalProfit;
                
                document.getElementById('estimatedReturn').textContent = `$${total.toFixed(2)}`;
                document.getElementById('principalAmount').textContent = `$${amount.toFixed(2)}`;
                document.getElementById('profitAmount').textContent = `$${totalProfit.toFixed(2)}`;
                document.getElementById('summaryDailyProfit').textContent = `$${dailyProfit.toFixed(2)}`;
            }
            
            const confirmInvestmentBtn = document.getElementById('confirmInvestment');
            if (confirmInvestmentBtn) {
                confirmInvestmentBtn.addEventListener('click', function() {
                    if (!selectedPlan) {
                        showAlert('Please select an investment plan first', 'danger');
                        return;
                    }
                    
                    const amount = parseFloat(investmentAmountInput.value) || 0;
                    
                    if (amount < selectedPlan.min_amount || amount > selectedPlan.max_amount) {
                        showAlert(`Amount must be between $${selectedPlan.min_amount.toFixed(2)} and $${selectedPlan.max_amount.toFixed(2)}`, 'danger');
                        return;
                    }
                    
                    if (amount > userBalance) {
                        showAlert(`Insufficient funds. You have $${userBalance.toFixed(2)} available.`, 'danger');
                        return;
                    }
                    
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                    this.disabled = true;
                    
                    const totalProfit = amount * (selectedPlan.roi / 100);
                    const dailyProfit = totalProfit / selectedPlan.duration;
                    
                    const formData = {
                        action: 'create_investment',
                        user_id: '<?php echo $user["id"]; ?>',
                        plan_id: selectedPlan.id,
                        plan_name: selectedPlan.name,
                        investment_type: selectedPlan.investment_type,
                        amount: amount,
                        duration: selectedPlan.duration,
                        roi_percentage: selectedPlan.roi,
                        total_profit: totalProfit,
                        daily_profit: dailyProfit,
                        compound_option: document.getElementById('compoundSelection').value
                    };
                    
                    $.ajax({
                        url: 'controller/investment_controller.php',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showToast(response.message, 'success');
                                userBalance -= amount;
                                const balanceAlert = document.querySelector('.alert-info strong');
                                if (balanceAlert) balanceAlert.textContent = `$${userBalance.toFixed(2)}`;
                                
                                const modal = bootstrap.Modal.getInstance(investModal);
                                if (modal) modal.hide();
                                document.getElementById('investmentForm').reset();
                                selectedPlan = null;
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                showToast(response.message || 'Failed to create investment', 'danger');
                            }
                            confirmInvestmentBtn.innerHTML = originalText;
                            confirmInvestmentBtn.disabled = false;
                        },
                        error: function(xhr) {
                            let msg = 'An error occurred.';
                            try { const r = JSON.parse(xhr.responseText); if (r.message) msg = r.message; } catch(e) {}
                            showToast(msg, 'danger');
                            confirmInvestmentBtn.innerHTML = originalText;
                            confirmInvestmentBtn.disabled = false;
                        }
                    });
                });
            }
            
            if (investModal) {
                investModal.addEventListener('hidden.bs.modal', function() {
                    confirmInvestmentBtn.innerHTML = 'Confirm Investment';
                    confirmInvestmentBtn.disabled = false;
                    selectedPlan = null;
                    document.getElementById('investmentForm').reset();
                });
            }
        });
        
        function switchToAllPlans() {
            const tabs = document.querySelectorAll('.investment-tab');
            const tabContents = document.querySelectorAll('.tab-content');
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            const allPlansTab = document.querySelector('.investment-tab[data-tab="all-plans"]');
            const allPlansContent = document.getElementById('all-plans-tab');
            if (allPlansTab) allPlansTab.classList.add('active');
            if (allPlansContent) allPlansContent.classList.add('active');
        }
        
        function claimProfit(investmentId, availableProfit) {
            if (availableProfit <= 0) {
                showToast('No profit available to claim yet.', 'warning');
                return;
            }
            
            if (!confirm(`Are you sure you want to claim $${availableProfit.toFixed(2)} profit?`)) {
                return;
            }
            
            const claimBtn = event.target;
            const originalText = claimBtn.innerHTML;
            claimBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Claiming...';
            claimBtn.disabled = true;
            
            $.ajax({
                url: 'controller/investment_controller.php',
                type: 'POST',
                data: {
                    action: 'claim_profit',
                    investment_id: investmentId,
                    amount: availableProfit
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showToast(response.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(response.message || 'Failed to claim profit', 'danger');
                        claimBtn.innerHTML = originalText;
                        claimBtn.disabled = false;
                    }
                },
                error: function(xhr) {
                    let msg = 'An error occurred.';
                    try { const r = JSON.parse(xhr.responseText); if (r.message) msg = r.message; } catch(e) {}
                    showToast(msg, 'danger');
                    claimBtn.innerHTML = originalText;
                    claimBtn.disabled = false;
                }
            });
        }
        
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alertMessage');
            if (!alertDiv) return;
            alertDiv.textContent = message;
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.style.display = 'block';
            setTimeout(() => alertDiv.style.display = 'none', 5000);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
</body>
</html>