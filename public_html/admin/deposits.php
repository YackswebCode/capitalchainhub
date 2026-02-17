<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once 'config/database.php';

// Include PHPMailer
require_once '../controller/PHPMailer/src/Exception.php';
require_once '../controller/PHPMailer/src/PHPMailer.php';
require_once '../controller/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Get database connection
$conn = getConnection();

// Initialize PHPMailer
function initializeMailer() {
    $mailer = new PHPMailer(true);
    
    try {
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
    
    return $mailer;
}

// Send email
function sendEmail($to, $subject, $body) {
    try {
        $mail = initializeMailer();
        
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

// Function to send deposit status update email to user
function sendDepositStatusEmail($userEmail, $userName, $depositData, $newStatus, $adminNotes = '', $referenceId) {
    if (empty($userEmail)) {
        return false;
    }
    
    $statusMessages = [
        'approved' => 'Your deposit has been approved!',
        'rejected' => 'Your deposit has been rejected.',
        'completed' => 'Your deposit has been completed successfully!',
        'pending' => 'Your deposit status has been updated to pending.'
    ];
    
    $statusColors = [
        'approved' => '#00ff88',
        'rejected' => '#ff4d6d',
        'completed' => '#00d4ff',
        'pending' => '#ffaa00'
    ];
    
    $statusMessage = $statusMessages[$newStatus] ?? 'Your deposit status has been updated.';
    $statusColor = $statusColors[$newStatus] ?? '#00d4ff';
    
    $subject = "Deposit Status Update - " . strtoupper($newStatus) . " - Reference: " . $referenceId;
    
    $htmlContent = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Deposit Status Update</title>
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
                background: linear-gradient(135deg, ' . $statusColor . ', var(--secondary-color));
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
                border-left: 4px solid ' . $statusColor . ';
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
                color: ' . $statusColor . ';
                font-weight: bold;
            }
            
            .status-badge {
                display: inline-block;
                background-color: ' . $statusColor . '20;
                color: ' . $statusColor . ';
                padding: 5px 15px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
            }
            
            .cta-button {
                display: inline-block;
                background: linear-gradient(135deg, ' . $statusColor . ', var(--secondary-color));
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
            
            .admin-notes {
                background-color: rgba(255, 255, 255, 0.05);
                border-radius: 5px;
                padding: 15px;
                margin-top: 15px;
                border-left: 3px solid ' . $statusColor . ';
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
              <div style="text-align: center;">
                    <img src="https://capitalchainhub.pro/assets/images/logo.png" alt="Logo" style="max-width: 150px;">
              </div>
                 <br>
                <h1>Deposit Status Update</h1>
            </div>
            
            <div class="email-body">
                <h2>Hello ' . htmlspecialchars($userName) . ',</h2>
                <p>' . $statusMessage . '</p>
                
                <div class="transaction-details">
                    <div class="detail-row">
                        <span class="label">Transaction Type:</span>
                        <span class="value">Deposit</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Amount:</span>
                        <span class="value highlight">' . number_format($depositData['amount'], 2) . ' ' . htmlspecialchars($depositData['currency']) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Payment Method:</span>
                        <span class="value">' . ucwords(str_replace('_', ' ', $depositData['payment_method'])) . '</span>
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
                        <span class="value status-badge">' . strtoupper($newStatus) . '</span>
                    </div>
                </div>';
    
    // Add admin notes if provided
    if (!empty($adminNotes)) {
        $htmlContent .= '
                <div class="admin-notes">
                    <h4>Admin Notes:</h4>
                    <p>' . nl2br(htmlspecialchars($adminNotes)) . '</p>
                </div>';
    }
    
    // Add balance update information if approved or completed
    if (in_array($newStatus, ['approved', 'completed'])) {
        $htmlContent .= '
                <div class="admin-notes" style="background-color: rgba(0, 255, 136, 0.1); border-left-color: #00ff88;">
                    <h4>Balance Updated:</h4>
                    <p>Your account balance has been updated with the deposited amount.</p>
                </div>';
    }
    
    $htmlContent .= '
                <p>You can view the details of this transaction in your dashboard.</p>
                
                <center>
                    <a href="https://capitalchainhub.pro/dashboard" class="cta-button">View Your Dashboard</a>
                </center>
            </div>
            
            <div class="email-footer">
                <p>This is an automated message, please do not reply to this email.</p>
                <p>If you have any questions, please contact our support team.</p>
                <p>&copy; ' . date('Y') . ' Capital Chain Hub. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
    
    return sendEmail($userEmail, $subject, $htmlContent);
}

// Function to get user details
function getUserDetails($conn, $userId) {
    $stmt = $conn->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user ?: ['email' => '', 'first_name' => 'User', 'last_name' => ''];
}

// Handle form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$deposit_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle deposit status update
if (isset($_POST['update_deposit'])) {
    $deposit_id = intval($_POST['deposit_id']);
    $status = trim($_POST['status']);
    $admin_notes = trim($_POST['admin_notes']);
    $transaction_ref = trim($_POST['transaction_ref']);
    
    // Validate
    $errors = [];
    $allowed_statuses = ['pending', 'approved', 'rejected', 'completed'];
    if (!in_array($status, $allowed_statuses)) {
        $errors[] = "Invalid status selected";
    }
    
    if (empty($errors)) {
        // First, get current deposit to check status and get user details
        $check_stmt = $conn->prepare("SELECT status, user_id, amount, currency, payment_method, reference_id FROM deposits WHERE id = ?");
        $check_stmt->bind_param("i", $deposit_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $deposit = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($deposit) {
            // Start transaction for atomic operations
            $conn->begin_transaction();
            
            try {
                $current_status = $deposit['status'];
                
                // Update deposit status
                $update_stmt = $conn->prepare("UPDATE deposits SET status = ?, admin_notes = ?, transaction_ref = ?, updated_at = NOW() WHERE id = ?");
                $update_stmt->bind_param("sssi", $status, $admin_notes, $transaction_ref, $deposit_id);
                
                if (!$update_stmt->execute()) {
                    throw new Exception("Error updating deposit!");
                }
                
                $update_stmt->close();
                
                // Handle user balance updates based on status change
                // If changing TO approved or completed FROM pending
                if (($current_status == 'pending' && ($status == 'approved' || $status == 'completed')) ||
                    ($current_status == 'approved' && $status == 'completed')) {
                    
                    // Only add balance if we're moving from a non-balance-added state
                    if (!($current_status == 'approved' && $status == 'completed')) {
                        // Update user's balance
                        $update_balance_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance + ? WHERE id = ?");
                        $update_balance_stmt->bind_param("di", $deposit['amount'], $deposit['user_id']);
                        
                        if (!$update_balance_stmt->execute()) {
                            throw new Exception("Error updating user balance!");
                        }
                        $update_balance_stmt->close();
                        
                        // Log balance update
                        $balance_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'deposit', ?, ?, ?, ?, ?)");
                        $description = "Deposit #{$deposit_id} " . ($status == 'approved' ? 'approved' : 'completed');
                        $balance_log_stmt->bind_param("idsssi", $deposit['user_id'], $deposit['amount'], $deposit['currency'], $deposit_id, $description, $_SESSION['admin_id']);
                        $balance_log_stmt->execute();
                        $balance_log_stmt->close();
                    }
                }
                
                // If changing TO rejected FROM approved or completed (deduct balance)
                if (($current_status == 'approved' || $current_status == 'completed') && $status == 'rejected') {
                    // Deduct user's balance
                    $deduct_balance_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance - ? WHERE id = ?");
                    $deduct_balance_stmt->bind_param("di", $deposit['amount'], $deposit['user_id']);
                    
                    if (!$deduct_balance_stmt->execute()) {
                        // Check if balance would go negative
                        $check_balance_stmt = $conn->prepare("SELECT user_balance FROM users WHERE id = ?");
                        $check_balance_stmt->bind_param("i", $deposit['user_id']);
                        $check_balance_stmt->execute();
                        $balance_result = $check_balance_stmt->get_result();
                        $user_balance = $balance_result->fetch_assoc()['user_balance'];
                        $check_balance_stmt->close();
                        
                        if ($user_balance < $deposit['amount']) {
                            throw new Exception("User does not have sufficient balance to deduct!");
                        } else {
                            throw new Exception("Error deducting user balance!");
                        }
                    }
                    $deduct_balance_stmt->close();
                    
                    // Log balance deduction
                    $balance_deduction_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'refund', ?, ?, ?, ?, ?)");
                    $deduction_description = "Deposit #{$deposit_id} rejected - Balance deducted";
                    $balance_deduction_log_stmt->bind_param("idsssi", $deposit['user_id'], $deposit['amount'], $deposit['currency'], $deposit_id, $deduction_description, $_SESSION['admin_id']);
                    $balance_deduction_log_stmt->execute();
                    $balance_deduction_log_stmt->close();
                }
                
                // Commit transaction
                $conn->commit();
                
                // Get user details for email notification
                $userDetails = getUserDetails($conn, $deposit['user_id']);
                
                // Prepare deposit data for email
                $depositData = [
                    'amount' => $deposit['amount'],
                    'currency' => $deposit['currency'],
                    'payment_method' => $deposit['payment_method']
                ];
                
                // Send email notification to user
                if (!empty($userDetails['email'])) {
                    $emailSent = sendDepositStatusEmail(
                        $userDetails['email'],
                        $userDetails['first_name'] . ' ' . $userDetails['last_name'],
                        $depositData,
                        $status,
                        $admin_notes,
                        $deposit['reference_id']
                    );
                    
                    if (!$emailSent) {
                        error_log("Failed to send email notification for deposit #{$deposit_id}");
                    }
                }
                
                $_SESSION['success_msg'] = "Deposit status updated successfully!";
                
                // Add note if balance was updated
                if (($current_status == 'pending' && ($status == 'approved' || $status == 'completed')) ||
                    ($current_status == 'approved' && $status == 'completed')) {
                    $_SESSION['success_msg'] .= " User's balance has been updated.";
                }
                
                // Add email notification note
                if (!empty($userDetails['email'])) {
                    $_SESSION['success_msg'] .= " Email notification sent to user.";
                }
                
                // Log this action
                $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                $action_desc = "Updated deposit #{$deposit_id} status from {$current_status} to {$status}";
                $ip = $_SERVER['REMOTE_ADDR'];
                $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $admin_notes, $ip);
                $log_stmt->execute();
                $log_stmt->close();
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_msg'] = $e->getMessage();
                header("Location: deposits.php");
                exit();
            }
        } else {
            $_SESSION['error_msg'] = "Deposit not found!";
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
    
    header("Location: deposits.php");
    exit();
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_deposits'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_ids = array_map('intval', $_POST['selected_deposits']);
    
    if (!empty($selected_ids)) {
        $ids_string = implode(',', $selected_ids);
        
        $allowed_actions = ['approved', 'rejected', 'completed', 'delete'];
        if (in_array($bulk_action, $allowed_actions)) {
            // Start transaction for bulk operations
            $conn->begin_transaction();
            
            try {
                if ($bulk_action == 'delete') {
                    // Delete selected deposits (only if they're not already processed)
                    $delete_stmt = $conn->prepare("DELETE FROM deposits WHERE id IN ($ids_string) AND status IN ('pending', 'rejected')");
                    if ($delete_stmt->execute()) {
                        $affected_rows = $delete_stmt->affected_rows;
                        $_SESSION['success_msg'] = "Deleted $affected_rows deposit(s)!";
                        
                        // Log this action
                        $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                        $action_desc = "Bulk deleted $affected_rows deposits";
                        $ip = $_SERVER['REMOTE_ADDR'];
                        $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $ids_string, $ip);
                        $log_stmt->execute();
                        $log_stmt->close();
                    } else {
                        throw new Exception("Error deleting deposits!");
                    }
                    $delete_stmt->close();
                } else {
                    // For bulk status updates, we need to handle balance updates
                    $user_balance_updates = [];
                    $user_deductions = [];
                    
                    // First get all deposits that are being updated and their current status
                    $get_deposits_stmt = $conn->prepare("SELECT d.id, d.user_id, d.amount, d.currency, d.payment_method, d.reference_id, d.status, u.email, u.first_name, u.last_name FROM deposits d JOIN users u ON d.user_id = u.id WHERE d.id IN ($ids_string)");
                    $get_deposits_stmt->execute();
                    $deposits_result = $get_deposits_stmt->get_result();
                    $deposits_to_update = [];
                    
                    while ($deposit_row = $deposits_result->fetch_assoc()) {
                        $deposits_to_update[] = $deposit_row;
                    }
                    $get_deposits_stmt->close();
                    
                    if ($bulk_action == 'approved' || $bulk_action == 'completed') {
                        // Group amounts by user for balance update
                        foreach ($deposits_to_update as $deposit) {
                            // Only update balance if changing from pending to approved/completed
                            if ($deposit['status'] == 'pending' && ($bulk_action == 'approved' || $bulk_action == 'completed')) {
                                $user_id = $deposit['user_id'];
                                if (!isset($user_balance_updates[$user_id])) {
                                    $user_balance_updates[$user_id] = [
                                        'amount' => 0,
                                        'currency' => $deposit['currency'],
                                        'deposit_ids' => [],
                                        'user_email' => $deposit['email'],
                                        'user_name' => $deposit['first_name'] . ' ' . $deposit['last_name']
                                    ];
                                }
                                $user_balance_updates[$user_id]['amount'] += $deposit['amount'];
                                $user_balance_updates[$user_id]['deposit_ids'][] = $deposit['id'];
                            }
                        }
                        
                        // Update user balances
                        foreach ($user_balance_updates as $user_id => $update_data) {
                            $update_user_balance_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance + ? WHERE id = ?");
                            $update_user_balance_stmt->bind_param("di", $update_data['amount'], $user_id);
                            
                            if (!$update_user_balance_stmt->execute()) {
                                throw new Exception("Error updating user #{$user_id} balance!");
                            }
                            $update_user_balance_stmt->close();
                            
                            // Log balance transactions
                            $deposit_ids_str = implode(',', $update_data['deposit_ids']);
                            $balance_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'deposit', ?, ?, ?, ?, ?)");
                            $description = "Bulk deposit approval (#{$deposit_ids_str})";
                            $balance_log_stmt->bind_param("idsssi", $user_id, $update_data['amount'], $update_data['currency'], $deposit_ids_str, $description, $_SESSION['admin_id']);
                            $balance_log_stmt->execute();
                            $balance_log_stmt->close();
                        }
                    } else if ($bulk_action == 'rejected') {
                        // Handle bulk rejections - need to deduct balance for approved/completed deposits
                        foreach ($deposits_to_update as $deposit) {
                            if ($deposit['status'] == 'approved' || $deposit['status'] == 'completed') {
                                $user_id = $deposit['user_id'];
                                if (!isset($user_deductions[$user_id])) {
                                    $user_deductions[$user_id] = [
                                        'amount' => 0,
                                        'currency' => $deposit['currency'],
                                        'deposit_ids' => [],
                                        'user_email' => $deposit['email'],
                                        'user_name' => $deposit['first_name'] . ' ' . $deposit['last_name']
                                    ];
                                }
                                $user_deductions[$user_id]['amount'] += $deposit['amount'];
                                $user_deductions[$user_id]['deposit_ids'][] = $deposit['id'];
                            }
                        }
                        
                        // Deduct user balances
                        foreach ($user_deductions as $user_id => $deduction_data) {
                            $deduct_user_balance_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance - ? WHERE id = ?");
                            $deduct_user_balance_stmt->bind_param("di", $deduction_data['amount'], $user_id);
                            
                            if (!$deduct_user_balance_stmt->execute()) {
                                throw new Exception("Error deducting user #{$user_id} balance!");
                            }
                            $deduct_user_balance_stmt->close();
                            
                            // Log balance deductions
                            $deposit_ids_str = implode(',', $deduction_data['deposit_ids']);
                            $balance_deduction_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'refund', ?, ?, ?, ?, ?)");
                            $deduction_description = "Bulk deposit rejection (#{$deposit_ids_str})";
                            $balance_deduction_log_stmt->bind_param("idsssi", $user_id, $deduction_data['amount'], $deduction_data['currency'], $deposit_ids_str, $deduction_description, $_SESSION['admin_id']);
                            $balance_deduction_log_stmt->execute();
                            $balance_deduction_log_stmt->close();
                        }
                    }
                    
                    // Update status for selected deposits
                    $update_stmt = $conn->prepare("UPDATE deposits SET status = ?, updated_at = NOW() WHERE id IN ($ids_string)");
                    $update_stmt->bind_param("s", $bulk_action);
                    
                    if ($update_stmt->execute()) {
                        $affected_rows = $update_stmt->affected_rows;
                        $balance_update_note = '';
                        
                        if (($bulk_action == 'approved' || $bulk_action == 'completed') && !empty($user_balance_updates)) {
                            $balance_update_note = " User balances updated for " . count($user_balance_updates) . " user(s).";
                        } else if ($bulk_action == 'rejected' && !empty($user_deductions)) {
                            $balance_update_note = " User balances deducted for " . count($user_deductions) . " user(s).";
                        }
                        
                        $_SESSION['success_msg'] = "Updated $affected_rows deposit(s) to $bulk_action!$balance_update_note";
                        
                        // Send email notifications for bulk actions
                        $emails_sent = 0;
                        foreach ($deposits_to_update as $deposit) {
                            if (!empty($deposit['email'])) {
                                $depositData = [
                                    'amount' => $deposit['amount'],
                                    'currency' => $deposit['currency'],
                                    'payment_method' => $deposit['payment_method']
                                ];
                                
                                $emailSent = sendDepositStatusEmail(
                                    $deposit['email'],
                                    $deposit['first_name'] . ' ' . $deposit['last_name'],
                                    $depositData,
                                    $bulk_action,
                                    'Your deposit status has been updated via bulk action.',
                                    $deposit['reference_id']
                                );
                                
                                if ($emailSent) {
                                    $emails_sent++;
                                }
                            }
                        }
                        
                        if ($emails_sent > 0) {
                            $_SESSION['success_msg'] .= " Email notifications sent to $emails_sent user(s).";
                        }
                        
                        // Log this action
                        $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                        $action_desc = "Bulk updated $affected_rows deposits to $bulk_action";
                        $ip = $_SERVER['REMOTE_ADDR'];
                        $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $ids_string, $ip);
                        $log_stmt->execute();
                        $log_stmt->close();
                    } else {
                        throw new Exception("Error updating deposits!");
                    }
                    $update_stmt->close();
                }
                
                // Commit transaction
                $conn->commit();
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_msg'] = $e->getMessage();
                header("Location: deposits.php");
                exit();
            }
        }
    }
    
    header("Location: deposits.php");
    exit();
}

