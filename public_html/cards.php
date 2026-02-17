<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get database connection
require_once 'config/database.php';
$conn = getConnection();

// Get user's complete info
$stmt = $conn->prepare("SELECT id, username, email, total_cards, active_cards, card_limit FROM users WHERE id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$db_user = $result->fetch_assoc();
$stmt->close();

// Merge user data
if ($db_user) {
    $user = array_merge($user, $db_user);
}

// Fetch active card types
$stmt = $conn->prepare("SELECT * FROM card_types WHERE is_active = 1 ORDER BY type, issuance_fee");
$stmt->execute();
$card_types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's card applications
$stmt = $conn->prepare("
    SELECT ca.*, ct.name as card_type_name, ct.type as card_type, ct.card_network, ct.issuance_fee,
           DATEDIFF(NOW(), ca.application_date) as days_since_application,
           CASE 
               WHEN ca.status = 'pending' THEN 'Under Review'
               WHEN ca.status = 'approved' THEN 'Approved - Pending Issuance'
               WHEN ca.status = 'issued' THEN 'Card Issued'
               ELSE ca.status
           END as display_status
    FROM card_applications ca
    JOIN card_types ct ON ca.card_type_id = ct.id
    WHERE ca.user_id = ?
    ORDER BY ca.application_date DESC
    LIMIT 20
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$card_applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's active cards
$stmt = $conn->prepare("
    SELECT c.*, ct.name as card_type_name, ct.type as card_type, ct.card_network,
           DATEDIFF(c.expiry_date, CURDATE()) as days_until_expiry,
           (c.monthly_spending_limit - c.current_monthly_spent) as remaining_monthly_limit,
           (c.daily_spending_limit - c.current_daily_spent) as remaining_daily_limit
    FROM cards c
    JOIN card_types ct ON c.card_type_id = ct.id
    WHERE c.user_id = ? AND c.status = 'active'
    ORDER BY c.issued_date DESC
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$user_cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch card settings
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM card_settings");
$stmt->execute();
$settings_result = $stmt->get_result();
$card_settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $card_settings[$row['setting_key']] = $row['setting_value'];
}
$stmt->close();

// Fetch user's wallet balances
$stmt = $conn->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN wallet_type = 'profit' THEN profit_balance ELSE 0 END), 0) as profit_balance,
        COALESCE(SUM(CASE WHEN wallet_type = 'deposit' THEN deposit_balance ELSE 0 END), 0) as deposit_balance
    FROM wallets 
    WHERE user_id = ?
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$wallet_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$profit_balance = $wallet_data['profit_balance'] ?? 0;
$deposit_balance = $wallet_data['deposit_balance'] ?? 0;
$total_balance = $profit_balance + $deposit_balance;

// Calculate card limits based on balance
$max_daily_limit = min($total_balance * 0.2, 10000); // 20% of balance or $10,000 max
$max_monthly_limit = min($total_balance * 1, 50000); // 100% of balance or $50,000 max

// Fetch recent transactions
$stmt = $conn->prepare("
    SELECT ct.*, c.masked_number
    FROM card_transactions ct
    JOIN cards c ON ct.card_id = c.id
    WHERE ct.user_id = ?
    ORDER BY ct.transaction_date DESC
    LIMIT 10
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get card statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN transaction_type IN ('purchase', 'online_purchase', 'atm_withdrawal') THEN amount ELSE 0 END) as total_spent,
        SUM(CASE WHEN DATE(transaction_date) = CURDATE() THEN amount ELSE 0 END) as today_spent,
        SUM(CASE WHEN MONTH(transaction_date) = MONTH(CURDATE()) AND YEAR(transaction_date) = YEAR(CURDATE()) THEN amount ELSE 0 END) as month_spent
    FROM card_transactions 
    WHERE user_id = ? AND status = 'completed'
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$card_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

//$conn->close();

