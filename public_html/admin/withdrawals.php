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

// Function to send withdrawal status update email to user
function sendWithdrawalStatusEmail($userEmail, $userName, $withdrawalData, $newStatus, $adminNotes = '', $referenceId) {
    if (empty($userEmail)) {
        return false;
    }
    
    $statusMessages = [
        'approved' => 'Your withdrawal request has been approved!',
        'rejected' => 'Your withdrawal request has been rejected.',
        'completed' => 'Your withdrawal has been completed successfully!',
        'pending' => 'Your withdrawal status has been updated to pending.'
    ];
    
    $statusColors = [
        'approved' => '#00d4ff',
        'rejected' => '#ff4d6d',
        'completed' => '#00ff88',
        'pending' => '#ffaa00'
    ];
    
    $statusMessage = $statusMessages[$newStatus] ?? 'Your withdrawal status has been updated.';
    $statusColor = $statusColors[$newStatus] ?? '#00d4ff';
    
    $subject = "Withdrawal Status Update - " . strtoupper($newStatus) . " - Reference: " . $referenceId;
    
    $htmlContent = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Withdrawal Status Update</title>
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
            
            .balance-update {
                background-color: rgba(0, 255, 136, 0.1);
                border-radius: 5px;
                padding: 15px;
                margin-top: 15px;
                border-left: 3px solid #00ff88;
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
                <h1>Withdrawal Status Update</h1>
            </div>
            
            <div class="email-body">
                <h2>Hello ' . htmlspecialchars($userName) . ',</h2>
                <p>' . $statusMessage . '</p>
                
                <div class="transaction-details">
                    <div class="detail-row">
                        <span class="label">Transaction Type:</span>
                        <span class="value">Withdrawal</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Amount:</span>
                        <span class="value highlight">$' . number_format($withdrawalData['amount'], 2) . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Payment Method:</span>
                        <span class="value">' . ucwords($withdrawalData['method']) . '</span>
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
    
    // Add balance update information
    if ($newStatus == 'approved') {
        $htmlContent .= '
                <div class="balance-update">
                    <h4>Balance Update:</h4>
                    <p>The amount of $' . number_format($withdrawalData['amount'], 2) . ' has been deducted from your profit balance as your withdrawal has been approved.</p>
                </div>';
    } elseif ($newStatus == 'rejected') {
        $htmlContent .= '
                <div class="balance-update" style="background-color: rgba(255, 77, 109, 0.1); border-left-color: #ff4d6d;">
                    <h4>Balance Update:</h4>
                    <p>Your profit balance has been refunded with $' . number_format($withdrawalData['amount'], 2) . ' as your withdrawal has been rejected.</p>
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
$withdrawal_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle withdrawal status update
if (isset($_POST['update_withdrawal'])) {
    $withdrawal_id = intval($_POST['withdrawal_id']);
    $status = trim($_POST['status']);
    $admin_notes = trim($_POST['admin_notes']);
    
    // Validate
    $errors = [];
    $allowed_statuses = ['pending', 'approved', 'rejected', 'completed'];
    if (!in_array($status, $allowed_statuses)) {
        $errors[] = "Invalid status selected";
    }
    
    if (empty($errors)) {
        // First, get current withdrawal to check status and user info
        $check_stmt = $conn->prepare("SELECT status, user_id, amount, method, reference_id FROM withdrawals WHERE id = ?");
        $check_stmt->bind_param("i", $withdrawal_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $withdrawal = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if ($withdrawal) {
            $old_status = $withdrawal['status'];
            $user_id = $withdrawal['user_id'];
            $amount = $withdrawal['amount'];
            $method = $withdrawal['method'];
            $reference_id = $withdrawal['reference_id'];
            
            // Start transaction for data consistency
            $conn->begin_transaction();
            
            try {
                // Check if user has sufficient profit_balance when approving
                if ($status == 'approved' && $old_status != 'approved') {
                    // Get current user balance
                    $balance_stmt = $conn->prepare("SELECT profit_balance FROM users WHERE id = ?");
                    $balance_stmt->bind_param("i", $user_id);
                    $balance_stmt->execute();
                    $balance_result = $balance_stmt->get_result();
                    $user_data = $balance_result->fetch_assoc();
                    $balance_stmt->close();
                    
                    if ($user_data['profit_balance'] < $amount) {
                        throw new Exception("User has insufficient profit balance. Required: $" . number_format($amount, 2) . ", Available: $" . number_format($user_data['profit_balance'], 2));
                    }
                    
                    // Deduct from user's profit_balance
                    $deduct_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance - ? WHERE id = ?");
                    $deduct_stmt->bind_param("di", $amount, $user_id);
                    if (!$deduct_stmt->execute()) {
                        throw new Exception("Failed to deduct from user balance");
                    }
                    $deduct_stmt->close();
                    
                    // Log balance deduction
                    $balance_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'withdrawal', ?, 'USD', ?, ?, ?)");
                    $description = "Withdrawal #{$withdrawal_id} approved - Balance deducted";
                    $balance_log_stmt->bind_param("idssi", $user_id, $amount, $reference_id, $description, $_SESSION['admin_id']);
                    $balance_log_stmt->execute();
                    $balance_log_stmt->close();
                }
                
                // If status is changing from approved to rejected/other status, refund the amount
                if ($old_status == 'approved' && ($status == 'rejected' || $status == 'pending')) {
                    // Refund to user's profit_balance
                    $refund_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance + ? WHERE id = ?");
                    $refund_stmt->bind_param("di", $amount, $user_id);
                    if (!$refund_stmt->execute()) {
                        throw new Exception("Failed to refund user balance");
                    }
                    $refund_stmt->close();
                    
                    // Log balance refund
                    $balance_refund_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'refund', ?, 'USD', ?, ?, ?)");
                    $refund_description = "Withdrawal #{$withdrawal_id} status changed to {$status} - Balance refunded";
                    $balance_refund_stmt->bind_param("idssi", $user_id, $amount, $reference_id, $refund_description, $_SESSION['admin_id']);
                    $balance_refund_stmt->execute();
                    $balance_refund_stmt->close();
                }
                
                // Update withdrawal status
                $update_stmt = $conn->prepare("UPDATE withdrawals SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
                $update_stmt->bind_param("ssi", $status, $admin_notes, $withdrawal_id);
                
                if (!$update_stmt->execute()) {
                    throw new Exception("Error updating withdrawal status");
                }
                $update_stmt->close();
                
                // Get user details for email notification
                $userDetails = getUserDetails($conn, $user_id);
                
                // Prepare withdrawal data for email
                $withdrawalData = [
                    'amount' => $amount,
                    'method' => $method
                ];
                
                // Send email notification to user
                if (!empty($userDetails['email'])) {
                    $emailSent = sendWithdrawalStatusEmail(
                        $userDetails['email'],
                        $userDetails['first_name'] . ' ' . $userDetails['last_name'],
                        $withdrawalData,
                        $status,
                        $admin_notes,
                        $reference_id
                    );
                    
                    if (!$emailSent) {
                        error_log("Failed to send email notification for withdrawal #{$withdrawal_id}");
                    }
                }
                
                // Log this action
                $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                $action_desc = "Updated withdrawal #{$withdrawal_id} status from {$old_status} to {$status}";
                $ip = $_SERVER['REMOTE_ADDR'];
                $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $admin_notes, $ip);
                $log_stmt->execute();
                $log_stmt->close();
                
                // Commit transaction
                $conn->commit();
                $_SESSION['success_msg'] = "Withdrawal status updated successfully!";
                
                // Add balance update note
                if ($status == 'approved' && $old_status != 'approved') {
                    $_SESSION['success_msg'] .= " User's profit balance has been deducted.";
                } elseif ($old_status == 'approved' && ($status == 'rejected' || $status == 'pending')) {
                    $_SESSION['success_msg'] .= " User's profit balance has been refunded.";
                }
                
                // Add email notification note
                if (!empty($userDetails['email'])) {
                    $_SESSION['success_msg'] .= " Email notification sent to user.";
                }
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_msg'] = $e->getMessage();
            }
        } else {
            $_SESSION['error_msg'] = "Withdrawal not found!";
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
    
    header("Location: withdrawals.php");
    exit();
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_withdrawals'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_ids = array_map('intval', $_POST['selected_withdrawals']);
    
    if (!empty($selected_ids)) {
        $ids_string = implode(',', $selected_ids);
        
        $allowed_actions = ['approved', 'rejected', 'completed', 'delete'];
        if (in_array($bulk_action, $allowed_actions)) {
            if ($bulk_action == 'delete') {
                // Only delete withdrawals that haven't been approved (to prevent deleting processed withdrawals)
                $delete_stmt = $conn->prepare("DELETE FROM withdrawals WHERE id IN ($ids_string) AND status IN ('pending', 'rejected')");
                if ($delete_stmt->execute()) {
                    $affected_rows = $delete_stmt->affected_rows;
                    $_SESSION['success_msg'] = "Deleted $affected_rows withdrawal(s)!";
                    
                    // Log this action
                    $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                    $action_desc = "Bulk deleted $affected_rows withdrawals";
                    $ip = $_SERVER['REMOTE_ADDR'];
                    $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $ids_string, $ip);
                    $log_stmt->execute();
                    $log_stmt->close();
                } else {
                    $_SESSION['error_msg'] = "Error deleting withdrawals!";
                }
                $delete_stmt->close();
            } else {
                // Start transaction for bulk updates
                $conn->begin_transaction();
                
                try {
                    // First, get all selected withdrawals with their current status and user info
                    $select_stmt = $conn->prepare("SELECT w.*, u.email, u.first_name, u.last_name FROM withdrawals w JOIN users u ON w.user_id = u.id WHERE w.id IN ($ids_string)");
                    $select_stmt->execute();
                    $result = $select_stmt->get_result();
                    $withdrawals = [];
                    $user_emails = []; // Store user emails for notifications
                    while ($row = $result->fetch_assoc()) {
                        $withdrawals[] = $row;
                        // Store user info for email
                        if (!empty($row['email'])) {
                            $user_emails[$row['id']] = [
                                'email' => $row['email'],
                                'name' => $row['first_name'] . ' ' . $row['last_name'],
                                'amount' => $row['amount'],
                                'method' => $row['method'],
                                'reference_id' => $row['reference_id'],
                                'old_status' => $row['status']
                            ];
                        }
                    }
                    $select_stmt->close();
                    
                    // Process each withdrawal
                    foreach ($withdrawals as $withdrawal) {
                        $old_status = $withdrawal['status'];
                        
                        // Check if status is actually changing
                        if ($old_status != $bulk_action) {
                            // Handle balance adjustments for approval
                            if ($bulk_action == 'approved' && $old_status != 'approved') {
                                // Check user balance
                                $balance_stmt = $conn->prepare("SELECT profit_balance FROM users WHERE id = ?");
                                $balance_stmt->bind_param("i", $withdrawal['user_id']);
                                $balance_stmt->execute();
                                $balance_result = $balance_stmt->get_result();
                                $user_data = $balance_result->fetch_assoc();
                                $balance_stmt->close();
                                
                                if ($user_data['profit_balance'] < $withdrawal['amount']) {
                                    throw new Exception("User ID {$withdrawal['user_id']} has insufficient balance for withdrawal #{$withdrawal['id']}");
                                }
                                
                                // Deduct balance
                                $deduct_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance - ? WHERE id = ?");
                                $deduct_stmt->bind_param("di", $withdrawal['amount'], $withdrawal['user_id']);
                                if (!$deduct_stmt->execute()) {
                                    throw new Exception("Failed to deduct from user ID {$withdrawal['user_id']}");
                                }
                                $deduct_stmt->close();
                                
                                // Log balance deduction
                                $balance_log_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'withdrawal', ?, 'USD', ?, ?, ?)");
                                $description = "Bulk withdrawal approval (#{$withdrawal['id']})";
                                $balance_log_stmt->bind_param("idssi", $withdrawal['user_id'], $withdrawal['amount'], $withdrawal['reference_id'], $description, $_SESSION['admin_id']);
                                $balance_log_stmt->execute();
                                $balance_log_stmt->close();
                            }
                            
                            // Handle refund if changing from approved to rejected
                            if ($old_status == 'approved' && $bulk_action == 'rejected') {
                                $refund_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance + ? WHERE id = ?");
                                $refund_stmt->bind_param("di", $withdrawal['amount'], $withdrawal['user_id']);
                                if (!$refund_stmt->execute()) {
                                    throw new Exception("Failed to refund user ID {$withdrawal['user_id']}");
                                }
                                $refund_stmt->close();
                                
                                // Log balance refund
                                $balance_refund_stmt = $conn->prepare("INSERT INTO balance_transactions (user_id, type, amount, currency, reference_id, description, admin_id) VALUES (?, 'refund', ?, 'USD', ?, ?, ?)");
                                $refund_description = "Bulk withdrawal rejection (#{$withdrawal['id']})";
                                $balance_refund_stmt->bind_param("idssi", $withdrawal['user_id'], $withdrawal['amount'], $withdrawal['reference_id'], $refund_description, $_SESSION['admin_id']);
                                $balance_refund_stmt->execute();
                                $balance_refund_stmt->close();
                            }
                        }
                    }
                    
                    // Update all withdrawals
                    $update_stmt = $conn->prepare("UPDATE withdrawals SET status = ?, updated_at = NOW() WHERE id IN ($ids_string)");
                    $update_stmt->bind_param("s", $bulk_action);
                    
                    if ($update_stmt->execute()) {
                        $affected_rows = $update_stmt->affected_rows;
                        
                        // Send email notifications for bulk actions
                        $emails_sent = 0;
                        foreach ($user_emails as $withdrawal_id => $user_info) {
                            if (!empty($user_info['email'])) {
                                $withdrawalData = [
                                    'amount' => $user_info['amount'],
                                    'method' => $user_info['method']
                                ];
                                
                                $emailSent = sendWithdrawalStatusEmail(
                                    $user_info['email'],
                                    $user_info['name'],
                                    $withdrawalData,
                                    $bulk_action,
                                    'Your withdrawal status has been updated via bulk action.',
                                    $user_info['reference_id']
                                );
                                
                                if ($emailSent) {
                                    $emails_sent++;
                                }
                            }
                        }
                        
                        // Add balance update note
                        $balance_update_note = '';
                        if ($bulk_action == 'approved') {
                            $balance_update_note = " User profit balances have been deducted.";
                        } elseif ($bulk_action == 'rejected') {
                            $balance_update_note = " User profit balances have been refunded where applicable.";
                        }
                        
                        // Add email notification note
                        $email_note = '';
                        if ($emails_sent > 0) {
                            $email_note = " Email notifications sent to $emails_sent user(s).";
                        }
                        
                        $_SESSION['success_msg'] = "Updated $affected_rows withdrawal(s) to $bulk_action!$balance_update_note$email_note";
                        
                        // Log this action
                        $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                        $action_desc = "Bulk updated $affected_rows withdrawals to $bulk_action";
                        $ip = $_SERVER['REMOTE_ADDR'];
                        $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action_desc, $ids_string, $ip);
                        $log_stmt->execute();
                        $log_stmt->close();
                        
                        $conn->commit();
                    } else {
                        throw new Exception("Error updating withdrawals!");
                    }
                    $update_stmt->close();
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $_SESSION['error_msg'] = $e->getMessage();
                }
            }
        }
    }
    
    header("Location: withdrawals.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$method_filter = isset($_GET['method']) ? $_GET['method'] : '';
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
    $where_clause .= " AND (w.reference_id LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR w.notes LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND w.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($method_filter) && $method_filter != 'all') {
    $where_clause .= " AND w.method = ?";
    $params[] = $method_filter;
    $types .= 's';
}

if ($user_id > 0) {
    $where_clause .= " AND w.user_id = ?";
    $params[] = $user_id;
    $types .= 'i';
}

if ($min_amount !== '') {
    $where_clause .= " AND w.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND w.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(w.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(w.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM withdrawals w LEFT JOIN users u ON w.user_id = u.id $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_withdrawals = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_withdrawals / $limit);
$offset = ($page - 1) * $limit;

// Get withdrawals with user information including profit_balance
$query = "SELECT w.*, 
          u.username, 
          u.email, 
          u.first_name,
          u.last_name,
          u.phone,
          u.country,
          u.status as user_status,
          u.created_at as user_created,
          u.credit_score,
          u.total_loans,
          u.active_loans,
          u.loan_limit,
          u.profit_balance,
          (SELECT SUM(amount) FROM withdrawals WHERE user_id = w.user_id AND status = 'completed') as total_withdrawn,
          (SELECT COUNT(*) FROM withdrawals WHERE user_id = w.user_id) as total_withdrawal_requests
          FROM withdrawals w 
          LEFT JOIN users u ON w.user_id = u.id 
          $where_clause 
          ORDER BY FIELD(w.status, 'pending', 'approved', 'rejected', 'completed'), w.created_at DESC 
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

$withdrawals = [];
while ($row = $result->fetch_assoc()) {
    // Parse withdrawal data JSON if exists
    if (!empty($row['withdrawal_data'])) {
        $row['withdrawal_details'] = json_decode($row['withdrawal_data'], true);
    } else {
        $row['withdrawal_details'] = [];
    }
    
    // Calculate full name
    $row['full_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
    $withdrawals[] = $row;
}

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_withdrawals,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_withdrawals,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_withdrawals,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_withdrawals,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_withdrawals,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_paid,
    AVG(CASE WHEN status = 'completed' THEN amount ELSE NULL END) as avg_withdrawal
    FROM withdrawals";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get method statistics
$method_stats_query = "SELECT 
    method,
    COUNT(*) as count,
    SUM(amount) as total_amount,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as paid_amount
    FROM withdrawals 
    GROUP BY method";
$method_stats_result = $conn->query($method_stats_query);
$method_stats = [];
while ($row = $method_stats_result->fetch_assoc()) {
    $method_stats[] = $row;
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
    <title>Withdrawals Management | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        .stat-icon.rejected { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        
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
        }
        
        .table {
            color: var(--text-color);
            width: 100%;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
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
        
        /* Withdrawal status colors */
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
        
        /* Withdrawal card */
        .withdrawal-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .withdrawal-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .withdrawal-card.pending { border-left: 4px solid var(--warning-color); }
        .withdrawal-card.approved { border-left: 4px solid var(--primary-color); }
        .withdrawal-card.completed { border-left: 4px solid var(--success-color); }
        .withdrawal-card.rejected { border-left: 4px solid var(--danger-color); }
        
        .withdrawal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .withdrawal-id {
            font-weight: 600;
            color: var(--text-color);
            font-size: 1.1rem;
        }
        
        .withdrawal-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-color);
        }
        
        .withdrawal-user {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .user-info small {
            display: block;
            color: var(--text-muted);
        }
        
        .withdrawal-details {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .detail-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .detail-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .detail-value {
            color: var(--text-color);
            font-weight: 500;
            text-align: right;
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
        
        /* User stats */
        .user-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .user-stat-item {
            text-align: center;
        }
        
        .user-stat-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .user-stat-label {
            font-size: 0.75rem;
            color: var(--text-muted);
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
            
            .withdrawal-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .withdrawal-actions {
                width: 100%;
                display: flex;
                gap: 5px;
                flex-wrap: wrap;
            }
            
            .user-stats {
                grid-template-columns: repeat(2, 1fr);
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
        
        /* Profit balance indicator */
        .profit-balance {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            background-color: rgba(119, 0, 255, 0.2);
            color: var(--secondary-color);
            margin-top: 5px;
        }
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
    $page_title = "Withdrawals Management";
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
                <h3 class="mb-0">Withdrawals Management</h3>
                <small class="text-muted">Review and process user withdrawal requests</small>
            </div>
            <div>
                <span class="badge bg-warning me-2">
                    <i class="fas fa-clock me-1"></i> <?php echo $stats['pending_withdrawals']; ?> Pending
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
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_withdrawals']); ?></div>
                    <div class="stat-label">Total Withdrawals</div>
                    <div class="text-muted small">$<?php echo number_format($stats['total_paid'], 2); ?> paid</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_withdrawals']); ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="text-muted small">Awaiting action</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon completed">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['completed_withdrawals']); ?></div>
                    <div class="stat-label">Completed</div>
                    <div class="text-muted small">Successfully processed</div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon rejected">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['rejected_withdrawals']); ?></div>
                    <div class="stat-label">Rejected</div>
                    <div class="text-muted small">Not approved</div>
                </div>
            </div>
        </div>
        
        <!-- Method Statistics -->
        <?php if (!empty($method_stats)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="table-container">
                    <h5 class="mb-3">Withdrawal Methods Summary</h5>
                    <div class="row">
                        <?php foreach ($method_stats as $method): ?>
                        <div class="col-md-4 mb-3">
                            <div class="withdrawal-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="method-badge method-<?php echo $method['method']; ?>">
                                            <?php echo ucfirst($method['method']); ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold"><?php echo $method['count']; ?> requests</div>
                                        <div class="text-muted small">$<?php echo number_format($method['total_amount'], 2); ?> total</div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="progress" style="height: 8px;">
                                        <?php 
                                        $total_methods = array_sum(array_column($method_stats, 'count'));
                                        $percentage = $total_methods > 0 ? ($method['count'] / $total_methods) * 100 : 0;
                                        ?>
                                        <div class="progress-bar" 
                                             role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%; background-color: <?php echo $method['method'] == 'bank' ? 'var(--primary-color)' : 'var(--secondary-color)'; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="withdrawals.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search by ID, User, Notes..." 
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
                        <option value="bank" <?php echo $method_filter == 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="crypto" <?php echo $method_filter == 'crypto' ? 'selected' : ''; ?>>Cryptocurrency</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_from" 
                           value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_to" 
                           value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="withdrawals.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
                
                <!-- Additional filters -->
                <div class="col-md-3">
                    <input type="number" class="form-control" name="min_amount" placeholder="Min Amount ($)" 
                           value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01" min="0">
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" name="max_amount" placeholder="Max Amount ($)" 
                           value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01" min="0">
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" name="user_id" placeholder="User ID" 
                           value="<?php echo $user_id > 0 ? $user_id : ''; ?>" min="1">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-admin w-100">
                        <i class="fas fa-search me-2"></i> Apply Filters
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Bulk Actions -->
        <div class="bulk-actions-container" id="bulkActionsContainer">
            <form method="POST" action="withdrawals.php" class="row g-3 align-items-center">
                <div class="col-auto">
                    <strong><span id="selectedCount">0</span> withdrawal(s) selected</strong>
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
        
        <!-- Withdrawals List -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Withdrawal Requests</h5>
                <div class="d-flex gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label" for="selectAll">Select All</label>
                    </div>
                    <div class="text-muted">
                        Showing <?php echo count($withdrawals); ?> of <?php echo $total_withdrawals; ?> withdrawals
                    </div>
                </div>
            </div>
            
            <?php if (empty($withdrawals)): ?>
            <div class="text-center py-5">
                <i class="fas fa-money-bill-wave fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No withdrawals found</h5>
                <p class="text-muted">No withdrawal requests match your current filters</p>
                <a href="withdrawals.php" class="btn btn-admin mt-3">
                    <i class="fas fa-redo me-2"></i> Reset Filters
                </a>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($withdrawals as $withdrawal): 
                    // Determine credit score class
                    $credit_score_class = 'credit-score-fair';
                    if ($withdrawal['credit_score'] >= 800) {
                        $credit_score_class = 'credit-score-excellent';
                    } elseif ($withdrawal['credit_score'] >= 700) {
                        $credit_score_class = 'credit-score-good';
                    } elseif ($withdrawal['credit_score'] >= 600) {
                        $credit_score_class = 'credit-score-fair';
                    } else {
                        $credit_score_class = 'credit-score-poor';
                    }
                    
                    // Determine user status class
                    $user_status_class = 'user-pending';
                    if ($withdrawal['user_status'] == 'active') {
                        $user_status_class = 'user-active';
                    } elseif ($withdrawal['user_status'] == 'suspended') {
                        $user_status_class = 'user-suspended';
                    }
                    
                    // Check if user has sufficient balance for pending withdrawals
                    $has_sufficient_balance = true;
                    $balance_message = '';
                    if ($withdrawal['status'] == 'pending') {
                        if ($withdrawal['profit_balance'] < $withdrawal['amount']) {
                            $has_sufficient_balance = false;
                            $balance_message = 'Insufficient balance';
                        }
                    }
                ?>
                <div class="col-xl-6 col-lg-6 col-md-12">
                    <div class="withdrawal-card <?php echo $withdrawal['status']; ?>">
                        <div class="withdrawal-header">
                            <div>
                                <div class="withdrawal-id">#<?php echo $withdrawal['reference_id']; ?></div>
                                <small class="text-muted">ID: <?php echo $withdrawal['id']; ?> | Created: <?php echo date('M d, Y H:i', strtotime($withdrawal['created_at'])); ?></small>
                            </div>
                            <div class="withdrawal-amount">$<?php echo number_format($withdrawal['amount'], 2); ?></div>
                        </div>
                        
                        <div class="withdrawal-user">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($withdrawal['first_name'] ?: 'U', 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <div class="fw-medium">
                                    <?php echo htmlspecialchars($withdrawal['full_name']); ?>
                                    <span class="user-status-badge <?php echo $user_status_class; ?> ms-2">
                                        <?php echo ucfirst($withdrawal['user_status']); ?>
                                    </span>
                                </div>
                                <small><?php echo htmlspecialchars($withdrawal['email']); ?></small>
                                <small>User ID: <?php echo $withdrawal['user_id']; ?> | Member since: <?php echo date('M Y', strtotime($withdrawal['user_created'])); ?></small>
                                <div class="profit-balance">
                                    <i class="fas fa-wallet me-1"></i> Profit Balance: $<?php echo number_format($withdrawal['profit_balance'], 2); ?>
                                    <?php if (!$has_sufficient_balance && $withdrawal['status'] == 'pending'): ?>
                                    <span class="badge bg-danger ms-2"><?php echo $balance_message; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ms-auto">
                                <span class="method-badge method-<?php echo $withdrawal['method']; ?>">
                                    <?php echo ucfirst($withdrawal['method']); ?>
                                </span>
                                <span class="status-badge status-<?php echo $withdrawal['status']; ?>">
                                    <?php echo ucfirst($withdrawal['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- User Stats -->
                        <div class="user-stats">
                            <div class="user-stat-item">
                                <div class="user-stat-value">
                                    <span class="credit-score <?php echo $credit_score_class; ?>">
                                        <?php echo $withdrawal['credit_score']; ?>
                                    </span>
                                </div>
                                <div class="user-stat-label">Credit Score</div>
                            </div>
                            <div class="user-stat-item">
                                <div class="user-stat-value"><?php echo $withdrawal['total_withdrawal_requests'] ?: 0; ?></div>
                                <div class="user-stat-label">Total Requests</div>
                            </div>
                            <div class="user-stat-item">
                                <div class="user-stat-value">$<?php echo number_format($withdrawal['total_withdrawn'] ?: 0, 2); ?></div>
                                <div class="user-stat-label">Total Withdrawn</div>
                            </div>
                            <div class="user-stat-item">
                                <div class="user-stat-value"><?php echo $withdrawal['active_loans']; ?>/<?php echo $withdrawal['total_loans']; ?></div>
                                <div class="user-stat-label">Active/Total Loans</div>
                            </div>
                            <div class="user-stat-item">
                                <div class="user-stat-value">$<?php echo number_format($withdrawal['loan_limit'], 2); ?></div>
                                <div class="user-stat-label">Loan Limit</div>
                            </div>
                            <div class="user-stat-item">
                                <div class="user-stat-value"><?php echo $withdrawal['country']; ?></div>
                                <div class="user-stat-label">Country</div>
                            </div>
                        </div>
                        
                        <div class="form-check mt-2 mb-3">
                            <input class="form-check-input withdrawal-checkbox" type="checkbox" 
                                   value="<?php echo $withdrawal['id']; ?>" 
                                   id="withdrawal_<?php echo $withdrawal['id']; ?>"
                                   <?php echo (!$has_sufficient_balance && $withdrawal['status'] == 'pending') ? 'disabled' : ''; ?>>
                            <label class="form-check-label" for="withdrawal_<?php echo $withdrawal['id']; ?>">
                                Select for bulk action
                                <?php if (!$has_sufficient_balance && $withdrawal['status'] == 'pending'): ?>
                                <span class="text-danger small"> (Cannot approve - insufficient balance)</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        
                        <?php if (!empty($withdrawal['withdrawal_details']) || !empty($withdrawal['notes']) || !empty($withdrawal['admin_notes'])): ?>
                        <div class="withdrawal-details">
                            <h6 class="mb-3"><i class="fas fa-info-circle me-2"></i>Withdrawal Details</h6>
                            
                            <?php if (!empty($withdrawal['notes'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">User Notes:</div>
                                <div class="detail-value"><?php echo htmlspecialchars($withdrawal['notes']); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($withdrawal['withdrawal_details'])): ?>
                                <?php foreach ($withdrawal['withdrawal_details'] as $key => $value): ?>
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?>:</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($value); ?></div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($withdrawal['admin_notes'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">Admin Notes:</div>
                                <div class="detail-value text-warning"><?php echo htmlspecialchars($withdrawal['admin_notes']); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="withdrawal-actions mt-3">
                            <?php if ($withdrawal['status'] == 'pending'): ?>
                            <?php if ($has_sufficient_balance): ?>
                            <button class="btn btn-sm btn-success me-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#approveModal<?php echo $withdrawal['id']; ?>">
                                <i class="fas fa-check me-1"></i> Approve
                            </button>
                            <?php else: ?>
                            <button class="btn btn-sm btn-success me-2" disabled title="User has insufficient profit balance">
                                <i class="fas fa-check me-1"></i> Approve
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-danger me-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#rejectModal<?php echo $withdrawal['id']; ?>">
                                <i class="fas fa-times me-1"></i> Reject
                            </button>
                            <?php elseif ($withdrawal['status'] == 'approved'): ?>
                            <button class="btn btn-sm btn-success me-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#completeModal<?php echo $withdrawal['id']; ?>">
                                <i class="fas fa-check-double me-1"></i> Mark as Completed
                            </button>
                            <?php endif; ?>
                            
                            <button class="btn btn-sm btn-outline-admin" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#updateModal<?php echo $withdrawal['id']; ?>">
                                <i class="fas fa-edit me-1"></i> Update
                            </button>
                            
                            <?php if ($withdrawal['status'] == 'pending' || $withdrawal['status'] == 'rejected'): ?>
                            <button class="btn btn-sm btn-outline-danger float-end" 
                                    onclick="confirmDelete(<?php echo $withdrawal['id']; ?>, '<?php echo addslashes($withdrawal['reference_id']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Update Modal -->
                        <div class="modal fade" id="updateModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Withdrawal #<?php echo $withdrawal['reference_id']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="withdrawals.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status" required>
                                                    <option value="pending" <?php echo $withdrawal['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="approved" <?php echo $withdrawal['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                    <option value="completed" <?php echo $withdrawal['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="rejected" <?php echo $withdrawal['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Admin Notes</label>
                                                <textarea class="form-control" name="admin_notes" rows="3" 
                                                          placeholder="Add notes about this withdrawal..."><?php echo htmlspecialchars($withdrawal['admin_notes']); ?></textarea>
                                                <small class="text-muted">These notes are visible to admins only</small>
                                            </div>
                                            
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                <strong>Note:</strong> When changing status to "Approved", the amount ($<?php echo number_format($withdrawal['amount'], 2); ?>) will be deducted from user's profit balance.
                                                <?php if ($withdrawal['status'] == 'approved'): ?>
                                                <br><strong>Warning:</strong> Changing from "Approved" to another status will refund the amount to user's profit balance.
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if ($withdrawal['status'] == 'pending' && !$has_sufficient_balance): ?>
                                            <div class="alert alert-danger">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                <strong>Insufficient Balance:</strong> User only has $<?php echo number_format($withdrawal['profit_balance'], 2); ?> in profit balance, but needs $<?php echo number_format($withdrawal['amount'], 2); ?> for this withdrawal.
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_withdrawal" class="btn btn-admin" 
                                                <?php echo ($withdrawal['status'] == 'pending' && !$has_sufficient_balance) ? 'disabled' : ''; ?>>
                                                Update Withdrawal
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Approve Modal -->
                        <div class="modal fade" id="approveModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Approve Withdrawal</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="withdrawals.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                            <input type="hidden" name="status" value="approved">
                                            
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                Are you sure you want to approve this withdrawal?
                                                <br><strong>Note:</strong> $<?php echo number_format($withdrawal['amount'], 2); ?> will be deducted from user's profit balance.
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Amount:</label>
                                                <div class="fw-bold">$<?php echo number_format($withdrawal['amount'], 2); ?></div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">User:</label>
                                                <div class="fw-bold"><?php echo htmlspecialchars($withdrawal['full_name']); ?></div>
                                                <div class="text-muted small">Current Profit Balance: $<?php echo number_format($withdrawal['profit_balance'], 2); ?></div>
                                                <div class="text-muted small">Balance After Withdrawal: $<?php echo number_format($withdrawal['profit_balance'] - $withdrawal['amount'], 2); ?></div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Admin Notes (Optional)</label>
                                                <textarea class="form-control" name="admin_notes" rows="2" 
                                                          placeholder="Add notes about approval..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_withdrawal" class="btn btn-success">Approve Withdrawal</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Reject Modal -->
                        <div class="modal fade" id="rejectModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reject Withdrawal</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="withdrawals.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            
                                            <div class="alert alert-danger">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                Are you sure you want to reject this withdrawal?
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Reason for Rejection *</label>
                                                <textarea class="form-control" name="admin_notes" rows="3" required 
                                                          placeholder="Please provide a reason for rejection..."></textarea>
                                                <small class="text-muted">This will be shown to the user</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_withdrawal" class="btn btn-danger">Reject Withdrawal</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Complete Modal -->
                        <div class="modal fade" id="completeModal<?php echo $withdrawal['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Mark as Completed</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="withdrawals.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="withdrawal_id" value="<?php echo $withdrawal['id']; ?>">
                                            <input type="hidden" name="status" value="completed">
                                            
                                            <div class="alert alert-success">
                                                <i class="fas fa-check-circle me-2"></i>
                                                Mark this withdrawal as completed?
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Transaction Reference (Optional)</label>
                                                <input type="text" class="form-control" name="admin_notes" 
                                                       placeholder="e.g., Bank Transaction ID, TX Hash...">
                                                <small class="text-muted">Add payment reference for record keeping</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_withdrawal" class="btn btn-success">Mark as Completed</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="table-container mt-4">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&method=<?php echo $method_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&user_id=<?php echo $user_id; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&method=<?php echo $method_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&user_id=<?php echo $user_id; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&method=<?php echo $method_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&user_id=<?php echo $user_id; ?>&min_amount=<?php echo $min_amount; ?>&max_amount=<?php echo $max_amount; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                <div class="text-muted">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
                <div class="text-muted">
                    Total Amount on Page: $<?php 
                    $page_total = 0;
                    foreach ($withdrawals as $w) {
                        $page_total += $w['amount'];
                    }
                    echo number_format($page_total, 2);
                    ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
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
        const withdrawalCheckboxes = document.querySelectorAll('.withdrawal-checkbox');
        const bulkActionsContainer = document.getElementById('bulkActionsContainer');
        const selectedCountSpan = document.getElementById('selectedCount');
        
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            withdrawalCheckboxes.forEach(checkbox => {
                if (!checkbox.disabled) {
                    checkbox.checked = isChecked;
                }
            });
            updateBulkActions();
        });
        
        withdrawalCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateBulkActions);
        });
        
        function updateBulkActions() {
            const selectedCheckboxes = document.querySelectorAll('.withdrawal-checkbox:checked:not(:disabled)');
            const selectedCount = selectedCheckboxes.length;
            selectedCountSpan.textContent = selectedCount;
            
            if (selectedCount > 0) {
                bulkActionsContainer.classList.add('active');
                selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < withdrawalCheckboxes.length;
            } else {
                bulkActionsContainer.classList.remove('active');
                selectAllCheckbox.indeterminate = false;
            }
        }
        
        function clearSelection() {
            withdrawalCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
            updateBulkActions();
        }
        
        function confirmBulkAction() {
            const selectedCheckboxes = document.querySelectorAll('.withdrawal-checkbox:checked:not(:disabled)');
            const selectedCount = selectedCheckboxes.length;
            const action = document.querySelector('select[name="bulk_action"]').value;
            
            if (!action) {
                alert('Please select an action');
                return false;
            }
            
            if (selectedCount === 0) {
                alert('Please select at least one withdrawal');
                return false;
            }
            
            let message = '';
            switch(action) {
                case 'approved':
                    message = `Are you sure you want to approve ${selectedCount} withdrawal(s)?\n\nThis will deduct the amounts from users' profit balances.`;
                    break;
                case 'rejected':
                    message = `Are you sure you want to reject ${selectedCount} withdrawal(s)?`;
                    break;
                case 'completed':
                    message = `Are you sure you want to mark ${selectedCount} withdrawal(s) as completed?`;
                    break;
                case 'delete':
                    message = `Are you sure you want to delete ${selectedCount} withdrawal(s)? This action cannot be undone!`;
                    break;
            }
            
            return confirm(message);
        }
        
        function confirmDelete(withdrawalId, referenceId) {
            if (confirm(`Are you sure you want to delete withdrawal #${referenceId}? This action cannot be undone!`)) {
                // Create a form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'withdrawals.php';
                
                const input1 = document.createElement('input');
                input1.type = 'hidden';
                input1.name = 'bulk_action';
                input1.value = 'delete';
                
                const input2 = document.createElement('input');
                input2.type = 'hidden';
                input2.name = 'selected_withdrawals[]';
                input2.value = withdrawalId;
                
                form.appendChild(input1);
                form.appendChild(input2);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function refreshPage() {
            location.reload();
        }
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Auto-open modal if there's an action
        <?php if ($action == 'update' && $withdrawal_id > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const updateModal = new bootstrap.Modal(document.getElementById('updateModal<?php echo $withdrawal_id; ?>'));
            updateModal.show();
        });
        <?php endif; ?>
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>