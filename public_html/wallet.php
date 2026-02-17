<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get user's wallet data from database
require_once 'config/database.php';
$conn = getConnection();

// Get user's currency (default to USD if not set)
// Fetch user's wallet balance
$users_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$users_stmt->bind_param("i", $user['id']);
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users = $users_result->fetch_assoc();
$user_currency = $users['currency'];
$user_balance = $users['user_balance'];
$profit_balance = $users['profit_balance'];
$total_balance  = $user_balance  + $profit_balance;

// Fetch active wallet addresses from database
$wallet_addresses = [];
$address_stmt = $conn->prepare("SELECT * FROM wallet_addresses WHERE status = 'active' ORDER BY network");
$address_stmt->execute();
$address_result = $address_stmt->get_result();
while ($row = $address_result->fetch_assoc()) {
    $wallet_addresses[] = $row;
}
$address_stmt->close();

// Fetch active bank details from database
$bank_details = [];
$bank_stmt = $conn->prepare("SELECT * FROM bank_details WHERE status = 'active' ORDER BY bank_name");
$bank_stmt->execute();
$bank_result = $bank_stmt->get_result();
while ($row = $bank_result->fetch_assoc()) {
    $bank_details[] = $row;
}
$bank_stmt->close();

// Get exchange rates for user's currency if not USD
$usd_to_user_rate = 1.0; // Default 1:1 for USD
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
        $exchange_rate_found = true;
    }
    $rate_stmt->close();
}

// Convert USD amounts to user's currency
$deposit_balance_user = $user_balance * $usd_to_user_rate;
$profit_balance_user = $profit_balance * $usd_to_user_rate;
$total_balance_user = $total_balance * $usd_to_user_rate;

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

// Format amounts for display
$deposit_balance_formatted = number_format($deposit_balance_user, 2);
$profit_balance_formatted = number_format($profit_balance_user, 2);
$total_balance_formatted = number_format($total_balance_user, 2);

// Fetch deposit transactions only
$deposit_transactions = [];
$deposit_stmt = $conn->prepare("SELECT * FROM deposits WHERE user_id = ?  ORDER BY id DESC LIMIT 10");
$deposit_stmt->bind_param("i", $user['id']);
$deposit_stmt->execute();
$deposit_result = $deposit_stmt->get_result();
while ($row = $deposit_result->fetch_assoc()) {
    $deposit_transactions[] = $row;
}
$deposit_stmt->close();

// Fetch withdrawal transactions only
$withdrawal_transactions = [];
$withdrawal_stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? AND type = 'withdrawal' ORDER BY created_at DESC LIMIT 10");
$withdrawal_stmt->bind_param("i", $user['id']);
$withdrawal_stmt->execute();
$withdrawal_result = $withdrawal_stmt->get_result();
while ($row = $withdrawal_result->fetch_assoc()) {
    $withdrawal_transactions[] = $row;
}
$withdrawal_stmt->close();

