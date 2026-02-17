<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Get database connection
$conn = getConnection();

// ============================================
// MASTER FUNCTION HANDLER
// ============================================
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

switch ($action) {
    // Loan Application Actions
    case 'approve_loan':
        handleApproveLoan($conn);
        break;
    case 'reject_loan':
        handleRejectLoan($conn);
        break;
    case 'disburse_loan':
        handleDisburseLoan($conn);
        break;
    case 'update_status':
        handleUpdateStatus($conn);
        break;
    case 'cancel_loan':
        handleCancelLoan($conn);
        break;
    case 'delete_loan':
        handleDeleteLoan($conn);
        break;
        
    // Loan Type Actions
    case 'add_loan_type':
        handleAddLoanType($conn);
        break;
    case 'edit_loan_type':
        handleEditLoanType($conn);
        break;
    case 'delete_loan_type':
        handleDeleteLoanType($conn);
        break;
    case 'toggle_loan_type':
        handleToggleLoanType($conn);
        break;
        
    // Settings Actions
    case 'save_settings':
        handleSaveSettings($conn);
        break;
        
    // Collateral Actions
    case 'verify_collateral':
        handleVerifyCollateral($conn);
        break;
    case 'add_collateral':
        handleAddCollateral($conn);
        break;
        
    // Repayment Actions
    case 'update_repayment':
        handleUpdateRepayment($conn);
        break;
    case 'add_repayment':
        handleAddRepayment($conn);
        break;
        
    // Bulk Actions
    case 'bulk_approve':
        handleBulkApprove($conn);
        break;
    case 'bulk_reject':
        handleBulkReject($conn);
        break;
    case 'bulk_delete':
        handleBulkDelete($conn);
        break;
}

