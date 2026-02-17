<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get database connection
require_once 'config/database.php';
$conn = getConnection();

// Fetch complete user information from database
$stmt = $conn->prepare("
    SELECT id, first_name, last_name, email, phone, country, currency, 
           username, status, created_at,
           last_login, referral_code, referral_level, referral_count,
           credit_score, total_loans, active_loans, loan_limit,
           total_cards, active_cards, card_limit, updated_at
    FROM users WHERE id = ?
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$db_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Merge user data
if ($db_user) {
    $user = array_merge($user, $db_user);
}

// Fetch KYC information
$stmt = $conn->prepare("
    SELECT * FROM user_kyc WHERE user_id = ?
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$kyc_result = $stmt->get_result();
$kyc = $kyc_result->fetch_assoc();
$stmt->close();

// If no KYC record exists, create one
if (!$kyc) {
    $stmt = $conn->prepare("
        INSERT INTO user_kyc (user_id, kyc_status) VALUES (?, 'not_submitted')
    ");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $stmt->close();
    
    // Refetch KYC
    $stmt = $conn->prepare("SELECT * FROM user_kyc WHERE user_id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $kyc_result = $stmt->get_result();
    $kyc = $kyc_result->fetch_assoc();
    $stmt->close();
}

// Get available currencies (static list)
$available_currencies = [
    // Major Fiat
    'USD' => ['symbol' => '$',  'name' => 'US Dollar'],
    'EUR' => ['symbol' => '€',  'name' => 'Euro'],
    'GBP' => ['symbol' => '£',  'name' => 'British Pound'],
    'AUD' => ['symbol' => '$',  'name' => 'Australian Dollar'],
    'CAD' => ['symbol' => '$',  'name' => 'Canadian Dollar'],
    'CNY' => ['symbol' => '¥',  'name' => 'Chinese Yuan'],
    'INR' => ['symbol' => '₹',  'name' => 'Indian Rupee'],
    'BRL' => ['symbol' => 'R$', 'name' => 'Brazilian Real'],
    'ILS' => ['symbol' => '₪',  'name' => 'Israeli Shekel'],
    'PKR' => ['symbol' => '₨',  'name' => 'Pakistani Rupee'],
    'BDT' => ['symbol' => '৳',  'name' => 'Bangladeshi Taka'],
    'IRR' => ['symbol' => '﷼',  'name' => 'Iranian Rial'],

    // Africa
    'ZAR' => ['symbol' => 'R',   'name' => 'South African Rand'],
    'BWP' => ['symbol' => 'P',   'name' => 'Botswana Pula'],
    'ZMW' => ['symbol' => 'K',   'name' => 'Zambian Kwacha'],
    'LSL' => ['symbol' => 'L',   'name' => 'Lesotho Loti'],
    'ZiG' => ['symbol' => 'ZiG', 'name' => 'Zimbabwe Gold'],

    // Latin America
    'MXN' => ['symbol' => '$',  'name' => 'Mexican Peso'],
    'PEN' => ['symbol' => 'S/', 'name' => 'Peruvian Sol'],
    'HNL' => ['symbol' => 'L',  'name' => 'Honduran Lempira'],
    'VED' => ['symbol' => 'Bs.', 'name' => 'Venezuelan Digital Bolívar'],

    // Crypto
    'BTC'  => ['symbol' => '₿', 'name' => 'Bitcoin'],
    'ETH'  => ['symbol' => 'Ξ', 'name' => 'Ethereum'],
    'USDT' => ['symbol' => '$', 'name' => 'Tether'],
    'USDC' => ['symbol' => '$', 'name' => 'USD Coin'],
];

// Get available countries (static list)
$available_countries = [
    'US' => 'United States',
    'UK' => 'United Kingdom',
    'CA' => 'Canada',
    'AU' => 'Australia',
    'ZA' => 'South Africa',
    'NG' => 'Nigeria',
    'GH' => 'Ghana',
    'KE' => 'Kenya',
    'IN' => 'India',
    'CN' => 'China',
    'JP' => 'Japan',
    'DE' => 'Germany',
    'FR' => 'France',
    'IT' => 'Italy',
    'ES' => 'Spain',
    'BR' => 'Brazil',
    'MX' => 'Mexico',
    'RU' => 'Russia',
    'AE' => 'United Arab Emirates',
];

// Document types
$document_types = [
    'passport' => 'Passport',
    'national_id' => 'National ID Card',
    'driver_license' => 'Driver\'s License',
    'residence_permit' => 'Residence Permit'
];

// Source of funds options
$source_of_funds = [
    'employment' => 'Employment/Salary',
    'business' => 'Business Income',
    'investments' => 'Investment Returns',
    'inheritance' => 'Inheritance',
    'other' => 'Other'
];

// Income ranges (annual)
$income_ranges = [
    '0-25000' => 'Under $25,000',
    '25000-50000' => '$25,000 - $50,000',
    '50000-100000' => '$50,000 - $100,000',
    '100000-200000' => '$100,000 - $200,000',
    '200000-500000' => '$200,000 - $500,000',
    '500000+' => '$500,000+'
];

// Gender options
$gender_options = [
    'male' => 'Male',
    'female' => 'Female',
    'other' => 'Other / Prefer not to say'
];

//$conn->close();

// Format dates
$created_date = date('F d, Y', strtotime($user['created_at']));
$last_login_date = $user['last_login'] ? date('F d, Y H:i', strtotime($user['last_login'])) : 'Never';
$kyc_submitted_date = $kyc['submitted_at'] ? date('F d, Y', strtotime($kyc['submitted_at'])) : null;
$kyc_reviewed_date = $kyc['reviewed_at'] ? date('F d, Y', strtotime($kyc['reviewed_at'])) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CapitalChainHub</title>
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

        /* Settings Layout */
        .settings-container {
            padding: 30px 0;
        }

        /* Sidebar */
        .settings-sidebar {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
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

        /* Settings Cards */
        .settings-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        /* Profile Section */
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin-right: 25px;
            position: relative;
        }

        .avatar-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 35px;
            height: 35px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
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

        /* Security Settings */
        .security-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .security-item:last-child {
            border-bottom: none;
        }

        .security-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 212, 255, 0.05));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--primary-color);
            margin-right: 20px;
        }

        /* KYC Section */
        .kyc-status-badge {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
        }

        .kyc-status-not_submitted {
            background-color: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.7);
        }

        .kyc-status-pending {
            background-color: rgba(255, 200, 0, 0.2);
            color: #ffcc00;
        }

        .kyc-status-approved {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
        }

        .kyc-status-rejected {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        .kyc-status-requires_update {
            background-color: rgba(255, 150, 0, 0.2);
            color: #ff9600;
        }

        /* File Upload */
        .file-upload-container {
            background-color: rgba(0, 0, 0, 0.2);
            border: 2px dashed rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .file-upload-container:hover {
            border-color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.05);
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .upload-instruction {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
            margin-top: 10px;
        }

        .uploaded-files {
            margin-top: 20px;
        }

        .file-preview {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            position: relative;
        }

        .file-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 4px;
            object-fit: contain;
        }

        .file-remove {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(255, 50, 50, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .file-preview-container {
            display: none;
        }

        .file-preview-container.show {
            display: block;
        }

        /* Language & Region */
        .language-selector, .currency-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .language-option, .currency-option {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .language-option:hover, .language-option.active,
        .currency-option:hover, .currency-option.active {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
        }

        .language-flag {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .currency-symbol {
            font-size: 24px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        /* Account Info */
        .account-info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .account-info-item:last-child {
            border-bottom: none;
        }

        .account-info-label {
            color: rgba(255, 255, 255, 0.7);
        }

        .account-info-value {
            font-weight: 500;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
        }

        .status-pending {
            background-color: rgba(255, 200, 0, 0.2);
            color: #ffcc00;
        }

        .status-suspended {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
        }

        .status-verified {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
        }

        .status-unverified {
            background-color: rgba(255, 50, 50, 0.2);
            color: #ff5555;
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
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .language-selector, .currency-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }
            
            .settings-card {
                padding: 20px;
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
                    
                    <!-- Profile Section -->
                    <div class="settings-section active" id="profile-section">
                        <div class="settings-card">
                            <h4 class="mb-4">Profile Settings</h4>
                            
                            <div class="profile-header">
                                <div class="profile-avatar">
                                    <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                    <div class="avatar-upload">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </div>
                                <div>
                                    <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                                    <p class="mb-2">Member since: <?php echo $created_date; ?></p>
                                    <p class="mb-0">Last login: <?php echo $last_login_date; ?></p>
                                </div>
                            </div>
                            
                            <form id="profileForm">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">First Name</label>
                                            <input type="text" class="form-control" id="firstName" 
                                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" class="form-control" id="lastName" 
                                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" id="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Country</label>
                                            <select class="form-control" id="country" required>
                                                <option value="">Select country</option>
                                                <?php foreach ($available_countries as $code => $name): ?>
                                                    <option value="<?php echo $code; ?>" 
                                                            <?php echo $user['country'] == $code ? 'selected' : ''; ?>>
                                                        <?php echo $name; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Display Currency</label>
                                            <div class="currency-grid">
                                                <?php foreach ($available_currencies as $code => $currency): ?>
                                                    <div class="currency-option <?php echo $user['currency'] == $code ? 'active' : ''; ?>" 
                                                         data-currency="<?php echo $code; ?>">
                                                        <div class="currency-symbol"><?php echo $currency['symbol']; ?></div>
                                                        <div><?php echo $code; ?></div>
                                                        <small class=""><?php echo $currency['name']; ?></small>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <input type="hidden" id="currency" value="<?php echo $user['currency']; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Profile information is used for account management and security. Please ensure it's accurate and up to date.
                                </div>
                                
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Profile Changes
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- KYC Verification Section -->
                    <div class="settings-section" id="kyc-section">
                        <div class="settings-card">
                            <h4 class="mb-4">KYC Verification</h4>
                            
                            <!-- KYC Status Banner -->
                            <div class="alert <?php 
                                echo $kyc['kyc_status'] == 'approved' ? 'alert-success' : 
                                    ($kyc['kyc_status'] == 'pending' ? 'alert-warning' : 
                                    ($kyc['kyc_status'] == 'rejected' ? 'alert-danger' : 
                                    ($kyc['kyc_status'] == 'requires_update' ? 'alert-warning' : 'alert-info'))); 
                            ?> mb-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>KYC Status: 
                                            <span class="kyc-status-badge kyc-status-<?php echo $kyc['kyc_status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $kyc['kyc_status'])); ?>
                                            </span>
                                        </strong>
                                        <?php if ($kyc['kyc_status'] == 'rejected' && $kyc['rejection_reason']): ?>
                                            <p class="mb-0 mt-2">Reason: <?php echo htmlspecialchars($kyc['rejection_reason']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($kyc['submitted_at']): ?>
                                        <small>Submitted: <?php echo $kyc_submitted_date; ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($kyc['kyc_status'] == 'approved'): ?>
                                <!-- Approved KYC - Read Only View -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Personal Information</h5>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Document Type:</span>
                                            <span class="account-info-value"><?php echo $document_types[$kyc['document_type']] ?? 'N/A'; ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Document Number:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['document_number'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Date of Birth:</span>
                                            <span class="account-info-value"><?php echo $kyc['date_of_birth'] ? date('F d, Y', strtotime($kyc['date_of_birth'])) : 'N/A'; ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Gender:</span>
                                            <span class="account-info-value"><?php echo $gender_options[$kyc['gender']] ?? 'N/A'; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Address Information</h5>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Address:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['address_line1'] ?? 'N/A'); ?></span>
                                        </div>
                                        <?php if ($kyc['address_line2']): ?>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Address Line 2:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['address_line2']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="account-info-item">
                                            <span class="account-info-label">City:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['city'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">State/Province:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['state'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Postal Code:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['postal_code'] ?? 'N/A'); ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Financial Information</h5>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Occupation:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['occupation'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Annual Income:</span>
                                            <span class="account-info-value"><?php echo $kyc['annual_income'] ? '$' . number_format($kyc['annual_income'], 2) : 'N/A'; ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Source of Funds:</span>
                                            <span class="account-info-value"><?php echo $source_of_funds[$kyc['source_of_funds']] ?? 'N/A'; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Verification Details</h5>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Approved On:</span>
                                            <span class="account-info-value"><?php echo $kyc_reviewed_date ?? 'N/A'; ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Document Country:</span>
                                            <span class="account-info-value"><?php echo $available_countries[$kyc['document_country']] ?? $kyc['document_country'] ?? 'N/A'; ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- ID Card Images Display -->
                                <div class="row mt-4">
                                    <div class="col-md-12">
                                        <h5 class="mb-3">ID Card Images</h5>
                                        <div class="row">
                                            <?php if ($kyc['document_front_image']): ?>
                                            <div class="col-md-6">
                                                <div class="file-preview">
                                                    <img src="uploads/kyc/<?php echo htmlspecialchars($kyc['document_front_image']); ?>" 
                                                         alt="ID Card Front" class="img-fluid">
                                                    <div class="text-center mt-2">
                                                        <small>ID Card Front</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($kyc['document_back_image']): ?>
                                            <div class="col-md-6">
                                                <div class="file-preview">
                                                    <img src="uploads/kyc/<?php echo htmlspecialchars($kyc['document_back_image']); ?>" 
                                                         alt="ID Card Back" class="img-fluid">
                                                    <div class="text-center mt-2">
                                                        <small>ID Card Back</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-success mt-4">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Your KYC verification has been approved. Your account now has full access to all platform features.
                                </div>
                                
                            <?php elseif (in_array($kyc['kyc_status'], ['not_submitted', 'rejected', 'requires_update'])): ?>
                                <!-- KYC Form for submission/update -->
                                <form id="kycForm" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="submit_kyc">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    
                                    <h5 class="mb-3">Personal Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Document Type *</label>
                                                <select class="form-control" name="document_type" required>
                                                    <option value="">Select document type</option>
                                                    <?php foreach ($document_types as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>" 
                                                            <?php echo ($kyc['document_type'] ?? '') == $value ? 'selected' : ''; ?>>
                                                            <?php echo $label; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Document Number *</label>
                                                <input type="text" class="form-control" name="document_number" 
                                                       value="<?php echo htmlspecialchars($kyc['document_number'] ?? ''); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Document Country *</label>
                                                <select class="form-control" name="document_country" required>
                                                    <option value="">Select country</option>
                                                    <?php foreach ($available_countries as $code => $name): ?>
                                                        <option value="<?php echo $code; ?>" 
                                                            <?php echo ($kyc['document_country'] ?? '') == $code ? 'selected' : ''; ?>>
                                                            <?php echo $name; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Date of Birth *</label>
                                                <input type="date" class="form-control" name="date_of_birth" 
                                                       value="<?php echo $kyc['date_of_birth'] ?? ''; ?>" 
                                                       max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>" 
                                                       required>
                                                <div class="form-text">You must be at least 18 years old</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Gender *</label>
                                                <select class="form-control" name="gender" required>
                                                    <option value="">Select gender</option>
                                                    <?php foreach ($gender_options as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>" 
                                                            <?php echo ($kyc['gender'] ?? '') == $value ? 'selected' : ''; ?>>
                                                            <?php echo $label; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h5 class="mb-3 mt-4">Address Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Address Line 1 *</label>
                                                <input type="text" class="form-control" name="address_line1" 
                                                       value="<?php echo htmlspecialchars($kyc['address_line1'] ?? ''); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Address Line 2</label>
                                                <input type="text" class="form-control" name="address_line2" 
                                                       value="<?php echo htmlspecialchars($kyc['address_line2'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">City *</label>
                                                <input type="text" class="form-control" name="city" 
                                                       value="<?php echo htmlspecialchars($kyc['city'] ?? ''); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">State/Province *</label>
                                                <input type="text" class="form-control" name="state" 
                                                       value="<?php echo htmlspecialchars($kyc['state'] ?? ''); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Postal Code *</label>
                                                <input type="text" class="form-control" name="postal_code" 
                                                       value="<?php echo htmlspecialchars($kyc['postal_code'] ?? ''); ?>" 
                                                       required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h5 class="mb-3 mt-4">Financial Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Occupation *</label>
                                                <input type="text" class="form-control" name="occupation" 
                                                       value="<?php echo htmlspecialchars($kyc['occupation'] ?? ''); ?>" 
                                                       required>
                                                <div class="form-text">e.g., Software Engineer, Business Owner, Student</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Annual Income (USD) *</label>
                                                <select class="form-control" name="annual_income" required>
                                                    <option value="">Select income range</option>
                                                    <?php foreach ($income_ranges as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>" 
                                                            <?php echo ($kyc['annual_income'] ?? '') == $value ? 'selected' : ''; ?>>
                                                            <?php echo $label; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Source of Funds *</label>
                                                <select class="form-control" name="source_of_funds" required>
                                                    <option value="">Select source</option>
                                                    <?php foreach ($source_of_funds as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>" 
                                                            <?php echo ($kyc['source_of_funds'] ?? '') == $value ? 'selected' : ''; ?>>
                                                            <?php echo $label; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h5 class="mb-3 mt-4">ID Card Uploads</h5>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Important:</strong> Upload clear images of your ID card. Front side is required, back side is optional. Maximum file size: 5MB each. Allowed formats: JPG, PNG, GIF, PDF.
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label">ID Card Front *</label>
                                                <div class="file-upload-container" id="documentFrontContainer">
                                                    <i class="fas fa-upload fa-2x mb-3"></i>
                                                    <h5>Click to upload ID Card Front</h5>
                                                    <div class="upload-instruction">
                                                        Required: Clear image of the front of your ID card
                                                    </div>
                                                    <input type="file" class="file-input" name="document_front" id="documentFrontInput" 
                                                           accept="image/*,.pdf" required>
                                                </div>
                                                <div class="file-preview-container" id="documentFrontPreview">
                                                    <div class="file-preview">
                                                        <img id="documentFrontPreviewImg" src="" alt="ID Card Front Preview">
                                                        <button type="button" class="file-remove" onclick="removeFile('documentFrontInput', 'documentFrontPreview')">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label">ID Card Back (Optional)</label>
                                                <div class="file-upload-container" id="documentBackContainer">
                                                    <i class="fas fa-upload fa-2x mb-3"></i>
                                                    <h5>Click to upload ID Card Back</h5>
                                                    <div class="upload-instruction">
                                                        Optional: Image of the back of your ID card
                                                    </div>
                                                    <input type="file" class="file-input" name="document_back" id="documentBackInput" 
                                                           accept="image/*,.pdf">
                                                </div>
                                                <div class="file-preview-container" id="documentBackPreview">
                                                    <div class="file-preview">
                                                        <img id="documentBackPreviewImg" src="" alt="ID Card Back Preview">
                                                        <button type="button" class="file-remove" onclick="removeFile('documentBackInput', 'documentBackPreview')">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Existing uploaded files preview -->
                                    <?php if ($kyc['document_front_image'] || $kyc['document_back_image']): ?>
                                    <div class="uploaded-files">
                                        <h6>Previously Uploaded ID Card:</h6>
                                        <div class="row">
                                            <?php if ($kyc['document_front_image']): ?>
                                            <div class="col-md-6">
                                                <div class="file-preview">
                                                    <img src="uploads/kyc/<?php echo htmlspecialchars($kyc['document_front_image']); ?>" 
                                                         alt="ID Card Front" class="img-fluid">
                                                    <div class="text-center mt-2">
                                                        <small>ID Card Front</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($kyc['document_back_image']): ?>
                                            <div class="col-md-6">
                                                <div class="file-preview">
                                                    <img src="uploads/kyc/<?php echo htmlspecialchars($kyc['document_back_image']); ?>" 
                                                         alt="ID Card Back" class="img-fluid">
                                                    <div class="text-center mt-2">
                                                        <small>ID Card Back</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="alert alert-info mt-4">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Privacy Notice:</strong> Your ID card images are encrypted and stored securely. They will only be used for identity verification purposes in compliance with KYC/AML regulations.
                                    </div>
                                    
                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" id="kycConsent" required>
                                        <label class="form-check-label" for="kycConsent">
                                            I certify that all information provided is accurate and complete. I understand that providing false information may result in account suspension or termination.
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn-primary" id="submitKycBtn">
                                        <i class="fas fa-paper-plane me-2"></i>
                                        <?php echo $kyc['kyc_status'] == 'rejected' ? 'Resubmit KYC Verification' : 'Submit KYC Verification'; ?>
                                    </button>
                                </form>
                                
                            <?php elseif ($kyc['kyc_status'] == 'pending'): ?>
                                <!-- Pending KYC - Show submitted information -->
                                <div class="alert alert-warning">
                                    <i class="fas fa-clock me-2"></i>
                                    Your KYC verification is currently under review. Please allow 1-3 business days for processing.
                                    <?php if ($kyc['submitted_at']): ?>
                                        <br><small>Submitted on: <?php echo $kyc_submitted_date; ?></small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Submitted Information</h5>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Document Type:</span>
                                            <span class="account-info-value"><?php echo $document_types[$kyc['document_type']] ?? 'N/A'; ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Document Number:</span>
                                            <span class="account-info-value"><?php echo htmlspecialchars($kyc['document_number'] ?? 'N/A'); ?></span>
                                        </div>
                                        <div class="account-info-item">
                                            <span class="account-info-label">Status:</span>
                                            <span class="account-info-value">Under Review</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="mb-3">Contact Support</h5>
                                        <p>If you need to update your information or have questions about your KYC submission, please contact our support team.</p>
                                        <button class="btn-primary">
                                            <i class="fas fa-headset me-2"></i>Contact Support
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Security Section -->
                    <div class="settings-section" id="security-section">
                        <div class="settings-card">
                            <h4 class="mb-4">Security Settings</h4>
                            
                            <div class="security-item">
                                <div class="d-flex align-items-center">
                                    <div class="security-icon">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">Change Password</h5>
                                        <p class="mb-0">Update your account password</p>
                                    </div>
                                </div>
                                <button class="btn-primary" data-bs-toggle="modal" data-bs-target="#passwordModal">
                                    Change Password
                                </button>
                            </div>
                            
                            <div class="security-item">
                                <div class="d-flex align-items-center">
                                    <div class="security-icon">
                                        <i class="fas fa-history"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">Last Password Change</h5>
                                        <p class="mb-0"><?php echo $user['updated_at'] ? date('F d, Y', strtotime($user['updated_at'])) : 'Never'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Account Information Section -->
                    <div class="settings-section" id="account-section">
                        <div class="settings-card">
                            <h4 class="mb-4">Account Information</h4>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="account-info-item">
                                        <span class="account-info-label">Account Status:</span>
                                        <span class="account-info-value">
                                            <?php if ($user['status'] == 'active'): ?>
                                                <span class="status-badge status-active">Active</span>
                                            <?php elseif ($user['status'] == 'pending'): ?>
                                                <span class="status-badge status-pending">Pending</span>
                                            <?php else: ?>
                                                <span class="status-badge status-suspended">Suspended</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Username:</span>
                                        <span class="account-info-value"><?php echo htmlspecialchars($user['username']); ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Referral Code:</span>
                                        <span class="account-info-value"><?php echo htmlspecialchars($user['referral_code'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="account-info-item">
                                        <span class="account-info-label">Referral Level:</span>
                                        <span class="account-info-value">Level <?php echo $user['referral_level']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Referrals:</span>
                                        <span class="account-info-value"><?php echo $user['referral_count']; ?> users</span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Credit Score:</span>
                                        <span class="account-info-value"><?php echo $user['credit_score']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Account Created:</span>
                                        <span class="account-info-value"><?php echo $created_date; ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-3">Loan Information</h5>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Total Loans:</span>
                                        <span class="account-info-value"><?php echo $user['total_loans']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Active Loans:</span>
                                        <span class="account-info-value"><?php echo $user['active_loans']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Loan Limit:</span>
                                        <span class="account-info-value">$<?php echo number_format($user['loan_limit'], 2); ?></span>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5 class="mb-3">Card Information</h5>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Total Cards:</span>
                                        <span class="account-info-value"><?php echo $user['total_cards']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Active Cards:</span>
                                        <span class="account-info-value"><?php echo $user['active_cards']; ?></span>
                                    </div>
                                    <div class="account-info-item">
                                        <span class="account-info-label">Card Limit:</span>
                                        <span class="account-info-value">$<?php echo number_format($user['card_limit'], 2); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info mt-4">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Account Security:</strong> For any account-related issues, please contact our support team.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Password Change Modal -->
    <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Change Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="passwordForm">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="currentPassword" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" id="newPassword" required>
                            <div class="form-text">Must be at least 8 characters with uppercase, lowercase, and numbers</div>
                            <div class="password-strength mt-2">
                                <small class="text-muted">Password strength:</small>
                                <div class="progress" style="height: 5px; background-color: rgba(0, 212, 255, 0.2);">
                                    <div class="progress-bar" role="progressbar" style="width: 0%; background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirmPassword" required>
                            <div class="form-text" id="passwordMatch"></div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            After changing your password, you'll need to login again with your new password.
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-primary" id="changePassword">Change Password</button>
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
            
            // Currency selection
            const currencyOptions = document.querySelectorAll('.currency-option');
            const currencyInput = document.getElementById('currency');
            
            currencyOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove active class from all options
                    currencyOptions.forEach(opt => opt.classList.remove('active'));
                    
                    // Add active class to clicked option
                    this.classList.add('active');
                    
                    // Update hidden input value
                    const currency = this.getAttribute('data-currency');
                    currencyInput.value = currency;
                });
            });
            
            // Profile form submission
            document.getElementById('profileForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const firstName = document.getElementById('firstName').value.trim();
                const lastName = document.getElementById('lastName').value.trim();
                const email = document.getElementById('email').value.trim();
                const phone = document.getElementById('phone').value.trim();
                const country = document.getElementById('country').value;
                const currency = currencyInput.value;
                
                // Validation
                if (!firstName || !lastName || !email || !phone || !country || !currency) {
                    showAlert('Please fill in all required fields', 'danger');
                    return;
                }
                
                if (!validateEmail(email)) {
                    showAlert('Please enter a valid email address', 'danger');
                    return;
                }
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
                submitBtn.disabled = true;
                
                // Prepare data for AJAX request
                const formData = {
                    action: 'update_profile',
                    user_id: '<?php echo $user['id']; ?>',
                    first_name: firstName,
                    last_name: lastName,
                    email: email,
                    phone: phone,
                    country: country,
                    currency: currency
                };
                
                // Send AJAX request
                $.ajax({
                    url: 'controller/settings_controller.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Profile Update Response:', response);
                        
                        if (response.success) {
                            showAlert(response.message, 'success');
                            
                            // Update displayed name in avatar if changed
                            const avatar = document.querySelector('.profile-avatar');
                            if (avatar) {
                                avatar.textContent = firstName.charAt(0).toUpperCase();
                            }
                            
                            // Update displayed name in header
                            const nameHeader = document.querySelector('.profile-header h3');
                            if (nameHeader) {
                                nameHeader.textContent = firstName + ' ' + lastName;
                            }
                        } else {
                            showAlert(response.message || 'Failed to update profile', 'danger');
                        }
                        
                        // Reset button
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        
                        let errorMessage = 'An error occurred while updating your profile. ';
                        try {
                            const jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                errorMessage = jsonResponse.message;
                            }
                        } catch (e) {
                            // If not JSON, try to extract error from HTML response
                            if (xhr.responseText) {
                                const cleanText = xhr.responseText.replace(/<[^>]*>/g, '').substring(0, 200);
                                if (cleanText.trim().length > 0) {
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
            
            // Password validation
            const newPasswordInput = document.getElementById('newPassword');
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const passwordMatchText = document.getElementById('passwordMatch');
            const progressBar = document.querySelector('.progress-bar');
            
            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                
                // Check password strength
                let strength = 0;
                
                // Length check
                if (password.length >= 8) strength += 25;
                
                // Contains uppercase
                if (/[A-Z]/.test(password)) strength += 25;
                
                // Contains lowercase
                if (/[a-z]/.test(password)) strength += 25;
                
                // Contains numbers
                if (/[0-9]/.test(password)) strength += 25;
                
                // Update progress bar
                progressBar.style.width = strength + '%';
                
                // Color coding
                if (strength < 50) {
                    progressBar.style.background = '#ff5555';
                } else if (strength < 75) {
                    progressBar.style.background = '#ffcc00';
                } else {
                    progressBar.style.background = 'linear-gradient(90deg, var(--primary-color), var(--secondary-color))';
                }
            });
            
            confirmPasswordInput.addEventListener('input', function() {
                const newPassword = newPasswordInput.value;
                const confirmPassword = this.value;
                
                if (confirmPassword.length === 0) {
                    passwordMatchText.textContent = '';
                    passwordMatchText.className = 'form-text';
                } else if (newPassword === confirmPassword) {
                    passwordMatchText.textContent = '✓ Passwords match';
                    passwordMatchText.className = 'form-text text-success';
                } else {
                    passwordMatchText.textContent = '✗ Passwords do not match';
                    passwordMatchText.className = 'form-text text-danger';
                }
            });
            
            // Change password
            document.getElementById('changePassword').addEventListener('click', function() {
                const currentPassword = document.getElementById('currentPassword').value;
                const newPassword = document.getElementById('newPassword').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                if (!currentPassword || !newPassword || !confirmPassword) {
                    showAlert('Please fill in all password fields', 'danger');
                    return;
                }
                
                if (newPassword !== confirmPassword) {
                    showAlert('New passwords do not match', 'danger');
                    return;
                }
                
                if (newPassword.length < 8) {
                    showAlert('New password must be at least 8 characters long', 'danger');
                    return;
                }
                
                if (!/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(newPassword)) {
                    showAlert('Password must contain uppercase, lowercase, and numbers', 'danger');
                    return;
                }
                
                // Show loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Changing...';
                this.disabled = true;
                
                // Prepare data for AJAX request
                const formData = {
                    action: 'change_password',
                    user_id: '<?php echo $user['id']; ?>',
                    current_password: currentPassword,
                    new_password: newPassword
                };
                
                // Send AJAX request
                $.ajax({
                    url: 'controller/settings_controller.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Password Change Response:', response);
                        
                        if (response.success) {
                            showAlert(response.message, 'success');
                            
                            // Close modal
                            const modal = bootstrap.Modal.getInstance(document.getElementById('passwordModal'));
                            modal.hide();
                            
                            // Reset form
                            document.getElementById('passwordForm').reset();
                            progressBar.style.width = '0%';
                            passwordMatchText.textContent = '';
                            passwordMatchText.className = 'form-text';
                            
                            // Logout and redirect to login page after 2 seconds
                            setTimeout(() => {
                                window.location.href = 'logout.php?redirect=login.php&message=Password changed successfully. Please login with your new password.';
                            }, 2000);
                        } else {
                            showAlert(response.message || 'Failed to change password', 'danger');
                        }
                        
                        // Reset button
                        document.getElementById('changePassword').innerHTML = 'Change Password';
                        document.getElementById('changePassword').disabled = false;
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        
                        let errorMessage = 'An error occurred while changing your password. ';
                        try {
                            const jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                errorMessage = jsonResponse.message;
                            }
                        } catch (e) {
                            // If not JSON, try to extract error from HTML response
                            if (xhr.responseText) {
                                const cleanText = xhr.responseText.replace(/<[^>]*>/g, '').substring(0, 200);
                                if (cleanText.trim().length > 0) {
                                    errorMessage += cleanText;
                                }
                            }
                        }
                        
                        showAlert(errorMessage, 'danger');
                        document.getElementById('changePassword').innerHTML = 'Change Password';
                        document.getElementById('changePassword').disabled = false;
                    }
                });
            });
            
            // Reset modal when closed
            document.getElementById('passwordModal').addEventListener('hidden.bs.modal', function() {
                document.getElementById('changePassword').innerHTML = 'Change Password';
                document.getElementById('changePassword').disabled = false;
                document.getElementById('passwordForm').reset();
                progressBar.style.width = '0%';
                passwordMatchText.textContent = '';
                passwordMatchText.className = 'form-text';
            });
            
            // Avatar upload
            document.querySelector('.avatar-upload').addEventListener('click', function() {
                showAlert('Profile picture upload feature is coming soon!', 'info');
            });
            
            // Email validation function
            function validateEmail(email) {
                const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
                return re.test(String(email).toLowerCase());
            }
            
            // Settings section navigation
            const settingsSections = document.querySelectorAll('.settings-section');
            settingsSections.forEach(section => {
                section.style.display = 'block';
            });
            
            // ============================
            // SIMPLE FILE UPLOAD FUNCTIONALITY
            // ============================
            
            <?php if (in_array($kyc['kyc_status'], ['not_submitted', 'rejected', 'requires_update'])): ?>
            
            // File preview functionality
            const documentFrontInput = document.getElementById('documentFrontInput');
            const documentBackInput = document.getElementById('documentBackInput');
            
            // Handle ID card front upload
            if (documentFrontInput) {
                documentFrontInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        validateAndPreviewFile(file, 'documentFrontPreview', 'documentFrontPreviewImg');
                    }
                });
            }
            
            // Handle ID card back upload
            if (documentBackInput) {
                documentBackInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        validateAndPreviewFile(file, 'documentBackPreview', 'documentBackPreviewImg');
                    }
                });
            }
            
            // Validate and preview file
            function validateAndPreviewFile(file, previewContainerId, previewImgId) {
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
                if (!allowedTypes.includes(file.type)) {
                    showAlert('Invalid file type. Only JPG, PNG, GIF, and PDF are allowed.', 'danger');
                    return false;
                }
                
                // Validate file size (5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB
                if (file.size > maxSize) {
                    showAlert('File too large. Maximum size is 5MB.', 'danger');
                    return false;
                }
                
                // Preview image
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const previewImg = document.getElementById(previewImgId);
                        const previewContainer = document.getElementById(previewContainerId);
                        if (previewImg) {
                            previewImg.src = e.target.result;
                            previewContainer.classList.add('show');
                        }
                    };
                    reader.readAsDataURL(file);
                } else if (file.type === 'application/pdf') {
                    // For PDF files, show a placeholder
                    const previewContainer = document.getElementById(previewContainerId);
                    const previewImg = document.getElementById(previewImgId);
                    if (previewImg) {
                        previewImg.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjYwIiBoZWlnaHQ9IjYwIiByeD0iNCIgZmlsbD0iIzAwRDRGRiIvPgo8cGF0aCBkPSJNMzQgMjVIMjZWMzVIMzRWMjVaTTM2IDIwSDI0VjM3SDM2VjIwWk0yMCA0MEg0MFY0N0gyMFY0MFoiIGZpbGw9IiMwMEE0RkYiLz4KPHBhdGggZD0iTTM1IDI4SDI1VjMySDM1VjI4WiIgZmlsbD0iI2ZmZmZmZiIvPgo8L3N2Zz4K';
                        previewContainer.classList.add('show');
                    }
                }
                
                showAlert('File selected successfully: ' + file.name, 'success');
                return true;
            }
            
            // Remove file function
            window.removeFile = function(inputId, previewContainerId) {
                const input = document.getElementById(inputId);
                const previewContainer = document.getElementById(previewContainerId);
                
                if (input) {
                    input.value = '';
                }
                
                if (previewContainer) {
                    previewContainer.classList.remove('show');
                }
                
                showAlert('File removed', 'info');
            };
            
            // KYC Form submission
            document.getElementById('kycForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Validate required fields
                const requiredFields = [
                    'document_type', 'document_number', 'document_country', 'date_of_birth',
                    'gender', 'address_line1', 'city', 'state', 'postal_code',
                    'occupation', 'annual_income', 'source_of_funds'
                ];
                
                for (const field of requiredFields) {
                    const element = this.elements[field];
                    if (!element.value.trim()) {
                        showAlert(`Please fill in ${field.replace('_', ' ')}`, 'danger');
                        element.focus();
                        return;
                    }
                }
                
                // Validate date of birth (must be at least 18 years old)
                const dob = new Date(this.elements['date_of_birth'].value);
                const minDate = new Date();
                minDate.setFullYear(minDate.getFullYear() - 18);
                if (dob > minDate) {
                    showAlert('You must be at least 18 years old', 'danger');
                    return;
                }
                
                // Validate ID card front upload (required)
                const documentFront = document.getElementById('documentFrontInput').files[0];
                
                if (!documentFront) {
                    showAlert('Please upload ID card front image', 'danger');
                    return;
                }
                
                // Validate file type and size
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
                const maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!allowedTypes.includes(documentFront.type)) {
                    showAlert('Invalid file type for ID card front. Only JPG, PNG, GIF, and PDF allowed.', 'danger');
                    return;
                }
                
                if (documentFront.size > maxSize) {
                    showAlert('ID card front file too large. Maximum size is 5MB.', 'danger');
                    return;
                }
                
                // Validate ID card back if provided
                const documentBack = document.getElementById('documentBackInput').files[0];
                if (documentBack) {
                    if (!allowedTypes.includes(documentBack.type)) {
                        showAlert('Invalid file type for ID card back. Only JPG, PNG, GIF, and PDF allowed.', 'danger');
                        return;
                    }
                    
                    if (documentBack.size > maxSize) {
                        showAlert('ID card back file too large. Maximum size is 5MB.', 'danger');
                        return;
                    }
                }
                
                // Validate consent checkbox
                if (!document.getElementById('kycConsent').checked) {
                    showAlert('Please agree to the terms and conditions', 'danger');
                    return;
                }
                
                // Show loading state
                const submitBtn = document.getElementById('submitKycBtn');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
                submitBtn.disabled = true;
                
                // Prepare form data
                const formData = new FormData(this);
                
                // Send AJAX request
                $.ajax({
                    url: 'controller/kyc_controller.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        console.log('KYC Submission Response:', response);
                        
                        if (response.success) {
                            showAlert(response.message, 'success');
                            
                            // Reload page after 2 seconds to show updated status
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        } else {
                            showAlert(response.message || 'Failed to submit KYC', 'danger');
                        }
                        
                        // Reset button
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        
                        let errorMessage = 'An error occurred while submitting KYC. ';
                        try {
                            const jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                errorMessage = jsonResponse.message;
                            }
                        } catch (e) {
                            // If not JSON, try to extract error from HTML response
                            if (xhr.responseText) {
                                const cleanText = xhr.responseText.replace(/<[^>]*>/g, '').substring(0, 200);
                                if (cleanText.trim().length > 0) {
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
            
            <?php endif; ?>
        });
    </script>
</body>
</html>