// Fetch user's withdrawal history from withdrawals table
$withdrawals = [];
$withdrawals_stmt = $conn->prepare("
    SELECT * FROM withdrawals 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$withdrawals_stmt->bind_param("i", $user['id']);
$withdrawals_stmt->execute();
$withdrawals_result = $withdrawals_stmt->get_result();
while ($row = $withdrawals_result->fetch_assoc()) {
    $withdrawals[] = $row;
}
$withdrawals_stmt->close();

// Check if user has any pending withdrawals
$pending_withdrawals_stmt = $conn->prepare("
    SELECT COUNT(*) as pending_count, 
           SUM(amount) as pending_amount 
    FROM withdrawals 
    WHERE user_id = ? AND status = 'pending'
");
$pending_withdrawals_stmt->bind_param("i", $user['id']);
$pending_withdrawals_stmt->execute();
$pending_withdrawals_result = $pending_withdrawals_stmt->get_result();
$pending_withdrawals = $pending_withdrawals_result->fetch_assoc();
$pending_withdrawals_stmt->close();

// Calculate available balance for withdrawal (profit_balance minus pending withdrawals)
$available_for_withdrawal = $profit_balance - $pending_withdrawals['pending_amount'];
$available_for_withdrawal_user = $available_for_withdrawal * $usd_to_user_rate;
$available_for_withdrawal_formatted = number_format($available_for_withdrawal_user, 2);

//$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode@2.0.9/dist/html5-qrcode.min.js"></script>
    <style>
        /* (All your existing CSS – unchanged) */
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --dark-bg: #0a0e17;
            --darker-bg: #050811;
            --card-bg: #0f1525;
            --text-color: #e0e0ff;
            --bank-color: #00ffaa;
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
        /* Wallet Cards */
        .wallet-card {
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .wallet-card.deposit {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border: 1px solid rgba(0, 212, 255, 0.3);
        }
        .wallet-card.profit {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.1), rgba(20, 0, 40, 0.8));
            border: 1px solid rgba(119, 0, 255, 0.3);
        }
        .wallet-card.total {
            background: linear-gradient(135deg, rgba(255, 0, 204, 0.1), rgba(40, 0, 30, 0.8));
            border: 1px solid rgba(255, 0, 204, 0.3);
        }
        .wallet-amount {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        /* Currency Badge */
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
        .wallet-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .wallet-action-btn {
            flex: 1;
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            padding: 10px;
            color: var(--text-color);
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
        }
        .wallet-action-btn:hover {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
        }
        /* Deposit & Withdrawal Methods */
        .payment-method {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .payment-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        .payment-method.active {
            border-color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
        }
        .method-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 15px;
        }
        .method-icon.bank {
            background: linear-gradient(135deg, var(--bank-color), var(--primary-color));
        }
        /* Wallet Address Display */
        .wallet-address-display, .bank-details-display {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }
        .bank-details-display {
            border-left: 4px solid var(--bank-color);
        }
        .wallet-address-text{
            font-family: 'Courier New', monospace;
            background-color: rgba(0, 0, 0, 0.3);
            padding: 12px;
            border-radius: 8px;
            word-break: break-all;
            font-size: 0.9rem;
            border: 1px solid rgba(0, 212, 255, 0.2);
            white-space: pre-line;
        }
        .bank-details-text {
            font-family: 'Courier New', monospace;
            background-color: rgba(0, 0, 0, 0.3);
            padding: 12px;
            border-radius: 8px;
            word-break: break-all;
            font-size: 0.9rem;
            border: 1px solid rgba(0, 212, 255, 0.2);
            white-space: pre-line;
        }
        .copy-address-btn, .copy-bank-btn {
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
            border: 1px solid rgba(119, 0, 255, 0.3);
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .copy-bank-btn {
            background-color: rgba(0, 255, 170, 0.2);
            color: var(--bank-color);
            border-color: rgba(0, 255, 170, 0.3);
        }
        .copy-address-btn:hover, .copy-bank-btn:hover {
            background-color: rgba(119, 0, 255, 0.3);
            transform: translateY(-2px);
        }
        .copy-bank-btn:hover {
            background-color: rgba(0, 255, 170, 0.3);
        }
        .copy-address-btn.copied, .copy-bank-btn.copied {
            background-color: rgba(0, 255, 136, 0.2);
            color: #00ff88;
            border-color: rgba(0, 255, 136, 0.3);
        }
        .qr-code-container {
            text-align: center;
            margin-top: 20px;
        }
        .qr-code-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid rgba(0, 212, 255, 0.2);
            padding: 5px;
            background: white;
        }
        .qr-placeholder {
            width: 200px;
            height: 200px;
            border: 2px dashed rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background-color: rgba(0, 0, 0, 0.2);
            margin: 0 auto;
        }
        /* Network Badge */
        .network-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 20px;
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
            border: 1px solid rgba(0, 212, 255, 0.3);
            display: inline-block;
            margin-bottom: 10px;
        }
        /* Bank Badge */
        .bank-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 20px;
            background-color: rgba(0, 255, 170, 0.1);
            color: var(--bank-color);
            border: 1px solid rgba(0, 255, 170, 0.3);
            display: inline-block;
            margin-bottom: 10px;
        }
        /* Scanner Container */
        .scanner-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            background-color: rgba(0, 0, 0, 0.3);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }
        #qr-reader {
            width: 100% !important;
            border: none !important;
        }
        #qr-reader__dashboard_section {
            background-color: var(--card-bg) !important;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2) !important;
        }
        /* Forms */
        .payment-form {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            margin-top: 20px;
        }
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
        .form-select {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--text-color);
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .form-select:focus {
            background-color: rgba(0, 0, 0, 0.5);
            border-color: var(--primary-color);
            color: var(--text-color);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }
        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-bank {
            background: linear-gradient(135deg, var(--bank-color), var(--primary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-bank:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 255, 170, 0.3);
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
        /* Table Styling */
        .table-dark-custom {
            background-color: rgba(15, 21, 37, 0.8);
            border-radius: 8px;
            overflow: hidden;
        }
        .table-dark-custom thead th {
            background-color: rgba(0, 212, 255, 0.1);
            border-bottom: 2px solid var(--primary-color);
            color: var(--primary-color);
        }
        .table-dark-custom tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        .status-approved {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        .status-rejected {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        .status-completed {
            background-color: rgba(0, 123, 255, 0.1);
            color: #007bff;
            border: 1px solid rgba(0, 123, 255, 0.3);
        }
        /* Balance Info */
        .balance-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .payment-limit {
            font-size: 0.9rem;
            color: #00ff88;
        }
        /* Modal Customization */
        .modal-content {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 16px;
        }
        .modal-header {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }
        .modal-footer {
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }
        .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        /* Currency Info Panel */
        .currency-info-panel {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        /* Bank Selector */
        .bank-selector {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .bank-option {
            background-color: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .bank-option:hover {
            background-color: rgba(0, 212, 255, 0.05);
            border-color: var(--primary-color);
        }
        .bank-option.active {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
            border-left: 4px solid var(--bank-color);
        }
        /* File Upload */
        .file-upload {
            position: relative;
            overflow: hidden;
        }
        .file-upload-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        /* Pending Withdrawals Badge */
        .pending-withdrawals-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 20px;
            padding: 3px 8px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        /* Responsive Styles */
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
            .wallet-amount {
                font-size: 2rem;
            }
            .wallet-actions {
                flex-direction: column;
            }
            .payment-method {
                margin-bottom: 10px;
            }
            .table-responsive {
                margin-bottom: 15px;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .table-dark-custom {
                font-size: 0.85rem;
            }
            .balance-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .balance-info .text-end {
                text-align: left !important;
                align-self: flex-start;
            }
            .wallet-card {
                padding: 20px 15px;
            }
            .modal-dialog {
                margin: 10px;
            }
            .modal-content {
                border-radius: 12px;
            }
            .status-badge {
                font-size: 0.75rem;
                padding: 3px 8px;
            }
            .wallet-container {
                padding: 20px 0;
            }
            h2 {
                font-size: 1.75rem;
            }
            .d-flex {
                flex-direction: column;
                gap: 10px;
            }
            .d-flex.justify-content-between {
                flex-direction: row;
            }
            .table-dark-custom th,
            .table-dark-custom td {
                padding: 8px 12px;
            }
            .qr-code-image {
                max-width: 150px;
                max-height: 150px;
            }
            .qr-placeholder {
                width: 150px;
                height: 150px;
            }
        }
        @media (max-width: 576px) {
            .wallet-amount {
                font-size: 1.75rem;
            }
            .wallet-card {
                padding: 15px 12px;
                margin-bottom: 15px;
            }
            .table-dark-custom {
                font-size: 0.8rem;
            }
            .table-dark-custom th,
            .table-dark-custom td {
                padding: 6px 8px;
            }
            .modal-body {
                padding: 15px;
            }
            .method-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
                margin-right: 10px;
            }
            .payment-method h6 {
                font-size: 0.9rem;
            }
            .form-control {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
            .btn-primary {
                padding: 10px;
                font-size: 0.9rem;
            }
            .scanner-container {
                padding: 15px;
            }
        }
        @media (min-width: 769px) {
            .sidebar-col {
                position: sticky;
                top: 20px;
                height: fit-content;
            }
        }
        .sidebar-col {
            transition: transform 0.3s ease;
        }
        @media (max-width: 768px) {
            body {
                overflow-x: hidden;
            }
            .container {
                padding-left: 15px;
                padding-right: 15px;
                max-width: 100%;
            }
            .row {
                margin-left: 0;
                margin-right: 0;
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
                    <!-- Alert Messages -->
                    <div class="alert-message" id="alertMessage"></div>
                    
                    <div class="row mb-4">
                        <div class="col">
                            <h2 class="glow-text">Wallet Management</h2>
                            <p class="">Manage your funds, deposits, and withdrawals</p>
                            
                            <!-- Currency Information -->
                            <div class="currency-info-panel">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <small class="text-info">
                                            <i class="fas fa-globe me-1"></i>
                                            <strong>Your Currency:</strong> 
                                            <span class="badge bg-primary ms-1"><?php echo $user_currency; ?></span>
                                        </small>
                                        <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                            <small class="text-success ms-3">
                                                <i class="fas fa-exchange-alt me-1"></i>
                                                <strong>Rate:</strong> 
                                                1 USD = <?php echo number_format($usd_to_user_rate, 4); ?> <?php echo $user_currency; ?>
                                            </small>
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
                    
                    <!-- Wallet Cards -->
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="wallet-card deposit">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Deposit Wallet 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                        </p>
                                        <h2 class="wallet-amount">
                                            <?php echo $user_currency_symbol; ?><?php echo $deposit_balance_formatted; ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($deposit_balance, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <small class="text-success"><i class="fas fa-arrow-up"></i> For investments only</small>
                                    </div>
                                    <div>
                                        <i class="fas fa-wallet fa-2x" style="color: var(--primary-color);"></i>
                                    </div>
                                </div>
                                <div class="wallet-actions">
                                    <button class="wallet-action-btn" data-bs-toggle="modal" data-bs-target="#depositModal">Deposit</button>
                                    <a href="investments" class="wallet-action-btn">Invest</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="wallet-card profit">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Profit Wallet 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                            <?php if($pending_withdrawals['pending_count'] > 0): ?>
                                            <span class="pending-withdrawals-badge">
                                                <i class="fas fa-clock me-1"></i> 
                                                <?php echo $pending_withdrawals['pending_count']; ?> Pending
                                            </span>
                                            <?php endif; ?>
                                        </p>
                                        <h2 class="wallet-amount">
                                            <?php echo $user_currency_symbol; ?><?php echo $profit_balance_formatted; ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($profit_balance, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <?php if($pending_withdrawals['pending_count'] > 0): ?>
                                        <small class="text-warning">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo $pending_withdrawals['pending_count']; ?> pending withdrawal(s)
                                        </small>
                                        <?php else: ?>
                                        <small class="text-success"><i class="fas fa-arrow-up"></i> Earnings from investments</small>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <i class="fas fa-chart-line fa-2x" style="color: var(--secondary-color);"></i>
                                    </div>
                                </div>
                                <div class="wallet-actions">
                                    <button class="wallet-action-btn" data-bs-toggle="modal" data-bs-target="#withdrawalModal">Withdraw</button>
                                    <a href="investments" class="wallet-action-btn">Reinvest</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="wallet-card total">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">
                                            Total Balance 
                                            <span class="currency-badge"><?php echo $user_currency; ?></span>
                                        </p>
                                        <h2 class="wallet-amount">
                                            <?php echo $user_currency_symbol; ?><?php echo $total_balance_formatted; ?>
                                        </h2>
                                        
                                        <!-- USD Conversion -->
                                        <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                            <div class="converted-amount">
                                                <small>
                                                    <i class="fas fa-exchange-alt me-1"></i>
                                                    ≈ $<?php echo number_format($total_balance, 2); ?> USD
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <div style="height: 24px;"></div>
                                        <?php endif; ?>
                                        
                                        <small class="text-success"><i class="fas fa-arrow-up"></i> Combined balance</small>
                                    </div>
                                    <div>
                                        <i class="fas fa-coins fa-2x" style="color: var(--accent-color);"></i>
                                    </div>
                                </div>
                                <div class="wallet-actions">
                                    <button class="wallet-action-btn" onclick="refreshBalances()">Refresh</button>
                                    <a href="#deposit-history" class="wallet-action-btn">History</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Deposit History -->
                    <div class="row mb-4" id="deposit-history">
                        <div class="col-12">
                            <div class="wallet-card">
                                <h4 class="mb-4">Deposit History</h4>
                                
                                <?php if (empty($deposit_transactions)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-exchange-alt fa-3x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                        <h5 class="mb-2">No Deposit History Yet</h5>
                                        <p class="">Your deposit history will appear here</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-dark-custom">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Method</th>
                                                    <th>Status</th>
                                                    <th>Reference</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($deposit_transactions as $transaction): 
                                                    // Convert transaction amount if needed
                                                    $transaction_amount = $transaction['amount'];
                                                    $converted_amount_display = '';

                                                    $method_payment = $transaction['payment_method'];
                                                    
                                                    if($user_currency !== 'USD' && $exchange_rate_found) {
                                                        $transaction_amount = $transaction['amount'] * $usd_to_user_rate;
                                                        $converted_amount_display = '<br><small class="text-muted">≈ $' . number_format($transaction['amount'], 2) . ' USD</small>';
                                                    }
                                                    
                                                    // Determine status badge - FIXED to show all statuses correctly
                                                    $status_badge = '';
                                                    $status_lower = strtolower($transaction['status']);
                                                    switch ($status_lower) {
                                                        case 'completed':
                                                        case 'approved':
                                                            $status_badge = '<span class="status-badge status-approved">Approved</span>';
                                                            break;
                                                        case 'pending':
                                                            $status_badge = '<span class="status-badge status-pending">Pending</span>';
                                                            break;
                                                        case 'rejected':
                                                            $status_badge = '<span class="status-badge status-rejected">Rejected</span>';
                                                            break;
                                                        case 'processing':
                                                            $status_badge = '<span class="status-badge status-pending">Processing</span>';
                                                            break;
                                                        case 'confirmed':
                                                            $status_badge = '<span class="status-badge status-approved">Confirmed</span>';
                                                            break;
                                                        case 'cancelled':
                                                            $status_badge = '<span class="status-badge status-rejected">Cancelled</span>';
                                                            break;
                                                        case 'failed':
                                                            $status_badge = '<span class="status-badge status-rejected">Failed</span>';
                                                            break;
                                                        default:
                                                            $status_badge = '<span class="status-badge">' . htmlspecialchars($transaction['status']) . '</span>';
                                                    }
                                                ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                                     
                                                        <td>
                                                            <?php 
                                                            // Determine amount color based on status
                                                            $amount_class = 'text-success';
                                                            $amount_prefix = '+';
                                                            
                                                            // If transaction is rejected, show gray color
                                                            if ($status_lower == 'rejected' || 
                                                                $status_lower == 'cancelled' || 
                                                                $status_lower == 'failed') {
                                                                $amount_class = 'text-muted';
                                                            }
                                                            ?>
                                                            <span class="<?php echo $amount_class; ?>">
                                                                <?php echo $amount_prefix; ?><?php echo $user_currency_symbol; ?><?php echo number_format($transaction_amount, 2); ?>
                                                            </span>
                                                            <?php echo $converted_amount_display; ?>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            echo $method_payment;
                                                            ?>
                                                        </td>
                                                         
                                                        <td><?php echo $status_badge; ?></td>
                                                        <td><small><?php echo $transaction['reference_id']; ?></small></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Withdrawal History (from withdrawals table) -->
                    <div class="row mb-4" id="withdrawal-history">
                        <div class="col-12">
                            <div class="wallet-card">
                                <h4 class="mb-4">Withdrawal History</h4>
                                
                                <?php if (empty($withdrawals)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-exchange-alt fa-3x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                        <h5 class="mb-2">No Withdrawal History Yet</h5>
                                        <p class="">Your withdrawal history will appear here</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-dark-custom">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Reference ID</th>
                                                    <th>Amount</th>
                                                    <th>Method</th>
                                                    <th>Status</th>
                                                    <th>Admin Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($withdrawals as $withdrawal): 
                                                    // Convert withdrawal amount if needed
                                                    $withdrawal_amount = $withdrawal['amount'];
                                                    $converted_amount_display = '';
                                                    
                                                    if($user_currency !== 'USD' && $exchange_rate_found) {
                                                        $withdrawal_amount = $withdrawal['amount'] * $usd_to_user_rate;
                                                        $converted_amount_display = '<br><small class="text-muted">≈ $' . number_format($withdrawal['amount'], 2) . ' USD</small>';
                                                    }
                                                    
                                                    // Determine status badge
                                                    $status_badge = '';
                                                    $status_lower = strtolower($withdrawal['status']);
                                                    switch ($status_lower) {
                                                        case 'pending':
                                                            $status_badge = '<span class="status-badge status-pending">Pending</span>';
                                                            break;
                                                        case 'approved':
                                                            $status_badge = '<span class="status-badge status-approved">Approved</span>';
                                                            break;
                                                        case 'completed':
                                                            $status_badge = '<span class="status-badge status-completed">Completed</span>';
                                                            break;
                                                        case 'rejected':
                                                            $status_badge = '<span class="status-badge status-rejected">Rejected</span>';
                                                            break;
                                                        case 'processing':
                                                            $status_badge = '<span class="status-badge status-pending">Processing</span>';
                                                            break;
                                                        case 'confirmed':
                                                            $status_badge = '<span class="status-badge status-completed">Confirmed</span>';
                                                            break;
                                                        case 'cancelled':
                                                            $status_badge = '<span class="status-badge status-rejected">Cancelled</span>';
                                                            break;
                                                        case 'failed':
                                                            $status_badge = '<span class="status-badge status-rejected">Failed</span>';
                                                            break;
                                                        default:
                                                            $status_badge = '<span class="status-badge">' . $withdrawal['status'] . '</span>';
                                                    }
                                                ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y H:i', strtotime($withdrawal['created_at'])); ?></td>
                                                        <td><small><?php echo $withdrawal['reference_id']; ?></small></td>
                                                        <td>
                                                            <span class="text-danger">
                                                                -<?php echo $user_currency_symbol; ?><?php echo number_format($withdrawal_amount, 2); ?>
                                                            </span>
                                                            <?php echo $converted_amount_display; ?>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            $method_badge = '';
                                                            if ($withdrawal['method'] == 'bank') {
                                                                $method_badge = '<span class="badge bg-info">Bank Transfer</span>';
                                                            } elseif ($withdrawal['method'] == 'crypto') {
                                                                $method_badge = '<span class="badge bg-warning">Crypto</span>';
                                                            } else {
                                                                $method_badge = '<span class="badge bg-secondary">' . $withdrawal['method'] . '</span>';
                                                            }
                                                            echo $method_badge;
                                                            ?>
                                                        </td>
                                                        <td><?php echo $status_badge; ?></td>
                                                        <td>
                                                            <?php if (!empty($withdrawal['admin_notes'])): ?>
                                                                <small class="text-warning"><?php echo htmlspecialchars($withdrawal['admin_notes']); ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">-</small>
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

    <!-- Deposit Modal -->
    <div class="modal fade" id="depositModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Deposit Funds</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="depositForm" enctype="multipart/form-data">
                        <p class="mb-4">Add funds to your deposit wallet (Minimum: $10)</p>
                        
                        <!-- Currency Info -->
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Currency Note:</strong> All deposits are accepted in USD. 
                            <?php if($user_currency !== 'USD'): ?>
                                Your deposit of <?php echo $user_currency_symbol; ?> will be converted to USD at current exchange rate.
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Amount to Deposit (<?php echo $user_currency; ?>)</label>
                            <input type="number" class="form-control" id="depositAmount" name="amount" 
                                   placeholder="Enter amount" min="10" max="100000" step="0.01" required>
                            <div class="form-text">
                                Minimum deposit: <?php echo $user_currency_symbol; ?>10
                                <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                    (≈ $<?php echo number_format(10 / $usd_to_user_rate, 2); ?> USD)
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Payment Methods -->
                        <div class="mb-4">
                            <label class="form-label mb-3">Payment Method</label>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="payment-method" data-method="crypto_payments">
                                        <div class="d-flex align-items-center">
                                            <div class="method-icon">
                                                <i class="fab fa-bitcoin"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">Cryptocurrency</h6>
                                                <p class=" mb-0 small">Multiple networks available</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="payment-method" data-method="bank_transfer">
                                        <div class="d-flex align-items-center">
                                            <div class="method-icon bank">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">Bank Transfer</h6>
                                                <p class=" mb-0 small">1-3 business days</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="">
                        </div>
                        
                        <!-- Payment Details Container -->
                        <div id="paymentDetailsContainer">
                            <p class="text-info text-center">Please select a payment method first</p>
                        </div>
                        
                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle me-2"></i>
                            Your deposit will be pending until approved by admin. This usually takes 1-3 business days.
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="submitDeposit">
                        <i class="fas fa-paper-plane me-2"></i>Submit Deposit Request
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Withdrawal Modal -->
    <div class="modal fade" id="withdrawalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Withdraw Earnings</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="withdrawFundsForm">
                        <div class="balance-info mb-4">
                            <div>
                                <small class="">Available for withdrawal:</small>
                                <h4 class="wallet-amount mb-0"><?php echo $user_currency_symbol; ?><?php echo $available_for_withdrawal_formatted; ?></h4>
                                <?php if($user_currency !== 'USD' && $exchange_rate_found): ?>
                                    <small class="text-muted">≈ $<?php echo number_format($available_for_withdrawal, 2); ?> USD</small>
                                <?php endif; ?>
                                <?php if($pending_withdrawals['pending_count'] > 0): ?>
                                <small class="text-warning">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <?php echo $pending_withdrawals['pending_count']; ?> withdrawal(s) pending approval
                                </small>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <small class="payment-limit">Minimum: <?php echo $user_currency_symbol; ?>10</small>
                                <br>
                                <small class="payment-limit">Maximum: <?php echo $user_currency_symbol; ?>10,000 per day</small>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Amount (<?php echo $user_currency; ?>)</label>
                            <input type="number" class="form-control" id="withdrawalAmount" name="amount" 
                                   placeholder="Enter withdrawal amount" min="10" step="0.01" required>
                            <div class="form-text">Minimum withdrawal: <?php echo $user_currency_symbol; ?>10</div>
                        </div>
                        
                        <!-- Withdrawal Methods -->
                        <div class="mb-4">
                            <label class="form-label mb-3">Withdrawal Method</label>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="payment-method" data-method="bank">
                                        <div class="d-flex align-items-center">
                                            <div class="method-icon bank">
                                                <i class="fas fa-university"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">Bank Transfer</h6>
                                                <p class=" mb-0 small">1-3 business days</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="payment-method" data-method="crypto">
                                        <div class="d-flex align-items-center">
                                            <div class="method-icon">
                                                <i class="fab fa-bitcoin"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">Crypto Wallet</h6>
                                                <p class=" mb-0 small">Up to 24 hours</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="withdrawal_method" id="selectedWithdrawalMethod" value="">
                        </div>
                        
                        <!-- Withdrawal Details Container -->
                        <div id="withdrawalDetailsContainer">
                            <p class="text-info text-center">Please select a withdrawal method first</p>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Additional Notes (Optional)</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any additional information for the withdrawal"></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Important:</strong> Withdrawals are processed from your Profit Wallet balance only. 
                            Withdrawals require admin approval and are processed within 24-48 hours after approval.
                        </div>
                        
                        <?php if($available_for_withdrawal <= 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            You have insufficient funds in your Profit Wallet for withdrawal.
                            Please wait for your investments to generate profits.
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="submitWithdrawal" <?php echo $available_for_withdrawal <= 0 ? 'disabled' : ''; ?>>
                        <i class="fas fa-paper-plane me-2"></i>Submit Withdrawal Request
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar Toggle Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarCol = document.getElementById('sidebarCol');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const mainContent = document.getElementById('mainContent');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebarCol.classList.toggle('active');
                    sidebarOverlay.classList.toggle('active');
                    mainContent.classList.toggle('shifted');
                });
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    mainContent.classList.remove('shifted');
                });
            }
            
            // Close sidebar when clicking on sidebar items (for mobile)
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            sidebarItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebarCol.classList.remove('active');
                        sidebarOverlay.classList.remove('active');
                        mainContent.classList.remove('shifted');
                    }
                });
            });
            
            // Close sidebar on window resize if screen becomes larger
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    mainContent.classList.remove('shifted');
                }
            });
            
            // Close sidebar when pressing escape key
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    mainContent.classList.remove('shifted');
                }
            });
            
            // Initialize deposit method selection
            const depositMethods = document.querySelectorAll('#depositModal .payment-method');
            let selectedDepositMethod = '';
            
            depositMethods.forEach(method => {
                method.addEventListener('click', function() {
                    // Remove active class from all methods in deposit modal
                    depositMethods.forEach(m => m.classList.remove('active'));
                    
                    // Add active class to selected method
                    this.classList.add('active');
                    
                    // Store selected method
                    selectedDepositMethod = this.getAttribute('data-method');
                    document.getElementById('selectedPaymentMethod').value = selectedDepositMethod;
                    
                    // Update payment details based on selected method
                    updatePaymentDetails(selectedDepositMethod);
                });
            });
            
            // Initialize withdrawal method selection
            const withdrawalMethods = document.querySelectorAll('#withdrawalModal .payment-method');
            let selectedWithdrawalMethod = '';
            
            withdrawalMethods.forEach(method => {
                method.addEventListener('click', function() {
                    // Remove active class from all methods in withdrawal modal
                    withdrawalMethods.forEach(m => m.classList.remove('active'));
                    
                    // Add active class to selected method
                    this.classList.add('active');
                    
                    // Store selected method
                    selectedWithdrawalMethod = this.getAttribute('data-method');
                    document.getElementById('selectedWithdrawalMethod').value = selectedWithdrawalMethod;
                    
                    // Update withdrawal details based on selected method
                    updateWithdrawalDetails(selectedWithdrawalMethod);
                });
            });
            
            // Handle deposit form submission
            const submitDepositBtn = document.getElementById('submitDeposit');
            if (submitDepositBtn) {
                submitDepositBtn.addEventListener('click', function() {
                    submitDeposit();
                });
            }
            
            // Handle withdrawal form submission
            const submitWithdrawalBtn = document.getElementById('submitWithdrawal');
            if (submitWithdrawalBtn) {
                submitWithdrawalBtn.addEventListener('click', function() {
                    submitWithdrawal();
                });
            }
            
            // Validate deposit amount input
            const depositAmountInput = document.getElementById('depositAmount');
            if (depositAmountInput) {
                depositAmountInput.addEventListener('input', function() {
                    const amount = parseFloat(this.value);
                    if (amount < 10) {
                        this.setCustomValidity('Minimum deposit is <?php echo $user_currency_symbol; ?>10');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            }
            
            // Validate withdrawal amount input
            const withdrawalAmountInput = document.getElementById('withdrawalAmount');
            if (withdrawalAmountInput) {
                withdrawalAmountInput.addEventListener('input', function() {
                    const amount = parseFloat(this.value);
                    const availableBalance = parseFloat('<?php echo $available_for_withdrawal_user; ?>');
                    
                    if (amount > availableBalance) {
                        this.setCustomValidity('Amount exceeds available balance for withdrawal');
                    } else if (amount < 10) {
                        this.setCustomValidity('Minimum withdrawal is <?php echo $user_currency_symbol; ?>10');
                    } else if (amount > 10000) {
                        this.setCustomValidity('Maximum withdrawal per day is <?php echo $user_currency_symbol; ?>10,000');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            }
            
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });
        
        // Wallet addresses data from PHP
        const walletAddresses = <?php echo json_encode($wallet_addresses); ?>;
        const bankDetails = <?php echo json_encode($bank_details); ?>;
        const userCurrencySymbol = '<?php echo $user_currency_symbol; ?>';
        const userCurrency = '<?php echo $user_currency; ?>';
        const usdToUserRate = <?php echo $usd_to_user_rate; ?>;
        const availableForWithdrawal = parseFloat('<?php echo $available_for_withdrawal_user; ?>');

        // Helper function to format bank details
        function formatBankDetails(details) {
            if (!details) return '';
            return details
                .replace(/\\r\\n/g, '<br>')
                .replace(/\r\n/g, '<br>')
                .replace(/\\n/g, '<br>')
                .replace(/\n/g, '<br>');
        }
        
        function updatePaymentDetails(method) {
            const container = document.getElementById('paymentDetailsContainer');
            let html = '';
            
            switch(method) {
                case 'bank_transfer':
                    if (bankDetails.length === 0) {
                        html = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No bank accounts available for deposits. Please contact support.
                            </div>
                        `;
                    } else {
                        // Bank details selection
                        html = `
                            <div class="mb-4">
                                <label class="form-label">Select Bank Account</label>
                                <div class="bank-selector">
                                    ${bankDetails.map((bank, index) => `
                                        <div class="bank-option ${index === 0 ? 'active' : ''}" data-bank-id="${bank.id}" onclick="selectBankAccount(${bank.id})">
                                            <div class="d-flex align-items-center">
                                                <div class="bank-badge">${bank.bank_name}</div>
                                            </div>
                                            <div class="bank-details-preview mt-2 small">${bank.account_details.substring(0, 100).replace(/\\r\\n/g, ' ').replace(/\r\n/g, ' ') + (bank.account_details.length > 100 ? '...' : '')}</div>
                                        </div>
                                    `).join('')}
                                </div>
                                <input type="hidden" id="selectedBankId" name="bank_id" value="${bankDetails.length > 0 ? bankDetails[0].id : ''}">
                            </div>
                            
                            <div id="bankDetailsDisplay" class="bank-details-display" style="display: ${bankDetails.length > 0 ? 'block' : 'none'};">
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="bank-badge" id="displayBankName">${bankDetails.length > 0 ? bankDetails[0].bank_name : ''}</span>
                                        <button type="button" class="copy-bank-btn" onclick="copyBankDetails()">
                                            <i class="fas fa-copy me-1"></i> Copy Details
                                        </button>
                                    </div>
                                    <div class="bank-details-text" id="displayBankDetails">${bankDetails.length > 0 ? formatBankDetails(bankDetails[0].account_details) : ''}</div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Important:</strong> Please make sure you use the reference number provided correctly to avoid mistake or loosing of funds.
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Transaction Reference Number</label>
                                <input type="text" class="form-control" name="transaction_ref" 
                                       placeholder="Enter bank transaction reference number" required>
                                <div class="form-text ">This is the reference number from your bank transfer</div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Upload Bank Transfer Receipt</label>
                                <div class="file-upload">
                                    <input type="file" class="form-control file-upload-input" id="receiptFile" name="receipt" accept="image/*,.pdf" required>
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Choose receipt file" readonly id="receiptFilename">
                                        <button class="btn btn-outline-light" type="button" onclick="document.getElementById('receiptFile').click()">
                                            <i class="fas fa-upload"></i> Browse
                                        </button>
                                    </div>
                                </div>
                                <div class="form-text ">
                                    Upload a clear screenshot or PDF of your bank transfer confirmation (Max: 5MB). 
                                    Accepted formats: JPG, PNG, GIF, PDF
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Sender Account Name (Optional)</label>
                                <input type="text" class="form-control" name="sender_name" 
                                       placeholder="Name on the sending bank account">
                                <div class="form-text ">This helps us verify your payment faster</div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Processing Time:</strong> Bank transfers typically take 1-3 business days to be verified and credited to your account.
                            </div>
                        `;
                    }
                    break;
                    
                case 'crypto_payments':
                    if (walletAddresses.length === 0) {
                        html = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No wallet addresses available. Please contact support.
                            </div>
                        `;
                    } else {
                        // ---------------------------------------------
                        // MODIFIED: Show wallet name + network in dropdown
                        // ---------------------------------------------
                        html = `
                            <div class="mb-4">
                                <label class="form-label">Select Cryptocurrency Network</label>
                                <select class="form-select" id="cryptoNetwork" name="crypto_network" required onchange="updateCryptoWalletDetails(this.value)">
                                    <option value="">Select Network</option>
                                    ${walletAddresses.map(wallet => `
                                        <option value="${wallet.id}" data-address="${wallet.address}" data-network="${wallet.network}" data-qr="${wallet.qr_code}" data-name="${wallet.name}">
                                            ${wallet.name} (${wallet.network})
                                        </option>
                                    `).join('')}
                                </select>
                            </div>
                            
                            <div id="walletDetailsContainer" style="display: none;">
                                <div class="wallet-address-display">
                                    <!-- NEW: Display wallet name as a heading -->
                                    <h5 class="mb-2" id="selectedWalletName"></h5>
                                    <span class="network-badge" id="selectedNetwork"></span>
                                    <div class="mb-3">
                                        <label class="form-label">Wallet Address</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="wallet-address-text" id="displayAddress"></div>
                                            <button type="button" class="copy-address-btn" onclick="copyToClipboard()">
                                                <i class="fas fa-copy"></i> Copy
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="qr-code-container">
                                        <label class="form-label">QR Code for Deposit</label>
                                        <div id="qrCodeImage"></div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-outline-light btn-sm" onclick="openScanner()">
                                            <i class="fas fa-qrcode me-2"></i> Scan QR Code
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Transaction Hash/ID</label>
                                    <input type="text" class="form-control" name="transaction_hash" placeholder="Enter your crypto transaction hash/ID" required>
                                    <div class="form-text ">After sending crypto, enter the transaction hash from your wallet</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Upload Proof of Payment</label>
                                    <div class="file-upload">
                                        <input type="file" class="form-control file-upload-input" id="cryptoProof" name="crypto_proof" accept="image/*,.pdf" required>
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="Choose proof file" readonly id="cryptoProofFilename">
                                            <button class="btn btn-outline-light" type="button" onclick="document.getElementById('cryptoProof').click()">
                                                <i class="fas fa-upload"></i> Browse
                                            </button>
                                        </div>
                                    </div>
                                    <div class="form-text ">Upload a screenshot of your crypto transaction (Max: 5MB)</div>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Important:</strong> Send the equivalence of the intended amount in USD to the currency selected, do not worry if you do not know the exchange rate as it will be reviewed and adjusted by the administrator.
                                </div>
                            </div>
                        `;
                    }
                    break;
                    
                default:
                    html = `<p class="text-info text-center">Please select a payment method first</p>`;
            }
            
            container.innerHTML = html;
            
            // Initialize file upload handlers for bank transfer
            if (method === 'bank_transfer' && bankDetails.length > 0) {
                const receiptFile = document.getElementById('receiptFile');
                if (receiptFile) {
                    receiptFile.addEventListener('change', function() {
                        const file = this.files[0];
                        const filenameInput = document.getElementById('receiptFilename');
                        if (file && filenameInput) {
                            filenameInput.value = file.name;
                        }
                    });
                }
            }
            
            // Initialize file upload handlers for crypto
            if (method === 'crypto_payments' && walletAddresses.length > 0) {
                const cryptoProof = document.getElementById('cryptoProof');
                if (cryptoProof) {
                    cryptoProof.addEventListener('change', function() {
                        const file = this.files[0];
                        const filenameInput = document.getElementById('cryptoProofFilename');
                        if (file && filenameInput) {
                            filenameInput.value = file.name;
                        }
                    });
                }
            }
        }
        
        function selectBankAccount(bankId) {
            // Update bank selection UI
            document.querySelectorAll('.bank-option').forEach(option => {
                option.classList.remove('active');
            });
            document.querySelector(`.bank-option[data-bank-id="${bankId}"]`).classList.add('active');
            
            // Update hidden input
            document.getElementById('selectedBankId').value = bankId;
            
            // Find and display selected bank details
            const selectedBank = bankDetails.find(bank => bank.id == bankId);
            if (selectedBank) {
                document.getElementById('displayBankName').textContent = selectedBank.bank_name;
                document.getElementById('displayBankDetails').innerHTML = formatBankDetails(selectedBank.account_details);
            }
        }
        
        function copyBankDetails() {
            const bankDetailsDiv = document.getElementById('displayBankDetails');
            const bankDetailsText = bankDetailsDiv.textContent || bankDetailsDiv.innerText;
            const plainText = bankDetailsText.replace(/<br>/g, '\n');
            const copyBtn = document.querySelector('.copy-bank-btn');
            
            navigator.clipboard.writeText(plainText).then(() => {
                const originalHtml = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
                copyBtn.classList.add('copied');
                
                setTimeout(() => {
                    copyBtn.innerHTML = originalHtml;
                    copyBtn.classList.remove('copied');
                }, 2000);
            });
        }
        
        // ----------------------------------------------------------------
        // MODIFIED: Show wallet name in details when a wallet is selected
        // ----------------------------------------------------------------
        function updateCryptoWalletDetails(walletId) {
            const walletDetailsContainer = document.getElementById('walletDetailsContainer');
            const selectedWalletName = document.getElementById('selectedWalletName');
            const selectedNetwork = document.getElementById('selectedNetwork');
            const displayAddress = document.getElementById('displayAddress');
            const qrCodeImage = document.getElementById('qrCodeImage');
            
            if (!walletId) {
                walletDetailsContainer.style.display = 'none';
                return;
            }
            
            const wallet = walletAddresses.find(w => w.id == walletId);
            if (!wallet) {
                walletDetailsContainer.style.display = 'none';
                return;
            }
            
            selectedWalletName.textContent = wallet.name;  // NEW
            selectedNetwork.textContent = wallet.network;
            displayAddress.textContent = wallet.address;
            
            if (wallet.qr_code) {
                qrCodeImage.innerHTML = `<img src="admin/uploads/wallet_qr/${wallet.qr_code}" alt="QR Code" class="qr-code-image">`;
            } else {
                qrCodeImage.innerHTML = `
                    <div class="qr-placeholder">
                        <i class="fas fa-qrcode fa-3x"></i>
                    </div>
                `;
            }
            
            walletDetailsContainer.style.display = 'block';
            
            // Store the selected wallet address for form submission
            document.querySelector('input[name="crypto_address"]')?.remove();
            const addressInput = document.createElement('input');
            addressInput.type = 'hidden';
            addressInput.name = 'crypto_address';
            addressInput.value = wallet.address;
            walletDetailsContainer.appendChild(addressInput);
        }
        
        function copyToClipboard() {
            const address = document.getElementById('displayAddress').textContent;
            const copyBtn = document.querySelector('.copy-address-btn');
            
            navigator.clipboard.writeText(address).then(() => {
                const originalHtml = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                copyBtn.classList.add('copied');
                
                setTimeout(() => {
                    copyBtn.innerHTML = originalHtml;
                    copyBtn.classList.remove('copied');
                }, 2000);
            });
        }
        
        function openScanner() {
            const scannerHTML = `
                <div class="modal fade" id="qrScannerModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header border-0">
                                <h5 class="modal-title">Scan QR Code</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="scanner-container">
                                    <div id="qr-reader"></div>
                                </div>
                                <div class="mt-3 text-center">
                                    <p class="small">Position the QR code within the scanner frame</p>
                                </div>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            const existingModal = document.getElementById('qrScannerModal');
            if (existingModal) {
                existingModal.remove();
            }
            
            document.body.insertAdjacentHTML('beforeend', scannerHTML);
            
            const scannerModal = new bootstrap.Modal(document.getElementById('qrScannerModal'));
            scannerModal.show();
            
            document.getElementById('qrScannerModal').addEventListener('shown.bs.modal', function () {
                const html5QrCode = new Html5Qrcode("qr-reader");
                
                const config = { 
                    fps: 10, 
                    qrbox: { width: 250, height: 250 } 
                };
                
                html5QrCode.start(
                    { facingMode: "environment" },
                    config,
                    (decodedText) => {
                        const addressInput = document.getElementById('displayAddress');
                        if (addressInput) {
                            addressInput.textContent = decodedText;
                            
                            const hiddenInput = document.querySelector('input[name="crypto_address"]');
                            if (hiddenInput) {
                                hiddenInput.value = decodedText;
                            }
                        }
                        
                        html5QrCode.stop().then(() => {
                            scannerModal.hide();
                            showAlert('QR Code scanned successfully!', 'success');
                        }).catch(err => {
                            console.error("Failed to stop scanner", err);
                        });
                    },
                    (errorMessage) => {
                        // Ignore scanning errors
                    }
                );
                
                document.getElementById('qrScannerModal').addEventListener('hidden.bs.modal', function () {
                    html5QrCode.stop().catch(err => {
                        console.error("Failed to stop scanner", err);
                    });
                });
            });
        }
        
        function updateWithdrawalDetails(method) {
            const container = document.getElementById('withdrawalDetailsContainer');
            let html = '';
            
            switch(method) {
                case 'bank':
                    html = `
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="bank_name" placeholder="Bank Name" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="account_number" placeholder="Account Number" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="account_name" placeholder="Account Holder Name" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="swift_code" placeholder="SWIFT/BIC Code" required>
                            </div>
                            <div class="col-md-12">
                                <input type="text" class="form-control" name="branch_name" placeholder="Branch Name (Optional)">
                            </div>
                        </div>
                    `;
                    break;
                    
                case 'crypto':
                    html = `
                        <div class="row g-3">
                            <div class="col-md-6">
                                <select class="form-control" name="crypto_currency" required>
                                    <option value="">Select Cryptocurrency</option>
                                    <option value="BTC">Bitcoin (BTC)</option>
                                    <option value="ETH">Ethereum (ETH)</option>
                                    <option value="USDT">Tether (USDT)</option>
                                    <option value="BNB">BNB (BNB)</option>
                                    <option value="USDC">USD Coin (USDC)</option>
                                    <option value="LTC">Litecoin (LTC)</option>
                                    <option value="XRP">Ripple (XRP)</option>
                                    <option value="ADA">Cardano (ADA)</option>
                                    <option value="DOT">Polkadot (DOT)</option>
                                    <option value="DOGE">Dogecoin (DOGE)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="crypto_address" placeholder="Your Wallet Address" required>
                            </div>
                            <div class="col-md-12">
                                <input type="text" class="form-control" name="crypto_network" placeholder="Network (e.g., ERC20, TRC20, BEP20)" required>
                            </div>
                        </div>
                    `;
                    break;
                    
                default:
                    html = `<p class="text-info text-center">Please select a withdrawal method first</p>`;
            }
            
            container.innerHTML = html;
        }
        
        function submitDeposit() {
            const form = document.getElementById('depositForm');
            if (!form) {
                showAlert('Form not found', 'danger');
                return;
            }

            const formData = new FormData(form);
            const amount = parseFloat(formData.get('amount'));
            const method = formData.get('payment_method');

            if (!method) {
                showAlert('Please select a payment method', 'danger');
                return;
            }

            if (!amount || amount < 10) {
                showAlert(`Minimum deposit amount is ${userCurrencySymbol}10`, 'danger');
                return;
            }

            const submitBtn = document.getElementById('submitDeposit');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitBtn.disabled = true;

            formData.append('user_id', '<?php echo $user["id"]; ?>');
            formData.append('action', 'deposit');
            formData.append('user_currency', '<?php echo $user_currency; ?>');

            $.ajax({
                url: 'controller/wallet_controller.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success', 10000);
                        
                        const modalElement = document.getElementById('depositModal');
                        if (modalElement) {
                            const modal = bootstrap.Modal.getInstance(modalElement);
                            if (modal) modal.hide();
                        }
                        
                        form.reset();
                        document.querySelectorAll('#depositModal .payment-method').forEach(m => m.classList.remove('active'));
                        document.getElementById('paymentDetailsContainer').innerHTML = '<p class="text-info text-center">Please select a payment method first</p>';
                        
                        refreshBalances();
                    } else {
                        const errorMsg = response.message || 'Request failed. Please try again.';
                        showAlert(errorMsg, 'danger', 8000);
                    }
                    
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error Details:', xhr, status, error);
                    
                    let errorMessage = 'An error occurred while connecting to the server. ';
                    if (xhr.status === 500) {
                        errorMessage += 'Server encountered an internal error (500). Please contact support.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'The requested service was not found (404). Please refresh the page.';
                    } else if (xhr.status === 0) {
                        errorMessage = 'Cannot connect to server. Please check your internet connection.';
                    }
                    
                    showAlert(errorMessage, 'danger', 10000);
                    
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        }
        
        function submitWithdrawal() {
            const form = document.getElementById('withdrawFundsForm');
            if (!form) {
                showAlert('Form not found', 'danger');
                return;
            }

            const formData = new FormData(form);
            const amount = parseFloat(formData.get('amount'));
            const method = formData.get('withdrawal_method');

            if (!method) {
                showAlert('Please select a withdrawal method', 'danger');
                return;
            }

            if (!amount || amount < 10) {
                showAlert(`Minimum withdrawal amount is ${userCurrencySymbol}10`, 'danger');
                return;
            }

            if (amount > availableForWithdrawal) {
                showAlert('Insufficient funds available for withdrawal', 'danger');
                return;
            }

            if (amount > 10000) {
                showAlert(`Maximum withdrawal per day is ${userCurrencySymbol}10,000`, 'danger');
                return;
            }

            const submitBtn = document.getElementById('submitWithdrawal');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitBtn.disabled = true;

            formData.append('user_id', '<?php echo $user["id"]; ?>');
            formData.append('action', 'withdrawal');
            formData.append('user_currency', '<?php echo $user_currency; ?>');

            $.ajax({
                url: 'controller/wallet_controller.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success', 10000);
                        
                        const modalElement = document.getElementById('withdrawalModal');
                        if (modalElement) {
                            const modal = bootstrap.Modal.getInstance(modalElement);
                            if (modal) modal.hide();
                        }
                        
                        form.reset();
                        document.querySelectorAll('#withdrawalModal .payment-method').forEach(m => m.classList.remove('active'));
                        document.getElementById('withdrawalDetailsContainer').innerHTML = '<p class="text-info text-center">Please select a withdrawal method first</p>';
                        
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        const errorMsg = response.message || 'Withdrawal request failed. Please try again.';
                        showAlert(errorMsg, 'danger', 8000);
                    }
                    
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error Details:', xhr, status, error);
                    
                    let errorMessage = 'An error occurred while processing your withdrawal. ';
                    if (xhr.status === 500) {
                        errorMessage += 'Server error (500). Please contact support.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'Service not found (404). Please refresh the page.';
                    } else if (xhr.status === 0) {
                        errorMessage = 'Network error. Please check your connection.';
                    }
                    
                    showAlert(errorMessage, 'danger', 10000);
                    
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        }

        function showAlert(message, type, duration = 5000) {
            const alertDiv = document.getElementById('alertMessage');
            if (!alertDiv) {
                const tempAlert = document.createElement('div');
                tempAlert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
                tempAlert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                tempAlert.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                document.body.appendChild(tempAlert);
                
                setTimeout(() => {
                    if (tempAlert.parentNode) {
                        tempAlert.parentNode.removeChild(tempAlert);
                    }
                }, duration);
                return;
            }
            
            alertDiv.textContent = message;
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.style.display = 'block';
            
            clearTimeout(alertDiv.timeoutId);
            alertDiv.timeoutId = setTimeout(() => {
                alertDiv.style.display = 'none';
            }, duration);
            
            const alertRect = alertDiv.getBoundingClientRect();
            if (alertRect.top < 0 || alertRect.bottom > window.innerHeight) {
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function refreshBalances() {
            $.ajax({
                url: 'controller/wallet_controller.php',
                type: 'POST',
                data: {
                    action: 'get_balances',
                    user_id: '<?php echo $user["id"]; ?>',
                    user_currency: '<?php echo $user_currency; ?>'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const walletAmounts = document.querySelectorAll('.wallet-amount');
                        if (walletAmounts.length >= 3) {
                            walletAmounts[0].textContent = userCurrencySymbol + response.data.deposit_balance;
                            walletAmounts[1].textContent = userCurrencySymbol + response.data.profit_balance;
                            walletAmounts[2].textContent = userCurrencySymbol + response.data.total_balance;
                        }
                        
                        const balanceInfo = document.querySelector('#withdrawalModal .balance-info h4');
                        if (balanceInfo) {
                            balanceInfo.textContent = userCurrencySymbol + response.data.profit_balance;
                        }
                        
                        console.log('Balances refreshed successfully');
                    } else {
                        showAlert(response.message || 'Failed to refresh balances', 'warning', 3000);
                    }
                },
                error: function(xhr) {
                    console.error('Balance refresh error:', xhr.status);
                }
            });
        }
    </script>
</body>
</html>