// ============================================
// LOAN APPLICATION HANDLERS
// ============================================
function handleApproveLoan($conn) {
    if (!isset($_POST['approve_loan'])) return;
    
    $application_id = intval($_POST['application_id']);
    $approved_amount = floatval($_POST['approved_amount']);
    $interest_rate = floatval($_POST['interest_rate']);
    $approved_term = intval($_POST['approved_term']);
    $admin_notes = trim($_POST['admin_notes']);
    $processing_fee = floatval($_POST['processing_fee'] ?? 0);
    
    // Get loan application details
    $app_stmt = $conn->prepare("SELECT * FROM loan_applications WHERE id = ?");
    $app_stmt->bind_param("i", $application_id);
    $app_stmt->execute();
    $loan = $app_stmt->get_result()->fetch_assoc();
    $app_stmt->close();
    
    if (!$loan) {
        $_SESSION['error_msg'] = "Loan application not found!";
        header("Location: loans.php");
        exit();
    }
    
    // Generate unique application number if not exists
    if (empty($loan['application_number'])) {
        $app_number = 'LN' . date('Ymd') . str_pad($application_id, 6, '0', STR_PAD_LEFT);
        $update_stmt = $conn->prepare("UPDATE loan_applications SET application_number = ? WHERE id = ?");
        $update_stmt->bind_param("si", $app_number, $application_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    
    // Calculate dates
    $approved_date = date('Y-m-d H:i:s');
    $due_date = date('Y-m-d', strtotime('+' . $approved_term . ' months'));
    
    // Calculate monthly payment
    $monthly_rate = ($interest_rate / 100) / 12;
    $monthly_payment = ($approved_amount * $monthly_rate * pow(1 + $monthly_rate, $approved_term)) / 
                      (pow(1 + $monthly_rate, $approved_term) - 1);
    
    // Update loan application
    $update_stmt = $conn->prepare("UPDATE loan_applications SET 
        status = 'approved',
        amount = ?,
        term_months = ?,
        interest_rate = ?,
        approved_date = ?,
        due_date = ?,
        admin_notes = CONCAT(IFNULL(CONCAT(admin_notes, '\n'), ''), ?),
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("didsssi", $approved_amount, $approved_term, $interest_rate, $approved_date, $due_date, $admin_notes, $application_id);
    
    if ($update_stmt->execute()) {
        // Create repayment schedule
        $balance = $approved_amount;
        
        for ($i = 1; $i <= $approved_term; $i++) {
            $due_date_installment = date('Y-m-d', strtotime('+' . $i . ' months'));
            $interest_payment = $balance * $monthly_rate;
            $principal_payment = $monthly_payment - $interest_payment;
            
            $repayment_stmt = $conn->prepare("INSERT INTO loan_repayments 
                (loan_application_id, installment_number, due_date, amount, 
                principal, interest, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $repayment_stmt->bind_param("iisddd", $application_id, $i, $due_date_installment, 
                $monthly_payment, $principal_payment, $interest_payment);
            $repayment_stmt->execute();
            $repayment_stmt->close();
            
            $balance -= $principal_payment;
        }
        
        // Add processing fee transaction
        if ($processing_fee > 0) {
            $fee_stmt = $conn->prepare("INSERT INTO loan_transactions 
                (loan_application_id, user_id, transaction_type, amount, description, status, created_at)
                SELECT ?, user_id, 'fee', ?, 'Processing Fee', 'completed', NOW()
                FROM loan_applications WHERE id = ?");
            $fee_stmt->bind_param("idi", $application_id, $processing_fee, $application_id);
            $fee_stmt->execute();
            $fee_stmt->close();
        }
        
        $_SESSION['success_msg'] = "Loan approved successfully! Monthly payment: $" . number_format($monthly_payment, 2);
    } else {
        $_SESSION['error_msg'] = "Error approving loan: " . $conn->error;
    }
    $update_stmt->close();
    
    header("Location: loans.php");
    exit();
}

function handleRejectLoan($conn) {
    if (!isset($_POST['reject_loan'])) return;
    
    $application_id = intval($_POST['application_id']);
    $rejection_reason = trim($_POST['rejection_reason']);
    
    $update_stmt = $conn->prepare("UPDATE loan_applications SET 
        status = 'rejected',
        rejection_reason = ?,
        rejected_date = NOW(),
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("si", $rejection_reason, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan application rejected successfully!";
    } else {
        $_SESSION['error_msg'] = "Error rejecting loan application!";
    }
    $update_stmt->close();
    
    header("Location: loans.php");
    exit();
}

function handleDisburseLoan($conn) {
    if (!isset($_POST['disburse_loan'])) return;
    
    $application_id = intval($_POST['application_id']);
    $disbursement_amount = floatval($_POST['disbursement_amount']);
    $disbursement_method = $_POST['disbursement_method'];
    $transaction_reference = trim($_POST['transaction_reference']);
    
    $update_stmt = $conn->prepare("UPDATE loan_applications SET 
        status = 'disbursed',
        disbursed_date = NOW(),
        updated_at = NOW()
        WHERE id = ? AND status = 'approved'");
    $update_stmt->bind_param("i", $application_id);
    
    if ($update_stmt->execute() && $conn->affected_rows > 0) {
        // Create disbursement transaction
        $transaction_stmt = $conn->prepare("INSERT INTO loan_transactions 
            (loan_application_id, user_id, transaction_type, amount, description, reference, method, status, created_at)
            SELECT ?, user_id, 'disbursement', ?, 'Loan Disbursement', ?, ?, 'completed', NOW()
            FROM loan_applications WHERE id = ?");
        $transaction_stmt->bind_param("idssi", $application_id, $disbursement_amount, $transaction_reference, $disbursement_method, $application_id);
        $transaction_stmt->execute();
        $transaction_stmt->close();
        
        $_SESSION['success_msg'] = "Loan disbursed successfully! Amount: $" . number_format($disbursement_amount, 2);
    } else {
        $_SESSION['error_msg'] = "Error disbursing loan! Make sure loan is approved.";
    }
    $update_stmt->close();
    
    header("Location: loans.php");
    exit();
}

function handleUpdateStatus($conn) {
    if (!isset($_POST['update_status'])) return;
    
    $application_id = intval($_POST['application_id']);
    $new_status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    
    // Handle dates based on status
    $approved_date = $new_status == 'approved' ? date('Y-m-d H:i:s') : null;
    $rejected_date = $new_status == 'rejected' ? date('Y-m-d H:i:s') : null;
    $disbursed_date = $new_status == 'disbursed' ? date('Y-m-d H:i:s') : null;
    $due_date = $new_status == 'approved' ? date('Y-m-d', strtotime('+1 year')) : null;
    
    $update_stmt = $conn->prepare("UPDATE loan_applications SET 
        status = ?,
        admin_notes = CONCAT(IFNULL(CONCAT(admin_notes, '\n'), ''), ?),
        approved_date = ?,
        rejected_date = ?,
        disbursed_date = ?,
        due_date = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssssssi", $new_status, $admin_notes, $approved_date, $rejected_date, $disbursed_date, $due_date, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating loan status!";
    }
    $update_stmt->close();
    
    header("Location: loans.php");
    exit();
}

function handleCancelLoan($conn) {
    if (!isset($_POST['cancel_loan'])) return;
    
    $application_id = intval($_POST['application_id']);
    $cancellation_reason = trim($_POST['cancellation_reason'] ?? '');
    
    $update_stmt = $conn->prepare("UPDATE loan_applications SET 
        status = 'cancelled',
        admin_notes = CONCAT(IFNULL(CONCAT(admin_notes, '\n'), ''), ?),
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("si", $cancellation_reason, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan cancelled successfully!";
    } else {
        $_SESSION['error_msg'] = "Error cancelling loan!";
    }
    $update_stmt->close();
    
    header("Location: loans.php");
    exit();
}

function handleDeleteLoan($conn) {
    if (!isset($_GET['delete_id'])) return;
    
    $application_id = intval($_GET['delete_id']);
    
    // Check if loan exists
    $check_stmt = $conn->prepare("SELECT id, status FROM loan_applications WHERE id = ?");
    $check_stmt->bind_param("i", $application_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows == 0) {
        $_SESSION['error_msg'] = "Loan application not found!";
        $check_stmt->close();
        header("Location: loans.php");
        exit();
    }
    
    $loan = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Prevent deletion of disbursed or paid loans
    if (in_array($loan['status'], ['disbursed', 'paid'])) {
        $_SESSION['error_msg'] = "Cannot delete " . $loan['status'] . " loans!";
        header("Location: loans.php");
        exit();
    }
    
    // Delete loan application (cascade will delete related records)
    $delete_stmt = $conn->prepare("DELETE FROM loan_applications WHERE id = ?");
    $delete_stmt->bind_param("i", $application_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan application deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting loan application!";
    }
    $delete_stmt->close();
    
    header("Location: loans.php");
    exit();
}

// ============================================
// LOAN TYPE HANDLERS
// ============================================
function handleAddLoanType($conn) {
    if (!isset($_POST['add_loan_type'])) return;
    
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = floatval($_POST['max_amount']);
    $min_term = intval($_POST['min_term']);
    $max_term = intval($_POST['max_term']);
    $interest_rate = floatval($_POST['interest_rate']);
    $ltv_ratio = floatval($_POST['ltv_ratio']);
    $processing_fee = floatval($_POST['processing_fee']);
    $requirements = trim($_POST['requirements']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if loan type name already exists
    $check_stmt = $conn->prepare("SELECT id FROM loan_types WHERE name = ?");
    $check_stmt->bind_param("s", $name);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error_msg'] = "Loan type with this name already exists!";
        $check_stmt->close();
        header("Location: loans.php#types");
        exit();
    }
    $check_stmt->close();
    
    $insert_stmt = $conn->prepare("INSERT INTO loan_types 
        (name, description, min_amount, max_amount, min_term, max_term, 
        interest_rate, ltv_ratio, processing_fee, requirements, is_active, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $insert_stmt->bind_param("ssddiidddssi", $name, $description, $min_amount, $max_amount, 
        $min_term, $max_term, $interest_rate, $ltv_ratio, $processing_fee, $requirements, $is_active);
    
    if ($insert_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan type added successfully!";
    } else {
        $_SESSION['error_msg'] = "Error adding loan type!";
    }
    $insert_stmt->close();
    
    header("Location: loans.php#types");
    exit();
}

function handleEditLoanType($conn) {
    if (!isset($_POST['edit_loan_type'])) return;
    
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = floatval($_POST['max_amount']);
    $min_term = intval($_POST['min_term']);
    $max_term = intval($_POST['max_term']);
    $interest_rate = floatval($_POST['interest_rate']);
    $ltv_ratio = floatval($_POST['ltv_ratio']);
    $processing_fee = floatval($_POST['processing_fee']);
    $requirements = trim($_POST['requirements']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if loan type name already exists (excluding current)
    $check_stmt = $conn->prepare("SELECT id FROM loan_types WHERE name = ? AND id != ?");
    $check_stmt->bind_param("si", $name, $id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error_msg'] = "Loan type with this name already exists!";
        $check_stmt->close();
        header("Location: loans.php#types");
        exit();
    }
    $check_stmt->close();
    
    $update_stmt = $conn->prepare("UPDATE loan_types SET 
        name = ?, description = ?, min_amount = ?, max_amount = ?, 
        min_term = ?, max_term = ?, interest_rate = ?, ltv_ratio = ?, 
        processing_fee = ?, requirements = ?, is_active = ?, updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssddssdddsii", $name, $description, $min_amount, $max_amount, 
        $min_term, $max_term, $interest_rate, $ltv_ratio, $processing_fee, $requirements, $is_active, $id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan type updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating loan type!";
    }
    $update_stmt->close();
    
    header("Location: loans.php#types");
    exit();
}

function handleDeleteLoanType($conn) {
    if (!isset($_GET['delete_type_id'])) return;
    
    $id = intval($_GET['delete_type_id']);
    
    // Check if loan type is being used
    $check_stmt = $conn->prepare("SELECT COUNT(*) as loan_count FROM loan_applications WHERE loan_type_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['loan_count'] > 0) {
        $_SESSION['error_msg'] = "Cannot delete loan type! There are " . $check_result['loan_count'] . " loans using this type.";
        header("Location: loans.php#types");
        exit();
    }
    
    $delete_stmt = $conn->prepare("DELETE FROM loan_types WHERE id = ?");
    $delete_stmt->bind_param("i", $id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan type deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting loan type!";
    }
    $delete_stmt->close();
    
    header("Location: loans.php#types");
    exit();
}

function handleToggleLoanType($conn) {
    if (!isset($_GET['toggle_type_id'])) return;
    
    $id = intval($_GET['toggle_type_id']);
    
    $toggle_stmt = $conn->prepare("UPDATE loan_types SET is_active = NOT is_active WHERE id = ?");
    $toggle_stmt->bind_param("i", $id);
    
    if ($toggle_stmt->execute()) {
        $_SESSION['success_msg'] = "Loan type status updated!";
    } else {
        $_SESSION['error_msg'] = "Error updating loan type status!";
    }
    $toggle_stmt->close();
    
    header("Location: loans.php#types");
    exit();
}

// ============================================
// SETTINGS HANDLERS
// ============================================
function handleSaveSettings($conn) {
    if (!isset($_POST['save_settings'])) return;
    
    foreach ($_POST['settings'] as $key => $value) {
        $value = trim($value);
        
        $check_stmt = $conn->prepare("SELECT id FROM loan_settings WHERE setting_key = ?");
        $check_stmt->bind_param("s", $key);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_stmt->close();
        
        if ($check_result->num_rows > 0) {
            // Update existing
            $update_stmt = $conn->prepare("UPDATE loan_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            $update_stmt->bind_param("ss", $value, $key);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new
            $insert_stmt = $conn->prepare("INSERT INTO loan_settings (setting_key, setting_value, created_at) VALUES (?, ?, NOW())");
            $insert_stmt->bind_param("ss", $key, $value);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
    }
    
    $_SESSION['success_msg'] = "Settings saved successfully!";
    header("Location: loans.php#settings");
    exit();
}

// ============================================
// HELPER FUNCTIONS
// ============================================
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function getStatusColor($status) {
    $colors = [
        'draft' => 'secondary',
        'pending' => 'warning',
        'under_review' => 'info',
        'approved' => 'success',
        'rejected' => 'danger',
        'disbursed' => 'purple',
        'defaulted' => 'danger',
        'paid' => 'success',
        'cancelled' => 'secondary'
    ];
    
    return $colors[$status] ?? 'secondary';
}

function getStatusIcon($status) {
    $icons = [
        'draft' => 'fa-file',
        'pending' => 'fa-clock',
        'under_review' => 'fa-search',
        'approved' => 'fa-check-circle',
        'rejected' => 'fa-times-circle',
        'disbursed' => 'fa-money-check',
        'defaulted' => 'fa-exclamation-triangle',
        'paid' => 'fa-check-double',
        'cancelled' => 'fa-ban'
    ];
    
    return $icons[$status] ?? 'fa-file';
}

function calculateLoanStats($conn) {
    $stats = [];
    
    // Total loans
    $total_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'disbursed' THEN 1 ELSE 0 END) as disbursed,
                    SUM(CASE WHEN status = 'defaulted' THEN 1 ELSE 0 END) as defaulted,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
                    SUM(CASE WHEN status IN ('approved', 'disbursed') THEN amount ELSE 0 END) as total_approved,
                    SUM(CASE WHEN status = 'disbursed' THEN amount ELSE 0 END) as total_disbursed
                    FROM loan_applications";
    $total_result = $conn->query($total_query);
    $stats = $total_result->fetch_assoc();
    
    // Collateral stats
    $collateral_query = "SELECT 
                        SUM(estimated_value) as total_value
                        FROM loan_collateral WHERE verified = 1";
    $collateral_result = $conn->query($collateral_query);
    $collateral = $collateral_result->fetch_assoc();
    $stats = array_merge($stats, $collateral);
    
    // Repayment stats
    $repayment_query = "SELECT 
                        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
                        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending
                        FROM loan_repayments";
    $repayment_result = $conn->query($repayment_query);
    $repayment = $repayment_result->fetch_assoc();
    $stats = array_merge($stats, $repayment);
    
    // Average credit score
    $score_query = "SELECT AVG(credit_score) as avg_score FROM loan_applications WHERE credit_score > 0";
    $score_result = $conn->query($score_query);
    $score = $score_result->fetch_assoc();
    $stats['avg_score'] = $score['avg_score'] ?? 0;
    
    return $stats;
}

// ============================================
// DATA FETCHING
// ============================================

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$loan_type_filter = isset($_GET['loan_type']) ? intval($_GET['loan_type']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';

// Build WHERE clause for loans
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (la.application_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR lt.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND la.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($loan_type_filter)) {
    $where_clause .= " AND la.loan_type_id = ?";
    $params[] = $loan_type_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(la.application_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(la.application_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($min_amount !== '') {
    $where_clause .= " AND la.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND la.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM loan_applications la
                LEFT JOIN users u ON la.user_id = u.id
                LEFT JOIN loan_types lt ON la.loan_type_id = lt.id
                $where_clause";
                
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_loans = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_loans / $limit);
$offset = ($page - 1) * $limit;

// Get loan applications with details
$query = "SELECT la.*, 
          u.first_name, u.last_name, u.email, u.username, u.phone,
          lt.name as loan_type_name, lt.interest_rate as type_interest_rate,
          lt.min_amount as type_min_amount, lt.max_amount as type_max_amount,
          lt.min_term as type_min_term, lt.max_term as type_max_term,
          DATEDIFF(NOW(), la.application_date) as days_since_application,
          (SELECT COUNT(*) FROM loan_collateral lc WHERE lc.loan_application_id = la.id) as collateral_count,
          (SELECT COUNT(*) FROM loan_repayments lr WHERE lr.loan_application_id = la.id AND lr.status = 'paid') as payments_made,
          (SELECT COUNT(*) FROM loan_repayments lr WHERE lr.loan_application_id = la.id) as total_payments,
          (SELECT SUM(amount) FROM loan_repayments lr WHERE lr.loan_application_id = la.id AND lr.status = 'paid') as total_paid,
          (SELECT SUM(amount) FROM loan_repayments lr WHERE lr.loan_application_id = la.id AND lr.status = 'pending') as total_pending
          FROM loan_applications la
          LEFT JOIN users u ON la.user_id = u.id
          LEFT JOIN loan_types lt ON la.loan_type_id = lt.id
          $where_clause 
          ORDER BY la.created_at DESC 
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

$loans = [];
while ($row = $result->fetch_assoc()) {
    $loans[] = $row;
}
$stmt->close();

// Get loan statistics
$stats = calculateLoanStats($conn);

// Get loan types for filter dropdown and management
$types_result = $conn->query("SELECT * FROM loan_types ORDER BY name");
$loan_types = [];
while ($row = $types_result->fetch_assoc()) {
    $loan_types[] = $row;
}

// Get loan settings
$settings_result = $conn->query("SELECT setting_key, setting_value, description FROM loan_settings ORDER BY setting_key");
$loan_settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $loan_settings[$row['setting_key']] = $row;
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
    <title>Loan Management System | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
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
            --info-color: #00d4ff;
            --purple-color: #7700ff;
            --orange-color: #ff6b00;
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
        
        .menu-item .fa-chevron-down {
            margin-left: auto;
            transition: transform 0.3s;
        }
        
        .menu-item[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        
        .submenu {
            padding-left: 40px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .submenu-item {
            padding: 8px 20px;
            color: var(--text-muted);
            text-decoration: none;
            display: block;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .submenu-item:hover {
            color: var(--primary-color);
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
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
        
        .stat-icon.loans { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.amount { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.disbursed { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.pending { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .stat-icon.collateral { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.repaid { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        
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
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            padding: 12px 15px;
            font-weight: 600;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
            padding: 12px 15px;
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
        
        .badge-draft { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-under_review { background-color: rgba(0, 212, 255, 0.2); color: var(--info-color); }
        .badge-approved { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-rejected { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-disbursed { background-color: rgba(119, 0, 255, 0.2); color: var(--purple-color); }
        .badge-defaulted { background-color: rgba(255, 0, 0, 0.2); color: #ff0000; }
        .badge-paid { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-cancelled { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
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
        
        .btn-success-admin {
            background-color: rgba(0, 255, 136, 0.2);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--success-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-success-admin:hover {
            background-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .btn-danger-admin {
            background-color: rgba(255, 77, 109, 0.2);
            border: 1px solid rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        .btn-warning-admin {
            background-color: rgba(255, 170, 0, 0.2);
            border: 1px solid rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-warning-admin:hover {
            background-color: rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
        }
        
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
        
        .alert-info {
            background-color: rgba(0, 212, 255, 0.2);
            border-color: rgba(0, 212, 255, 0.3);
            color: var(--info-color);
        }
        
        .alert-warning {
            background-color: rgba(255, 170, 0, 0.2);
            border-color: rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
        }
        
        /* Progress bars */
        .progress {
            background-color: rgba(0, 212, 255, 0.1);
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-bar {
            background-color: var(--primary-color);
            height: 100%;
        }
        
        /* Loan Cards */
        .loan-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .loan-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        /* Loan details grid */
        .loan-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        .detail-card {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .detail-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-color);
        }
        
        /* Credit score indicator */
        .credit-score {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .credit-excellent { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .credit-good { background-color: rgba(0, 212, 255, 0.2); color: var(--info-color); }
        .credit-fair { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .credit-poor { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* Quick actions */
        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .action-button {
            flex: 1;
            min-width: 120px;
        }
        
        /* Navigation Tabs */
        .nav-tabs-custom {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .nav-tabs-custom .nav-link {
            color: var(--text-muted);
            border: none;
            padding: 12px 24px;
            font-weight: 500;
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
            background: transparent;
        }
        
        .nav-tabs-custom .nav-link:hover {
            color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
        }
        
        .nav-tabs-custom .nav-link.active {
            color: var(--primary-color);
            background-color: var(--card-bg);
            border-bottom: 3px solid var(--primary-color);
        }
        
        /* Tab Content */
        .tab-content {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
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
        
        /* Pagination */
        .page-link {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .page-item.disabled .page-link {
            background-color: rgba(15, 21, 37, 0.3);
            color: var(--text-muted);
        }
        
        /* DataTables custom */
        .dataTables_wrapper .dataTables_filter input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 5px 10px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_length select {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 5px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color) !important;
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color)) !important;
            color: white !important;
            border: none;
        }
        
        /* Timeline */
        .loan-timeline {
            position: relative;
            padding-left: 30px;
            margin: 15px 0;
        }
        
        .loan-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: rgba(0, 212, 255, 0.2);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 15px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: var(--primary-color);
        }
        
        .timeline-item.completed::before {
            background-color: var(--success-color);
        }
        
        .timeline-item.rejected::before {
            background-color: var(--danger-color);
        }
        
        .timeline-date {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .timeline-text {
            font-size: 0.9rem;
            color: var(--text-color);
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
            
            .loan-details-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .action-button {
                width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .nav-tabs-custom .nav-link {
                padding: 8px 12px;
                font-size: 0.9rem;
            }
        }
        
        /* Custom scrollbar for sidebar */
        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(0, 212, 255, 0.1);
            border-radius: 10px;
        }
        
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        /* Card status specific */
        .badge-active { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-suspended { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-blocked { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-expired { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
        /* Settings table */
        .settings-table td {
            vertical-align: middle;
            padding: 12px 8px;
        }
        
        .settings-table .form-control {
            padding: 8px 12px;
            font-size: 0.9rem;
        }
        
        /* Toggle switches */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 77, 109, 0.3);
            transition: .4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: rgba(0, 212, 255, 0.5);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
        }
        
        .empty-state-icon {
            font-size: 3rem;
            color: var(--text-muted);
            margin-bottom: 20px;
        }
        
        .empty-state-title {
            font-size: 1.2rem;
            color: var(--text-color);
            margin-bottom: 10px;
        }
        
        .empty-state-text {
            color: var(--text-muted);
            margin-bottom: 20px;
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
    
    <!-- Include Sidebar -->
    <?php 
    $page_title = "Loan Management";
    include('layout/sidebar.php'); 
    ?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Include Navbar -->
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
                <h3 class="mb-0">Loan Management</h3>
                <small class="text-muted">Manage loan applications and settings</small>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon loans">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-label">Total Loans</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon amount">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_approved']); ?></div>
                    <div class="stat-label">Total Approved</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon disbursed">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_disbursed']); ?></div>
                    <div class="stat-label">Total Disbursed</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending'] + $stats['under_review']); ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon collateral">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_value']); ?></div>
                    <div class="stat-label">Collateral Value</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon repaid">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_paid']); ?></div>
                    <div class="stat-label">Repayments Received</div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs nav-tabs-custom" id="loanTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="loans-tab" data-bs-toggle="tab" data-bs-target="#loans" type="button" role="tab">
                    <i class="fas fa-list me-2"></i> Loan Applications
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="types-tab" data-bs-toggle="tab" data-bs-target="#types" type="button" role="tab">
                    <i class="fas fa-tags me-2"></i> Loan Types
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button" role="tab">
                    <i class="fas fa-cog me-2"></i> Settings
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content" id="loanTabsContent">
            
            <!-- LOANS TAB -->
            <div class="tab-pane fade show active" id="loans" role="tabpanel">
                <!-- Filters -->
                <div class="table-container mb-4">
                    <form method="GET" action="loans.php" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" placeholder="Search loans..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="under_review" <?php echo $status_filter == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                <option value="disbursed" <?php echo $status_filter == 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="loan_type">
                                <option value="">All Types</option>
                                <?php foreach ($loan_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                        <?php echo $loan_type_filter == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-admin w-100">
                                <i class="fas fa-filter me-2"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-outline-admin w-100" onclick="toggleAdvancedFilters()">
                                <i class="fas fa-sliders-h me-2"></i> Advanced
                            </button>
                        </div>
                        <div class="col-md-1">
                            <a href="loans.php" class="btn btn-outline-admin w-100">
                                <i class="fas fa-redo"></i>
                            </a>
                        </div>
                        
                        <!-- Advanced Filters (Hidden by Default) -->
                        <div class="col-12" id="advancedFilters" style="display: none;">
                            <div class="border-top pt-3 mt-3">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Date From</label>
                                        <input type="date" class="form-control" name="date_from" 
                                               value="<?php echo $date_from; ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Date To</label>
                                        <input type="date" class="form-control" name="date_to" 
                                               value="<?php echo $date_to; ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Min Amount</label>
                                        <input type="number" class="form-control" name="min_amount" 
                                               value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01" min="0">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Max Amount</label>
                                        <input type="number" class="form-control" name="max_amount" 
                                               value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Loans List -->
                <?php if (empty($loans)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h5 class="empty-state-title">No loan applications found</h5>
                    <p class="empty-state-text">
                        <?php if ($search || $status_filter || $loan_type_filter || $date_from || $date_to || $min_amount !== '' || $max_amount !== ''): ?>
                            No loans match your current filters.
                        <?php else: ?>
                            No loan applications have been submitted yet.
                        <?php endif; ?>
                    </p>
                    <?php if ($search || $status_filter || $loan_type_filter || $date_from || $date_to || $min_amount !== '' || $max_amount !== ''): ?>
                        <a href="loans.php" class="btn btn-outline-admin">
                            <i class="fas fa-redo me-2"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                    <div class="loan-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1">
                                    <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($loan['email']); ?></small>
                                </h5>
                                <p class="mb-1">
                                    <strong><?php echo htmlspecialchars($loan['loan_type_name']); ?></strong>
                                    <?php if ($loan['application_number']): ?>
                                        <span class="text-muted">#<?php echo htmlspecialchars($loan['application_number']); ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="text-end">
                                <div class="h4 mb-1"><?php echo formatCurrency($loan['amount']); ?></div>
                                <div>
                                    <span class="badge badge-<?php echo $loan['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $loan['status'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="loan-details-grid">
                            <div class="detail-card">
                                <div class="detail-label">Credit Score</div>
                                <?php 
                                $score_class = '';
                                if ($loan['credit_score'] >= 750) $score_class = 'credit-excellent';
                                elseif ($loan['credit_score'] >= 700) $score_class = 'credit-good';
                                elseif ($loan['credit_score'] >= 650) $score_class = 'credit-fair';
                                else $score_class = 'credit-poor';
                                ?>
                                <div class="credit-score <?php echo $score_class; ?>">
                                    <i class="fas fa-chart-bar"></i>
                                    <?php echo $loan['credit_score']; ?>
                                </div>
                            </div>
                            
                            <div class="detail-card">
                                <div class="detail-label">Term</div>
                                <div class="detail-value"><?php echo $loan['term_months']; ?> months</div>
                            </div>
                            
                            <div class="detail-card">
                                <div class="detail-label">Interest Rate</div>
                                <div class="detail-value"><?php echo $loan['interest_rate'] ? $loan['interest_rate'] . '%' : 'N/A'; ?></div>
                            </div>
                            
                            <div class="detail-card">
                                <div class="detail-label">Applied Date</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($loan['application_date'])); ?></div>
                            </div>
                            
                            <?php if ($loan['due_date']): ?>
                            <div class="detail-card">
                                <div class="detail-label">Due Date</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($loan['due_date'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($loan['collateral_value'] > 0): ?>
                            <div class="detail-card">
                                <div class="detail-label">Collateral</div>
                                <div class="detail-value"><?php echo formatCurrency($loan['collateral_value']); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="quick-actions">
                            <?php if (in_array($loan['status'], ['pending', 'under_review'])): ?>
                            <button type="button" class="btn btn-success-admin action-button" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#approveModal<?php echo $loan['id']; ?>">
                                <i class="fas fa-check me-1"></i> Approve
                            </button>
                            
                            <button type="button" class="btn btn-danger-admin action-button" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#rejectModal<?php echo $loan['id']; ?>">
                                <i class="fas fa-times me-1"></i> Reject
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($loan['status'] == 'approved'): ?>
                            <button type="button" class="btn btn-success-admin action-button" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#disburseModal<?php echo $loan['id']; ?>">
                                <i class="fas fa-hand-holding-usd me-1"></i> Disburse
                            </button>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-outline-admin action-button" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#statusModal<?php echo $loan['id']; ?>">
                                <i class="fas fa-cog me-1"></i> Update Status
                            </button>
                            
                            <button type="button" class="btn btn-outline-admin action-button" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#viewModal<?php echo $loan['id']; ?>">
                                <i class="fas fa-eye me-1"></i> View Details
                            </button>
                            
                            <button type="button" class="btn btn-danger-admin action-button" 
                                    onclick="confirmDelete(<?php echo $loan['id']; ?>, '<?php echo addslashes($loan['application_number'] ?: 'Loan #' . $loan['id']); ?>')">
                                <i class="fas fa-trash me-1"></i> Delete
                            </button>
                        </div>
                    </div>
                    
                    <!-- View Details Modal -->
                    <div class="modal fade" id="viewModal<?php echo $loan['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Loan Application Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Applicant Information</h6>
                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($loan['email']); ?></p>
                                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($loan['phone']); ?></p>
                                            <p><strong>Credit Score:</strong> <?php echo $loan['credit_score']; ?></p>
                                            <p><strong>Monthly Income:</strong> <?php echo formatCurrency($loan['monthly_income']); ?></p>
                                            <?php if ($loan['employment_status']): ?>
                                            <p><strong>Employment:</strong> <?php echo ucfirst($loan['employment_status']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Loan Details</h6>
                                            <p><strong>Type:</strong> <?php echo htmlspecialchars($loan['loan_type_name']); ?></p>
                                            <p><strong>Amount:</strong> <?php echo formatCurrency($loan['amount']); ?></p>
                                            <p><strong>Term:</strong> <?php echo $loan['term_months']; ?> months</p>
                                            <p><strong>Interest Rate:</strong> <?php echo $loan['interest_rate'] ? $loan['interest_rate'] . '%' : 'N/A'; ?></p>
                                            <p><strong>Purpose:</strong> <?php echo $loan['purpose'] ? ucfirst($loan['purpose']) : 'N/A'; ?></p>
                                            <p><strong>Status:</strong> 
                                                <span class="badge badge-<?php echo $loan['status']; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $loan['status'])); ?>
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($loan['collateral_value'] > 0): ?>
                                    <hr>
                                    <h6>Collateral Information</h6>
                                    <p><strong>Type:</strong> <?php echo ucfirst($loan['collateral_type']); ?></p>
                                    <p><strong>Value:</strong> <?php echo formatCurrency($loan['collateral_value']); ?></p>
                                    <?php if ($loan['collateral_description']): ?>
                                    <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($loan['collateral_description'])); ?></p>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php if ($loan['notes']): ?>
                                    <hr>
                                    <h6>Applicant Notes</h6>
                                    <p><?php echo nl2br(htmlspecialchars($loan['notes'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($loan['admin_notes']): ?>
                                    <hr>
                                    <h6>Admin Notes</h6>
                                    <p><?php echo nl2br(htmlspecialchars($loan['admin_notes'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($loan['rejection_reason']): ?>
                                    <hr>
                                    <h6 class="text-danger">Rejection Reason</h6>
                                    <p><?php echo nl2br(htmlspecialchars($loan['rejection_reason'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <!-- Loan Timeline -->
                                    <hr>
                                    <h6>Loan Timeline</h6>
                                    <div class="loan-timeline">
                                        <div class="timeline-item completed">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($loan['application_date'])); ?></div>
                                            <div class="timeline-text">Application Submitted</div>
                                        </div>
                                        
                                        <?php if ($loan['approved_date']): ?>
                                        <div class="timeline-item completed">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($loan['approved_date'])); ?></div>
                                            <div class="timeline-text">Loan Approved</div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($loan['rejected_date']): ?>
                                        <div class="timeline-item rejected">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($loan['rejected_date'])); ?></div>
                                            <div class="timeline-text">Loan Rejected</div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($loan['disbursed_date']): ?>
                                        <div class="timeline-item completed">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($loan['disbursed_date'])); ?></div>
                                            <div class="timeline-text">Loan Disbursed</div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($loan['due_date']): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-date"><?php echo date('M d, Y', strtotime($loan['due_date'])); ?></div>
                                            <div class="timeline-text">Loan Due Date</div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Approve Modal -->
                    <div class="modal fade" id="approveModal<?php echo $loan['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Approve Loan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="loans.php">
                                    <input type="hidden" name="action" value="approve_loan">
                                    <input type="hidden" name="application_id" value="<?php echo $loan['id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Approved Amount</label>
                                            <input type="number" class="form-control" name="approved_amount" 
                                                   value="<?php echo $loan['amount']; ?>" step="0.01" min="<?php echo $loan['type_min_amount']; ?>" 
                                                   max="<?php echo $loan['type_max_amount']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Interest Rate (%)</label>
                                            <input type="number" class="form-control" name="interest_rate" 
                                                   value="<?php echo $loan['type_interest_rate'] ?? 10.00; ?>" step="0.01" min="0" max="50" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Term (Months)</label>
                                            <input type="number" class="form-control" name="approved_term" 
                                                   value="<?php echo $loan['term_months']; ?>" min="<?php echo $loan['type_min_term']; ?>" 
                                                   max="<?php echo $loan['type_max_term']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Processing Fee</label>
                                            <input type="number" class="form-control" name="processing_fee" 
                                                   value="0.00" step="0.01" min="0">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Admin Notes</label>
                                            <textarea class="form-control" name="admin_notes" rows="3"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="approve_loan" class="btn btn-success-admin">Approve Loan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?php echo $loan['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Reject Loan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="loans.php">
                                    <input type="hidden" name="action" value="reject_loan">
                                    <input type="hidden" name="application_id" value="<?php echo $loan['id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Rejection Reason</label>
                                            <textarea class="form-control" name="rejection_reason" rows="4" required></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="reject_loan" class="btn btn-danger-admin">Reject Loan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status Update Modal -->
                    <div class="modal fade" id="statusModal<?php echo $loan['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Update Loan Status</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="loans.php">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="application_id" value="<?php echo $loan['id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Current Status</label>
                                            <div class="badge badge-<?php echo $loan['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $loan['status'])); ?>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">New Status</label>
                                            <select class="form-select" name="status" required>
                                                <option value="pending" <?php echo $loan['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="under_review" <?php echo $loan['status'] == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                                <option value="approved" <?php echo $loan['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $loan['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                <option value="disbursed" <?php echo $loan['status'] == 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                                <option value="defaulted" <?php echo $loan['status'] == 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
                                                <option value="paid" <?php echo $loan['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                <option value="cancelled" <?php echo $loan['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Admin Notes</label>
                                            <textarea class="form-control" name="admin_notes" rows="3"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="update_status" class="btn btn-admin">Update Status</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo buildQueryString(); ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo buildQueryString(); ?>"><?php echo $i; ?></a>
                                </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo buildQueryString(); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- LOAN TYPES TAB -->
            <div class="tab-pane fade" id="types" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Loan Types Management</h5>
                    <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addLoanTypeModal">
                        <i class="fas fa-plus me-2"></i> Add New Loan Type
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table class="table" id="loanTypesTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Amount Range</th>
                                <th>Term Range</th>
                                <th>Interest Rate</th>
                                <th>Processing Fee</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loan_types as $index => $type): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($type['name']); ?></strong>
                                    <?php if ($type['description']): ?>
                                    <small class="d-block text-muted"><?php echo substr(htmlspecialchars($type['description']), 0, 100); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatCurrency($type['min_amount']); ?> - <?php echo formatCurrency($type['max_amount']); ?></td>
                                <td><?php echo $type['min_term']; ?> - <?php echo $type['max_term']; ?> months</td>
                                <td><?php echo $type['interest_rate']; ?>%</td>
                                <td><?php echo formatCurrency($type['processing_fee']); ?></td>
                                <td>
                                    <?php if ($type['is_active']): ?>
                                    <span class="badge badge-active">Active</span>
                                    <?php else: ?>
                                    <span class="badge badge-expired">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-admin" data-bs-toggle="modal" 
                                                data-bs-target="#editLoanTypeModal<?php echo $type['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="loans.php?action=toggle_loan_type&toggle_type_id=<?php echo $type['id']; ?>" 
                                           class="btn btn-outline-admin">
                                            <i class="fas fa-power-off"></i>
                                        </a>
                                        <button class="btn btn-danger-admin" 
                                                onclick="confirmDeleteType(<?php echo $type['id']; ?>, '<?php echo addslashes($type['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Edit Loan Type Modal -->
                            <div class="modal fade" id="editLoanTypeModal<?php echo $type['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Loan Type</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="loans.php">
                                            <input type="hidden" name="action" value="edit_loan_type">
                                            <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Type Name</label>
                                                    <input type="text" class="form-control" name="name" 
                                                           value="<?php echo htmlspecialchars($type['name']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Description</label>
                                                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($type['description']); ?></textarea>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Minimum Amount</label>
                                                        <input type="number" class="form-control" name="min_amount" 
                                                               value="<?php echo $type['min_amount']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Maximum Amount</label>
                                                        <input type="number" class="form-control" name="max_amount" 
                                                               value="<?php echo $type['max_amount']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Minimum Term (Months)</label>
                                                        <input type="number" class="form-control" name="min_term" 
                                                               value="<?php echo $type['min_term']; ?>" min="1" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Maximum Term (Months)</label>
                                                        <input type="number" class="form-control" name="max_term" 
                                                               value="<?php echo $type['max_term']; ?>" min="1" required>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Interest Rate (%)</label>
                                                    <input type="number" class="form-control" name="interest_rate" 
                                                           value="<?php echo $type['interest_rate']; ?>" step="0.01" min="0" max="50" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">LTV Ratio (%)</label>
                                                    <input type="number" class="form-control" name="ltv_ratio" 
                                                           value="<?php echo $type['ltv_ratio']; ?>" step="0.01" min="0" max="200">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Processing Fee</label>
                                                    <input type="number" class="form-control" name="processing_fee" 
                                                           value="<?php echo $type['processing_fee']; ?>" step="0.01" min="0">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Requirements</label>
                                                    <textarea class="form-control" name="requirements" rows="3"><?php echo htmlspecialchars($type['requirements']); ?></textarea>
                                                </div>
                                                <div class="mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="is_active" 
                                                               id="isActive<?php echo $type['id']; ?>" value="1" 
                                                               <?php echo $type['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="isActive<?php echo $type['id']; ?>">
                                                            Active (Available for new applications)
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="edit_loan_type" class="btn btn-admin">Update Loan Type</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- SETTINGS TAB -->
            <div class="tab-pane fade" id="settings" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Loan System Settings</h5>
                    <button type="button" class="btn btn-admin" onclick="document.getElementById('settingsForm').submit();">
                        <i class="fas fa-save me-2"></i> Save Settings
                    </button>
                </div>
                
                <form method="POST" action="loans.php" id="settingsForm">
                    <input type="hidden" name="action" value="save_settings">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="table-container mb-4">
                                <h6 class="mb-3">General Settings</h6>
                                <table class="table settings-table">
                                    <tr>
                                        <td width="40%">Default Interest Rate (%)</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[default_interest_rate]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['default_interest_rate']['setting_value'] ?? '10.00'); ?>" 
                                                   step="0.01" min="0" max="50">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Minimum Credit Score</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[min_credit_score]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['min_credit_score']['setting_value'] ?? '600'); ?>" 
                                                   min="300" max="850">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Maximum LTV Ratio (%)</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[max_ltv_ratio]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['max_ltv_ratio']['setting_value'] ?? '80.00'); ?>" 
                                                   step="0.01" min="0" max="200">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="table-container mb-4">
                                <h6 class="mb-3">Fee & Payment Settings</h6>
                                <table class="table settings-table">
                                    <tr>
                                        <td width="40%">Late Payment Fee</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[late_payment_fee]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['late_payment_fee']['setting_value'] ?? '25.00'); ?>" 
                                                   step="0.01" min="0">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Processing Fee Percentage (%)</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[processing_fee_percentage]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['processing_fee_percentage']['setting_value'] ?? '2.00'); ?>" 
                                                   step="0.01" min="0" max="10">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Overdue Days Threshold</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[overdue_days_threshold]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['overdue_days_threshold']['setting_value'] ?? '30'); ?>" 
                                                   min="1" max="90">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="table-container mb-4">
                                <h6 class="mb-3">Loan Limits</h6>
                                <table class="table settings-table">
                                    <tr>
                                        <td width="40%">Maximum Loan Amount</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[max_loan_amount]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['max_loan_amount']['setting_value'] ?? '100000.00'); ?>" 
                                                   step="0.01" min="0">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Minimum Loan Amount</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[min_loan_amount]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['min_loan_amount']['setting_value'] ?? '1000.00'); ?>" 
                                                   step="0.01" min="0">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="table-container mb-4">
                                <h6 class="mb-3">Notification Settings</h6>
                                <table class="table settings-table">
                                    <tr>
                                        <td width="40%">Repayment Reminder (Days Before)</td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[repayment_reminder_days]" 
                                                   value="<?php echo htmlspecialchars($loan_settings['repayment_reminder_days']['setting_value'] ?? '7'); ?>" 
                                                   min="1" max="30">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Enable Email Notifications</td>
                                        <td>
                                            <div class="toggle-switch">
                                                <input type="checkbox" name="settings[email_notifications]" 
                                                       value="1" id="emailNotifications" 
                                                       <?php echo ($loan_settings['email_notifications']['setting_value'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                                <span class="toggle-slider"></span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Enable Auto-Approval</td>
                                        <td>
                                            <div class="toggle-switch">
                                                <input type="checkbox" name="settings[auto_approval_enabled]" 
                                                       value="1" id="autoApproval" 
                                                       <?php echo ($loan_settings['auto_approval_enabled']['setting_value'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                                <span class="toggle-slider"></span>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- MODALS -->
    
    <!-- Add Loan Type Modal -->
    <div class="modal fade" id="addLoanTypeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Loan Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="loans.php">
                    <input type="hidden" name="action" value="add_loan_type">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Type Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Minimum Amount</label>
                                <input type="number" class="form-control" name="min_amount" 
                                       value="1000.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Maximum Amount</label>
                                <input type="number" class="form-control" name="max_amount" 
                                       value="50000.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Minimum Term (Months)</label>
                                <input type="number" class="form-control" name="min_term" 
                                       value="6" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Maximum Term (Months)</label>
                                <input type="number" class="form-control" name="max_term" 
                                       value="36" min="1" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Interest Rate (%)</label>
                            <input type="number" class="form-control" name="interest_rate" 
                                   value="10.00" step="0.01" min="0" max="50" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">LTV Ratio (%)</label>
                            <input type="number" class="form-control" name="ltv_ratio" 
                                   value="150.00" step="0.01" min="0" max="200">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Processing Fee</label>
                            <input type="number" class="form-control" name="processing_fee" 
                                   value="0.00" step="0.01" min="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Requirements</label>
                            <textarea class="form-control" name="requirements" rows="3" 
                                      placeholder="List eligibility requirements..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" 
                                       id="isActiveNew" value="1" checked>
                                <label class="form-check-label" for="isActiveNew">
                                    Active (Available for new applications)
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_loan_type" class="btn btn-admin">Add Loan Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Disburse Loan Modal -->
    <div class="modal fade" id="disburseModal<?php echo $loan['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Disburse Loan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="loans.php">
                    <input type="hidden" name="action" value="disburse_loan">
                    <input type="hidden" name="application_id" value="<?php echo $loan['id']; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Disbursement Amount</label>
                            <input type="number" class="form-control" name="disbursement_amount" 
                                   value="<?php echo $loan['amount']; ?>" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Disbursement Method</label>
                            <select class="form-select" name="disbursement_method" required>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="crypto_wallet">Crypto Wallet</option>
                                <option value="check">Check</option>
                                <option value="cash">Cash</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Transaction Reference</label>
                            <input type="text" class="form-control" name="transaction_reference" 
                                   placeholder="Enter transaction reference">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="disburse_loan" class="btn btn-success-admin">Disburse Loan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTable for loan types
        $(document).ready(function() {
            $('#loanTypesTable').DataTable({
                "pageLength": 10,
                "order": [[0, 'asc']],
                "language": {
                    "search": "Search types:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
        
        // Toggle advanced filters
        function toggleAdvancedFilters() {
            const filters = document.getElementById('advancedFilters');
            filters.style.display = filters.style.display === 'none' ? 'block' : 'none';
        }
        
        // Confirm loan deletion
        function confirmDelete(loanId, loanName) {
            if (confirm(`Are you sure you want to delete "${loanName}"? This action cannot be undone!`)) {
                window.location.href = `loans.php?action=delete_loan&delete_id=${loanId}`;
            }
        }
        
        // Confirm loan type deletion
        function confirmDeleteType(typeId, typeName) {
            if (confirm(`Are you sure you want to delete loan type "${typeName}"? This will also delete all loans of this type!`)) {
                window.location.href = `loans.php?action=delete_loan_type&delete_type_id=${typeId}`;
            }
        }
        
        // Handle tab persistence
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = localStorage.getItem('activeLoanTab');
            if (activeTab) {
                const tab = new bootstrap.Tab(document.querySelector(`#${activeTab}-tab`));
                tab.show();
            }
            
            // Save active tab on change
            document.querySelectorAll('#loanTabs button[data-bs-toggle="tab"]').forEach(tab => {
                tab.addEventListener('shown.bs.tab', function(event) {
                    localStorage.setItem('activeLoanTab', event.target.id.replace('-tab', ''));
                });
            });
        });
        
        // Mobile sidebar toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });
        
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
        
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>
<?php 
$conn->close();

// Helper function to build query string for pagination
function buildQueryString() {
    $params = [];
    
    if (!empty($_GET['search'])) $params[] = 'search=' . urlencode($_GET['search']);
    if (!empty($_GET['status']) && $_GET['status'] != 'all') $params[] = 'status=' . urlencode($_GET['status']);
    if (!empty($_GET['loan_type'])) $params[] = 'loan_type=' . intval($_GET['loan_type']);
    if (!empty($_GET['date_from'])) $params[] = 'date_from=' . urlencode($_GET['date_from']);
    if (!empty($_GET['date_to'])) $params[] = 'date_to=' . urlencode($_GET['date_to']);
    if (!empty($_GET['min_amount'])) $params[] = 'min_amount=' . floatval($_GET['min_amount']);
    if (!empty($_GET['max_amount'])) $params[] = 'max_amount=' . floatval($_GET['max_amount']);
    
    return $params ? '&' . implode('&', $params) : '';
}
?>