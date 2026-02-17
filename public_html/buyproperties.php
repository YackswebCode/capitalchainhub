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

// Get user's balance from users table (not wallets)
$stmt = $conn->prepare("SELECT user_balance, profit_balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$user_balance = $result->fetch_assoc();
$deposit_balance = number_format($user_balance['user_balance'] ?? 0, 2);
$profit_balance = number_format($user_balance['profit_balance'] ?? 0, 2);
$stmt->close();

// Fetch user's investments with profit calculation - UPDATED to get investment_type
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
    $my_investments[] = $row;
}
$stmt->close();

//$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Properties - CapitalChainHub</title>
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
            --bg-light: #f4f7f6;
            --text-dark: #333;
            --card-shadow: 0 10px 20px rgba(0,0,0,0.1);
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
        }

        @media (min-width: 769px) {
            .sidebar-col {
                position: sticky;
                top: 20px;
                height: fit-content;
            }
        }









        .country-section { margin-bottom: 60px; }
        .section-title {
            border-left: 5px solid var(--accent-color);
            padding-left: 15px;
            margin-bottom: 30px;
            color: var(--primary-color);
        }

        /* Responsive Grid */
        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        /* Property Card Styling */
        .card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-10px);
        }

        .card-img {
            width: 100%;
            height: 220px;
            object-fit: cover;
        }

        .card-content {
            padding: 20px;
        }

        .price {
            font-size: 1.4rem;
            font-weight: bold;
            color: var(--accent-color);
            margin-bottom: 5px;
        }

        .location {
            color: #777;
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .buy-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: background 0.3s;
        }

        .buy-btn:hover {
            background-color: var(--accent-color);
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
                            <h1>Buy Properties</h1>
                            <p class="lead">We don't just sell houses, we sell homes and we don't just sell properties we sell businesses that thrive. Buy from a fully registered estate company with properties across the globe, you can count on us!</p>
                        </div>
                    </div>
    
                    <!-- Investment Tabs -->
                  <!--   <div class="investment-tabs">
                        <button class="investment-tab active" data-tab="all-plans">All Plans</button>
                        <button class="investment-tab" data-tab="my-investments">My Investments</button>
                    </div> -->

                    <section class="country-section">
                        <h2 class="section-title">United States</h2>
                        <div class="property-grid">
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1568605114967-8130f3a36994?auto=format&fit=crop&w=500&q=80" alt="Modern NYC Loft" class="card-img">
                                <div class="card-content">
                                    <div class="price">$200,000</div>
                                    <div class="location">Financial District, New York City</div>
                                    <p style="color: #ff00cc;">This home is listed for $200,000 with a minimun monthly deposit of $3,000 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=500&q=80" alt="LA Villa" class="card-img">
                                <div class="card-content">
                                    <div class="price">$1,600,000</div>
                                    <div class="location">Beverly Hills, Los Angeles</div>
                                    <p style="color: #ff00cc;">This home is listed for $1,600,000 with a minimun monthly deposit of $24,170 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/vanna-phon-oIhQUd5TDys-unsplash.jpg" alt="Chicago Condo" class="card-img">
                                <div class="card-content">
                                    <div class="price">$700,000</div>
                                    <div class="location">Filling Station, 640 N Wells St, Chicago, IL 60654, USA</div>
                                    <p style="color: #ff00cc;">This property is listed for $700,000 with a minimun monthly deposit of $8,500 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1605276374104-dee2a0ed3cd6?auto=format&fit=crop&w=500&q=80" alt="Chicago Condo" class="card-img">
                                <div class="card-content">
                                    <div class="price">$500,000</div>
                                    <div class="location">Lincoln Park, Chicago</div>
                                    <p style="color: #ff00cc;">This home is listed for $500,000 with a minimun monthly deposit of $7,500 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1575517111478-7f6afd0973db?auto=format&fit=crop&w=500&q=80" alt="Houston Estate" class="card-img">
                                <div class="card-content">
                                    <div class="price">$800,000</div>
                                    <div class="location">The Heights, Houston</div>
                                    <p style="color: #ff00cc;">This home is listed for $800,000 with a minimun monthly deposit of $12,085 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=500&q=80" alt="Miami Penthouse" class="card-img">
                                <div class="card-content">
                                    <div class="price">$1,200,000</div>
                                    <div class="location">Brickell, Miami</div>
                                    <p style="color: #ff00cc;">This home is listed for $1,200,000 with a minimun monthly deposit of $18,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/alex-reynolds--t6ihNradj8-unsplash.jpg" alt="Miami Penthouse" class="card-img">
                                <div class="card-content">
                                    <div class="price">$1,700,000/plot</div>
                                    <div class="location">Land, 201 Yale Ave N, Seattle, WA 98109, USA</div>
                                    <p style="color: #ff00cc;">This property is listed for $1,700,000 with a minimun monthly deposit of $20,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                        </div>
                    </section>




                    <section class="country-section">
                        <h2 class="section-title">United Kingdom</h2>
                        <div class="property-grid">
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=80" alt="Exclusive London Residence" class="card-img">
                                <div class="card-content">
                                    <div class="price">$1,200,000</div>
                                    <div class="location">Kensington, London</div>
                                    <p style="color: #ff00cc;">This home is listed for $1,200,000 with a minimun monthly deposit of $18,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1583608205776-bfd35f0d9f83?auto=format&fit=crop&w=500&q=80" alt="Manchester Townhouse" class="card-img">
                                <div class="card-content">
                                    <div class="price">$485,000</div>
                                    <div class="location">Didsbury, Manchester</div>
                                    <p style="color: #ff00cc;">This home is listed for $485,000 with a minimun monthly deposit of $7,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1558036117-15d82a90b9b1?auto=format&fit=crop&w=500&q=80" alt="Edinburgh Classic" class="card-img">
                                <div class="card-content">
                                    <div class="price">$510,000</div>
                                    <div class="location">New Town, Edinburgh</div>
                                    <p style="color: #ff00cc;">This home is listed for $510,000 with a minimun monthly deposit of $7,200 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/gas-station-2237497_1280.jpg" alt="Bristol Cottage" class="card-img">
                                <div class="card-content">
                                    <div class="price">$1,100,000</div>
                                    <div class="location">Filling Station, 372 Old St, London EC1V 9LT, United Kingdom</div>
                                    <p style="color: #ff00cc;">This property is listed for $1,100,000 with a minimun monthly deposit of $19,000 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1549517045-bc93de075e53?auto=format&fit=crop&w=500&q=80" alt="Birmingham Loft" class="card-img">
                                <div class="card-content">
                                    <div class="price">$325,000</div>
                                    <div class="location">Jewellery Quarter, Birmingham</div>
                                    <p style="color: #ff00cc;">This home is listed for $325,000 with a minimun monthly deposit of $6,599 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/caleb-minear-Kcs5MzjsBE8-unsplash.jpg" alt="Bristol Cottage" class="card-img">
                                <div class="card-content">
                                    <div class="price">$900,000/plot</div>
                                    <div class="location">Land, 121-125 Queensferry Rd, Edinburgh EH4 3HL, United Kingdom</div>
                                    <p style="color: #ff00cc;">This property is listed for $900,000 with a minimun monthly deposit of $17,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                        </div>
                    </section>


                    


                    <section class="country-section">
                        <h2 class="section-title">South Africa</h2>
                        <div class="property-grid">
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1200&q=80" alt="Cape Town Villa" class="card-img">
                                <div class="card-content">
                                    <div class="price">$780,000</div>
                                    <div class="location">Camps Bay, Cape Town</div>
                                    <p style="color: #ff00cc;">This home is listed for $780,000 with a minimun monthly deposit of $15,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1570129477492-45c003edd2be?auto=format&fit=crop&w=500&q=80" alt="Joburg Modern" class="card-img">
                                <div class="card-content">
                                    <div class="price">$245,000</div>
                                    <div class="location">Sandton, Johannesburg</div>
                                    <p style="color: #ff00cc;">This home is listed for $245,000 with a minimun monthly deposit of $5,000 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/independent-contractor-2825254_1280.jpg" alt="Durban Beachfront" class="card-img">
                                <div class="card-content">
                                    <div class="price">$195,000</div>
                                    <div class="location">Filling Station, 1 Orange St, Gardens, Cape Town, 8001, South Africa</div>
                                    <p style="color: #ff00cc;">This property is listed for $195,000 with a minimun monthly deposit of $5,099 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1564013799919-ab600027ffc6?auto=format&fit=crop&w=500&q=80" alt="Pretoria Estate" class="card-img">
                                <div class="card-content">
                                    <div class="price">$210,000</div>
                                    <div class="location">Waterkloof, Pretoria</div>
                                    <p style="color: #ff00cc;">This home is listed for $210,000 with a minimun monthly deposit of $6,000 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <div class="card">
                                <img src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=500&q=80" alt="Knysna Retreat" class="card-img">
                                <div class="card-content">
                                    <div class="price">$315,000</div>
                                    <div class="location">The Heads, Knysna</div>
                                    <p style="color: #ff00cc;">This home is listed for $315,000 with a minimun monthly deposit of $6,500 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                            <!-- it -->
                            <div class="card">
                                <img src="https://capitalchainhub.pro/assets/images/manuel-keller-MI3puee8CIg-unsplash.jpg" alt="Knysna Retreat" class="card-img">
                                <div class="card-content">
                                    <div class="price">$20,000/plot</div>
                                    <div class="location">Land, Cnr Rivonia Rd & Grayston Dr, Sandton, Johannesburg, 2196, South Africa</div>
                                    <p style="color: #ff00cc;">This property is listed for $20,000 with a minimun monthly deposit of $5,000 within 5 years.</p>
                                    <a href="mailto:finance@capitalchainhub.pro" class="buy-btn">Buy Now</a>
                                </div>
                            </div>
                        </div>
                    </section>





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
            
            // Tab switching functionality
            const tabs = document.querySelectorAll('.investment-tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    tab.classList.add('active');
                    
                    // Show corresponding content
                    const tabId = tab.getAttribute('data-tab');
                    document.getElementById(`${tabId}-tab`).classList.add('active');
                });
            });
            
            // Modal event listener for when modal is shown
            const investModal = document.getElementById('investModal');
            if (investModal) {
                investModal.addEventListener('show.bs.modal', function(event) {
                    // Get the button that triggered the modal
                    const button = event.relatedTarget;
                    
                    // Get plan details from button data attributes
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
                        
                        // Set modal title and summary
                        document.getElementById('modalPlanTitle').textContent = `Invest in ${selectedPlan.name}`;
                        document.getElementById('summaryPlan').textContent = selectedPlan.name;
                        document.getElementById('summaryDuration').textContent = `${selectedPlan.duration} Days`;
                        document.getElementById('summaryDailyROI').textContent = `${selectedPlan.daily_roi.toFixed(3)}%`;
                        document.getElementById('summaryTotalROI').textContent = `${selectedPlan.roi.toFixed(2)}%`;
                        
                        // Set investment type display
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
                        
                        // Set amount range
                        const investmentAmount = document.getElementById('investmentAmount');
                        investmentAmount.min = selectedPlan.min_amount;
                        investmentAmount.max = selectedPlan.max_amount;
                        investmentAmount.value = selectedPlan.min_amount;
                        document.getElementById('amountRange').textContent = `Minimum: $${selectedPlan.min_amount.toFixed(2)}, Maximum: $${selectedPlan.max_amount.toFixed(2)}`;
                        
                        // Set hidden fields
                        document.getElementById('selectedPlanId').value = selectedPlan.id;
                        document.getElementById('selectedPlanName').value = selectedPlan.name;
                        document.getElementById('selectedPlanDuration').value = selectedPlan.duration;
                        document.getElementById('selectedPlanRoi').value = selectedPlan.roi;
                        document.getElementById('selectedPlanType').value = selectedPlan.investment_type;
                        
                        // Calculate initial return
                        calculateReturn();
                    }
                });
            }
            
            // Calculate return when amount changes
            const investmentAmountInput = document.getElementById('investmentAmount');
            if (investmentAmountInput) {
                investmentAmountInput.addEventListener('input', calculateReturn);
            }
            
            function calculateReturn() {
                if (!selectedPlan) return;
                
                const investmentAmount = document.getElementById('investmentAmount');
                if (!investmentAmount) return;
                
                const amount = parseFloat(investmentAmount.value) || 0;
                
                // Validate amount range
                if (amount < selectedPlan.min_amount) {
                    investmentAmount.classList.add('is-invalid');
                    return;
                } else if (amount > selectedPlan.max_amount) {
                    investmentAmount.classList.add('is-invalid');
                    return;
                } else {
                    investmentAmount.classList.remove('is-invalid');
                }
                
                // Calculate profit
                const totalProfit = amount * (selectedPlan.roi / 100);
                const dailyProfit = totalProfit / selectedPlan.duration;
                const total = amount + totalProfit;
                
                // Update display
                const estimatedReturn = document.getElementById('estimatedReturn');
                const principalAmount = document.getElementById('principalAmount');
                const profitAmount = document.getElementById('profitAmount');
                const dailyProfitElement = document.getElementById('summaryDailyProfit');
                
                if (estimatedReturn) estimatedReturn.textContent = `$${total.toFixed(2)}`;
                if (principalAmount) principalAmount.textContent = `$${amount.toFixed(2)}`;
                if (profitAmount) profitAmount.textContent = `$${totalProfit.toFixed(2)}`;
                if (dailyProfitElement) dailyProfitElement.textContent = `$${dailyProfit.toFixed(2)}`;
            }
            
            // Confirm investment
            const confirmInvestmentBtn = document.getElementById('confirmInvestment');
            if (confirmInvestmentBtn) {
                confirmInvestmentBtn.addEventListener('click', function() {
                    if (!selectedPlan) {
                        showAlert('Please select an investment plan first', 'danger');
                        return;
                    }
                    
                    const investmentAmount = document.getElementById('investmentAmount');
                    
                    if (!investmentAmount) {
                        showAlert('Form elements not found', 'danger');
                        return;
                    }
                    
                    const amount = parseFloat(investmentAmount.value) || 0;
                    
                    // Validate amount
                    if (amount < selectedPlan.min_amount || amount > selectedPlan.max_amount) {
                        showAlert(`Amount must be between $${selectedPlan.min_amount.toFixed(2)} and $${selectedPlan.max_amount.toFixed(2)}`, 'danger');
                        return;
                    }
                    
                    // Check user balance
                    if (amount > userBalance) {
                        showAlert(`Insufficient funds in your account balance. You have $${userBalance.toFixed(2)} available.`, 'danger');
                        return;
                    }
                    
                    // Show loading state
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                    this.disabled = true;
                    
                    // Prepare data
                    const formData = {
                        action: 'create_investment',
                        user_id: '<?php echo $user["id"]; ?>',
                        plan_id: selectedPlan.id,
                        plan_name: selectedPlan.name,
                        investment_type: selectedPlan.investment_type,
                        amount: amount,
                        duration: selectedPlan.duration,
                        roi_percentage: selectedPlan.roi,
                        compound_option: document.getElementById('compoundSelection').value
                    };
                    
                    // Calculate profits for backend
                    const totalProfit = amount * (selectedPlan.roi / 100);
                    const dailyProfit = totalProfit / selectedPlan.duration;
                    formData.total_profit = totalProfit;
                    formData.daily_profit = dailyProfit;
                    
                    // Send AJAX request
                    $.ajax({
                        url: 'controller/investment_controller.php',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            console.log('Investment Response:', response);
                            
                            if (response.success) {
                                showAlert(response.message, 'success');
                                
                                // Update user balance
                                userBalance -= amount;
                                
                                // Update balance display
                                const balanceAlert = document.querySelector('.alert-info strong');
                                if (balanceAlert) {
                                    balanceAlert.textContent = `$${userBalance.toFixed(2)}`;
                                }
                                
                                // Close modal
                                const modal = bootstrap.Modal.getInstance(document.getElementById('investModal'));
                                if (modal) {
                                    modal.hide();
                                }
                                
                                // Reset form
                                document.getElementById('investmentForm').reset();
                                selectedPlan = null;
                                
                                // Refresh page after delay
                                setTimeout(() => {
                                    location.reload();
                                }, 1500);
                            } else {
                                showAlert(response.message || 'Failed to create investment', 'danger');
                            }
                            
                            // Reset button
                            confirmInvestmentBtn.innerHTML = originalText;
                            confirmInvestmentBtn.disabled = false;
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', {
                                status: xhr.status,
                                statusText: xhr.statusText,
                                responseText: xhr.responseText,
                                error: error
                            });
                            
                            let errorMessage = 'An error occurred. Please try again.';
                            
                            try {
                                const response = JSON.parse(xhr.responseText);
                                if (response && response.message) {
                                    errorMessage = response.message;
                                }
                            } catch (e) {
                                console.error('Raw response:', xhr.responseText.substring(0, 500));
                            }
                            
                            showAlert(errorMessage, 'danger');
                            confirmInvestmentBtn.innerHTML = originalText;
                            confirmInvestmentBtn.disabled = false;
                        }
                    });
                });
            }
            
            // Reset modal when closed
            if (investModal) {
                investModal.addEventListener('hidden.bs.modal', function() {
                    const confirmInvestmentBtn = document.getElementById('confirmInvestment');
                    if (confirmInvestmentBtn) {
                        confirmInvestmentBtn.innerHTML = 'Confirm Investment';
                        confirmInvestmentBtn.disabled = false;
                    }
                    selectedPlan = null;
                    const investmentForm = document.getElementById('investmentForm');
                    if (investmentForm) {
                        investmentForm.reset();
                    }
                });
            }
        });
        
        function switchToAllPlans() {
            // Switch to all plans tab
            const tabs = document.querySelectorAll('.investment-tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            const allPlansTab = document.querySelector('.investment-tab[data-tab="all-plans"]');
            const allPlansContent = document.getElementById('all-plans-tab');
            
            if (allPlansTab) allPlansTab.classList.add('active');
            if (allPlansContent) allPlansContent.classList.add('active');
        }
        
        function viewInvestmentDetails(investmentId) {
            // In real implementation, this would open a modal with investment details
            showAlert('Viewing investment details for ID: ' + investmentId, 'info');
        }
        
        function claimProfit(investmentId, availableProfit) {
            if (availableProfit <= 0) {
                showAlert('No profit available to claim yet.', 'warning');
                return;
            }
            
            if (!confirm(`Are you sure you want to claim $${availableProfit.toFixed(2)} profit?`)) {
                return;
            }
            
            // Show loading state
            const claimBtn = event.target;
            const originalText = claimBtn.innerHTML;
            claimBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Claiming...';
            claimBtn.disabled = true;
            
            // Prepare data
            const formData = {
                action: 'claim_profit',
                investment_id: investmentId,
                amount: availableProfit
            };
            
            // Send AJAX request
            $.ajax({
                url: 'controller/investment_controller.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    console.log('Claim Profit Response:', response);
                    
                    if (response.success) {
                        showAlert(response.message, 'success');
                        
                        // Refresh page after delay to update balances
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(response.message || 'Failed to claim profit', 'danger');
                        claimBtn.innerHTML = originalText;
                        claimBtn.disabled = false;
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText,
                        error: error
                    });
                    
                    let errorMessage = 'An error occurred. Please try again.';
                    
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response && response.message) {
                            errorMessage = response.message;
                        }
                    } catch (e) {
                        console.error('Raw response:', xhr.responseText.substring(0, 500));
                    }
                    
                    showAlert(errorMessage, 'danger');
                    claimBtn.innerHTML = originalText;
                    claimBtn.disabled = false;
                }
            });
        }
        
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alertMessage');
            if (!alertDiv) {
                // Create temporary alert if modal is closed
                const tempAlert = document.createElement('div');
                tempAlert.className = `alert-message alert-${type}`;
                tempAlert.style.cssText = 'position: fixed; top: 100px; right: 20px; z-index: 9999; max-width: 300px;';
                tempAlert.textContent = message;
                document.body.appendChild(tempAlert);
                
                // Auto hide after 5 seconds
                setTimeout(() => {
                    tempAlert.remove();
                }, 5000);
                return;
            }
            
            alertDiv.textContent = message;
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.style.display = 'block';
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                alertDiv.style.display = 'none';
            }, 5000);
            
            // Scroll to alert
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
</body>
</html>