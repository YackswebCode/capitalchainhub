<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once '../config/database.php';
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Create uploads directory if it doesn't exist
if (!file_exists('../uploads/receipts')) {
    mkdir('../uploads/receipts', 0777, true);
}

// Set error reporting to prevent HTML output in JSON response
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Global variables
$conn = null;
$mailer = null;

// Initialize database connection
function initializeDatabase() {
    global $conn;
    try {
        $conn = getConnection();
        
        // Check if connection was successful
        if (!$conn || $conn->connect_error) {
            throw new Exception("Database connection failed: " . ($conn ? $conn->connect_error : "No connection"));
        }
    } catch (Exception $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        $conn = null;
    }
}

// Initialize PHPMailer
function initializeMailer() {
    global $mailer;
    
    try {
        $mailer = new PHPMailer(true);
        
        // Server settings
        $mailer->isSMTP();
        $mailer->Host = 'mail.capitalchainhub.pro';
        $mailer->SMTPAuth = true;
        $mailer->Username = 'noreply@capitalchainhub.pro';
        $mailer->Password = 'capital@123';
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = 587;
        
        // Sender info
        $mailer->setFrom('noreply@capitalchainhub.pro', 'Capital Chain Hub');
        $mailer->isHTML(true);
        
    } catch (Exception $e) {
        error_log("PHPMailer Initialization Error: " . $e->getMessage());
    }
}

// Configure SMTP
function configureSMTP($host, $username, $password, $port = 587, $encryption = 'tls') {
    global $mailer;
    
    try {
        if (!$mailer) {
            initializeMailer();
        }
        
        $mailer->Host = $host;
        $mailer->Username = $username;
        $mailer->Password = $password;
        $mailer->Port = $port;
        
        if ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        return true;
    } catch (Exception $e) {
        error_log("SMTP Configuration Error: " . $e->getMessage());
        return false;
    }
}

// Check if column exists in table
function columnExists($table, $column) {
    global $conn;
    
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("Column check error: " . $e->getMessage());
        return false;
    }
}

