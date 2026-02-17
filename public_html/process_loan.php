<?php
// process_loan.php
//session_start();
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Set content type to JSON
header('Content-Type: application/json');

// Enable error reporting for debugging (remove in production)
error_reporting(0); // Turn off error display to avoid breaking JSON
ini_set('display_errors', 0);

// Function to send JSON response
function sendResponse($success, $message = '', $data = []) {
    $response = [
        'success' => $success,
        'message' => $message,
        'data' => $data
    ];
    echo json_encode($response);
    exit();
}

// Function to handle errors
function handleError($message) {
    sendResponse(false, $message);
}

// Check if user is logged in
if (!isLoggedIn()) {
    handleError('Authentication required. Please log in again.');
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    handleError('Invalid request method.');
}

// Get the action
$action = $_POST['action'] ?? '';
if ($action !== 'submit_loan_application') {
    handleError('Invalid action.');
}

$user = getUserInfo();

try {
    // Validate required fields
    $required = ['loan_type_id', 'amount', 'term_months', 'purpose', 'collateral_type', 'collateral_value'];
    $missing = [];
    
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        handleError('Missing required fields: ' . implode(', ', $missing));
    }
    
    // Get database connection
    $conn = getConnection();
    if (!$conn) {
        handleError('Database connection failed.');
    }
    
    // Get loan type details
    $loan_type_id = intval($_POST['loan_type_id']);
    $stmt = $conn->prepare("SELECT * FROM loan_types WHERE id = ? AND is_active = 1");
    if (!$stmt) {
        handleError('Database prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $loan_type_id);
    if (!$stmt->execute()) {
        handleError('Failed to execute query: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $loan_type = $result->fetch_assoc();
    $stmt->close();
    
    if (!$loan_type) {
        handleError('Invalid loan type or loan type is not active.');
    }
    
    // Validate amount
    $amount = floatval($_POST['amount']);
    if ($amount < $loan_type['min_amount'] || $amount > $loan_type['max_amount']) {
        handleError("Amount must be between {$loan_type['min_amount']} and {$loan_type['max_amount']}");
    }
    
    // Validate term
    $term = intval($_POST['term_months']);
    if ($term < $loan_type['min_term'] || $term > $loan_type['max_term']) {
        handleError("Term must be between {$loan_type['min_term']} and {$loan_type['max_term']} months");
    }
    
    // Check collateral LTV
    $collateral_value = floatval($_POST['collateral_value']);
    $required_collateral = $amount * ($loan_type['ltv_ratio'] / 100);
    
    if ($collateral_value < $required_collateral) {
        handleError("Collateral must be at least $" . number_format($required_collateral, 2) . " ({$loan_type['ltv_ratio']}% of loan amount)");
    }
    
    // Check active loans count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as active_count 
        FROM loan_applications 
        WHERE user_id = ? AND status IN ('pending', 'under_review', 'approved', 'disbursed')
    ");
    
    if (!$stmt) {
        handleError('Database prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $user['id']);
    if (!$stmt->execute()) {
        handleError('Failed to execute query: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $active_count = $result->fetch_assoc()['active_count'] ?? 0;
    $stmt->close();
    
    // Get max active loans setting
    $max_active_loans = 3; // Default
    $stmt = $conn->prepare("SELECT setting_value FROM loan_settings WHERE setting_key = 'max_active_loans'");
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $setting = $result->fetch_assoc();
        $stmt->close();
        if ($setting) {
            $max_active_loans = intval($setting['setting_value']);
        }
    }
    
    if ($active_count >= $max_active_loans) {
        handleError("You have reached the maximum of {$max_active_loans} active loans. Please pay off existing loans before applying for new ones.");
    }
    
    // Auto approval based on amount
    $auto_approval_limit = 5000; // Default
    $stmt = $conn->prepare("SELECT setting_value FROM loan_settings WHERE setting_key = 'auto_approval_limit'");
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $setting = $result->fetch_assoc();
        $stmt->close();
        if ($setting) {
            $auto_approval_limit = floatval($setting['setting_value']);
        }
    }
    
    $status = ($amount <= $auto_approval_limit) ? 'under_review' : 'pending';
    
    // Generate application number
    $application_number = 'LN-' . date('YmdHis') . '-' . str_pad($user['id'], 3, '0', STR_PAD_LEFT) . rand(100, 999);
    
    // Calculate credit score
    $credit_score = calculateCreditScore($conn, $user['id']);
    
    // Insert application
    $stmt = $conn->prepare("
        INSERT INTO loan_applications (
            user_id, loan_type_id, application_number, amount, term_months, purpose,
            collateral_type, collateral_value, collateral_description, status,
            monthly_income, employment_status, notes, credit_score, application_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        handleError('Database prepare failed: ' . $conn->error);
    }
    
    // Get form values with defaults
    $collateral_description = $_POST['collateral_description'] ?? '';
    $monthly_income = floatval($_POST['monthly_income'] ?? 0);
    $employment_status = $_POST['employment_status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    $stmt->bind_param(
        "iissdissssdsds",
        $user['id'],
        $loan_type_id,
        $application_number,
        $amount,
        $term,
        $_POST['purpose'],
        $_POST['collateral_type'],
        $collateral_value,
        $collateral_description,
        $status,
        $monthly_income,
        $employment_status,
        $notes,
        $credit_score
    );
    
    if (!$stmt->execute()) {
        handleError('Failed to submit loan application: ' . $stmt->error);
    }
    
    $application_id = $stmt->insert_id;
    $stmt->close();
    
    // Update user stats
    $stmt = $conn->prepare("UPDATE users SET total_loans = total_loans + 1 WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $stmt->close();
    }
    
    // Create repayment schedule if under review
    if ($status === 'under_review') {
        createRepaymentSchedule($conn, $application_id, $amount, $term, $loan_type['interest_rate']);
    }
    
    // Log the application (optional)
    error_log("Loan application submitted: {$application_number} by user {$user['id']}");
    
    // Send success response
    sendResponse(true, 'Loan application submitted successfully! Your application number is: ' . $application_number, [
        'application_number' => $application_number,
        'application_id' => $application_id,
        'status' => $status
    ]);
    
    $conn->close();
    
} catch (Exception $e) {
    // Catch any unexpected errors
    error_log("Loan application error: " . $e->getMessage());
    handleError('An unexpected error occurred: ' . $e->getMessage());
}

function calculateCreditScore($conn, $user_id) {
    $base_score = 600;
    
    // Calculate investment bonus
    $investment_bonus = 0;
    $stmt = $conn->prepare("SELECT SUM(amount) as total_invested FROM investments WHERE user_id = ? AND status = 'active'");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $investments = $result->fetch_assoc();
        $stmt->close();
        
        if ($investments && $investments['total_invested']) {
            $investment_bonus = min(($investments['total_invested'] / 10000) * 10, 100);
        }
    }
    
    // Calculate repayment history
    $repayment_bonus = 0;
    $stmt = $conn->prepare("
        SELECT COUNT(*) as on_time_payments
        FROM loan_repayments lr
        JOIN loan_applications la ON la.id = lr.loan_application_id
        WHERE la.user_id = ? AND lr.status = 'paid' AND lr.paid_date <= lr.due_date
    ");
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $repayments = $result->fetch_assoc();
        $stmt->close();
        
        if ($repayments && $repayments['on_time_payments']) {
            $repayment_bonus = $repayments['on_time_payments'] * 5;
        }
    }
    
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
            (loan_application_id, installment_number, due_date, amount, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        
        if ($stmt) {
            $stmt->bind_param("iisd", $application_id, $i, $due_date, $monthly_payment);
            $stmt->execute();
            $stmt->close();
        }
    }
}
?>