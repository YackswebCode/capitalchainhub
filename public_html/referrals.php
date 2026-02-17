<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get database connection
require_once 'config/database.php';
$conn = getConnection();

// First, check if user exists and has referral_code
$stmt = $conn->prepare("SELECT id, username, email, referral_code, referred_by, referral_count, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
$db_user = $result->fetch_assoc();
$stmt->close();

// If user not found in database (shouldn't happen), redirect
if (!$db_user) {
    header('Location: login?session_expired=1');
    exit();
}

// Merge session user with database user (prefer database values)
$user = array_merge($user, $db_user);

// Generate referral code if user doesn't have one
if (empty($user['referral_code'])) {
    $referral_code = generateReferralCode($user['id'], $user['username']);
    
    // Update user with referral code
    $stmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
    $stmt->bind_param("si", $referral_code, $user['id']);
    $stmt->execute();
    $stmt->close();
    
    // Update session and user array
    $_SESSION['referral_code'] = $referral_code;
    $user['referral_code'] = $referral_code;
}

// Function to generate referral code
function generateReferralCode($user_id, $username) {
    $prefix = substr(strtoupper(preg_replace('/[^a-z0-9]/i', '', $username)), 0, 3);
    $suffix = substr(strtoupper(uniqid()), -4);
    return $prefix . $suffix . $user_id;
}

// Fetch user's referral statistics
$stmt = $conn->prepare("
    SELECT 
        u.referral_count as total_referrals,
        (SELECT COUNT(*) FROM users WHERE referred_by = ? AND referral_level = 2) as level2_referrals,
        (SELECT COUNT(*) FROM users WHERE referred_by = ? AND referral_level = 3) as level3_referrals,
        COALESCE(SUM(CASE WHEN rc.status = 'paid' THEN rc.amount ELSE 0 END), 0) as total_earnings,
        COALESCE(SUM(CASE WHEN rc.status = 'pending' THEN rc.amount ELSE 0 END), 0) as pending_earnings,
        COALESCE(SUM(i.amount), 0) as total_investments
    FROM users u
    LEFT JOIN referral_commissions rc ON rc.referrer_id = u.id
    LEFT JOIN investments i ON i.user_id IN (
        SELECT id FROM users WHERE referred_by = ? OR id IN (
            SELECT id FROM users WHERE referred_by IN (SELECT id FROM users WHERE referred_by = ?)
        )
    )
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->bind_param("iiiii", $user['id'], $user['id'], $user['id'], $user['id'], $user['id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch direct referrals
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.username,
        u.email,
        u.created_at as join_date,
        u.referral_level,
        COALESCE(SUM(i.amount), 0) as total_invested,
        COALESCE(SUM(rc.amount), 0) as total_commission
    FROM users u
    LEFT JOIN investments i ON i.user_id = u.id
    LEFT JOIN referral_commissions rc ON rc.referral_id = u.id AND rc.referrer_id = ?
    WHERE u.referred_by = ?
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$stmt->bind_param("ii", $user['id'], $user['id']);
$stmt->execute();
$direct_referrals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch commission history
$stmt = $conn->prepare("
    SELECT 
        rc.*,
        u.username as referral_name,
        u.email as referral_email,
        i.amount as investment_amount
    FROM referral_commissions rc
    LEFT JOIN users u ON u.id = rc.referral_id
    LEFT JOIN investments i ON i.id = rc.investment_id
    WHERE rc.referrer_id = ?
    ORDER BY rc.created_at DESC
    LIMIT 50
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$commission_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();


// Fetch commission rates
$stmt = $conn->prepare("SELECT * FROM referral_settings WHERE is_active = 1 ORDER BY level");
$stmt->execute();
$commission_rates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// For leaderboard - simplified version
$current_month = date('Y-m');
$stmt = $conn->prepare("
    SELECT 
        u.id as user_id,
        u.username,
        u.email,
        COUNT(DISTINCT ur.id) as referral_count,
        COALESCE(SUM(rc.amount), 0) as total_commission
    FROM users u
    LEFT JOIN users ur ON ur.referred_by = u.id
    LEFT JOIN referral_commissions rc ON rc.referrer_id = u.id AND DATE_FORMAT(rc.created_at, '%Y-%m') = ?
    GROUP BY u.id
    ORDER BY total_commission DESC, referral_count DESC
    LIMIT 20
");
$stmt->bind_param("s", $current_month);
$stmt->execute();
$leaderboard = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get user's position on leaderboard
$user_position = 0;
foreach ($leaderboard as $index => $entry) {
    if ($entry['user_id'] == $user['id']) {
        $user_position = $index + 1;
        break;
    }
}

//$conn->close();

// Format numbers
$total_referrals = $stats['total_referrals'] ?? 0;
$total_earnings = number_format($stats['total_earnings'] ?? 0, 2);
$pending_earnings = number_format($stats['pending_earnings'] ?? 0, 2);
$total_investments = number_format($stats['total_investments'] ?? 0, 2);
$level2_referrals = $stats['level2_referrals'] ?? 0;

// Referral link - use HTTPS if available, otherwise HTTP
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'];
$referral_link = $base_url . "/register.php?ref=" . ($user['referral_code'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals - CapitalChainHub</title>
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

        /* Referrals Layout */
        .referrals-container {
            padding: 30px 0;
        }

        /* Stats Cards */
        .stats-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            text-align: center;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.1);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Referral Link Card */
        .referral-link-card {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .referral-link-box {
            background-color: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            display: flex;
            align-items: center;
        }

        .referral-link {
            flex-grow: 1;
            color: var(--text-color);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            padding: 8px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 4px;
        }

        .copy-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .copy-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Commission Structure */
        .commission-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .level-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 15px;
        }

        /* Referrals Table */
        .referrals-table-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .referrals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .referrals-table th {
            text-align: left;
            padding: 15px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            color: var(--primary-color);
            font-weight: 500;
        }

        .referrals-table td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .referrals-table tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }

        .user-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }

     
        .banner-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
        }

        .banner-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
        }

        .banner-preview {
            width: 100%;
            height: 120px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            color: white;
            overflow: hidden;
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

        /* Tabs */
        .referral-tabs {
            display: flex;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .referral-tab {
            padding: 15px 25px;
            background: transparent;
            border: none;
            color: var(--text-color);
            font-weight: 600;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .referral-tab:hover {
            color: var(--primary-color);
        }

        .referral-tab.active {
            color: var(--primary-color);
        }

        .referral-tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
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

        /* Status badges */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .badge-warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .badge-primary {
            background-color: rgba(0, 123, 255, 0.1);
            color: #007bff;
            border: 1px solid rgba(0, 123, 255, 0.3);
        }

        .badge-secondary {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
            border: 1px solid rgba(108, 117, 125, 0.3);
        }

        .badge-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        .badge-info {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
            border: 1px solid rgba(23, 162, 184, 0.3);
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
            
            .stats-number {
                font-size: 2rem;
            }
            
            .referral-link-box {
                flex-direction: column;
                gap: 10px;
            }
            
            .referral-link {
                width: 100%;
                text-align: center;
            }
            
         
            .referral-tab {
                padding: 10px 15px;
                font-size: 14px;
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
                    <!-- Alert Message -->
                    <div class="alert-message" id="alertMessage"></div>
                    
                    <div class="row mb-4">
                        <div class="col">
                            <h2 class="glow-text">Referral Program</h2>
                            <p class="">Invite friends and earn commissions on their investments</p>
                        </div>
                    </div>
                    
                    <!-- Stats Row -->
                    <div class="row mb-4">
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo $total_referrals; ?></div>
                                <small class="">Total Referrals</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo $total_earnings; ?></div>
                                <small class="">Total Earnings</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number">$<?php echo $total_investments; ?></div>
                                <small class="">Referral Investments</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo $level2_referrals; ?></div>
                                <small class="">Level 2 Referrals</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Referral Link Card -->
                    <div class="referral-link-card">
                        <h4 class="mb-3">Your Unique Referral Link</h4>
                        <p class="">Share this link with friends and earn <?php echo $commission_rates[0]['commission_rate'] ?? 5; ?>% commission on their first deposit</p>
                        
                        <div class="referral-link-box">
                            <div class="referral-link" id="referralLink"><?php echo htmlspecialchars($referral_link); ?></div>
                            <button class="copy-btn" id="copyLink">
                                <i class="fas fa-copy me-2"></i>Copy Link
                            </button>
                        </div>
                        
                        <div class="row mt-4">
                            <?php foreach ($commission_rates as $rate): ?>
                                <div class="col-md-4">
                                    <div class="d-flex align-items-center">
                                        <div class="level-badge"><?php echo $rate['level']; ?></div>
                                        <div>
                                            <h5 class="mb-1">Level <?php echo $rate['level']; ?> Commission</h5>
                                            <p class=" mb-0"><?php echo $rate['commission_rate']; ?>% on <?php echo $rate['description']; ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Tabs -->
                    <div class="referral-tabs">
                        <button class="referral-tab active" data-tab="referrals">My Referrals</button>
                        <button class="referral-tab" data-tab="commissions">Commission History</button>
                        <button class="referral-tab" data-tab="leaderboard">Leaderboard</button>
                    </div>
                    
                    <!-- My Referrals Tab -->
                    <div class="tab-content active" id="referrals-tab">
                        <div class="commission-card">
                            <h4 class="mb-4">Multi-Level Referral Structure</h4>
                            
                            <div class="row mb-4">
                                <?php foreach ($commission_rates as $rate): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="banner-card">
                                            <div class="banner-preview" style="background: linear-gradient(135deg, 
                                                <?php echo $rate['level'] == 1 ? 'var(--primary-color)' : ($rate['level'] == 2 ? 'var(--secondary-color)' : 'var(--accent-color)'); ?>, 
                                                <?php echo $rate['level'] == 1 ? 'rgba(0, 212, 255, 0.7)' : ($rate['level'] == 2 ? 'rgba(119, 0, 255, 0.7)' : 'rgba(255, 0, 204, 0.7)'); ?>);">
                                                Level <?php echo $rate['level']; ?>
                                            </div>
                                            <h5><?php echo $rate['description']; ?></h5>
                                            <p class=""><?php 
                                                if ($rate['level'] == 1) echo 'People who sign up using your link';
                                                elseif ($rate['level'] == 2) echo 'People referred by your referrals';
                                                else echo 'People referred by Level 2 referrals';
                                            ?></p>
                                            <div class="stats-number"><?php echo $rate['commission_rate']; ?>%</div>
                                            <small class="">Commission Rate</small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php 
                            // Calculate progress to next milestone (5 referrals)
                            $next_milestone = 5;
                            $progress = min(100, ($total_referrals / $next_milestone) * 100);
                            ?>
                            <div class="progress-crypto">
                                <div class="progress-bar-crypto" style="width: <?php echo $progress; ?>%;"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <small>Next Bonus: $50 (at <?php echo $next_milestone; ?> referrals)</small>
                                <small><?php echo number_format($progress, 1); ?>% to target</small>
                            </div>
                            <p class=" mt-2">Earn a $50 bonus when you refer <?php echo $next_milestone; ?> active investors</p>
                        </div>
                        
                        <div class="referrals-table-container">
                            <h4 class="mb-4">Your Referral Network</h4>
                            
                            <?php if (empty($direct_referrals)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                    <h4 class="mb-3">No Referrals Yet</h4>
                                    <p class="">Start sharing your referral link to earn commissions!</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="referrals-table">
                                        <thead>
                                            <tr>
                                                <th>Referral</th>
                                                <th>Join Date</th>
                                                <th>Status</th>
                                                <th>Level</th>
                                                <th>Total Invested</th>
                                                <th>Your Commission</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($direct_referrals as $referral): ?>
                                                <?php 
                                                $join_date = date('M d, Y', strtotime($referral['join_date']));
                                                $status = $referral['total_invested'] > 0 ? 'Active' : 'Pending';
                                                $status_class = $referral['total_invested'] > 0 ? 'badge-success' : 'badge-warning';
                                                $level_class = $referral['referral_level'] == 1 ? 'badge-primary' : ($referral['referral_level'] == 2 ? 'badge-secondary' : 'badge-info');
                                                ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar-small">
                                                                <i class="fas fa-user"></i>
                                                            </div>
                                                            <div>
                                                                <div><?php echo htmlspecialchars($referral['username']); ?></div>
                                                                <small class=""><?php echo htmlspecialchars($referral['email']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $join_date; ?></td>
                                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                                    <td><span class="badge <?php echo $level_class; ?>">Level <?php echo $referral['referral_level']; ?></span></td>
                                                    <td>$<?php echo number_format($referral['total_invested'], 2); ?></td>
                                                    <td class="text-success">$<?php echo number_format($referral['total_commission'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Commission History Tab -->
                    <div class="tab-content" id="commissions-tab">
                        <div class="referrals-table-container">
                            <h4 class="mb-4">Commission History</h4>
                            
                            <?php if (empty($commission_history)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-money-bill-wave fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                    <h4 class="mb-3">No Commissions Yet</h4>
                                    <p class="">Commissions will appear here when your referrals make investments.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="referrals-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Description</th>
                                                <th>Referral</th>
                                                <th>Level</th>
                                                <th>Investment</th>
                                                <th>Commission</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($commission_history as $commission): ?>
                                                <?php 
                                                $date = date('M d, Y', strtotime($commission['created_at']));
                                                $status_class = $commission['status'] == 'paid' ? 'badge-success' : 
                                                              ($commission['status'] == 'pending' ? 'badge-warning' : 'badge-danger');
                                                $status_text = ucfirst($commission['status']);
                                                $description = $commission['description'] ?: 'Investment Commission';
                                                ?>
                                                <tr>
                                                    <td><?php echo $date; ?></td>
                                                    <td><?php echo htmlspecialchars($description); ?></td>
                                                    <td><?php echo htmlspecialchars($commission['referral_name'] ?: 'N/A'); ?></td>
                                                    <td><span class="badge badge-primary">Level <?php echo $commission['level']; ?></span></td>
                                                    <td>$<?php echo number_format($commission['investment_amount'] ?? 0, 2); ?></td>
                                                    <td class="text-success">$<?php echo number_format($commission['amount'], 2); ?></td>
                                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <div class="stats-card">
                                            <div class="stats-number">$<?php echo $total_earnings; ?></div>
                                            <small class="">Total Commissions Earned</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="stats-card">
                                            <div class="stats-number">$<?php echo $pending_earnings; ?></div>
                                            <small class="">Pending Commissions</small>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                   
                    
                    <!-- Leaderboard Tab -->
                    <div class="tab-content" id="leaderboard-tab">
                        <div class="referrals-table-container">
                            <h4 class="mb-4">Top Referrers This Month</h4>
                            
                            <?php if (empty($leaderboard)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-trophy fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                    <h4 class="mb-3">Leaderboard Empty</h4>
                                    <p class="">No referral activity this month yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="referrals-table">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>User</th>
                                                <th>Referrals</th>
                                                <th>Total Commission</th>
                                                <th>Tier</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($leaderboard as $index => $entry): ?>
                                                <?php 
                                                $rank_class = '';
                                                if ($index == 0) {
                                                    $rank_class = 'background: linear-gradient(135deg, #FFD700, #FFA500);';
                                                    $badge_text = '<i class="fas fa-crown"></i>';
                                                } elseif ($index == 1) {
                                                    $rank_class = 'background: linear-gradient(135deg, #C0C0C0, #808080);';
                                                    $badge_text = '2';
                                                } elseif ($index == 2) {
                                                    $rank_class = 'background: linear-gradient(135deg, #CD7F32, #8B4513);';
                                                    $badge_text = '3';
                                                } else {
                                                    $badge_text = $index + 1;
                                                }
                                                
                                                $tier_class = '';
                                                $tier_text = 'Member'; // Default
                                                switch($entry['total_commission']) {
                                                    case $entry['total_commission'] >= 1000: $tier_class = 'badge-warning'; $tier_text = 'Platinum'; break;
                                                    case $entry['total_commission'] >= 500: $tier_class = 'badge-secondary'; $tier_text = 'Gold'; break;
                                                    case $entry['total_commission'] >= 250: $tier_class = 'badge-danger'; $tier_text = 'Silver'; break;
                                                    case $entry['total_commission'] >= 100: $tier_class = 'badge-info'; $tier_text = 'Bronze'; break;
                                                    default: $tier_class = 'badge-primary'; $tier_text = 'Member';
                                                }
                                                
                                                $is_current_user = $entry['user_id'] == $user['id'];
                                                $row_class = $is_current_user ? 'bg-primary bg-opacity-10' : '';
                                                ?>
                                                <tr class="<?php echo $row_class; ?>">
                                                    <td>
                                                        <div class="level-badge" style="<?php echo $rank_class; ?>">
                                                            <?php echo $badge_text; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar-small">
                                                                <i class="fas fa-user"></i>
                                                            </div>
                                                            <div>
                                                                <div><?php echo htmlspecialchars($entry['username']); ?> <?php if ($is_current_user) echo '<small class="text-primary">(You)</small>'; ?></div>
                                                                <small class=""><?php //echo htmlspecialchars($entry['email']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $entry['referral_count']; ?></td>
                                                    <td class="text-success">$<?php echo number_format($entry['total_commission'], 2); ?></td>
                                                    <td><span class="badge <?php echo $tier_class; ?>"><?php echo $tier_text; ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <?php if ($user_position > 0): ?>
                                    <div class="alert alert-info mt-4">
                                        <i class="fas fa-trophy me-2"></i>
                                        <strong>Your Rank: #<?php echo $user_position; ?></strong> 
                                        <?php if ($user_position <= 3): ?>
                                            Congratulations! You're in the top 3! Keep it up to win monthly bonuses.
                                        <?php else: ?>
                                            You're doing great! Keep referring to climb the leaderboard.
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="alert alert-info mt-2">
                                    <i class="fas fa-gift me-2"></i>
                                    <strong>Monthly Rewards:</strong> Top 3 referrers receive bonus rewards: 1st place - $500, 2nd place - $300, 3rd place - $150.
                                </div>
                            <?php endif; ?>
                        </div>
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
            
            // Copy referral link
            const copyBtn = document.getElementById('copyLink');
            const referralLink = document.getElementById('referralLink');
            
            if (copyBtn && referralLink) {
                copyBtn.addEventListener('click', function() {
                    // Use Clipboard API if available
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(referralLink.textContent)
                            .then(() => {
                                showAlert('Referral link copied to clipboard!', 'success');
                                // Change button text temporarily
                                const originalText = this.innerHTML;
                                this.innerHTML = '<i class="fas fa-check me-2"></i>Copied!';
                                
                                setTimeout(() => {
                                    this.innerHTML = originalText;
                                }, 2000);
                            })
                            .catch(err => {
                                console.error('Failed to copy: ', err);
                                fallbackCopy();
                            });
                    } else {
                        fallbackCopy();
                    }
                    
                    function fallbackCopy() {
                        // Create a temporary input element
                        const tempInput = document.createElement('input');
                        tempInput.value = referralLink.textContent;
                        document.body.appendChild(tempInput);
                        
                        // Select and copy the text
                        tempInput.select();
                        tempInput.setSelectionRange(0, 99999); // For mobile devices
                        
                        try {
                            document.execCommand('copy');
                            showAlert('Referral link copied to clipboard!', 'success');
                            
                            // Change button text temporarily
                            const originalText = copyBtn.innerHTML;
                            copyBtn.innerHTML = '<i class="fas fa-check me-2"></i>Copied!';
                            
                            setTimeout(() => {
                                copyBtn.innerHTML = originalText;
                            }, 2000);
                        } catch (err) {
                            console.error('Fallback copy failed: ', err);
                            showAlert('Failed to copy link. Please copy manually.', 'danger');
                        }
                        
                        // Remove the temporary input
                        document.body.removeChild(tempInput);
                    }
                });
            }
            
            // Tab switching
            const tabs = document.querySelectorAll('.referral-tab');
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
                    const content = document.getElementById(`${tabId}-tab`);
                    if (content) {
                        content.classList.add('active');
                    }
                });
            });
            
        
            // Social media sharing
            document.querySelectorAll('.share-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const platform = this.getAttribute('data-platform');
                    const message = `Join me on CapitalChainHub - the leading crypto and real estate investment platform! Earn up to 30% ROI. Use my referral link: ${referralLink.textContent}`;
                    
                    let shareUrl = '';
                    switch(platform) {
                        case 'twitter':
                            shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(message)}`;
                            break;
                        case 'facebook':
                            shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(referralLink.textContent)}`;
                            break;
                        case 'linkedin':
                            shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(referralLink.textContent)}`;
                            break;
                        case 'telegram':
                            shareUrl = `https://t.me/share/url?url=${encodeURIComponent(referralLink.textContent)}&text=${encodeURIComponent('Join me on CapitalChainHub!')}`;
                            break;
                    }
                    
                    if (shareUrl) {
                        window.open(shareUrl, '_blank', 'width=600,height=400');
                    }
                });
            });
        });
    </script>
</body>
</html>