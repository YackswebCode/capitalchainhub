<?php

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// ---- AUTH REMOVED ----
// No auth_check include
// No isLoggedIn() check

// Resolve user (session → POST → GET → fallback)
$user = $_SESSION['user'] ?? null;

if (!$user) {
    if (!empty($_POST['user_id'])) {
        $user = ['id' => intval($_POST['user_id'])];
    } elseif (!empty($_GET['user_id'])) {
        $user = ['id' => intval($_GET['user_id'])];
    } else {
        // ⚠️ Change this to a valid user ID if needed
        $user = ['id' => 0];
    }
}

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'submit_loan_application':
            submitLoanApplication($conn, $user);
            break;
            
        case 'cancel_loan_application':
            cancelLoanApplication($conn, $user);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

$conn->close();

function submitLoanApplication($conn, $user) {
    // Validate required fields
    $required = ['amount', 'term_months', 'purpose', 'collateral_type', 'collateral_value'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    // Get loan type details
    $stmt = $conn->prepare("SELECT * FROM loan_types WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $_POST['loan_type_id']);
    $stmt->execute();
    $loan_type = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$loan_type) {
        echo json_encode(['success' => false, 'message' => 'Invalid loan type']);
        return;
    }
    
    // Validate amount range
    $amount = floatval($_POST['amount']);
    if ($amount < $loan_type['min_amount'] || $amount > $loan_type['max_amount']) {
        echo json_encode([
            'success' => false,
            'message' => "Amount must be between {$loan_type['min_amount']} and {$loan_type['max_amount']}"
        ]);
        return;
    }
    
    // Validate term
    $term = intval($_POST['term_months']);
    if ($term < $loan_type['min_term'] || $term > $loan_type['max_term']) {
        echo json_encode([
            'success' => false,
            'message' => "Term must be between {$loan_type['min_term']} and {$loan_type['max_term']} months"
        ]);
        return;
    }
    
    // Check collateral LTV
    $collateral_value = floatval($_POST['collateral_value']);
    $required_collateral = $amount * ($loan_type['ltv_ratio'] / 100);
    
    if ($collateral_value < $required_collateral) {
        echo json_encode([
            'success' => false,
            'message' => "Collateral must be at least $" . number_format($required_collateral, 2)
        ]);
        return;
    }
    
    // Active loans count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as active_count 
        FROM loan_applications 
        WHERE user_id = ? AND status IN ('pending', 'approved', 'disbursed')
    ");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $max_active_loans = getSetting($conn, 'max_active_loans', 3);
    
    if ($result['active_count'] >= $max_active_loans) {
        echo json_encode(['success' => false, 'message' => 'Maximum active loans reached']);
        return;
    }
    
    // Auto approval
    $auto_approval_limit = getSetting($conn, 'auto_approval_limit', 5000);
    $status = ($amount <= $auto_approval_limit) ? 'under_review' : 'pending';
    
    // Application number
    $application_number = 'LN-' . date('Ymd') . '-' . str_pad($user['id'], 3, '0', STR_PAD_LEFT) . rand(100, 999);
    
    // Insert application
    $stmt = $conn->prepare("
        INSERT INTO loan_applications (
            user_id, loan_type_id, application_number, amount, term_months, purpose,
            collateral_type, collateral_value, collateral_description, status,
            monthly_income, employment_status, admin_notes, credit_score
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $credit_score = calculateCreditScore($conn, $user['id']);
    
    $stmt->bind_param(
        "iissdissssdsdi",
        $user['id'],
        $_POST['loan_type_id'],
        $application_number,
        $amount,
        $term,
        $_POST['purpose'],
        $_POST['collateral_type'],
        $collateral_value,
        $_POST['collateral_description'] ?? '',
        $status,
        floatval($_POST['monthly_income'] ?? 0),
        $_POST['employment_status'] ?? '',
        $_POST['notes'] ?? '',
        $credit_score
    );
    
    if ($stmt->execute()) {
        $application_id = $stmt->insert_id;
        
        // Update user stats
        $stmt2 = $conn->prepare("UPDATE users SET total_loans = total_loans + 1 WHERE id = ?");
        $stmt2->bind_param("i", $user['id']);
        $stmt2->execute();
        $stmt2->close();
        
        if ($status === 'under_review') {
            createRepaymentSchedule($conn, $application_id, $amount, $term, $loan_type['interest_rate']);
            notifyAdmin($conn, $application_id, 'New loan application requires review');
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Loan application submitted successfully',
            'application_number' => $application_number
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    
    $stmt->close();
}

function calculateCreditScore($conn, $user_id) {
    $base_score = 600;
    
    $stmt = $conn->prepare("SELECT SUM(amount) as total_invested FROM investments WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $investments = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as on_time_payments
        FROM loan_repayments lr
        JOIN loan_applications la ON la.id = lr.loan_application_id
        WHERE la.user_id = ? AND lr.status = 'paid' AND lr.paid_date <= lr.due_date
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $repayments = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $investment_bonus = min(($investments['total_invested'] / 10000) * 10, 100);
    $repayment_bonus = $repayments['on_time_payments'] * 5;
    
    return $base_score + $investment_bonus + $repayment_bonus;
}

function createRepaymentSchedule($conn, $application_id, $amount, $term, $interest_rate) {
    $monthly_rate = ($interest_rate / 100) / 12;
    $monthly_payment = ($amount * $monthly_rate * pow(1 + $monthly_rate, $term)) /
                       (pow(1 + $monthly_rate, $term) - 1);
    
    for ($i = 1; $i <= $term; $i++) {
        $due_date = date('Y-m-d', strtotime("+$i months"));
        
        $stmt = $conn->prepare("
            INSERT INTO loan_repayments
            (loan_application_id, installment_number, due_date, amount)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iisd", $application_id, $i, $due_date, $monthly_payment);
        $stmt->execute();
        $stmt->close();
    }
}

function getSetting($conn, $key, $default = '') {
    $stmt = $conn->prepare("SELECT setting_value FROM loan_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return $result['setting_value'] ?? $default;
}

function notifyAdmin($conn, $application_id, $message) {
    error_log("Admin Notification: $message | Loan Application ID: $application_id");
}
?>
