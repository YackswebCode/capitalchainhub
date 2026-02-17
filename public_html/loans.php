<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get database connection
require_once 'config/database.php';
$conn = getConnection();

// Get user's complete info including credit score
$stmt = $conn->prepare("SELECT id, username, email, credit_score, total_loans, active_loans, loan_limit FROM users WHERE id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$db_user = $result->fetch_assoc();
$stmt->close();

// Merge user data
if ($db_user) {
    $user = array_merge($user, $db_user);
}

// Fetch active loan types
$stmt = $conn->prepare("SELECT * FROM loan_types WHERE is_active = 1 ORDER BY id");
$stmt->execute();
$loan_types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's loan applications
$stmt = $conn->prepare("
    SELECT la.*, lt.name as loan_type_name, lt.interest_rate, 
           DATEDIFF(NOW(), la.application_date) as days_since_application,
           (SELECT COUNT(*) FROM loan_repayments lr WHERE lr.loan_application_id = la.id AND lr.status = 'paid') as payments_made,
           (SELECT COUNT(*) FROM loan_repayments lr WHERE lr.loan_application_id = la.id) as total_payments
    FROM loan_applications la
    JOIN loan_types lt ON la.loan_type_id = lt.id
    WHERE la.user_id = ?
    ORDER BY la.application_date DESC
    LIMIT 20
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$loan_applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch loan settings
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM loan_settings");
$stmt->execute();
$settings_result = $stmt->get_result();
$loan_settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $loan_settings[$row['setting_key']] = $row['setting_value'];
}
$stmt->close();

// Calculate user's loan eligibility
$stmt = $conn->prepare("
    SELECT 
        COALESCE(SUM(i.amount), 0) as total_investments,
        COALESCE(SUM(w.deposit_balance + w.profit_balance), 0) as total_wallet
    FROM users u
    LEFT JOIN investments i ON i.user_id = u.id AND i.status = 'active'
    LEFT JOIN wallets w ON w.user_id = u.id
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$eligibility_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate user's available collateral
$total_investments = $eligibility_data['total_investments'] ?? 0;
$total_wallet = $eligibility_data['total_wallet'] ?? 0;
$available_collateral = $total_investments + $total_wallet;

// Calculate max loan amount (50% of collateral as per typical LTV)
$max_loan_amount = min($available_collateral * 0.5, $loan_settings['max_loan_limit'] ?? 50000);

// Calculate loan utilization
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_active_loans 
    FROM loan_applications 
    WHERE user_id = ? AND status IN ('approved', 'disbursed')
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$active_loans_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$total_active_loans = $active_loans_data['total_active_loans'] ?? 0;
$loan_utilization = $max_loan_amount > 0 ? ($total_active_loans / $max_loan_amount) * 100 : 0;

// Fetch user's credit score (simplified calculation)
$user_credit_score = $user['credit_score'] ?? 600;
if ($user_credit_score == 0) {
    // Calculate basic credit score based on activity
    $base_score = 600;
    $investment_bonus = min(($total_investments / 10000) * 10, 100);
    $loan_bonus = ($user['total_loans'] > 0) ? 50 : 0;
    $user_credit_score = $base_score + $investment_bonus + $loan_bonus;
    
    // Update user's credit score
    $stmt = $conn->prepare("UPDATE users SET credit_score = ? WHERE id = ?");
    $stmt->bind_param("ii", $user_credit_score, $user['id']);
    $stmt->execute();
    $stmt->close();
}

//$conn->close();

// Format numbers
$available_collateral_fmt = number_format($available_collateral, 2);
$max_loan_amount_fmt = number_format($max_loan_amount, 2);
$total_active_loans_fmt = number_format($total_active_loans, 2);
$loan_utilization_fmt = number_format($loan_utilization, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        /* Loans Layout */
        .loans-container {
            padding: 30px 0;
        }

        /* Loan Cards */
        .loan-card {
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 100%;
        }

        .loan-card.personal {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .loan-card.collateral {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.1), rgba(20, 0, 40, 0.8));
            border: 1px solid rgba(119, 0, 255, 0.3);
        }

        .loan-card.investment {
            background: linear-gradient(135deg, rgba(255, 0, 204, 0.1), rgba(40, 0, 30, 0.8));
            border: 1px solid rgba(255, 0, 204, 0.3);
        }

        .loan-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .loan-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .loan-badge.personal {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
        }

        .loan-badge.collateral {
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
        }

        .loan-badge.investment {
            background-color: rgba(255, 0, 204, 0.2);
            color: var(--accent-color);
        }

        .loan-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }

        .loan-icon.personal {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .loan-icon.collateral {
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
        }

        .loan-icon.investment {
            background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
        }

        .loan-details {
            margin: 20px 0;
        }

        .loan-detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .loan-detail-item:last-child {
            border-bottom: none;
        }

        .loan-detail-label {
            color: rgba(255, 255, 255, 0.7);
        }

        .loan-detail-value {
            font-weight: 600;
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

        /* Loan Calculator */
        .calculator-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .calculator-result {
            text-align: center;
            padding: 25px;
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

        /* Loan Applications */
        .applications-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .applications-table {
            width: 100%;
            border-collapse: collapse;
        }

        .applications-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            color: var(--primary-color);
            font-weight: 500;
        }

        .applications-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .applications-table tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background-color: rgba(255, 200, 0, 0.2);
            color: #ffcc00;
        }

        .status-under_review {
            background-color: rgba(0, 150, 255, 0.2);
            color: #0096ff;
        }

        .status-approved {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
        }

        .status-rejected {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        .status-disbursed {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
        }

        .status-paid {
            background-color: rgba(100, 255, 100, 0.2);
            color: #64ff64;
        }

        .status-defaulted {
            background-color: rgba(255, 0, 0, 0.2);
            color: #ff0000;
        }

        .status-cancelled {
            background-color: rgba(128, 128, 128, 0.2);
            color: #808080;
        }

        /* Form Controls */
        .form-control {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--text-color);
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background-color: rgba(0, 0, 0, 0.5);
            border-color: var(--primary-color);
            color: var(--text-color);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }

        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }

        /* Collateral Types */
        .collateral-types {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .collateral-type {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .collateral-type:hover, .collateral-type.active {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
        }

        .collateral-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin: 0 auto 10px;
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

        .alert-warning {
            background-color: rgba(255, 200, 0, 0.1);
            border: 1px solid rgba(255, 200, 0, 0.3);
            color: #ffcc00;
        }

        .alert-info {
            background-color: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--primary-color);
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
            transition: width 0.5s ease;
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
            
            .loan-card {
                padding: 20px;
            }
            
            .calculator-container {
                padding: 20px;
            }
            
            .collateral-types {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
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
                            <h2 class="glow-text">Loan Services</h2>
                            <p class="">Apply for loans using your investments as collateral</p>
                        </div>
                    </div>
                    
                    <!-- Loan Calculator -->
                    <div class="calculator-container">
                        <h4 class="mb-4">Loan Calculator</h4>
                        <p class=" mb-4">Calculate your loan eligibility and repayment terms</p>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Amount ($)</label>
                                    <input type="range" class="form-range" min="1000" max="<?php echo $max_loan_amount; ?>" step="500" value="10000" id="loanAmountRange">
                                    <div class="d-flex justify-content-between">
                                        <span>$1,000</span>
                                        <span id="loanAmountValue">$10,000</span>
                                        <span>$<?php echo number_format($max_loan_amount, 0); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Term (Months)</label>
                                    <select class="form-control" id="loanTerm">
                                        <option value="6">6 Months</option>
                                        <option value="12" selected>12 Months</option>
                                        <option value="24">24 Months</option>
                                        <option value="36">36 Months</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Collateral Type</label>
                                    <select class="form-control" id="collateralType">
                                        <option value="crypto">Crypto Assets</option>
                                        <option value="realestate">Real Estate Equity</option>
                                        <option value="investment">Investment Portfolio</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Collateral Value ($)</label>
                                    <input type="number" class="form-control" id="collateralValue" value="<?php echo number_format($available_collateral, 0); ?>" min="1000" max="1000000">
                                </div>
                            </div>
                        </div>
                        
                        <div class="calculator-result" id="calculatorResult">
                            <small class="">Estimated Monthly Payment</small>
                            <h3 id="monthlyPayment">$0.00</h3>
                            <div class="row mt-3">
                                <div class="col-6">
                                    <small class="">Total Interest</small>
                                    <div id="totalInterest">$0.00</div>
                                </div>
                                <div class="col-6">
                                    <small class="">Total Repayment</small>
                                    <div id="totalRepayment">$0.00</div>
                                </div>
                            </div>
                            <small class=" mt-3" id="interestRateText">Interest Rate: 10% APR</small>
                        </div>
                    </div>
           
                    <!-- Loan Eligibility -->
                    <div class="calculator-container">
                        <h4 class="mb-4">Your Loan Eligibility</h4>
                        
                        <div class="loan-details">
                            <div class="loan-detail-item">
                                <span class="loan-detail-label">Available Collateral</span>
                                <span class="loan-detail-value">$<?php echo $available_collateral_fmt; ?></span>
                            </div>
                            <div class="loan-detail-item">
                                <span class="loan-detail-label">Max Loan Amount</span>
                                <span class="loan-detail-value">$<?php echo $max_loan_amount_fmt; ?></span>
                            </div>
                            <div class="loan-detail-item">
                                <span class="loan-detail-label">Credit Score</span>
                                <span class="loan-detail-value"><?php echo $user_credit_score; ?></span>
                            </div>
                            <div class="loan-detail-item">
                                <span class="loan-detail-label">Active Loans</span>
                                <span class="loan-detail-value">$<?php echo $total_active_loans_fmt; ?></span>
                            </div>
                        </div>
                        
                        <div class="progress-crypto">
                            <div class="progress-bar-crypto" style="width: <?php echo $loan_utilization; ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small>Loan Utilization</small>
                            <small><?php echo $loan_utilization_fmt; ?>%</small>
                        </div>
                        <?php if ($loan_utilization >= 80): ?>
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Your loan utilization is high. Consider paying off existing loans before applying for new ones.
                            </div>
                        <?php endif; ?>
                    </div>
       
                    <!-- Loan Products -->
                    <div class="row mb-4">
                        <div class="col">
                            <h4 class="mb-4">Available Loan Products</h4>
                        </div>
                    </div>
                    
                    <div class="row">
                        <?php foreach ($loan_types as $loan_type): ?>
                            <?php 
                            // Determine card class and icon based on loan type
                            $card_class = 'personal';
                            $icon_class = 'fas fa-user';
                            $badge_class = 'personal';
                            
                            if (stripos($loan_type['name'], 'real estate') !== false) {
                                $card_class = 'collateral';
                                $icon_class = 'fas fa-home';
                                $badge_class = 'collateral';
                            } elseif (stripos($loan_type['name'], 'investment') !== false) {
                                $card_class = 'investment';
                                $icon_class = 'fas fa-chart-line';
                                $badge_class = 'investment';
                            }
                            
                            // Calculate LTV percentage for display
                            $ltv_percentage = (1 / ($loan_type['ltv_ratio'] / 100)) * 100;
                            ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="loan-card <?php echo $card_class; ?>">
                                    <span class="loan-badge <?php echo $badge_class; ?>"><?php echo $loan_type['name']; ?></span>
                                    <div class="loan-icon <?php echo $card_class; ?>">
                                        <i class="<?php echo $icon_class; ?>"></i>
                                    </div>
                                    <h4><?php echo htmlspecialchars($loan_type['name']); ?></h4>
                                    <p class=""><?php echo htmlspecialchars($loan_type['description']); ?></p>
                                    
                                    <div class="loan-details">
                                        <div class="loan-detail-item">
                                            <span class="loan-detail-label">Loan Amount</span>
                                            <span class="loan-detail-value">$<?php echo number_format($loan_type['min_amount'], 0); ?> - $<?php echo number_format($loan_type['max_amount'], 0); ?></span>
                                        </div>
                                        <div class="loan-detail-item">
                                            <span class="loan-detail-label">Interest Rate</span>
                                            <span class="loan-detail-value text-success"><?php echo $loan_type['interest_rate']; ?>% APR</span>
                                        </div>
                                        <div class="loan-detail-item">
                                            <span class="loan-detail-label">Term</span>
                                            <span class="loan-detail-value"><?php echo $loan_type['min_term']; ?> - <?php echo $loan_type['max_term']; ?> Months</span>
                                        </div>
                                        <div class="loan-detail-item">
                                            <span class="loan-detail-label">Collateral Required</span>
                                            <span class="loan-detail-value"><?php echo $ltv_percentage; ?>% LTV</span>
                                        </div>
                                        <div class="loan-detail-item">
                                            <span class="loan-detail-label">Processing Fee</span>
                                            <span class="loan-detail-value">$<?php echo number_format($loan_type['processing_fee'], 2); ?></span>
                                        </div>
                                    </div>
                                    
                                    <button class="btn-apply apply-loan-btn" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#loanModal"
                                            data-loan-type-id="<?php echo $loan_type['id']; ?>"
                                            data-loan-type-name="<?php echo htmlspecialchars($loan_type['name']); ?>"
                                            data-min-amount="<?php echo $loan_type['min_amount']; ?>"
                                            data-max-amount="<?php echo $loan_type['max_amount']; ?>"
                                            data-interest-rate="<?php echo $loan_type['interest_rate']; ?>"
                                            data-ltv-ratio="<?php echo $loan_type['ltv_ratio']; ?>"
                                            data-processing-fee="<?php echo $loan_type['processing_fee']; ?>">
                                        <i class="fas fa-arrow-right me-2"></i>Apply Now
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- My Loan Applications -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="applications-container">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0">My Loan Applications</h4>
                                    <button class="btn-apply" data-bs-toggle="modal" data-bs-target="#loanModal">
                                        <i class="fas fa-plus me-2"></i>New Loan Application
                                    </button>
                                </div>
                                
                                <?php if (empty($loan_applications)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-file-contract fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                        <h4 class="mb-3">No Loan Applications</h4>
                                        <p class="">You haven't applied for any loans yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="applications-table">
                                            <thead>
                                                <tr>
                                                    <th>Application #</th>
                                                    <th>Loan Type</th>
                                                    <th>Amount</th>
                                                    <th>Applied Date</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($loan_applications as $application): ?>
                                                    <?php 
                                                    $status_class = 'status-' . $application['status'];
                                                    $status_text = ucfirst(str_replace('_', ' ', $application['status']));
                                                    $applied_date = date('M d, Y', strtotime($application['application_date']));
                                                    $amount_formatted = number_format($application['amount'], 2);
                                                    
                                                    // Generate application number if not exists
                                                    $app_number = $application['application_number'] ?: 'LN-' . str_pad($application['id'], 6, '0', STR_PAD_LEFT);
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $app_number; ?></td>
                                                        <td><?php echo htmlspecialchars($application['loan_type_name']); ?></td>
                                                        <td>$<?php echo $amount_formatted; ?></td>
                                                        <td><?php echo $applied_date; ?></td>
                                                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-light view-loan-details" 
                                                                    data-application-id="<?php echo $application['id']; ?>">
                                                                View Details
                                                            </button>
                                                            <?php if ($application['status'] == 'approved' || $application['status'] == 'disbursed'): ?>
                                                                <button class="btn btn-sm btn-success mt-1 view-repayments" 
                                                                        data-application-id="<?php echo $application['id']; ?>">
                                                                    Repayments
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loan Application Modal -->
    <div class="modal fade" id="loanModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Apply for Loan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="loanApplicationForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Type</label>
                                    <select class="form-control" id="loanTypeSelect" required>
                                        <option value="">Select loan type</option>
                                        <?php foreach ($loan_types as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" 
                                                    data-interest-rate="<?php echo $type['interest_rate']; ?>"
                                                    data-ltv-ratio="<?php echo $type['ltv_ratio']; ?>"
                                                    data-min-amount="<?php echo $type['min_amount']; ?>"
                                                    data-max-amount="<?php echo $type['max_amount']; ?>"
                                                    data-processing-fee="<?php echo $type['processing_fee']; ?>">
                                                <?php echo htmlspecialchars($type['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Amount ($)</label>
                                    <input type="number" class="form-control" id="loanAmount" 
                                           placeholder="Enter loan amount" 
                                           min="1000" 
                                           max="<?php echo $max_loan_amount; ?>" 
                                           required>
                                    <div class="form-text" id="amountRangeText">Min: $1,000 - Max: $<?php echo number_format($max_loan_amount, 0); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Term (Months)</label>
                                    <select class="form-control" id="loanTermSelect" required>
                                        <option value="6">6 Months</option>
                                        <option value="12" selected>12 Months</option>
                                        <option value="24">24 Months</option>
                                        <option value="36">36 Months</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Purpose of Loan</label>
                                    <select class="form-control" id="loanPurpose" required>
                                        <option value="">Select purpose</option>
                                        <option value="investment">Investment</option>
                                        <option value="business">Business Expansion</option>
                                        <option value="personal">Personal Use</option>
                                        <option value="education">Education</option>
                                        <option value="emergency">Emergency</option>
                                        <option value="debt_consolidation">Debt Consolidation</option>
                                        <option value="home_improvement">Home Improvement</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Collateral Type</label>
                            <div class="collateral-types" id="collateralTypes">
                                <div class="collateral-type" data-type="crypto">
                                    <div class="collateral-icon">
                                        <i class="fab fa-bitcoin"></i>
                                    </div>
                                    <div>Crypto Assets</div>
                                </div>
                                <div class="collateral-type" data-type="realestate">
                                    <div class="collateral-icon">
                                        <i class="fas fa-home"></i>
                                    </div>
                                    <div>Real Estate</div>
                                </div>
                                <div class="collateral-type" data-type="investment">
                                    <div class="collateral-icon">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>Investment Portfolio</div>
                                </div>
                                <div class="collateral-type" data-type="other">
                                    <div class="collateral-icon">
                                        <i class="fas fa-gem"></i>
                                    </div>
                                    <div>Other Assets</div>
                                </div>
                            </div>
                            <input type="hidden" id="selectedCollateral" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Collateral Value ($)</label>
                                    <input type="number" class="form-control" id="collateralValueInput" 
                                           placeholder="Enter collateral value" 
                                           min="1000" 
                                           value="<?php echo number_format($available_collateral, 0); ?>"
                                           required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Collateral Description</label>
                                    <input type="text" class="form-control" id="collateralDescription" 
                                           placeholder="Briefly describe your collateral">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Monthly Income ($)</label>
                                    <input type="number" class="form-control" id="monthlyIncome" 
                                           placeholder="Your monthly income" 
                                           min="0" 
                                           required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Employment Status</label>
                                    <select class="form-control" id="employmentStatus" required>
                                        <option value="">Select status</option>
                                        <option value="employed">Employed</option>
                                        <option value="self_employed">Self-Employed</option>
                                        <option value="business_owner">Business Owner</option>
                                        <option value="investor">Investor</option>
                                        <option value="retired">Retired</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Additional Notes (Optional)</label>
                            <textarea class="form-control" id="loanNotes" rows="3" placeholder="Add any additional information about your loan application"></textarea>
                        </div>
                        
                        <!-- Loan Summary -->
                        <div class="calculator-result mt-3">
                            <h5>Loan Summary</h5>
                            <div class="loan-details">
                                <div class="loan-detail-item">
                                    <span class="loan-detail-label">Interest Rate</span>
                                    <span class="loan-detail-value" id="summaryInterestRate">0%</span>
                                </div>
                                <div class="loan-detail-item">
                                    <span class="loan-detail-label">Processing Fee</span>
                                    <span class="loan-detail-value" id="summaryProcessingFee">$0</span>
                                </div>
                                <div class="loan-detail-item">
                                    <span class="loan-detail-label">Monthly Payment</span>
                                    <span class="loan-detail-value" id="summaryMonthlyPayment">$0</span>
                                </div>
                                <div class="loan-detail-item">
                                    <span class="loan-detail-label">Total Repayment</span>
                                    <span class="loan-detail-value" id="summaryTotalRepayment">$0</span>
                                </div>
                            </div>
                            <div class="alert alert-info mt-3" id="ltvWarning" style="display: none;">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <span id="ltvWarningText"></span>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Important:</strong> By applying for this loan, you agree to use your selected assets as collateral. If you fail to repay the loan, we may liquidate your collateral to recover the loan amount.
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="loanAgreement" required>
                            <label class="form-check-label" for="loanAgreement">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Loan Agreement Terms</a> and confirm that all information provided is accurate.
                            </label>
                        </div>
                        
                        <input type="hidden" id="selectedLoanTypeId">
                    </form>
                </div>
                                    <!-- Alert Message -->
                    <div class="alert-message" id="alertMessage"></div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-apply" id="submitLoanApplication">Submit Application</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Loan Agreement Terms</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Loan Terms</h6>
                    <p>By applying for a loan, you agree to the following terms:</p>
                    <ul>
                        <li>Loan amount and interest rate are fixed for the duration of the loan</li>
                        <li>Monthly payments are due on the same date each month</li>
                        <li>Late payments incur additional fees</li>
                        <li>Collateral may be liquidated in case of default</li>
                    </ul>
                    
                    <h6 class="mt-4">2. Collateral Agreement</h6>
                    <p>You agree to pledge the specified collateral for the duration of the loan. The collateral must maintain a minimum value as specified in the LTV ratio.</p>
                    
                    <h6 class="mt-4">3. Default Conditions</h6>
                    <p>Default occurs if:</p>
                    <ul>
                        <li>Three consecutive payments are missed</li>
                        <li>Collateral value drops below required LTV ratio</li>
                        <li>False information is provided in the application</li>
                    </ul>
                    
                    <h6 class="mt-4">4. Privacy Policy</h6>
                    <p>Your personal and financial information will be kept confidential and used only for loan processing and servicing.</p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar Toggle Functionality
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarCol = document.getElementById('sidebarCol');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const alertMessage = document.getElementById('alertMessage');
            
            // Show alert function
            function showAlert(message, type) {
                if (!alertMessage) return;
                
                alertMessage.textContent = message;
                alertMessage.className = `alert-message alert-${type}`;
                alertMessage.style.display = 'block';
                
                setTimeout(() => {
                    alertMessage.style.display = 'none';
                }, 5000);
            }
            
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
            
            // Loan calculator variables
            const loanAmountRange = document.getElementById('loanAmountRange');
            const loanAmountValue = document.getElementById('loanAmountValue');
            const loanTerm = document.getElementById('loanTerm');
            const monthlyPayment = document.getElementById('monthlyPayment');
            const totalInterest = document.getElementById('totalInterest');
            const totalRepayment = document.getElementById('totalRepayment');
            const collateralValue = document.getElementById('collateralValue');
            const collateralType = document.getElementById('collateralType');
            const interestRateText = document.getElementById('interestRateText');
            
            // Update loan calculator
            function updateLoanCalculator() {
                const amount = parseFloat(loanAmountRange.value) || 0;
                const term = parseInt(loanTerm.value) || 12;
                const collateral = parseFloat(collateralValue.value) || 0;
                const interestRate = 0.10; // Default 10%
                
                // Update displayed values
                loanAmountValue.textContent = '$' + amount.toLocaleString();
                
                // Calculate loan details
                const monthlyRate = interestRate / 12;
                const numberOfPayments = term;
                
                // Calculate monthly payment using loan formula
                let monthlyPaymentAmount = 0;
                let totalRepaymentAmount = 0;
                let totalInterestAmount = 0;
                
                if (amount > 0 && term > 0) {
                    monthlyPaymentAmount = (amount * monthlyRate * Math.pow(1 + monthlyRate, numberOfPayments)) / 
                                          (Math.pow(1 + monthlyRate, numberOfPayments) - 1);
                    totalRepaymentAmount = monthlyPaymentAmount * numberOfPayments;
                    totalInterestAmount = totalRepaymentAmount - amount;
                }
                
                // Update UI
                monthlyPayment.textContent = '$' + monthlyPaymentAmount.toFixed(2);
                totalInterest.textContent = '$' + totalInterestAmount.toFixed(2);
                totalRepayment.textContent = '$' + totalRepaymentAmount.toFixed(2);
                interestRateText.textContent = 'Interest Rate: ' + (interestRate * 100) + '% APR';
                
                // Check loan-to-value ratio
                const ltv = collateral > 0 ? (amount / collateral) * 100 : 0;
                const calculatorResult = document.getElementById('calculatorResult');
                
                if (ltv > 66.67) { // 150% LTV requirement
                    calculatorResult.style.border = '2px solid #ff5555';
                    calculatorResult.style.background = 'linear-gradient(135deg, rgba(255, 0, 0, 0.1), rgba(119, 0, 0, 0.1))';
                } else if (ltv > 50) {
                    calculatorResult.style.border = '2px solid #ffcc00';
                    calculatorResult.style.background = 'linear-gradient(135deg, rgba(255, 200, 0, 0.1), rgba(119, 100, 0, 0.1))';
                } else {
                    calculatorResult.style.border = 'none';
                    calculatorResult.style.background = 'linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(119, 0, 255, 0.1))';
                }
            }
            
            // Add event listeners for calculator
            loanAmountRange.addEventListener('input', updateLoanCalculator);
            loanTerm.addEventListener('change', updateLoanCalculator);
            collateralValue.addEventListener('input', updateLoanCalculator);
            collateralType.addEventListener('change', updateLoanCalculator);
            
            // Initialize calculator
            updateLoanCalculator();
            
            // Collateral type selection in modal
            const collateralTypes = document.querySelectorAll('.collateral-type');
            const selectedCollateral = document.getElementById('selectedCollateral');
            
            collateralTypes.forEach(type => {
                type.addEventListener('click', function() {
                    // Remove active class from all types
                    collateralTypes.forEach(t => t.classList.remove('active'));
                    
                    // Add active class to clicked type
                    this.classList.add('active');
                    
                    // Update hidden input
                    selectedCollateral.value = this.getAttribute('data-type');
                });
            });
            
            // Set default collateral type
            if (collateralTypes.length > 0) {
                collateralTypes[0].classList.add('active');
                selectedCollateral.value = 'crypto';
            }
            
            // Loan application button click
            const applyButtons = document.querySelectorAll('.apply-loan-btn');
            const loanTypeSelect = document.getElementById('loanTypeSelect');
            const selectedLoanTypeId = document.getElementById('selectedLoanTypeId');
            const loanModal = document.getElementById('loanModal');
            const loanAmount = document.getElementById('loanAmount');
            const amountRangeText = document.getElementById('amountRangeText');
            
            applyButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const loanTypeId = this.getAttribute('data-loan-type-id');
                    const loanTypeName = this.getAttribute('data-loan-type-name');
                    const minAmount = this.getAttribute('data-min-amount');
                    const maxAmount = this.getAttribute('data-max-amount');
                    const interestRate = this.getAttribute('data-interest-rate');
                    const ltvRatio = this.getAttribute('data-ltv-ratio');
                    const processingFee = this.getAttribute('data-processing-fee');
                    
                    // Set loan type in modal
                    selectedLoanTypeId.value = loanTypeId;
                    loanTypeSelect.value = loanTypeId;
                    
                    // Update amount range
                    loanAmount.min = minAmount;
                    loanAmount.max = Math.min(maxAmount, <?php echo $max_loan_amount; ?>);
                    loanAmount.placeholder = `Enter amount between $${minAmount} and $${Math.min(maxAmount, <?php echo $max_loan_amount; ?>)}`;
                    amountRangeText.textContent = `Min: $${parseFloat(minAmount).toLocaleString()} - Max: $${Math.min(maxAmount, <?php echo $max_loan_amount; ?>).toLocaleString()}`;
                    
                    // Update loan summary
                    updateLoanSummary();
                });
            });
            
            // Update loan summary when inputs change
            function updateLoanSummary() {
                const selectedOption = loanTypeSelect.options[loanTypeSelect.selectedIndex];
                const interestRate = selectedOption ? parseFloat(selectedOption.getAttribute('data-interest-rate')) / 100 : 0.10;
                const processingFee = selectedOption ? parseFloat(selectedOption.getAttribute('data-processing-fee')) : 0;
                const ltvRatio = selectedOption ? parseFloat(selectedOption.getAttribute('data-ltv-ratio')) : 150;
                const loanAmountVal = parseFloat(loanAmount.value) || 0;
                const term = parseInt(document.getElementById('loanTermSelect').value) || 12;
                const collateralValue = parseFloat(document.getElementById('collateralValueInput').value) || 0;
                
                // Update summary fields
                document.getElementById('summaryInterestRate').textContent = (interestRate * 100) + '%';
                document.getElementById('summaryProcessingFee').textContent = '$' + processingFee.toFixed(2);
                
                // Calculate monthly payment
                const monthlyRate = interestRate / 12;
                const numberOfPayments = term;
                let monthlyPaymentAmount = 0;
                let totalRepaymentAmount = 0;
                
                if (loanAmountVal > 0 && term > 0) {
                    monthlyPaymentAmount = (loanAmountVal * monthlyRate * Math.pow(1 + monthlyRate, numberOfPayments)) / 
                                          (Math.pow(1 + monthlyRate, numberOfPayments) - 1);
                    totalRepaymentAmount = monthlyPaymentAmount * numberOfPayments + processingFee;
                }
                
                document.getElementById('summaryMonthlyPayment').textContent = '$' + monthlyPaymentAmount.toFixed(2);
                document.getElementById('summaryTotalRepayment').textContent = '$' + totalRepaymentAmount.toFixed(2);
                
                // Check LTV requirement
                const requiredCollateral = loanAmountVal * (ltvRatio / 100);
                const ltvWarning = document.getElementById('ltvWarning');
                const ltvWarningText = document.getElementById('ltvWarningText');
                
                if (collateralValue < requiredCollateral) {
                    const shortfall = requiredCollateral - collateralValue;
                    ltvWarningText.textContent = `Collateral insufficient! You need $${shortfall.toFixed(2)} more to meet the ${ltvRatio}% LTV requirement.`;
                    ltvWarning.style.display = 'block';
                } else {
                    ltvWarning.style.display = 'none';
                }
            }
            
            // Add event listeners for loan summary updates
            loanTypeSelect.addEventListener('change', updateLoanSummary);
            loanAmount.addEventListener('input', updateLoanSummary);
            document.getElementById('loanTermSelect').addEventListener('change', updateLoanSummary);
            document.getElementById('collateralValueInput').addEventListener('input', updateLoanSummary);
            
            // Submit loan application
            document.getElementById('submitLoanApplication').addEventListener('click', function() {
                // Get form values
                const loanTypeId = selectedLoanTypeId.value;
                const loanAmountVal = document.getElementById('loanAmount').value;
                const loanTermVal = document.getElementById('loanTermSelect').value;
                const loanPurpose = document.getElementById('loanPurpose').value;
                const collateralTypeVal = selectedCollateral.value;
                const collateralValueVal = document.getElementById('collateralValueInput').value;
                const collateralDescription = document.getElementById('collateralDescription').value;
                const monthlyIncome = document.getElementById('monthlyIncome').value;
                const employmentStatus = document.getElementById('employmentStatus').value;
                const loanNotes = document.getElementById('loanNotes').value;
                const loanAgreement = document.getElementById('loanAgreement').checked;
                
                // Validate form
                if (!loanTypeId || !loanAmountVal || !loanTermVal || !loanPurpose || !collateralTypeVal || !collateralValueVal || !monthlyIncome || !employmentStatus) {
                    showAlert('Please fill in all required fields', 'danger');
                    return;
                }
                
                if (!loanAgreement) {
                    showAlert('You must agree to the loan agreement terms', 'danger');
                    return;
                }
                
                // Check if user has reached max active loans
                if (<?php echo $user['active_loans'] ?? 0; ?> >= <?php echo $loan_settings['max_active_loans'] ?? 3; ?>) {
                    showAlert('You have reached the maximum number of active loans. Please pay off existing loans before applying for new ones.', 'danger');
                    return;
                }
                
                // Check credit score
                if (<?php echo $user_credit_score; ?> < <?php echo $loan_settings['min_credit_score'] ?? 600; ?>) {
                    showAlert('Your credit score is too low to apply for a loan at this time.', 'danger');
                    return;
                }
                
                // Get selected loan type details
                const selectedOption = loanTypeSelect.options[loanTypeSelect.selectedIndex];
                const ltvRatio = selectedOption ? parseFloat(selectedOption.getAttribute('data-ltv-ratio')) : 150;
                
                // Check loan-to-value ratio
                const requiredCollateral = loanAmountVal * (ltvRatio / 100);
                if (parseFloat(collateralValueVal) < requiredCollateral) {
                    showAlert(`Collateral value must be at least $${requiredCollateral.toFixed(2)} (${ltvRatio}% of loan amount)`, 'danger');
                    return;
                }
                
                // Show loading state
                const submitBtn = this;
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
                submitBtn.disabled = true;
                
                // Prepare data for AJAX request
                const formData = {
                    action: 'submit_loan_application',
                    user_id: '<?php echo $user['id']; ?>',
                    loan_type_id: loanTypeId,
                    amount: loanAmountVal,
                    term_months: loanTermVal,
                    purpose: loanPurpose,
                    collateral_type: collateralTypeVal,
                    collateral_value: collateralValueVal,
                    collateral_description: collateralDescription,
                    monthly_income: monthlyIncome,
                    employment_status: employmentStatus,
                    notes: loanNotes
                };
                
        // Replace the AJAX error handling section with this improved version
$.ajax({
    url: 'process_loan.php',
    type: 'POST',
    data: formData,
    dataType: 'json',
    success: function(response) {
        console.log('Loan Application Response:', response);
        
        if (response.success) {
            showAlert(response.message, 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(loanModal);
            modal.hide();
            
            // Reset form
            document.getElementById('loanApplicationForm').reset();
            collateralTypes.forEach(t => t.classList.remove('active'));
            if (collateralTypes.length > 0) {
                collateralTypes[0].classList.add('active');
                selectedCollateral.value = 'crypto';
            }
            
            // Reload page after delay to show new application
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            showAlert(response.message || 'Failed to submit loan application', 'danger');
        }
        
        // Reset button
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    },
    error: function(xhr, status, error) {
        console.error('AJAX Error:', error);
        console.error('Status:', status);
        console.error('Response Text:', xhr.responseText);
        
        // Try to parse the response to see if it's JSON or HTML
        let errorMessage = 'An error occurred. Please try again.';
        
        try {
            // Check if the response is JSON
            const response = JSON.parse(xhr.responseText);
            if (response.message) {
                errorMessage = response.message;
            }
        } catch (e) {
            // If not JSON, it's likely HTML with PHP errors
            // Extract the error message from HTML if possible
            if (xhr.responseText.includes('PHP Error') || 
                xhr.responseText.includes('Fatal error') ||
                xhr.responseText.includes('Parse error') ||
                xhr.responseText.includes('Warning') ||
                xhr.responseText.includes('Notice')) {
                
                // Try to extract the error message
                const errorMatch = xhr.responseText.match(/<b>[^<]+<\/b>[^<]+/);
                if (errorMatch) {
                    errorMessage = 'Server error: ' + errorMatch[0].replace(/<[^>]+>/g, '');
                } else {
                    errorMessage = 'Server error occurred. Please check your PHP configuration.';
                }
            } else if (xhr.responseText.includes('<!DOCTYPE') || 
                      xhr.responseText.includes('<html') ||
                      xhr.responseText.includes('<br')) {
                errorMessage = 'Server returned HTML instead of JSON. Check for PHP errors.';
            }
        }
        
        showAlert(errorMessage, 'danger');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
});
            });
            
            // View loan details
            document.querySelectorAll('.view-loan-details').forEach(button => {
                button.addEventListener('click', function() {
                    const applicationId = this.getAttribute('data-application-id');
                    
                    // In a real implementation, this would open a modal with loan details
                    // For now, we'll show an alert
                    showAlert('Viewing loan application details for ID: ' + applicationId, 'info');
                    
                    // You could implement a modal to show detailed information
                    // Example: fetchLoanDetails(applicationId);
                });
            });
            
            // View repayments
            document.querySelectorAll('.view-repayments').forEach(button => {
                button.addEventListener('click', function() {
                    const applicationId = this.getAttribute('data-application-id');
                    showAlert('Viewing repayment schedule for loan ID: ' + applicationId, 'info');
                });
            });
            
            // Reset modal when closed
            if (loanModal) {
                loanModal.addEventListener('hidden.bs.modal', function() {
                    const submitBtn = document.getElementById('submitLoanApplication');
                    if (submitBtn) {
                        submitBtn.innerHTML = 'Submit Application';
                        submitBtn.disabled = false;
                    }
                });
            }
        });
    </script>
</body>
</html>