// Format numbers
$profit_balance_fmt = number_format($profit_balance, 2);
$deposit_balance_fmt = number_format($deposit_balance, 2);
$total_balance_fmt = number_format($total_balance, 2);
$max_daily_limit_fmt = number_format($max_daily_limit, 2);
$max_monthly_limit_fmt = number_format($max_monthly_limit, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cards - CapitalChainHub</title>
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

        /* Cards Layout */
        .cards-container {
            padding: 30px 0;
        }

        /* Card Preview */
        .card-preview-container {
            perspective: 1000px;
            margin-bottom: 40px;
        }

        .card-preview {
            width: 100%;
            max-width: 400px;
            height: 250px;
            margin: 0 auto;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.8s;
        }

        .card-preview:hover {
            transform: rotateY(10deg);
        }

        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 20px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }

        .card-front {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .card-back {
            background: linear-gradient(135deg, #0f3460, #1a1a2e);
            border: 1px solid rgba(119, 0, 255, 0.3);
            transform: rotateY(180deg);
        }

        .card-chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #ffd700, #ffa500);
            border-radius: 8px;
            position: relative;
            overflow: hidden;
        }

        .card-chip::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent 40%, rgba(255, 255, 255, 0.3) 50%, transparent 60%);
        }

        .card-number {
            font-size: 1.5rem;
            letter-spacing: 3px;
            font-family: 'Orbitron', sans-serif;
            margin: 20px 0;
            background: linear-gradient(90deg, #fff, #ccc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card-holder, .card-expiry {
            font-size: 0.9rem;
        }

        .card-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.7);
        }

        .card-back .magnetic-strip {
            width: 100%;
            height: 40px;
            background-color: #000;
            margin-top: 20px;
        }

        .card-back .cvv-strip {
            width: 60%;
            height: 30px;
            background-color: #fff;
            color: #000;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 0 10px;
            margin: 20px auto;
            border-radius: 4px;
            font-family: 'Orbitron', sans-serif;
        }

        .card-logo {
            position: absolute;
            bottom: 25px;
            right: 25px;
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        /* Card Types */
        .card-types-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card-type {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .card-type:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.2);
        }

        .card-type-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-type-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .card-type-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .card-type-badge.virtual {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
        }

        .card-type-badge.physical {
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
        }

        .card-type-badge.business {
            background-color: rgba(255, 0, 204, 0.2);
            color: var(--accent-color);
        }

        .card-features {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }

        .card-features li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
        }

        .card-features li:last-child {
            border-bottom: none;
        }

        .card-features li i {
            color: var(--primary-color);
            margin-right: 10px;
            width: 20px;
        }

        .btn-request {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-request:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* My Cards */
        .my-cards-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .my-cards-table {
            width: 100%;
            border-collapse: collapse;
        }

        .my-cards-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            color: var(--primary-color);
            font-weight: 500;
        }

        .my-cards-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .my-cards-table tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }

        .card-status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .card-status-active {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
        }

        .card-status-pending {
            background-color: rgba(255, 200, 0, 0.2);
            color: #ffcc00;
        }

        .card-status-inactive {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        .card-status-approved {
            background-color: rgba(0, 150, 255, 0.2);
            color: #0096ff;
        }

        .card-status-rejected {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        .card-status-issued {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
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

        /* Card Controls */
        .card-controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .card-control-btn {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 6px;
            padding: 6px 12px;
            color: var(--text-color);
            font-size: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .card-control-btn:hover {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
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
            
            .card-preview {
                height: 200px;
                max-width: 300px;
            }
            
            .card-number {
                font-size: 1.2rem;
                letter-spacing: 2px;
            }
            
            .card-types-container {
                grid-template-columns: 1fr;
            }
            
            .card-controls {
                flex-direction: column;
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
                            <h2 class="glow-text">CapitalChainHub Debit Cards</h2>
                            <p class="">Virtual and physical cards linked to your wallet</p>
                        </div>
                    </div>
                    
                    <!-- Card Preview -->
                    <div class="row mb-5">
                        <div class="col-lg-6">
                            <div class="card-preview-container">
                                <div class="card-preview" id="cardPreview">
                                    <div class="card-front">
                                        <div class="d-flex justify-content-between">
                                            <div class="card-chip"></div>
                                            <div class="text-end">
                                                <div class="card-label">CapitalChainHub</div>
                                                <div class="text-primary">Virtual Debit Card</div>
                                            </div>
                                        </div>
                                        
                                        <div class="card-number">**** **** **** 5678</div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <div class="card-label">CARD HOLDER NAME</div>
                                                <div class="card-holder"><?php echo strtoupper($user['username']); ?></div>
                                            </div>
                                            <div>
                                                <div class="card-label">EXPIRES</div>
                                                <div class="card-expiry"><?php echo date('m/y', strtotime('+3 years')); ?></div>
                                            </div>
                                        </div>
                                        
                                        <!--<div class="card-logo">CapitalChainHub</div>-->
                                    </div>
                                    
                                    <div class="card-back">
                                        <div class="magnetic-strip"></div>
                                        <div class="cvv-strip">CVV: ***</div>
                                        <div class="text-center mt-3">
                                            <p class="mb-2">For customer service call: +1-800-CapitalChainHub</p>
                                            <p class="mb-0">This card is issued by CapitalChainHub Financial under license from Visa</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <button class="btn-request me-2" onclick="flipCard()">
                                        <i class="fas fa-sync-alt me-2"></i>Flip Card
                                    </button>
                                    <button class="btn-request" id="showCardDetails">
                                        <i class="fas fa-eye me-2"></i>Show Details
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <div class="my-cards-container">
                                <h4 class="mb-4">Card Summary</h4>
                                
                                <div class="row mb-4">
                                    <div class="col-md-6 mb-3">
                                        <div class="text-center">
                                            <div class="card-label mb-2">Available Balance</div>
                                            <h3>$<?php echo $total_balance_fmt; ?></h3>
                                            <small class="">Profit: $<?php echo $profit_balance_fmt; ?> | Deposit: $<?php echo $deposit_balance_fmt; ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="text-center">
                                            <div class="card-label mb-2">Active Cards</div>
                                            <h3><?php echo $user['active_cards']; ?>/<?php echo $card_settings['max_cards_per_user'] ?? 5; ?></h3>
                                            <small class="">Total: <?php echo $user['total_cards']; ?> cards</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="text-center">
                                            <div class="card-label mb-2">Spent This Month</div>
                                            <h3>$<?php echo number_format($card_stats['month_spent'] ?? 0, 2); ?></h3>
                                            <small class="">Today: $<?php echo number_format($card_stats['today_spent'] ?? 0, 2); ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="text-center">
                                            <div class="card-label mb-2">Card Limit</div>
                                            <h3>$<?php echo number_format($user['card_limit'] ?? 50000, 0); ?></h3>
                                            <small class="">Total available credit</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php 
                                $month_utilization = $total_balance > 0 ? (($card_stats['month_spent'] ?? 0) / $max_monthly_limit) * 100 : 0;
                                if ($month_utilization > 100) $month_utilization = 100;
                                ?>
                                <div class="progress-crypto">
                                    <div class="progress-bar-crypto" style="width: <?php echo $month_utilization; ?>%;"></div>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <small>Monthly Limit Utilization</small>
                                    <small><?php echo number_format($month_utilization, 1); ?>%</small>
                                </div>
                                
                                <?php if ($user['active_cards'] >= ($card_settings['max_cards_per_user'] ?? 5)): ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    You have reached the maximum number of active cards. Please contact support to request additional cards.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Types -->
                    <div class="row mb-4">
                        <div class="col">
                            <h4 class="mb-4">Available Card Types</h4>
                        </div>
                    </div>
                    
                    <div class="card-types-container">
                        <?php foreach ($card_types as $card_type): ?>
                            <?php 
                            // Determine badge class based on card type
                            $badge_class = $card_type['type'];
                            $icon_class = 'fas fa-credit-card';
                            if ($card_type['type'] == 'business') {
                                $icon_class = 'fas fa-briefcase';
                            }
                            
                            // Format fees
                            $issuance_fee = number_format($card_type['issuance_fee'], 2);
                            $annual_fee = number_format($card_type['annual_fee'], 2);
                            ?>
                            <div class="card-type">
                                <div class="card-type-header">
                                    <div class="card-type-icon" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
                                        <i class="<?php echo $icon_class; ?>"></i>
                                    </div>
                                    <span class="card-type-badge <?php echo $badge_class; ?>"><?php echo ucfirst($card_type['type']); ?></span>
                                </div>
                                
                                <h4><?php echo htmlspecialchars($card_type['name']); ?></h4>
                                <p class=""><?php echo htmlspecialchars($card_type['description']); ?></p>
                                
                                <ul class="card-features">
                                    <li><i class="fas fa-check"></i> Daily Limit: $<?php echo number_format($card_type['daily_limit'], 0); ?></li>
                                    <li><i class="fas fa-check"></i> Monthly Limit: $<?php echo number_format($card_type['monthly_limit'], 0); ?></li>
                                    <li><i class="fas fa-check"></i> ATM Limit: $<?php echo number_format($card_type['atl_limit'], 0); ?></li>
                                    <li><i class="fas fa-check"></i> Issuance Fee: $<?php echo $issuance_fee; ?></li>
                                    <li><i class="fas fa-check"></i> Annual Fee: $<?php echo $annual_fee; ?></li>
                                    <?php if ($card_type['type'] == 'physical'): ?>
                                    <li><i class="fas fa-check"></i> Delivery: <?php echo $card_type['delivery_days']; ?> days</li>
                                    <?php endif; ?>
                                </ul>
                                
                                <button class="btn-request apply-card-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#cardRequestModal"
                                        data-card-type-id="<?php echo $card_type['id']; ?>"
                                        data-card-type-name="<?php echo htmlspecialchars($card_type['name']); ?>"
                                        data-card-type="<?php echo $card_type['type']; ?>"
                                        data-issuance-fee="<?php echo $card_type['issuance_fee']; ?>"
                                        data-daily-limit="<?php echo $card_type['daily_limit']; ?>"
                                        data-monthly-limit="<?php echo $card_type['monthly_limit']; ?>"
                                        data-atm-limit="<?php echo $card_type['atl_limit']; ?>"
                                        data-delivery-days="<?php echo $card_type['delivery_days']; ?>">
                                    <?php if ($card_type['type'] == 'virtual'): ?>
                                        <i class="fas fa-bolt me-2"></i>Request Virtual Card
                                    <?php elseif ($card_type['type'] == 'business'): ?>
                                        <i class="fas fa-building me-2"></i>Request Business Card
                                    <?php else: ?>
                                        <i class="fas fa-shipping-fast me-2"></i>Request Physical Card
                                    <?php endif; ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- My Active Cards -->
                    <?php if (!empty($user_cards)): ?>
                    <div class="my-cards-container">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="mb-0">My Active Cards</h4>
                            <button class="btn-request" data-bs-toggle="modal" data-bs-target="#cardRequestModal">
                                <i class="fas fa-plus me-2"></i>Request New Card
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="my-cards-table">
                                <thead>
                                    <tr>
                                        <th>Card Type</th>
                                        <th>Card Number</th>
                                        <th>Expiry Date</th>
                                        <th>Linked Wallet</th>
                                        <th>Status</th>
                                        <th>Spending Limit</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_cards as $card): ?>
                                        <?php 
                                        $status_class = 'card-status-active';
                                        $status_text = 'Active';
                                        
                                        $expiry_date = date('M Y', strtotime($card['expiry_date']));
                                        $remaining_daily = number_format($card['remaining_daily_limit'], 2);
                                        $remaining_monthly = number_format($card['remaining_monthly_limit'], 2);
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="card-type-icon me-3" style="width: 40px; height: 40px; font-size: 16px;">
                                                        <i class="fas fa-credit-card"></i>
                                                    </div>
                                                    <div>
                                                        <div><?php echo htmlspecialchars($card['card_type_name']); ?></div>
                                                        <small class=""><?php echo ucfirst($card['card_type']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo $card['masked_number']; ?></td>
                                            <td><?php echo $expiry_date; ?></td>
                                            <td><?php echo ucfirst($card['linked_wallet']); ?> Wallet</td>
                                            <td><span class="card-status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                            <td>
                                                <div class="small">
                                                    <div>Daily: $<?php echo $remaining_daily; ?> remaining</div>
                                                    <div>Monthly: $<?php echo $remaining_monthly; ?> remaining</div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="card-controls">
                                                    <button class="card-control-btn view-card-details" data-card-id="<?php echo $card['id']; ?>">
                                                        Details
                                                    </button>
                                                    <button class="card-control-btn freeze-card" data-card-id="<?php echo $card['id']; ?>">
                                                        Freeze
                                                    </button>
                                                    <button class="card-control-btn manage-card" data-card-id="<?php echo $card['id']; ?>">
                                                        Manage
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- My Card Applications -->
                    <div class="my-cards-container">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="mb-0">My Card Applications</h4>
                            <button class="btn-request" data-bs-toggle="modal" data-bs-target="#cardRequestModal">
                                <i class="fas fa-plus me-2"></i>New Card Application
                            </button>
                        </div>
                        
                        <?php if (empty($card_applications)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-credit-card fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                <h4 class="mb-3">No Card Applications</h4>
                                <p class="">You haven't applied for any cards yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="my-cards-table">
                                    <thead>
                                        <tr>
                                            <th>Application #</th>
                                            <th>Card Type</th>
                                            <th>Applied Date</th>
                                            <th>Issuance Fee</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($card_applications as $application): ?>
                                            <?php 
                                            $status_class = 'card-status-pending';
                                            $status_text = $application['display_status'];
                                            
                                            if ($application['status'] == 'approved') {
                                                $status_class = 'card-status-approved';
                                            } elseif ($application['status'] == 'rejected') {
                                                $status_class = 'card-status-rejected';
                                            } elseif ($application['status'] == 'issued') {
                                                $status_class = 'card-status-issued';
                                            } elseif ($application['status'] == 'active') {
                                                $status_class = 'card-status-active';
                                            }
                                            
                                            $applied_date = date('M d, Y', strtotime($application['application_date']));
                                            $issuance_fee = number_format($application['issuance_fee'], 2);
                                            $app_number = $application['application_number'] ?: 'CARD-' . str_pad($application['id'], 6, '0', STR_PAD_LEFT);
                                            ?>
                                            <tr>
                                                <td><?php echo $app_number; ?></td>
                                                <td><?php echo htmlspecialchars($application['card_type_name']); ?></td>
                                                <td><?php echo $applied_date; ?></td>
                                                <td>$<?php echo $issuance_fee; ?></td>
                                                <td><span class="card-status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                                <td>
                                                    <button class="card-control-btn view-application-details" 
                                                            data-application-id="<?php echo $application['id']; ?>">
                                                        View Details
                                                    </button>
                                                    <?php if ($application['status'] == 'pending'): ?>
                                                    <button class="card-control-btn cancel-application" 
                                                            data-application-id="<?php echo $application['id']; ?>">
                                                        Cancel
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
                    
                    <!-- Card Usage -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="my-cards-container">
                                <h4 class="mb-4">Recent Transactions</h4>
                                
                                <?php if (empty($recent_transactions)): ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-receipt fa-3x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                        <p class="">No recent transactions</p>
                                    </div>
                                <?php else: ?>
                                    <div class="card-features">
                                        <?php foreach ($recent_transactions as $transaction): ?>
                                            <?php 
                                            $icon_class = 'fas fa-shopping-cart';
                                            $amount_class = 'text-danger';
                                            $amount_prefix = '-';
                                            
                                            if ($transaction['transaction_type'] == 'refund') {
                                                $icon_class = 'fas fa-undo';
                                                $amount_class = 'text-success';
                                                $amount_prefix = '+';
                                            } elseif ($transaction['transaction_type'] == 'atm_withdrawal') {
                                                $icon_class = 'fas fa-money-bill-wave';
                                            }
                                            
                                            $transaction_date = date('M d, Y', strtotime($transaction['transaction_date']));
                                            $amount = number_format($transaction['amount'], 2);
                                            ?>
                                            <li>
                                                <i class="<?php echo $icon_class; ?>"></i>
                                                <div class="d-flex justify-content-between w-100">
                                                    <div>
                                                        <div><?php echo htmlspecialchars($transaction['merchant_name'] ?? 'Unknown Merchant'); ?></div>
                                                        <small class=""><?php echo $transaction_date; ?></small>
                                                    </div>
                                                    <div class="<?php echo $amount_class; ?>"><?php echo $amount_prefix; ?>$<?php echo $amount; ?></div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="my-cards-container">
                                <h4 class="mb-4">Card Settings</h4>
                                
                                <div class="card-features">
                                    <li>
                                        <i class="fas fa-lock"></i>
                                        <div class="d-flex justify-content-between w-100 align-items-center">
                                            <div>
                                                <div>Online Transactions</div>
                                                <small class="">Enable/disable online purchases</small>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="onlineTransactions" checked>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <i class="fas fa-globe"></i>
                                        <div class="d-flex justify-content-between w-100 align-items-center">
                                            <div>
                                                <div>International Transactions</div>
                                                <small class="">Allow use outside your country</small>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="internationalTransactions" checked>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <i class="fas fa-money-bill-wave"></i>
                                        <div class="d-flex justify-content-between w-100 align-items-center">
                                            <div>
                                                <div>ATM Withdrawals</div>
                                                <small class="">Allow cash withdrawals at ATMs</small>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="atmWithdrawals" checked>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <i class="fas fa-bell"></i>
                                        <div class="d-flex justify-content-between w-100 align-items-center">
                                            <div>
                                                <div>Transaction Notifications</div>
                                                <small class="">Get alerts for all transactions</small>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="transactionNotifications" checked>
                                            </div>
                                        </div>
                                    </li>
                                </div>
                                
                                <button class="btn-request mt-4" id="updateCardSettings">
                                    <i class="fas fa-cog me-2"></i>Update Card Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Request Modal -->
    <div class="modal fade" id="cardRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Request New Card</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="cardRequestForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Card Type</label>
                                    <select class="form-control" id="cardTypeSelect" required>
                                        <option value="">Select card type</option>
                                        <?php foreach ($card_types as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" 
                                                    data-type="<?php echo $type['type']; ?>"
                                                    data-issuance-fee="<?php echo $type['issuance_fee']; ?>"
                                                    data-daily-limit="<?php echo $type['daily_limit']; ?>"
                                                    data-monthly-limit="<?php echo $type['monthly_limit']; ?>"
                                                    data-atm-limit="<?php echo $type['atl_limit']; ?>"
                                                    data-delivery-days="<?php echo $type['delivery_days']; ?>">
                                                <?php echo htmlspecialchars($type['name']); ?> - $<?php echo number_format($type['issuance_fee'], 2); ?> fee
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Linked Wallet</label>
                                    <select class="form-control" id="linkedWallet" required>
                                        <option value="profit">Profit Wallet ($<?php echo $profit_balance_fmt; ?> available)</option>
                                        <option value="deposit">Deposit Wallet ($<?php echo $deposit_balance_fmt; ?> available)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Daily Spending Limit ($)</label>
                                    <input type="number" class="form-control" id="dailyLimit" 
                                           placeholder="Enter daily limit" 
                                           min="100" 
                                           max="<?php echo $max_daily_limit; ?>" 
                                           value="<?php echo $card_settings['daily_limit_default'] ?? 2500; ?>"
                                           required>
                                    <div class="form-text">Max: $<?php echo $max_daily_limit_fmt; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Monthly Spending Limit ($)</label>
                                    <input type="number" class="form-control" id="monthlyLimit" 
                                           placeholder="Enter monthly limit" 
                                           min="500" 
                                           max="<?php echo $max_monthly_limit; ?>" 
                                           value="<?php echo $card_settings['monthly_limit_default'] ?? 25000; ?>"
                                           required>
                                    <div class="form-text">Max: $<?php echo $max_monthly_limit_fmt; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">ATM Withdrawal Limit ($)</label>
                                    <input type="number" class="form-control" id="atmLimit" 
                                           placeholder="Enter ATM limit" 
                                           min="100" 
                                           max="5000" 
                                           value="<?php echo $card_settings['atm_limit_default'] ?? 1000; ?>"
                                           required>
                                    <div class="form-text">Max: $5,000</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3" id="deliveryAddressSection" style="display: none;">
                            <label class="form-label">Delivery Address (Physical Cards Only)</label>
                            <textarea class="form-control" id="deliveryAddress" rows="3" placeholder="Enter full delivery address including name, street, city, state, zip code, and country"></textarea>
                            <div class="form-text">Required for physical card delivery (7-14 business days)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Card Design (Optional)</label>
                            <div class="row">
                                <div class="col-4">
                                    <div class="card-design-option text-center">
                                        <div class="card-preview" style="height: 80px; background: linear-gradient(135deg, #1a1a2e, #16213e); margin-bottom: 10px; cursor: pointer;" data-design="standard"></div>
                                        <small>Standard</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="card-design-option text-center">
                                        <div class="card-preview" style="height: 80px; background: linear-gradient(135deg, #0f3460, #1a1a2e); margin-bottom: 10px; cursor: pointer;" data-design="premium"></div>
                                        <small>Premium</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="card-design-option text-center">
                                        <div class="card-preview" style="height: 80px; background: linear-gradient(135deg, #533483, #0f3460); margin-bottom: 10px; cursor: pointer;" data-design="crypto"></div>
                                        <small>Crypto</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="selectedDesign" value="standard">
                        </div>
                        
                        <div class="alert alert-info" id="cardTypeInfo">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Select a card type to see specific details.
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="cardAgreement" required>
                            <label class="form-check-label" for="cardAgreement">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#cardTermsModal">Cardholder Agreement</a> and confirm that all information provided is accurate.
                            </label>
                        </div>
                        
                        <input type="hidden" id="selectedCardTypeId">
                        <input type="hidden" id="selectedCardType">
                        <input type="hidden" id="selectedIssuanceFee">
                        <input type="hidden" id="selectedDeliveryDays">
                    </form>
                </div>
                   <!-- Alert Message -->
                    <div class="alert-message" id="alertMessage"></div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-request" id="submitCardRequest">Submit Application</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Terms Modal -->
    <div class="modal fade" id="cardTermsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Cardholder Agreement</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Card Usage</h6>
                    <p>By applying for a card, you agree to the following terms:</p>
                    <ul>
                        <li>Card is linked to your CapitalChainHub wallet</li>
                        <li>Spending cannot exceed your wallet balance</li>
                        <li>International transactions may have additional fees</li>
                        <li>Lost/stolen cards must be reported immediately</li>
                    </ul>
                    
                    <h6 class="mt-4">2. Fees and Charges</h6>
                    <p>The following fees may apply:</p>
                    <ul>
                        <li>Card issuance fee (one-time)</li>
                        <li>Annual maintenance fee</li>
                        <li>International transaction fee (1.5%)</li>
                        <li>ATM withdrawal fee (2% outside network)</li>
                        <li>Replacement card fee ($25)</li>
                    </ul>
                    
                    <h6 class="mt-4">3. Security</h6>
                    <p>You are responsible for:</p>
                    <ul>
                        <li>Keeping your PIN confidential</li>
                        <li>Reporting unauthorized transactions within 60 days</li>
                        <li>Protecting your card details</li>
                        <li>Monitoring your account regularly</li>
                    </ul>
                    
                    <h6 class="mt-4">4. Privacy Policy</h6>
                    <p>Your personal and financial information will be kept confidential and used only for card processing and servicing.</p>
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
            
            // Card flip function
            let isFlipped = false;
            function flipCard() {
                const card = document.getElementById('cardPreview');
                isFlipped = !isFlipped;
                
                if (isFlipped) {
                    card.style.transform = 'rotateY(180deg)';
                } else {
                    card.style.transform = 'rotateY(0deg)';
                }
            }
            
            // Expose flipCard to global scope for button onclick
            window.flipCard = flipCard;
            
            // Show card details
            document.getElementById('showCardDetails').addEventListener('click', function() {
                alert('Virtual Debit Card Details:\n\nNumber: **** **** **** 5678\nExpiry: <?php echo date('m/Y', strtotime('+3 years')); ?>\nCVV: ***\nLinked Wallet: Profit Wallet\nStatus: Active\nDaily Limit: $2,500\nAvailable Balance: $<?php echo $total_balance_fmt; ?>');
            });
            
            // Card design selection
            const cardDesignOptions = document.querySelectorAll('.card-design-option .card-preview');
            const selectedDesign = document.getElementById('selectedDesign');
            
            cardDesignOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove border from all options
                    cardDesignOptions.forEach(opt => {
                        opt.style.border = 'none';
                    });
                    
                    // Add border to selected option
                    this.style.border = '2px solid var(--primary-color)';
                    
                    // Update hidden input
                    selectedDesign.value = this.getAttribute('data-design');
                });
            });
            
            // Set default design
            if (cardDesignOptions.length > 0) {
                cardDesignOptions[0].style.border = '2px solid var(--primary-color)';
            }
            
            // Card application button click
            const applyButtons = document.querySelectorAll('.apply-card-btn');
            const cardTypeSelect = document.getElementById('cardTypeSelect');
            const cardRequestModal = document.getElementById('cardRequestModal');
            const selectedCardTypeId = document.getElementById('selectedCardTypeId');
            const selectedCardType = document.getElementById('selectedCardType');
            const selectedIssuanceFee = document.getElementById('selectedIssuanceFee');
            const selectedDeliveryDays = document.getElementById('selectedDeliveryDays');
            const dailyLimit = document.getElementById('dailyLimit');
            const monthlyLimit = document.getElementById('monthlyLimit');
            const atmLimit = document.getElementById('atmLimit');
            const deliveryAddressSection = document.getElementById('deliveryAddressSection');
            const cardTypeInfo = document.getElementById('cardTypeInfo');
            
            applyButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const cardTypeId = this.getAttribute('data-card-type-id');
                    const cardTypeName = this.getAttribute('data-card-type-name');
                    const cardType = this.getAttribute('data-card-type');
                    const issuanceFee = this.getAttribute('data-issuance-fee');
                    const defaultDailyLimit = this.getAttribute('data-daily-limit');
                    const defaultMonthlyLimit = this.getAttribute('data-monthly-limit');
                    const defaultAtmLimit = this.getAttribute('data-atm-limit');
                    const deliveryDays = this.getAttribute('data-delivery-days');
                    
                    // Set values in modal
                    selectedCardTypeId.value = cardTypeId;
                    selectedCardType.value = cardType;
                    selectedIssuanceFee.value = issuanceFee;
                    selectedDeliveryDays.value = deliveryDays;
                    cardTypeSelect.value = cardTypeId;
                    
                    // Update limits based on card type
                    const maxDaily = <?php echo $max_daily_limit; ?>;
                    const maxMonthly = <?php echo $max_monthly_limit; ?>;
                    
                    dailyLimit.value = Math.min(defaultDailyLimit, maxDaily);
                    monthlyLimit.value = Math.min(defaultMonthlyLimit, maxMonthly);
                    atmLimit.value = defaultAtmLimit;
                    
                    // Show/hide delivery address
                    if (cardType === 'physical') {
                        deliveryAddressSection.style.display = 'block';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Physical Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. Delivery takes ${deliveryDays} business days.`;
                    } else if (cardType === 'virtual') {
                        deliveryAddressSection.style.display = 'none';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Virtual Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. Instant activation after approval.`;
                    } else {
                        deliveryAddressSection.style.display = 'none';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Business Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. For business use only.`;
                    }
                });
            });
            
            // Update card info when selection changes
            cardTypeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    const cardType = selectedOption.getAttribute('data-type');
                    const issuanceFee = selectedOption.getAttribute('data-issuance-fee');
                    const defaultDailyLimit = selectedOption.getAttribute('data-daily-limit');
                    const defaultMonthlyLimit = selectedOption.getAttribute('data-monthly-limit');
                    const defaultAtmLimit = selectedOption.getAttribute('data-atm-limit');
                    const deliveryDays = selectedOption.getAttribute('data-delivery-days');
                    
                    selectedCardTypeId.value = selectedOption.value;
                    selectedCardType.value = cardType;
                    selectedIssuanceFee.value = issuanceFee;
                    selectedDeliveryDays.value = deliveryDays;
                    
                    // Update limits based on card type
                    const maxDaily = <?php echo $max_daily_limit; ?>;
                    const maxMonthly = <?php echo $max_monthly_limit; ?>;
                    
                    dailyLimit.value = Math.min(defaultDailyLimit, maxDaily);
                    monthlyLimit.value = Math.min(defaultMonthlyLimit, maxMonthly);
                    atmLimit.value = defaultAtmLimit;
                    
                    // Show/hide delivery address
                    if (cardType === 'physical') {
                        deliveryAddressSection.style.display = 'block';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Physical Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. Delivery takes ${deliveryDays} business days.`;
                    } else if (cardType === 'virtual') {
                        deliveryAddressSection.style.display = 'none';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Virtual Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. Instant activation after approval.`;
                    } else {
                        deliveryAddressSection.style.display = 'none';
                        cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                            <strong>Business Card:</strong> $${parseFloat(issuanceFee).toFixed(2)} issuance fee. For business use only.`;
                    }
                } else {
                    cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> Select a card type to see specific details.`;
                    deliveryAddressSection.style.display = 'none';
                }
            });
            
          // Submit card request
document.getElementById('submitCardRequest').addEventListener('click', function() {
    const cardTypeId = selectedCardTypeId.value;
    const cardType = selectedCardType.value;
    const linkedWallet = document.getElementById('linkedWallet').value;
    const dailyLimitVal = document.getElementById('dailyLimit').value;
    const monthlyLimitVal = document.getElementById('monthlyLimit').value;
    const atmLimitVal = document.getElementById('atmLimit').value;
    const deliveryAddress = document.getElementById('deliveryAddress').value;
    const cardDesign = selectedDesign.value;
    const cardAgreement = document.getElementById('cardAgreement').checked;
    
    // Validate form
    if (!cardTypeId || !linkedWallet || !dailyLimitVal || !monthlyLimitVal || !atmLimitVal) {
        showAlert('Please fill in all required fields', 'danger');
        return;
    }
    
    if (cardType === 'physical' && !deliveryAddress) {
        showAlert('Please enter a delivery address for physical card', 'danger');
        return;
    }
    
    if (!cardAgreement) {
        showAlert('You must agree to the cardholder agreement', 'danger');
        return;
    }
    
    // Check if user has reached max cards
    if (<?php echo $user['active_cards']; ?> >= <?php echo $card_settings['max_cards_per_user'] ?? 5; ?>) {
        showAlert('You have reached the maximum number of active cards. Please contact support to request additional cards.', 'danger');
        return;
    }
    
    // Validate limits
    const maxDaily = <?php echo $max_daily_limit; ?>;
    const maxMonthly = <?php echo $max_monthly_limit; ?>;
    
    if (parseFloat(dailyLimitVal) > maxDaily) {
        showAlert(`Daily limit cannot exceed $${maxDaily.toFixed(2)}`, 'danger');
        return;
    }
    
    if (parseFloat(monthlyLimitVal) > maxMonthly) {
        showAlert(`Monthly limit cannot exceed $${maxMonthly.toFixed(2)}`, 'danger');
        return;
    }
    
    // Show loading state
    const submitBtn = this;
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
    submitBtn.disabled = true;
    
    // Prepare data for AJAX request
    const formData = {
        action: 'submit_card_application',
        user_id: '<?php echo $user['id']; ?>',
        card_type_id: cardTypeId,
        linked_wallet: linkedWallet,
        daily_spending_limit: dailyLimitVal,
        monthly_spending_limit: monthlyLimitVal,
        atm_withdrawal_limit: atmLimitVal,
        delivery_address: deliveryAddress,
        card_design: cardDesign
    };
    
    // Log form data for debugging
    console.log('Submitting card application:', formData);
    
    // Send AJAX request
    $.ajax({
        url: 'controller/card_controller.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            console.log('Card Application Response:', response);
            
            if (response.success) {
                showAlert(response.message, 'success');
                
                // Close modal
                const modal = bootstrap.Modal.getInstance(cardRequestModal);
                modal.hide();
                
                // Reset form
                document.getElementById('cardRequestForm').reset();
                if (cardDesignOptions.length > 0) {
                    cardDesignOptions.forEach(opt => {
                        opt.style.border = 'none';
                    });
                    cardDesignOptions[0].style.border = '2px solid var(--primary-color)';
                }
                selectedDesign.value = 'standard';
                deliveryAddressSection.style.display = 'none';
                cardTypeInfo.innerHTML = `<i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> Select a card type to see specific details.`;
                
                // Reload page after delay to show new application
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                // Show server error message
                let errorMsg = response.message || 'Failed to submit card application';
                if (response.error_details) {
                    errorMsg += ' - ' + response.error_details;
                }
                showAlert(errorMsg, 'danger');
            }
            
            // Reset button
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error Details:', {
                status: status,
                error: error,
                responseText: xhr.responseText,
                statusText: xhr.statusText,
                readyState: xhr.readyState
            });
            
            let errorMessage = 'An error occurred while submitting your application. ';
            
            // Try to parse response as JSON first
            try {
                const jsonResponse = JSON.parse(xhr.responseText);
                if (jsonResponse.message) {
                    errorMessage = jsonResponse.message;
                }
            } catch (e) {
                // If not JSON, try to extract error from HTML response
                if (xhr.responseText) {
                    // Remove HTML tags and get first 200 chars
                    const cleanText = xhr.responseText.replace(/<[^>]*>/g, '').substring(0, 200);
                    if (cleanText.includes('Fatal error') || cleanText.includes('Parse error')) {
                        errorMessage += 'Server encountered an internal error. Please contact support.';
                        // Log detailed error for debugging
                        console.error('PHP Error in response:', cleanText);
                    } else if (cleanText.trim().length > 0) {
                        errorMessage += cleanText;
                    }
                }
            }
            
            showAlert(errorMessage, 'danger');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
});
            
            // View application details
            document.querySelectorAll('.view-application-details').forEach(button => {
                button.addEventListener('click', function() {
                    const applicationId = this.getAttribute('data-application-id');
                    
                    // Show application details
                    $.ajax({
                        url: 'controller/card_controller.php',
                        type: 'POST',
                        data: {
                            action: 'get_application_details',
                            application_id: applicationId
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                const app = response.data;
                                let details = `Application Details:\n\n`;
                                details += `Application #: ${app.application_number}\n`;
                                details += `Card Type: ${app.card_type_name}\n`;
                                details += `Status: ${app.display_status}\n`;
                                details += `Applied Date: ${app.application_date}\n`;
                                details += `Issuance Fee: $${app.issuance_fee}\n`;
                                details += `Daily Limit: $${app.daily_spending_limit}\n`;
                                details += `Monthly Limit: $${app.monthly_spending_limit}\n`;
                                details += `ATM Limit: $${app.atm_withdrawal_limit}\n`;
                                
                                if (app.rejection_reason) {
                                    details += `\nRejection Reason: ${app.rejection_reason}\n`;
                                }
                                if (app.admin_notes) {
                                    details += `Admin Notes: ${app.admin_notes}\n`;
                                }
                                
                                alert(details);
                            } else {
                                showAlert('Failed to load application details', 'danger');
                            }
                        },
                        error: function() {
                            showAlert('Failed to load application details', 'danger');
                        }
                    });
                });
            });
            
            // Cancel application
            document.querySelectorAll('.cancel-application').forEach(button => {
                button.addEventListener('click', function() {
                    const applicationId = this.getAttribute('data-application-id');
                    
                    if (confirm('Are you sure you want to cancel this application?')) {
                        $.ajax({
                            url: 'controller/card_controller.php',
                            type: 'POST',
                            data: {
                                action: 'cancel_application',
                                application_id: applicationId
                            },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    showAlert('Application cancelled successfully', 'success');
                                    setTimeout(() => {
                                        location.reload();
                                    }, 1500);
                                } else {
                                    showAlert(response.message || 'Failed to cancel application', 'danger');
                                }
                            },
                            error: function() {
                                showAlert('Failed to cancel application', 'danger');
                            }
                        });
                    }
                });
            });
            
            // Card control buttons
            document.querySelectorAll('.view-card-details').forEach(button => {
                button.addEventListener('click', function() {
                    const cardId = this.getAttribute('data-card-id');
                    showAlert('Viewing card details for ID: ' + cardId, 'info');
                });
            });
            
            document.querySelectorAll('.freeze-card').forEach(button => {
                button.addEventListener('click', function() {
                    const cardId = this.getAttribute('data-card-id');
                    
                    if (confirm('Are you sure you want to freeze this card?')) {
                        $.ajax({
                            url: 'controller/card_controller.php',
                            type: 'POST',
                            data: {
                                action: 'freeze_card',
                                card_id: cardId
                            },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    showAlert('Card frozen successfully', 'success');
                                    setTimeout(() => {
                                        location.reload();
                                    }, 1500);
                                } else {
                                    showAlert(response.message || 'Failed to freeze card', 'danger');
                                }
                            },
                            error: function() {
                                showAlert('Failed to freeze card', 'danger');
                            }
                        });
                    }
                });
            });
            
            document.querySelectorAll('.manage-card').forEach(button => {
                button.addEventListener('click', function() {
                    const cardId = this.getAttribute('data-card-id');
                    showAlert('Manage card settings for ID: ' + cardId, 'info');
                });
            });
            
            // Update card settings
            document.getElementById('updateCardSettings').addEventListener('click', function() {
                const settings = {
                    online_transactions: document.getElementById('onlineTransactions').checked,
                    international_transactions: document.getElementById('internationalTransactions').checked,
                    atm_withdrawals: document.getElementById('atmWithdrawals').checked,
                    transaction_notifications: document.getElementById('transactionNotifications').checked
                };
                
                // Show loading
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
                
                $.ajax({
                    url: 'controller/card_controller.php',
                    type: 'POST',
                    data: {
                        action: 'update_card_settings',
                        ...settings
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('Card settings updated successfully', 'success');
                        } else {
                            showAlert(response.message || 'Failed to update settings', 'danger');
                        }
                    },
                    error: function() {
                        showAlert('Failed to update settings', 'danger');
                    },
                    complete: function() {
                        document.getElementById('updateCardSettings').innerHTML = '<i class="fas fa-cog me-2"></i>Update Card Settings';
                    }
                });
            });
            
            // Reset modal when closed
            if (cardRequestModal) {
                cardRequestModal.addEventListener('hidden.bs.modal', function() {
                    const submitBtn = document.getElementById('submitCardRequest');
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