// Handle receipt upload
if (isset($_POST['upload_receipt'])) {
    $deposit_id = intval($_POST['deposit_id']);
    $receipt_file = trim($_POST['receipt_file']);
    
    if (!empty($receipt_file)) {
        $update_stmt = $conn->prepare("UPDATE deposits SET receipt_file = ? WHERE id = ?");
        $update_stmt->bind_param("si", $receipt_file, $deposit_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Receipt file updated successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating receipt file!";
        }
        $update_stmt->close();
    }
    
    header("Location: deposits.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$method_filter = isset($_GET['method']) ? $_GET['method'] : '';
$currency_filter = isset($_GET['currency']) ? $_GET['currency'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (d.reference_id LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR d.transaction_ref LIKE ? OR d.crypto_address LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND d.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($method_filter) && $method_filter != 'all') {
    $where_clause .= " AND d.payment_method = ?";
    $params[] = $method_filter;
    $types .= 's';
}

if (!empty($currency_filter) && $currency_filter != 'all') {
    $where_clause .= " AND d.currency = ?";
    $params[] = $currency_filter;
    $types .= 's';
}

if ($user_id > 0) {
    $where_clause .= " AND d.user_id = ?";
    $params[] = $user_id;
    $types .= 'i';
}

if ($min_amount !== '') {
    $where_clause .= " AND d.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND d.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(d.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(d.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM deposits d LEFT JOIN users u ON d.user_id = u.id $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_deposits = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_deposits / $limit);
$offset = ($page - 1) * $limit;

// Get deposits with user information
$query = "SELECT d.*, 
          u.username, 
          u.email, 
          u.first_name,
          u.last_name,
          u.phone,
          u.country,
          u.user_balance,  -- Added user balance
          u.status as user_status,
          u.created_at as user_created,
          u.credit_score,
          u.total_loans,
          u.active_loans,
          u.loan_limit,
          u.total_cards,
          u.active_cards,
          u.card_limit,
          u.referral_count,
          u.referral_level,
          (SELECT SUM(amount) FROM deposits WHERE user_id = d.user_id AND status = 'completed') as total_deposited,
          (SELECT COUNT(*) FROM deposits WHERE user_id = d.user_id) as total_deposit_requests
          FROM deposits d 
          LEFT JOIN users u ON d.user_id = u.id 
          $where_clause 
          ORDER BY FIELD(d.status, 'pending', 'approved', 'rejected', 'completed'), d.created_at DESC 
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$deposits = [];
while ($row = $result->fetch_assoc()) {
    // Calculate full name
    $row['full_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
    $deposits[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_deposits,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_deposits,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_deposits,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_deposits,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_deposits,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_received,
    AVG(CASE WHEN status = 'completed' THEN amount ELSE NULL END) as avg_deposit
    FROM deposits";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get method statistics
$method_stats_query = "SELECT 
    payment_method,
    COUNT(*) as count,
    SUM(amount) as total_amount,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as received_amount
    FROM deposits 
    GROUP BY payment_method";
$method_stats_result = $conn->query($method_stats_query);
$method_stats = [];
while ($row = $method_stats_result->fetch_assoc()) {
    $method_stats[] = $row;
}

// Get currency statistics
$currency_stats_query = "SELECT 
    currency,
    COUNT(*) as count,
    SUM(amount) as total_amount
    FROM deposits 
    GROUP BY currency";
$currency_stats_result = $conn->query($currency_stats_query);
$currency_stats = [];
while ($row = $currency_stats_result->fetch_assoc()) {
    $currency_stats[] = $row;
}

// Store messages for display
$success_msg = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$error_msg = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';

// Clear messages after displaying
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposits Management | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap5.min.css">
    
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
            --success-color: #00ff88;
            --warning-color: #ffaa00;
            --danger-color: #ff4d6d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-color);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            background-color: var(--darker-bg);
            min-height: 100vh;
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            border-right: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            position: sticky;
            top: 0;
            background-color: var(--darker-bg);
            z-index: 1;
        }
        
        .brand-logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .sidebar-menu {
            padding: 20px 0;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover,
        .menu-item.active {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            width: 24px;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        /* Top Navbar */
        .top-navbar {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Cards */
        .stat-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.1);
            border-color: rgba(0, 212, 255, 0.3);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-icon.total { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.pending { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.completed { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.received { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        /* Tables */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        /* DataTables Custom Styling */
        .dataTables_wrapper {
            color: var(--text-color);
        }
        
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: var(--text-color) !important;
        }
        
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            border-radius: 8px;
            padding: 5px 10px;
        }
        
        .dataTables_wrapper .dataTables_length select:focus,
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background-color: rgba(15, 21, 37, 0.7) !important;
            border: 1px solid rgba(0, 212, 255, 0.2) !important;
            color: var(--text-color) !important;
            border-radius: 6px !important;
            margin: 0 2px !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color)) !important;
            color: white !important;
            border-color: var(--primary-color) !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background-color: rgba(0, 212, 255, 0.1) !important;
            color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            background-color: rgba(15, 21, 37, 0.3) !important;
            color: var(--text-muted) !important;
            border-color: rgba(0, 212, 255, 0.1) !important;
        }
        
        /* Custom table styling */
        .table {
            color: var(--text-color);
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            font-weight: 600;
            padding: 12px 15px;
            border-top: none;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
            padding: 10px 15px;
        }
        
        .table tbody tr {
            transition: all 0.2s;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        /* Status badges */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
        }
        
        .badge-success { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-warning { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-danger { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-info { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-primary { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
        /* Action buttons */
        .btn-admin {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
            color: white;
        }
        
        .btn-outline-admin {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-admin:hover {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
        }
        
        .btn-sm-admin {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        
        .btn-success { background-color: var(--success-color); border-color: var(--success-color); }
        .btn-warning { background-color: var(--warning-color); border-color: var(--warning-color); }
        .btn-danger { background-color: var(--danger-color); border-color: var(--danger-color); }
        
        /* Mobile Toggle Button */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 101;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 99;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Form controls */
        .form-control, .form-select, .form-check-input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: rgba(15, 21, 37, 0.9);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        /* Alert messages */
        .alert-success {
            background-color: rgba(0, 255, 136, 0.2);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(255, 77, 109, 0.2);
            border-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        /* Deposit status colors */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .status-approved { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .status-completed { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .status-rejected { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* User status badges */
        .user-status-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .user-active { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .user-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .user-suspended { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* Method badges */
        .method-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .method-bank { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .method-crypto { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        .method-card { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        .method-paypal { background-color: rgba(0, 136, 204, 0.2); color: #0088cc; }
        
        /* Currency badges */
        .currency-badge {
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 600;
            background-color: rgba(255, 170, 0, 0.2);
            color: var(--warning-color);
        }
        
        /* Checkbox styling */
        .form-check-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        /* Bulk action container */
        .bulk-actions-container {
            background-color: rgba(0, 212, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: none;
        }
        
        .bulk-actions-container.active {
            display: block;
        }
        
        /* User credit score indicator */
        .credit-score {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .credit-score-excellent { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .credit-score-good { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .credit-score-fair { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .credit-score-poor { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* Payment method icons */
        .payment-method-icon {
            font-size: 1.2rem;
            margin-right: 5px;
        }
        
        .method-bank .payment-method-icon { color: var(--primary-color); }
        .method-crypto .payment-method-icon { color: var(--secondary-color); }
        .method-card .payment-method-icon { color: var(--accent-color); }
        
        /* Balance display */
        .user-balance {
            padding: 4px 8px;
            border-radius: 6px;
            background-color: rgba(0, 255, 136, 0.1);
            color: var(--success-color);
            font-weight: 600;
            border: 1px solid rgba(0, 255, 136, 0.3);
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .top-navbar {
                margin-top: 60px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }
        
        /* Modal styling */
        .modal-content {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 212, 255, 0.1);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }
        
        /* DataTables buttons */
        .dt-button {
            background-color: rgba(15, 21, 37, 0.7) !important;
            border: 1px solid rgba(0, 212, 255, 0.2) !important;
            color: var(--text-color) !important;
            border-radius: 6px !important;
            margin: 0 2px !important;
        }
        
        .dt-button:hover {
            background-color: rgba(0, 212, 255, 0.1) !important;
            color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
        }
        
        /* Crypto address styling */
        .crypto-address {
            font-family: monospace;
            font-size: 0.85rem;
            background-color: rgba(0, 0, 0, 0.3);
            padding: 5px 10px;
            border-radius: 6px;
            word-break: break-all;
            border: 1px solid rgba(119, 0, 255, 0.3);
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Action dropdown */
        .action-dropdown {
            min-width: 150px;
        }
        
        /* User avatar in table */
        .user-avatar-sm {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        
        /* Tooltip styling */
        .tooltip-inner {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 6px;
            max-width: 300px;
        }
        
        .tooltip.bs-tooltip-top .tooltip-arrow::before {
            border-top-color: var(--primary-color);
        }
        
        .tooltip.bs-tooltip-bottom .tooltip-arrow::before {
            border-bottom-color: var(--primary-color);
        }
        
        /* Quick action buttons */
        .quick-action-btn {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 2px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .quick-action-btn:hover {
            transform: scale(1.1);
        }
        
        .quick-approve { background-color: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .quick-approve:hover { background-color: rgba(0, 255, 136, 0.2); }
        
        .quick-reject { background-color: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .quick-reject:hover { background-color: rgba(255, 77, 109, 0.2); }
        
        .quick-complete { background-color: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .quick-complete:hover { background-color: rgba(0, 212, 255, 0.2); }
        
        .quick-view { background-color: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .quick-view:hover { background-color: rgba(119, 0, 255, 0.2); }
    </style>
</head>
<body>
    <!-- Sidebar Toggle for Mobile -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <?php 
    $page_title = "Deposits Management";
    include('layout/sidebar.php'); 
    ?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <?php include('layout/navbar.php'); ?>
        
        <!-- Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0">Deposits Management</h3>
                <small class="text-muted">Review and process user deposit requests</small>
            </div>
            <div>
                <span class="badge bg-warning me-2">
                    <i class="fas fa-clock me-1"></i> <?php echo $stats['pending_deposits']; ?> Pending
                </span>
                <button class="btn btn-admin" onclick="refreshPage()">
                    <i class="fas fa-sync-alt me-2"></i> Refresh
                </button>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon total">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_deposits']); ?></div>
                    <div class="stat-label">Total Deposits</div>
                    <div class="text-muted small">$<?php echo number_format($stats['total_received'], 2); ?> received</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_deposits']); ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="text-muted small">Awaiting verification</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon completed">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['completed_deposits']); ?></div>
                    <div class="stat-label">Completed</div>
                    <div class="text-muted small">Successfully processed</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon received">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo $stats['avg_deposit']; ?></div>
                    <div class="stat-label">Average Deposit</div>
                    <div class="text-muted small">Per completed transaction</div>
                </div>
            </div>
        </div>
        
        <!-- Method & Currency Statistics -->
        <div class="row mb-4">
            <!-- Method Statistics -->
            <div class="col-xl-8 col-lg-8 col-md-12">
                <div class="table-container">
                    <h5 class="mb-3">Payment Methods Summary</h5>
                    <div class="row">
                        <?php foreach ($method_stats as $method): 
                            $method_class = 'method-bank';
                            $method_icon = 'fa-university';
                            
                            if (strpos(strtolower($method['payment_method']), 'crypto') !== false) {
                                $method_class = 'method-crypto';
                                $method_icon = 'fa-bitcoin';
                            } elseif (strpos(strtolower($method['payment_method']), 'card') !== false) {
                                $method_class = 'method-card';
                                $method_icon = 'fa-credit-card';
                            } elseif (strpos(strtolower($method['payment_method']), 'paypal') !== false) {
                                $method_class = 'method-paypal';
                                $method_icon = 'fa-paypal';
                            }
                        ?>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center p-3" style="background-color: rgba(0,0,0,0.2); border-radius: 8px;">
                                <div>
                                    <div class="<?php echo $method_class; ?> d-flex align-items-center">
                                        <i class="fas <?php echo $method_icon; ?> payment-method-icon"></i>
                                        <span><?php echo ucwords(str_replace('_', ' ', $method['payment_method'])); ?></span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold"><?php echo $method['count']; ?> deposits</div>
                                    <div class="text-muted small">$<?php echo number_format($method['total_amount'], 2); ?> total</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Currency Statistics -->
            <div class="col-xl-4 col-lg-4 col-md-12">
                <div class="table-container">
                    <h5 class="mb-3">Currency Distribution</h5>
                    <div class="row">
                        <?php foreach ($currency_stats as $currency): ?>
                        <div class="col-12 mb-3">
                            <div class="d-flex justify-content-between align-items-center p-3" style="background-color: rgba(0,0,0,0.2); border-radius: 8px;">
                                <div>
                                    <span class="currency-badge"><?php echo $currency['currency']; ?></span>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold"><?php echo $currency['count']; ?> deposits</div>
                                    <div class="text-muted small"><?php echo $currency['currency']; ?> <?php echo number_format($currency['total_amount'], 2); ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bulk Actions -->
        <div class="bulk-actions-container" id="bulkActionsContainer">
            <form method="POST" action="deposits.php" class="row g-3 align-items-center">
                <div class="col-auto">
                    <strong><span id="selectedCount">0</span> deposit(s) selected</strong>
                </div>
                <div class="col-auto">
                    <select class="form-select" name="bulk_action" required>
                        <option value="">Choose action...</option>
                        <option value="approved">Mark as Approved</option>
                        <option value="rejected">Mark as Rejected</option>
                        <option value="completed">Mark as Completed</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-admin" onclick="return confirmBulkAction()">
                        <i class="fas fa-play me-2"></i> Apply
                    </button>
                    <button type="button" class="btn btn-outline-admin" onclick="clearSelection()">
                        <i class="fas fa-times me-2"></i> Clear
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Deposits Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Deposit Requests</h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-admin" onclick="toggleFilters()">
                        <i class="fas fa-filter me-2"></i> Filters
                    </button>
                    <div class="text-muted">
                        Total: <?php echo $total_deposits; ?> deposits
                    </div>
                </div>
            </div>
            
            <!-- Filters Section (Hidden by default) -->
            <div id="filtersSection" class="mb-4" style="display: none;">
                <form method="GET" action="deposits.php" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="search" placeholder="Search by ID, User, TX Ref..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="method">
                            <option value="all" <?php echo $method_filter == 'all' ? 'selected' : ''; ?>>All Methods</option>
                            <option value="bank_transfer" <?php echo $method_filter == 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="crypto" <?php echo $method_filter == 'crypto' ? 'selected' : ''; ?>>Cryptocurrency</option>
                            <option value="credit_card" <?php echo $method_filter == 'credit_card' ? 'selected' : ''; ?>>Credit Card</option>
                            <option value="paypal" <?php echo $method_filter == 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="currency">
                            <option value="all" <?php echo $currency_filter == 'all' ? 'selected' : ''; ?>>All Currencies</option>
                            <option value="USD" <?php echo $currency_filter == 'USD' ? 'selected' : ''; ?>>USD</option>
                            <option value="EUR" <?php echo $currency_filter == 'EUR' ? 'selected' : ''; ?>>EUR</option>
                            <option value="GBP" <?php echo $currency_filter == 'GBP' ? 'selected' : ''; ?>>GBP</option>
                            <option value="BTC" <?php echo $currency_filter == 'BTC' ? 'selected' : ''; ?>>BTC</option>
                            <option value="ETH" <?php echo $currency_filter == 'ETH' ? 'selected' : ''; ?>>ETH</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="input-group">
                            <input type="date" class="form-control" name="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
                            <span class="input-group-text">to</span>
                            <input type="date" class="form-control" name="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-admin flex-grow-1">
                                <i class="fas fa-filter"></i> Apply
                            </button>
                            <a href="deposits.php" class="btn btn-outline-admin">
                                <i class="fas fa-redo"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Additional filters -->
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="min_amount" placeholder="Min Amount" 
                               value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01" min="0">
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="max_amount" placeholder="Max Amount" 
                               value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01" min="0">
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="user_id" placeholder="User ID" 
                               value="<?php echo $user_id > 0 ? $user_id : ''; ?>" min="1">
                    </div>
                </form>
            </div>
            
            <?php if (empty($deposits)): ?>
            <div class="text-center py-5">
                <i class="fas fa-database fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No deposits found</h5>
                <p class="text-muted">No deposit requests match your current filters</p>
                <a href="deposits.php" class="btn btn-admin mt-3">
                    <i class="fas fa-redo me-2"></i> Reset Filters
                </a>
            </div>
            <?php else: ?>
            
            <div class="table-responsive">
                <table id="depositsTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th width="30">
                                <input type="checkbox" class="form-check-input" id="selectAll">
                            </th>
                            <th>Reference ID</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deposits as $deposit): 
                            // Determine credit score class
                            $credit_score_class = 'credit-score-fair';
                            if ($deposit['credit_score'] >= 800) {
                                $credit_score_class = 'credit-score-excellent';
                            } elseif ($deposit['credit_score'] >= 700) {
                                $credit_score_class = 'credit-score-good';
                            } elseif ($deposit['credit_score'] >= 600) {
                                $credit_score_class = 'credit-score-fair';
                            } else {
                                $credit_score_class = 'credit-score-poor';
                            }
                            
                            // Determine user status class
                            $user_status_class = 'user-pending';
                            if ($deposit['user_status'] == 'active') {
                                $user_status_class = 'user-active';
                            } elseif ($deposit['user_status'] == 'suspended') {
                                $user_status_class = 'user-suspended';
                            }
                            
                            // Determine method class and icon
                            $method_class = 'method-bank';
                            $method_icon = 'fa-university';
                            
                            if (strpos(strtolower($deposit['payment_method']), 'crypto') !== false) {
                                $method_class = 'method-crypto';
                                $method_icon = 'fa-bitcoin';
                            } elseif (strpos(strtolower($deposit['payment_method']), 'card') !== false) {
                                $method_class = 'method-card';
                                $method_icon = 'fa-credit-card';
                            } elseif (strpos(strtolower($deposit['payment_method']), 'paypal') !== false) {
                                $method_class = 'method-paypal';
                                $method_icon = 'fa-paypal';
                            }
                        ?>
                        <tr data-deposit-id="<?php echo $deposit['id']; ?>">
                            <td>
                                <input type="checkbox" class="form-check-input deposit-checkbox" 
                                       value="<?php echo $deposit['id']; ?>">
                            </td>
                            <td>
                                <div class="fw-bold">#<?php echo $deposit['reference_id']; ?></div>
                                <small class="text-muted">ID: <?php echo $deposit['id']; ?></small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar-sm me-2">
                                        <?php echo strtoupper(substr($deposit['first_name'] ?: 'U', 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?php echo htmlspecialchars($deposit['full_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($deposit['email']); ?></small>
                                        <div>
                                            <span class="user-status-badge <?php echo $user_status_class; ?> me-2">
                                                <?php echo ucfirst($deposit['user_status']); ?>
                                            </span>
                                            <span class="credit-score <?php echo $credit_score_class; ?>">
                                                <?php echo $deposit['credit_score']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold"><?php echo $deposit['currency']; ?> <?php echo number_format($deposit['amount'], 2); ?></div>
                                <small class="text-muted">
                                    Balance: $<?php echo number_format($deposit['user_balance'] ?: 0, 2); ?>
                                </small>
                            </td>
                            <td>
                                <div class="<?php echo $method_class; ?>">
                                    <i class="fas <?php echo $method_icon; ?> me-1"></i>
                                    <?php echo ucwords(str_replace('_', ' ', $deposit['payment_method'])); ?>
                                </div>
                                <?php if (!empty($deposit['transaction_ref'])): ?>
                                <small class="text-muted d-block">Ref: <?php echo substr($deposit['transaction_ref'], 0, 15); ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $deposit['status']; ?>">
                                    <?php echo ucfirst($deposit['status']); ?>
                                </span>
                                <div class="text-muted small">
                                    <?php echo date('M d, H:i', strtotime($deposit['created_at'])); ?>
                                </div>
                            </td>
                            <td>
                                <div><?php echo date('Y-m-d', strtotime($deposit['created_at'])); ?></div>
                                <div class="text-muted small"><?php echo date('H:i:s', strtotime($deposit['created_at'])); ?></div>
                            </td>
                            <td>
                                <div class="d-flex">
                                    <!-- Quick Actions -->
                                    <?php if ($deposit['status'] == 'pending'): ?>
                                    <div class="quick-action-btn quick-approve" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#approveModal<?php echo $deposit['id']; ?>"
                                         title="Approve">
                                        <i class="fas fa-check"></i>
                                    </div>
                                    <div class="quick-action-btn quick-reject" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#rejectModal<?php echo $deposit['id']; ?>"
                                         title="Reject">
                                        <i class="fas fa-times"></i>
                                    </div>
                                    <?php elseif ($deposit['status'] == 'approved'): ?>
                                    <div class="quick-action-btn quick-complete" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#completeModal<?php echo $deposit['id']; ?>"
                                         title="Mark as Completed">
                                        <i class="fas fa-check-double"></i>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="quick-action-btn quick-view" 
                                         data-bs-toggle="modal" 
                                         data-bs-target="#updateModal<?php echo $deposit['id']; ?>"
                                         title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </div>
                                    
                                    <!-- Dropdown for more actions -->
                                    <div class="dropdown ms-2">
                                        <button class="btn btn-sm btn-outline-admin dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu action-dropdown">
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $deposit['id']; ?>">
                                                    <i class="fas fa-edit me-2"></i> Edit
                                                </a>
                                            </li>
                                            <?php if (!empty($deposit['receipt_file'])): ?>
                                            <li>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#receiptModal<?php echo $deposit['id']; ?>">
                                                    <i class="fas fa-receipt me-2"></i> View Receipt
                                                </a>
                                            </li>
                                            <?php endif; ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="#" onclick="confirmDelete(<?php echo $deposit['id']; ?>, '<?php echo addslashes($deposit['reference_id']); ?>')">
                                                    <i class="fas fa-trash me-2"></i> Delete
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Initialize DataTables -->
            <script>
                $(document).ready(function() {
                    $('#depositsTable').DataTable({
                        "pageLength": 25,
                        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                        "order": [[6, 'desc']], // Sort by date descending
                        "responsive": true,
                        "language": {
                            "search": "Search:",
                            "lengthMenu": "Show _MENU_ entries",
                            "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                            "paginate": {
                                "first": "First",
                                "last": "Last",
                                "next": "Next",
                                "previous": "Previous"
                            }
                        },
                        "initComplete": function() {
                            // Add custom search input
                            $('.dataTables_filter input').addClass('form-control').attr('placeholder', 'Search deposits...');
                            $('.dataTables_length select').addClass('form-select');
                        }
                    });
                });
            </script>
            
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modals -->
    <?php foreach ($deposits as $deposit): ?>
    <!-- Update Modal -->
    <div class="modal fade" id="updateModal<?php echo $deposit['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Deposit #<?php echo $deposit['reference_id']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="deposits.php">
                    <div class="modal-body">
                        <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" required>
                                    <option value="pending" <?php echo $deposit['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $deposit['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="completed" <?php echo $deposit['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="rejected" <?php echo $deposit['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Transaction Reference</label>
                                <input type="text" class="form-control" name="transaction_ref" 
                                       value="<?php echo htmlspecialchars($deposit['transaction_ref']); ?>"
                                       placeholder="e.g., Bank Transaction ID, TX Hash...">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Admin Notes</label>
                            <textarea class="form-control" name="admin_notes" rows="3" 
                                      placeholder="Add notes about this deposit..."><?php echo htmlspecialchars($deposit['admin_notes']); ?></textarea>
                            <small class="text-muted">These notes are visible to admins only</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Changing status to "Approved" or "Completed" will automatically update the user's balance.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-warning">
                                    <i class="fas fa-user me-2"></i>
                                    <strong>User:</strong> <?php echo htmlspecialchars($deposit['full_name']); ?><br>
                                    <strong>Current Balance:</strong> $<?php echo number_format($deposit['user_balance'] ?: 0, 2); ?><br>
                                    <strong>Deposit Amount:</strong> <?php echo $deposit['currency']; ?> <?php echo number_format($deposit['amount'], 2); ?><br>
                                    <strong>New Balance After Approval:</strong> $<?php echo number_format(($deposit['user_balance'] ?: 0) + $deposit['amount'], 2); ?><br>
                                    <strong>Email:</strong> <?php echo htmlspecialchars($deposit['email']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_deposit" class="btn btn-admin">Update Deposit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal<?php echo $deposit['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Deposit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="deposits.php">
                    <div class="modal-body">
                        <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                        <input type="hidden" name="status" value="approved">
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Are you sure you want to approve this deposit?
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Amount:</label>
                            <div class="fw-bold"><?php echo $deposit['currency']; ?> <?php echo number_format($deposit['amount'], 2); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">User:</label>
                            <div class="fw-bold"><?php echo htmlspecialchars($deposit['full_name']); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Balance:</label>
                            <div class="fw-bold">$<?php echo number_format($deposit['user_balance'] ?: 0, 2); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Balance After Approval:</label>
                            <div class="fw-bold text-success">$<?php echo number_format(($deposit['user_balance'] ?: 0) + $deposit['amount'], 2); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Transaction Reference (Optional)</label>
                            <input type="text" class="form-control" name="transaction_ref" 
                                   value="<?php echo htmlspecialchars($deposit['transaction_ref']); ?>"
                                   placeholder="e.g., Bank Transaction ID, TX Hash...">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Admin Notes (Optional)</label>
                            <textarea class="form-control" name="admin_notes" rows="2" 
                                      placeholder="Add notes about approval..."></textarea>
                        </div>
                        
                        <div class="alert alert-success">
                            <i class="fas fa-info-circle me-2"></i>
                            User's balance will be automatically updated upon approval.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_deposit" class="btn btn-success">Approve Deposit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal<?php echo $deposit['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Deposit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="deposits.php">
                    <div class="modal-body">
                        <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                        <input type="hidden" name="status" value="rejected">
                        
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Are you sure you want to reject this deposit?
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason for Rejection *</label>
                            <textarea class="form-control" name="admin_notes" rows="3" required 
                                      placeholder="Please provide a reason for rejection..."></textarea>
                            <small class="text-muted">This will be shown to the user</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> If this deposit was previously approved or completed, the user's balance will be automatically deducted.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_deposit" class="btn btn-danger">Reject Deposit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Complete Modal -->
    <div class="modal fade" id="completeModal<?php echo $deposit['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mark as Completed</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="deposits.php">
                    <div class="modal-body">
                        <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                        <input type="hidden" name="status" value="completed">
                        
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Mark this deposit as completed?
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Transaction Reference (Optional)</label>
                            <input type="text" class="form-control" name="transaction_ref" 
                                   value="<?php echo htmlspecialchars($deposit['transaction_ref']); ?>"
                                   placeholder="e.g., Bank Transaction ID, TX Hash...">
                            <small class="text-muted">Add payment reference for record keeping</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Admin Notes (Optional)</label>
                            <textarea class="form-control" name="admin_notes" rows="2" 
                                      placeholder="Add completion notes..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> If this deposit was already approved, the balance was already updated. If it was pending, the balance will be updated now.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_deposit" class="btn btn-success">Mark as Completed</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal<?php echo $deposit['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Deposit Receipt #<?php echo $deposit['reference_id']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($deposit['receipt_file'])): 
                        $file_ext = strtolower(pathinfo($deposit['receipt_file'], PATHINFO_EXTENSION));
                        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])): 
                    ?>
                        <img src="../uploads/receipts/<?php echo htmlspecialchars($deposit['receipt_file']); ?>" 
                             class="img-fluid rounded" 
                             alt="Deposit Receipt">
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file fa-3x mb-3 text-muted"></i>
                            <h5>Receipt File</h5>
                            <p class="text-muted">File format: <?php echo strtoupper($file_ext); ?></p>
                            <a href="<?php echo htmlspecialchars($deposit['receipt_file']); ?>" 
                               class="btn btn-admin" 
                               target="_blank">
                                <i class="fas fa-download me-2"></i> Download Receipt
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="deposits.php" class="mt-4">
                        <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Update Receipt URL</label>
                            <input type="url" class="form-control" name="receipt_file" 
                                   value="<?php echo htmlspecialchars($deposit['receipt_file']); ?>"
                                   placeholder="https://example.com/receipt.jpg">
                        </div>
                        <div class="text-end">
                            <button type="submit" name="upload_receipt" class="btn btn-admin">Update Receipt</button>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-receipt fa-3x mb-3 text-muted"></i>
                        <h5 class="text-muted">No Receipt Available</h5>
                        <p class="text-muted">No receipt file has been uploaded for this deposit.</p>
                        
                        <form method="POST" action="deposits.php" class="mt-4">
                            <input type="hidden" name="deposit_id" value="<?php echo $deposit['id']; ?>">
                            <div class="mb-3">
                                <label class="form-label">Add Receipt URL</label>
                                <input type="url" class="form-control" name="receipt_file" 
                                       placeholder="https://example.com/receipt.jpg">
                            </div>
                            <div class="text-end">
                                <button type="submit" name="upload_receipt" class="btn btn-admin">Add Receipt</button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.4.1/js/responsive.bootstrap5.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });
        
        // Close sidebar when clicking overlay
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Handle bulk selection
        const selectAllCheckbox = document.getElementById('selectAll');
        const bulkActionsContainer = document.getElementById('bulkActionsContainer');
        const selectedCountSpan = document.getElementById('selectedCount');
        
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            document.querySelectorAll('.deposit-checkbox').forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            updateBulkActions();
        });
        
        // Delegate checkbox change events
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('deposit-checkbox')) {
                updateBulkActions();
            }
        });
        
        function updateBulkActions() {
            const selectedCount = document.querySelectorAll('.deposit-checkbox:checked').length;
            selectedCountSpan.textContent = selectedCount;
            
            if (selectedCount > 0) {
                bulkActionsContainer.classList.add('active');
                // Update indeterminate state
                const totalCheckboxes = document.querySelectorAll('.deposit-checkbox').length;
                selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalCheckboxes;
                selectAllCheckbox.checked = selectedCount === totalCheckboxes;
            } else {
                bulkActionsContainer.classList.remove('active');
                selectAllCheckbox.indeterminate = false;
                selectAllCheckbox.checked = false;
            }
        }
        
        function clearSelection() {
            document.querySelectorAll('.deposit-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
            updateBulkActions();
        }
        
        function confirmBulkAction() {
            const selectedCount = document.querySelectorAll('.deposit-checkbox:checked').length;
            const action = document.querySelector('select[name="bulk_action"]').value;
            
            if (!action) {
                alert('Please select an action');
                return false;
            }
            
            if (selectedCount === 0) {
                alert('Please select at least one deposit');
                return false;
            }
            
            let message = '';
            switch(action) {
                case 'approved':
                    message = `Are you sure you want to approve ${selectedCount} deposit(s)? User balances will be updated.`;
                    break;
                case 'rejected':
                    message = `Are you sure you want to reject ${selectedCount} deposit(s)?`;
                    break;
                case 'completed':
                    message = `Are you sure you want to mark ${selectedCount} deposit(s) as completed? User balances will be updated if not already done.`;
                    break;
                case 'delete':
                    message = `Are you sure you want to delete ${selectedCount} deposit(s)? This action cannot be undone!`;
                    break;
            }
            
            return confirm(message);
        }
        
        function confirmDelete(depositId, referenceId) {
            if (confirm(`Are you sure you want to delete deposit #${referenceId}? This action cannot be undone!`)) {
                // Create a form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'deposits.php';
                
                const input1 = document.createElement('input');
                input1.type = 'hidden';
                input1.name = 'bulk_action';
                input1.value = 'delete';
                
                const input2 = document.createElement('input');
                input2.type = 'hidden';
                input2.name = 'selected_deposits[]';
                input2.value = depositId;
                
                form.appendChild(input1);
                form.appendChild(input2);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function refreshPage() {
            location.reload();
        }
        
        function toggleFilters() {
            const filtersSection = document.getElementById('filtersSection');
            filtersSection.style.display = filtersSection.style.display === 'none' ? 'block' : 'none';
        }
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Auto-open modal if there's an action
        <?php if ($action == 'update' && $deposit_id > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const updateModal = new bootstrap.Modal(document.getElementById('updateModal<?php echo $deposit_id; ?>'));
            updateModal.show();
        });
        <?php endif; ?>
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>