// Create transaction
function createTransaction($userId, $type, $amount, $description, $referenceId, $status = 'completed') {
    global $conn;
    
    try {
        // Get current user balance for this type
        $balanceField = '';
        switch ($type) {
            case 'deposit':
            case 'investment':
                $balanceField = 'user_balance';
                break;
            case 'profit':
            case 'withdrawal':
                $balanceField = 'profit_balance';
                break;
        }
        
        $stmt = $conn->prepare("SELECT {$balanceField} FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        $balanceAfter = $user[$balanceField] ?? 0;
        
        // Insert transaction record
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, balance_after, reference_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdssss", $userId, $type, $amount, $description, $balanceAfter, $referenceId, $status);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        error_log("Create Transaction Error: " . $e->getMessage());
    }
}

// Process deposit
function processDeposit() {
    global $conn;
    
    try {
        $userId = $_POST['user_id'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $userCurrency = $_POST['user_currency'] ?? 'USD';
        
        if (empty($userId) || empty($amount) || empty($paymentMethod)) {
            echo json_encode(['success' => false, 'message' => 'All required fields are missing']);
            return;
        }
        
        // Validate amount
        $amount = floatval($amount);
        if ($amount < 10) {
            echo json_encode(['success' => false, 'message' => 'Minimum deposit amount is $10']);
            return;
        }
        
        // Convert to USD if user currency is not USD
        $usdAmount = $amount;
        if ($userCurrency !== 'USD') {
            // Get exchange rate
            $rateStmt = $conn->prepare("SELECT rate FROM exchange_rates WHERE from_currency = ? AND to_currency = 'USD' AND status = 'active'");
            $rateStmt->bind_param("s", $userCurrency);
            $rateStmt->execute();
            $rateResult = $rateStmt->get_result();
            
            if ($rateResult->num_rows > 0) {
                $rateData = $rateResult->fetch_assoc();
                $usdAmount = $amount / $rateData['rate'];
            }
            $rateStmt->close();
        }
        
        // Generate reference ID
        $referenceId = 'DEP' . strtoupper(bin2hex(random_bytes(8)));
        
        // Check if deposits table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'deposits'");
        if ($tableCheck->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Deposits table not found. Please contact administrator.']);
            return;
        }
        
        // Handle based on payment method
        if ($paymentMethod === 'bank_transfer') {
            $bankId = $_POST['bank_id'] ?? '';
            $transactionRef = $_POST['transaction_ref'] ?? '';
            $senderName = $_POST['sender_name'] ?? '';
            
            if (empty($bankId) || empty($transactionRef)) {
                echo json_encode(['success' => false, 'message' => 'Bank account and transaction reference are required']);
                return;
            }
            
            // Get bank details for reference
            $bankStmt = $conn->prepare("SELECT bank_name, account_details FROM bank_details WHERE id = ? AND status = 'active'");
            if (!$bankStmt) {
                echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
                return;
            }
            
            $bankStmt->bind_param("i", $bankId);
            $bankStmt->execute();
            $bankResult = $bankStmt->get_result();
            
            if ($bankResult->num_rows === 0) {
                echo json_encode(['success' => false, 'message' => 'Selected bank account is not available']);
                $bankStmt->close();
                return;
            }
            
            $bankData = $bankResult->fetch_assoc();
            $bankStmt->close();
            
            // Handle file upload
            if (!isset($_FILES['receipt']) || $_FILES['receipt']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Please upload a valid receipt']);
                return;
            }
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            $fileExtension = strtolower(pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, and PDF files are allowed']);
                return;
            }
            
            // Check file size (5MB max)
            if ($_FILES['receipt']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB']);
                return;
            }
            
            // Generate unique filename
            $filename = 'bank_receipt_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
            $uploadPath = '../uploads/receipts/' . $filename;
            
            if (!move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadPath)) {
                echo json_encode(['success' => false, 'message' => 'Failed to upload receipt']);
                return;
            }
            
            // Prepare bank data
            $bankDataJson = json_encode([
                'bank_id' => $bankId,
                'bank_name' => $bankData['bank_name'],
                'sender_name' => $senderName
            ]);
            
            // Check if bank_data column exists
            if (columnExists('deposits', 'bank_data')) {
                // Insert deposit record with bank_data column
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, usd_amount, currency, payment_method, receipt_file, transaction_ref, reference_id, status, bank_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iddssssss", $userId, $amount, $usdAmount, $userCurrency, $paymentMethod, $filename, $transactionRef, $referenceId, $bankDataJson);
            } else {
                // Fallback: use a generic column or add to notes
                $notes = "Bank Transfer: " . $bankDataJson;
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, usd_amount, currency, payment_method, receipt_file, transaction_ref, reference_id, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iddssssss", $userId, $amount, $usdAmount, $userCurrency, $paymentMethod, $filename, $transactionRef, $referenceId, $notes);
            }
            
        } elseif ($paymentMethod === 'crypto_payments') {
            $cryptoAddress = $_POST['crypto_address'] ?? '';
            $transactionHash = $_POST['transaction_hash'] ?? '';
            
            if (empty($cryptoAddress) || empty($transactionHash)) {
                echo json_encode(['success' => false, 'message' => 'Crypto address and transaction hash are required']);
                return;
            }
            
            // Handle file upload for crypto proof
            if (!isset($_FILES['crypto_proof']) || $_FILES['crypto_proof']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Please upload a valid proof screenshot']);
                return;
            }
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            $fileExtension = strtolower(pathinfo($_FILES['crypto_proof']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, and PDF files are allowed']);
                return;
            }
            
            // Check file size (5MB max)
            if ($_FILES['crypto_proof']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB']);
                return;
            }
            
            // Generate unique filename
            $filename = 'crypto_proof_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
            $uploadPath = '../uploads/receipts/' . $filename;
            
            if (!move_uploaded_file($_FILES['crypto_proof']['tmp_name'], $uploadPath)) {
                echo json_encode(['success' => false, 'message' => 'Failed to upload proof']);
                return;
            }
            
            // Prepare crypto data
            $cryptoData = json_encode([
                'crypto_address' => $cryptoAddress,
                'transaction_hash' => $transactionHash
            ]);
            
            // Check if crypto_data column exists
            if (columnExists('deposits', 'crypto_data')) {
                // Insert deposit record with crypto_data column
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, usd_amount, currency, payment_method, receipt_file, transaction_ref, reference_id, status, crypto_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iddssssss", $userId, $amount, $usdAmount, $userCurrency, $paymentMethod, $filename, $transactionHash, $referenceId, $cryptoData);
            } elseif (columnExists('deposits', 'bank_data')) {
                // Fallback: use bank_data column for crypto data
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, usd_amount, currency, payment_method, receipt_file, transaction_ref, reference_id, status, bank_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iddssssss", $userId, $amount, $usdAmount, $userCurrency, $paymentMethod, $filename, $transactionHash, $referenceId, $cryptoData);
            } else {
                // Fallback: use notes column
                $notes = "Crypto Payment: " . $cryptoData;
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, usd_amount, currency, payment_method, receipt_file, transaction_ref, reference_id, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
                $stmt->bind_param("iddssssss", $userId, $amount, $usdAmount, $userCurrency, $paymentMethod, $filename, $transactionHash, $referenceId, $notes);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
            return;
        }
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database preparation failed. Please try again.']);
            return;
        }
        
        if ($stmt->execute()) {
            // Create transaction record
            $description = ucfirst(str_replace('_', ' ', $paymentMethod)) . ' deposit - Pending approval';
            createTransaction($userId, 'deposit', $usdAmount, $description, $referenceId, 'pending');
            
            // Get user email for notification
            $userStmt = $conn->prepare("SELECT email, first_name FROM users WHERE id = ?");
            if ($userStmt) {
                $userStmt->bind_param("i", $userId);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $userData = [];
                if ($userResult->num_rows > 0) {
                    $userData = $userResult->fetch_assoc();
                }
                $userStmt->close();
                
                // Send email notifications only if we have user data
                if (!empty($userData['email'])) {
                    sendDepositNotificationToUser(
                        $userData['email'],
                        $userData['first_name'] ?? 'User',
                        $amount,
                        $usdAmount,
                        $userCurrency,
                        $paymentMethod,
                        $referenceId
                    );
                    
                    sendDepositNotificationToAdmin(
                        $userId,
                        $userData['email'],
                        $userData['first_name'] ?? 'User',
                        $amount,
                        $usdAmount,
                        $userCurrency,
                        $paymentMethod,
                        $referenceId
                    );
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Deposit request submitted successfully! Your deposit is pending approval.',
                'reference_id' => $referenceId
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to process deposit. Please try again. Error: ' . $stmt->error]);
        }
        
        if (isset($stmt)) {
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Deposit Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while processing your deposit: ' . $e->getMessage()]);
    }
}

// Process withdrawal
function processWithdrawal() {
    global $conn;
    
    try {
        $userId = $_POST['user_id'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $method = $_POST['withdrawal_method'] ?? '';
        $notes = $_POST['notes'] ?? '';
        $userCurrency = $_POST['user_currency'] ?? 'USD';
        
        if (empty($userId) || empty($amount) || empty($method)) {
            echo json_encode(['success' => false, 'message' => 'All required fields are missing']);
            return;
        }
        
        // Validate amount
        $amount = floatval($amount);
        if ($amount < 10) {
            echo json_encode(['success' => false, 'message' => 'Minimum withdrawal amount is $10']);
            return;
        }
        
        if ($amount > 10000) {
            echo json_encode(['success' => false, 'message' => 'Maximum withdrawal per day is $10,000']);
            return;
        }
        
        // Check if user has enough profit balance in users table
        $stmt = $conn->prepare("SELECT profit_balance, email, first_name FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            $stmt->close();
            return;
        }
        
        $user = $result->fetch_assoc();
        $profitBalance = floatval($user['profit_balance']);
        $userEmail = $user['email'];
        $userName = $user['first_name'];
        
        if ($amount > $profitBalance) {
            echo json_encode(['success' => false, 'message' => 'Insufficient funds in your Profit Wallet']);
            $stmt->close();
            return;
        }
        $stmt->close();
        
        // Convert to USD if user currency is not USD
        $usdAmount = $amount;
        if ($userCurrency !== 'USD') {
            // Get exchange rate
            $rateStmt = $conn->prepare("SELECT rate FROM exchange_rates WHERE from_currency = ? AND to_currency = 'USD' AND status = 'active'");
            $rateStmt->bind_param("s", $userCurrency);
            $rateStmt->execute();
            $rateResult = $rateStmt->get_result();
            
            if ($rateResult->num_rows > 0) {
                $rateData = $rateResult->fetch_assoc();
                $usdAmount = $amount / $rateData['rate'];
            }
            $rateStmt->close();
        }
        
        // Check daily withdrawal limit
        $stmt = $conn->prepare("SELECT SUM(usd_amount) as total_today FROM withdrawals WHERE user_id = ? AND DATE(created_at) = CURDATE() AND status IN ('pending', 'approved')");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $dailyWithdrawals = $result->fetch_assoc();
        $stmt->close();
        
        $dailyTotal = floatval($dailyWithdrawals['total_today'] ?? 0);
        if (($dailyTotal + $usdAmount) > 10000) {
            echo json_encode(['success' => false, 'message' => 'Daily withdrawal limit exceeded. Maximum $10,000 per day']);
            return;
        }
        
        // Prepare withdrawal data based on method
        $withdrawalData = [];
        switch ($method) {
            case 'bank':
                $withdrawalData = [
                    'bank_name' => $_POST['bank_name'] ?? '',
                    'account_number' => $_POST['account_number'] ?? '',
                    'account_name' => $_POST['account_name'] ?? '',
                    'swift_code' => $_POST['swift_code'] ?? '',
                    'branch_name' => $_POST['branch_name'] ?? ''
                ];
                break;
                
            case 'crypto':
                $withdrawalData = [
                    'crypto_currency' => $_POST['crypto_currency'] ?? '',
                    'crypto_address' => $_POST['crypto_address'] ?? '',
                    'crypto_network' => $_POST['crypto_network'] ?? ''
                ];
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid withdrawal method']);
                return;
        }
        
        // Validate withdrawal data
        foreach ($withdrawalData as $key => $value) {
            // Skip branch_name validation as it's optional
            if ($key === 'branch_name') continue;
            
            if (empty($value)) {
                echo json_encode(['success' => false, 'message' => 'Please fill all required account details']);
                return;
            }
        }
        
        // Generate reference ID
        $referenceId = 'WTH' . strtoupper(bin2hex(random_bytes(8)));
        
        // Start transaction to ensure data consistency
        $conn->begin_transaction();
        
        try {
            // Insert withdrawal record
            $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, usd_amount, currency, method, withdrawal_data, notes, reference_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $withdrawalDataJson = json_encode($withdrawalData);
            $stmt->bind_param("iddsssss", $userId, $amount, $usdAmount, $userCurrency, $method, $withdrawalDataJson, $notes, $referenceId);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to insert withdrawal record");
            }
            $stmt->close();
            
            // Do NOT deduct from user's profit_balance yet - wait for admin approval
            // The admin panel will handle the deduction when approving the withdrawal
            
            // Create transaction record
            $description = "Withdrawal request via " . ucfirst($method) . " - Pending approval";
            createTransaction($userId, 'withdrawal', $usdAmount, $description, $referenceId, 'pending');
            
            // Commit transaction
            $conn->commit();
            
            // Send email notifications
            sendWithdrawalNotificationToUser(
                $userEmail,
                $userName,
                $amount,
                $usdAmount,
                $userCurrency,
                $method,
                $referenceId,
                $withdrawalData
            );
            
            sendWithdrawalNotificationToAdmin(
                $userId,
                $userEmail,
                $userName,
                $amount,
                $usdAmount,
                $userCurrency,
                $method,
                $referenceId,
                $withdrawalData
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Withdrawal request submitted successfully! It will be processed within 24-48 hours.',
                'reference_id' => $referenceId
            ]);
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            error_log("Withdrawal Transaction Error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to process withdrawal. Please try again.']);
        }
    } catch (Exception $e) {
        error_log("Withdrawal Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while processing your withdrawal']);
    }
}

// Get wallet balances
function getWalletBalances() {
    global $conn;
    
    try {
        $userId = $_POST['user_id'] ?? '';
        $userCurrency = $_POST['user_currency'] ?? 'USD';
        
        if (empty($userId)) {
            echo json_encode(['success' => false, 'message' => 'User ID is required']);
            return;
        }
        
        // Get user balances from users table
        $stmt = $conn->prepare("SELECT user_balance, profit_balance FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Calculate total balance
        $depositBalance = floatval($user['user_balance']);
        $profitBalance = floatval($user['profit_balance']);
        $totalBalance = $depositBalance + $profitBalance;
        
        // Get pending withdrawals to calculate available balance
        $pendingStmt = $conn->prepare("SELECT SUM(usd_amount) as pending_amount FROM withdrawals WHERE user_id = ? AND status = 'pending'");
        $pendingStmt->bind_param("i", $userId);
        $pendingStmt->execute();
        $pendingResult = $pendingStmt->get_result();
        $pendingData = $pendingResult->fetch_assoc();
        $pendingStmt->close();
        
        $pendingAmount = floatval($pendingData['pending_amount'] ?? 0);
        $availableForWithdrawal = $profitBalance - $pendingAmount;
        
        // Convert to user currency if needed
        if ($userCurrency !== 'USD') {
            // Get exchange rate
            $rateStmt = $conn->prepare("SELECT rate FROM exchange_rates WHERE from_currency = 'USD' AND to_currency = ? AND status = 'active'");
            $rateStmt->bind_param("s", $userCurrency);
            $rateStmt->execute();
            $rateResult = $rateStmt->get_result();
            
            if ($rateResult->num_rows > 0) {
                $rateData = $rateResult->fetch_assoc();
                $rate = $rateData['rate'];
                
                $depositBalance = $depositBalance * $rate;
                $profitBalance = $profitBalance * $rate;
                $totalBalance = $totalBalance * $rate;
                $availableForWithdrawal = $availableForWithdrawal * $rate;
            }
            $rateStmt->close();
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'deposit_balance' => number_format($depositBalance, 2),
                'profit_balance' => number_format($profitBalance, 2),
                'total_balance' => number_format($totalBalance, 2),
                'available_for_withdrawal' => number_format($availableForWithdrawal, 2)
            ]
        ]);
    } catch (Exception $e) {
        error_log("Get Balances Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while fetching balances']);
    }
}

// Send deposit notification to user
function sendDepositNotificationToUser($userEmail, $userName, $amount, $usdAmount, $currency, $method, $referenceId) {
    if (empty($userEmail)) {
        return;
    }
    
    $subject = "Deposit Request Confirmation - Reference: " . $referenceId;
    
    $htmlContent = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Deposit Confirmation</title>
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
            }
            
            body {
                font-family: Arial, sans-serif;
                background-color: var(--dark-bg);
                color: var(--text-color);
                margin: 0;
                padding: 0;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: var(--darker-bg);
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            
            .email-header {
                background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                padding: 30px 20px;
                text-align: center;
            }
            
            .email-header h1 {
                margin: 0;
                font-size: 24px;
                color: white;
            }
            
            .email-body {
                padding: 30px;
                background-color: var(--card-bg);
            }
            
            .transaction-details {
                background-color: rgba(255, 255, 255, 0.05);
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                border-left: 4px solid var(--primary-color);
            }
            
            .detail-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 10px;
                padding-bottom: 10px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            
            .detail-row:last-child {
                border-bottom: none;
                margin-bottom: 0;
                padding-bottom: 0;
            }
            
            .label {
                color: var(--text-muted);
                font-weight: 500;
            }
            
            .value {
                color: var(--text-color);
                font-weight: 600;
            }
            
            .highlight {
                color: var(--primary-color);
                font-weight: bold;
            }
            
            .status-badge {
                display: inline-block;
                background-color: rgba(255, 204, 0, 0.2);
                color: #ffcc00;
                padding: 5px 15px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
            }
            
            .cta-button {
                display: inline-block;
                background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                color: white;
                text-decoration: none;
                padding: 12px 30px;
                border-radius: 5px;
                font-weight: 600;
                margin-top: 20px;
                text-align: center;
            }
            
            .email-footer {
                padding: 20px;
                text-align: center;
                background-color: var(--darker-bg);
                color: var(--text-muted);
                font-size: 12px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
              <div style="text-align: center;">
                    <img src="https://capitalchainhub.pro/assets/images/logo.png" width="100px" alt="Logo">
              </div>
                 <br>
                <h1>Deposit Request Received</h1>
            </div>
            
            <div class="email-body">
                <h2>Hello ' . htmlspecialchars($userName) . ',</h2>
                <p>Your deposit request has been received and is being processed.</p>
                
                <div class="transaction-details">
                    <div class="detail-row">
                        <span class="label">Transaction Type:</span>
                        <span class="value">Deposit</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Amount:</span>
                        <span class="value highlight">' . number_format($amount, 2) . ' ' . htmlspecialchars($currency) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">USD Amount:</span>
                        <span class="value">$' . number_format($usdAmount, 2) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Payment Method:</span>
                        <span class="value">' . ucfirst(str_replace('_', ' ', $method)) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Reference ID:</span>
                        <span class="value highlight">' . $referenceId . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Date:</span>
                        <span class="value">' . date('Y-m-d H:i:s') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Status:</span>
                        <span class="value status-badge">PENDING APPROVAL</span>
                    </div>
                </div>
                
                <p>Our team will review your deposit request and update the status within 24 hours.</p>
                <p>You will receive another email once your deposit has been approved.</p>
                
                <center>
                    <a href="https://capitalchainhub.pro/dashboard" class="cta-button">View Your Dashboard</a>
                </center>
            </div>
            
            <div class="email-footer">
                <p>This is an automated message, please do not reply to this email.</p>
                <p>&copy; ' . date('Y') . ' Capital Chain Hub. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
    
    sendEmail($userEmail, $subject, $htmlContent);
}

// Send deposit notification to admin
function sendDepositNotificationToAdmin($userId, $userEmail, $userName, $amount, $usdAmount, $currency, $method, $referenceId) {
    global $conn;
    
    try {
        // Get admin emails
        $adminStmt = $conn->prepare("SELECT email FROM admin_users WHERE role IN ('admin', 'super_admin') AND status = 'active'");
        $adminStmt->execute();
        $adminResult = $adminStmt->get_result();
        $adminEmails = [];
        while ($row = $adminResult->fetch_assoc()) {
            $adminEmails[] = $row['email'];
        }
        $adminStmt->close();
        
        if (empty($adminEmails)) {
            return; // No admins to notify
        }
        
        $subject = "📥 New Deposit Request - Reference: " . $referenceId;
        
        $htmlContent = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>New Deposit Request</title>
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
                }
                
                body {
                    font-family: Arial, sans-serif;
                    background-color: var(--dark-bg);
                    color: var(--text-color);
                    margin: 0;
                    padding: 0;
                }
                
                .email-container {
                    max-width: 600px;
                    margin: 0 auto;
                    background-color: var(--darker-bg);
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                }
                
                .email-header {
                    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                    padding: 30px 20px;
                    text-align: center;
                }
                
                .email-header h1 {
                    margin: 0;
                    font-size: 24px;
                    color: white;
                }
                
                .email-body {
                    padding: 30px;
                    background-color: var(--card-bg);
                }
                
                .transaction-details {
                    background-color: rgba(255, 255, 255, 0.05);
                    border-radius: 8px;
                    padding: 20px;
                    margin: 20px 0;
                    border-left: 4px solid var(--accent-color);
                }
                
                .detail-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 10px;
                    padding-bottom: 10px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .detail-row:last-child {
                    border-bottom: none;
                    margin-bottom: 0;
                    padding-bottom: 0;
                }
                
                .label {
                    color: var(--text-muted);
                    font-weight: 500;
                    min-width: 150px;
                }
                
                .value {
                    color: var(--text-color);
                    font-weight: 600;
                    text-align: right;
                    flex-grow: 1;
                }
                
                .highlight {
                    color: var(--primary-color);
                    font-weight: bold;
                }
                
                .action-button {
                    display: inline-block;
                    background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
                    color: white;
                    text-decoration: none;
                    padding: 12px 30px;
                    border-radius: 5px;
                    font-weight: 600;
                    margin-top: 20px;
                    text-align: center;
                }
                
                .email-footer {
                    padding: 20px;
                    text-align: center;
                    background-color: var(--darker-bg);
                    color: var(--text-muted);
                    font-size: 12px;
                    border-top: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .admin-note {
                    background-color: rgba(255, 0, 204, 0.1);
                    border: 1px solid var(--accent-color);
                    border-radius: 5px;
                    padding: 15px;
                    margin-top: 20px;
                }
            </style>
        </head>
        <body>
            <div class="email-container">
                <div class="email-header">
                <div style="text-align: center;">
                        <img src="https://capitalchainhub.pro/assets/images/logo.png" width="100px" alt="Logo">
                  </div>
                     <br>
                    <h1>⚠️ ACTION REQUIRED: New Deposit Request</h1>
                </div>
                
                <div class="email-body">
                    <h2>New Deposit Request Received</h2>
                    <p>A user has submitted a new deposit request that requires your attention.</p>
                    
                    <div class="transaction-details">
                        <div class="detail-row">
                            <span class="label">User ID:</span>
                            <span class="value">#' . htmlspecialchars($userId) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">User Name:</span>
                            <span class="value">' . htmlspecialchars($userName) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">User Email:</span>
                            <span class="value">' . htmlspecialchars($userEmail) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Amount:</span>
                            <span class="value highlight">' . number_format($amount, 2) . ' ' . htmlspecialchars($currency) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">USD Amount:</span>
                            <span class="value">$' . number_format($usdAmount, 2) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Payment Method:</span>
                            <span class="value">' . ucfirst(str_replace('_', ' ', $method)) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Reference ID:</span>
                            <span class="value highlight">' . $referenceId . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Date:</span>
                            <span class="value">' . date('Y-m-d H:i:s') . '</span>
                        </div>
                    </div>
                    
                    <div class="admin-note">
                        <strong>Admin Action Required:</strong><br>
                        Please log in to the admin panel to review the receipt/proof and process this deposit request.
                    </div>
                    
                    <center>
                        <a href="https://capitalchainhub.pro/admin/deposits" class="action-button">Review Deposit Request</a>
                    </center>
                </div>
                
                <div class="email-footer">
                    <p>This is an automated notification from the system.</p>
                    <p>&copy; ' . date('Y') . ' Capital Chain Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>';
        
        // Send to all admin emails
        foreach ($adminEmails as $adminEmail) {
            sendEmail($adminEmail, $subject, $htmlContent);
        }
        
    } catch (Exception $e) {
        error_log("Send Deposit Admin Email Error: " . $e->getMessage());
    }
}

// Send withdrawal notification to user
function sendWithdrawalNotificationToUser($userEmail, $userName, $amount, $usdAmount, $currency, $method, $referenceId, $withdrawalData) {
    if (empty($userEmail)) {
        return;
    }
    
    $subject = "Withdrawal Request Confirmation - Reference: " . $referenceId;
    
    $htmlContent = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Withdrawal Confirmation</title>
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
            }
            
            body {
                font-family: Arial, sans-serif;
                background-color: var(--dark-bg);
                color: var(--text-color);
                margin: 0;
                padding: 0;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: var(--darker-bg);
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            
            .email-header {
                background: linear-gradient(135deg, var(--secondary-color), #9900ff);
                padding: 30px 20px;
                text-align: center;
            }
            
            .email-header h1 {
                margin: 0;
                font-size: 24px;
                color: white;
            }
            
            .email-body {
                padding: 30px;
                background-color: var(--card-bg);
            }
            
            .transaction-details {
                background-color: rgba(255, 255, 255, 0.05);
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                border-left: 4px solid var(--secondary-color);
            }
            
            .detail-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 10px;
                padding-bottom: 10px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            
            .detail-row:last-child {
                border-bottom: none;
                margin-bottom: 0;
                padding-bottom: 0;
            }
            
            .label {
                color: var(--text-muted);
                font-weight: 500;
            }
            
            .value {
                color: var(--text-color);
                font-weight: 600;
            }
            
            .highlight {
                color: var(--primary-color);
                font-weight: bold;
            }
            
            .status-badge {
                display: inline-block;
                background-color: rgba(255, 204, 0, 0.2);
                color: #ffcc00;
                padding: 5px 15px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
            }
            
            .account-details {
                background-color: rgba(119, 0, 255, 0.1);
                border-radius: 5px;
                padding: 15px;
                margin-top: 10px;
            }
            
            .cta-button {
                display: inline-block;
                background: linear-gradient(135deg, var(--secondary-color), #9900ff);
                color: white;
                text-decoration: none;
                padding: 12px 30px;
                border-radius: 5px;
                font-weight: 600;
                margin-top: 20px;
                text-align: center;
            }
            
            .email-footer {
                padding: 20px;
                text-align: center;
                background-color: var(--darker-bg);
                color: var(--text-muted);
                font-size: 12px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
            <div style="text-align: center;">
                    <img src="https://capitalchainhub.pro/assets/images/logo.png" width="100px" alt="Logo">
              </div>
                 <br>
                <h1>Withdrawal Request Received</h1>
            </div>
            
            <div class="email-body">
                <h2>Hello ' . htmlspecialchars($userName) . ',</h2>
                <p>Your withdrawal request has been received and is being processed.</p>
                
                <div class="transaction-details">
                    <div class="detail-row">
                        <span class="label">Transaction Type:</span>
                        <span class="value">Withdrawal</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Amount:</span>
                        <span class="value highlight">' . number_format($amount, 2) . ' ' . htmlspecialchars($currency) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">USD Amount:</span>
                        <span class="value">$' . number_format($usdAmount, 2) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Withdrawal Method:</span>
                        <span class="value">' . ucfirst($method) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Reference ID:</span>
                        <span class="value highlight">' . $referenceId . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Date:</span>
                        <span class="value">' . date('Y-m-d H:i:s') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Status:</span>
                        <span class="value status-badge">PENDING APPROVAL</span>
                    </div>
                </div>';
    
    // Add withdrawal method specific details
    if ($method === 'bank') {
        $htmlContent .= '
                <div class="account-details">
                    <h4>Bank Account Details:</h4>
                    <p><strong>Account Name:</strong> ' . htmlspecialchars($withdrawalData['account_name']) . '</p>
                    <p><strong>Account Number:</strong> ' . htmlspecialchars($withdrawalData['account_number']) . '</p>
                    <p><strong>Bank Name:</strong> ' . htmlspecialchars($withdrawalData['bank_name']) . '</p>
                    ' . (!empty($withdrawalData['branch_name']) ? '<p><strong>Branch:</strong> ' . htmlspecialchars($withdrawalData['branch_name']) . '</p>' : '') . '
                </div>';
    } elseif ($method === 'crypto') {
        $htmlContent .= '
                <div class="account-details">
                    <h4>Crypto Details:</h4>
                    <p><strong>Currency:</strong> ' . htmlspecialchars($withdrawalData['crypto_currency']) . '</p>
                    <p><strong>Address:</strong> ' . htmlspecialchars($withdrawalData['crypto_address']) . '</p>
                    <p><strong>Network:</strong> ' . htmlspecialchars($withdrawalData['crypto_network']) . '</p>
                </div>';
    }
    
    $htmlContent .= '
                <p><strong>Processing Time:</strong> Withdrawal requests are typically processed within 24-48 hours.</p>
                <p>You will receive another email once your withdrawal has been approved and processed.</p>
                
                <center>
                    <a href="https://capitalchainhub.pro/dashboard" class="cta-button">View Your Dashboard</a>
                </center>
            </div>
            
            <div class="email-footer">
                <p>This is an automated message, please do not reply to this email.</p>
                <p>&copy; ' . date('Y') . ' Capital Chain Hub. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
    
    sendEmail($userEmail, $subject, $htmlContent);
}

// Send withdrawal notification to admin
function sendWithdrawalNotificationToAdmin($userId, $userEmail, $userName, $amount, $usdAmount, $currency, $method, $referenceId, $withdrawalData) {
    global $conn;
    
    try {
        // Get admin emails
        $adminStmt = $conn->prepare("SELECT email FROM admin_users WHERE role IN ('admin', 'super_admin') AND status = 'active'");
        $adminStmt->execute();
        $adminResult = $adminStmt->get_result();
        $adminEmails = [];
        while ($row = $adminResult->fetch_assoc()) {
            $adminEmails[] = $row['email'];
        }
        $adminStmt->close();
        
        if (empty($adminEmails)) {
            return; // No admins to notify
        }
        
        $subject = "💸 New Withdrawal Request - Reference: " . $referenceId;
        
        $htmlContent = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>New Withdrawal Request</title>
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
                }
                
                body {
                    font-family: Arial, sans-serif;
                    background-color: var(--dark-bg);
                    color: var(--text-color);
                    margin: 0;
                    padding: 0;
                }
                
                .email-container {
                    max-width: 600px;
                    margin: 0 auto;
                    background-color: var(--darker-bg);
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                }
                
                .email-header {
                    background: linear-gradient(135deg, #ff9900, #ff5500);
                    padding: 30px 20px;
                    text-align: center;
                }
                
                .email-header h1 {
                    margin: 0;
                    font-size: 24px;
                    color: white;
                }
                
                .email-body {
                    padding: 30px;
                    background-color: var(--card-bg);
                }
                
                .transaction-details {
                    background-color: rgba(255, 255, 255, 0.05);
                    border-radius: 8px;
                    padding: 20px;
                    margin: 20px 0;
                    border-left: 4px solid #ff9900;
                }
                
                .detail-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 10px;
                    padding-bottom: 10px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .detail-row:last-child {
                    border-bottom: none;
                    margin-bottom: 0;
                    padding-bottom: 0;
                }
                
                .label {
                    color: var(--text-muted);
                    font-weight: 500;
                    min-width: 150px;
                }
                
                .value {
                    color: var(--text-color);
                    font-weight: 600;
                    text-align: right;
                    flex-grow: 1;
                }
                
                .highlight {
                    color: #ff9900;
                    font-weight: bold;
                }
                
                .account-details {
                    background-color: rgba(255, 153, 0, 0.1);
                    border-radius: 5px;
                    padding: 15px;
                    margin-top: 15px;
                    border: 1px solid rgba(255, 153, 0, 0.3);
                }
                
                .action-button {
                    display: inline-block;
                    background: linear-gradient(135deg, #ff9900, #ff5500);
                    color: white;
                    text-decoration: none;
                    padding: 12px 30px;
                    border-radius: 5px;
                    font-weight: 600;
                    margin-top: 20px;
                    text-align: center;
                }
                
                .email-footer {
                    padding: 20px;
                    text-align: center;
                    background-color: var(--darker-bg);
                    color: var(--text-muted);
                    font-size: 12px;
                    border-top: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .admin-note {
                    background-color: rgba(255, 153, 0, 0.1);
                    border: 1px solid #ff9900;
                    border-radius: 5px;
                    padding: 15px;
                    margin-top: 20px;
                }
            </style>
        </head>
        <body>
            <div class="email-container">
                <div class="email-header">
                <div style="text-align: center;">
                        <img src="https://capitalchainhub.pro/assets/images/logo.png" width="100px" alt="Logo">
                  </div>
                     <br>
                    <h1>⚠️ ACTION REQUIRED: New Withdrawal Request</h1>
                </div>
                
                <div class="email-body">
                    <h2>New Withdrawal Request Received</h2>
                    <p>A user has submitted a new withdrawal request that requires your attention.</p>
                    
                    <div class="transaction-details">
                        <div class="detail-row">
                            <span class="label">User ID:</span>
                            <span class="value">#' . htmlspecialchars($userId) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">User Name:</span>
                            <span class="value">' . htmlspecialchars($userName) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">User Email:</span>
                            <span class="value">' . htmlspecialchars($userEmail) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Amount:</span>
                            <span class="value highlight">' . number_format($amount, 2) . ' ' . htmlspecialchars($currency) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">USD Amount:</span>
                            <span class="value">$' . number_format($usdAmount, 2) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Withdrawal Method:</span>
                            <span class="value">' . ucfirst($method) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Reference ID:</span>
                            <span class="value highlight">' . $referenceId . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Date:</span>
                            <span class="value">' . date('Y-m-d H:i:s') . '</span>
                        </div>
                    </div>';
        
        // Add withdrawal method specific details
        if ($method === 'bank') {
            $htmlContent .= '
                    <div class="account-details">
                        <h4>Bank Account Details:</h4>
                        <p><strong>Account Name:</strong> ' . htmlspecialchars($withdrawalData['account_name']) . '</p>
                        <p><strong>Account Number:</strong> ' . htmlspecialchars($withdrawalData['account_number']) . '</p>
                        <p><strong>Bank Name:</strong> ' . htmlspecialchars($withdrawalData['bank_name']) . '</p>
                        <p><strong>Swift Code:</strong> ' . htmlspecialchars($withdrawalData['swift_code']) . '</p>
                        ' . (!empty($withdrawalData['branch_name']) ? '<p><strong>Branch:</strong> ' . htmlspecialchars($withdrawalData['branch_name']) . '</p>' : '') . '
                    </div>';
        } elseif ($method === 'crypto') {
            $htmlContent .= '
                    <div class="account-details">
                        <h4>Crypto Details:</h4>
                        <p><strong>Currency:</strong> ' . htmlspecialchars($withdrawalData['crypto_currency']) . '</p>
                        <p><strong>Address:</strong> ' . htmlspecialchars($withdrawalData['crypto_address']) . '</p>
                        <p><strong>Network:</strong> ' . htmlspecialchars($withdrawalData['crypto_network']) . '</p>
                    </div>';
        }
        
        $htmlContent .= '
                    <div class="admin-note">
                        <strong>Admin Action Required:</strong><br>
                        Please log in to the admin panel to review and process this withdrawal request. Ensure sufficient funds are available before approving.
                    </div>
                    
                    <center>
                        <a href="https://capitalchainhub.pro/admin/withdrawals" class="action-button">Review Withdrawal Request</a>
                    </center>
                </div>
                
                <div class="email-footer">
                    <p>This is an automated notification from the system.</p>
                    <p>&copy; ' . date('Y') . ' Capital Chain Hub. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>';
        
        // Send to all admin emails
        foreach ($adminEmails as $adminEmail) {
            sendEmail($adminEmail, $subject, $htmlContent);
        }
        
    } catch (Exception $e) {
        error_log("Send Withdrawal Admin Email Error: " . $e->getMessage());
    }
}

// Send email
function sendEmail($to, $subject, $body) {
    global $mailer;
    
    try {
        if (!$mailer) {
            initializeMailer();
        }
        
        $mail = clone $mailer; // Use clone to avoid issues with multiple recipients
        
        $mail->clearAddresses();
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Email Send Error: " . $e->getMessage());
        return false;
    }
}

// Handle request
function handleRequest() {
    global $conn;
    
    // Check if connection exists
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        return;
    }
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'deposit':
            processDeposit();
            break;
        case 'withdrawal':
            processWithdrawal();
            break;
        case 'get_balances':
            getWalletBalances();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}

// Main execution
try {
    initializeDatabase();
    initializeMailer();
    
    // Configure SMTP with your details
    configureSMTP(
        'mail.capitalchainhub.pro',  // SMTP Host
        'noreply@capitalchainhub.pro', // SMTP Username
        'capital@123',         // SMTP Password
        587,                     // Port
        'tls'                    // Encryption
    );
    
    handleRequest();
} catch (Exception $e) {
    error_log("Wallet Controller Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred']);
}
?>