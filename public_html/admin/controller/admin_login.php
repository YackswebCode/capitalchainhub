<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Start session if needed for other purposes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once '../config/database.php';

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to log login attempts
function logLoginAttempt($conn, $email, $ip, $success) {
    $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $email, $ip, $success);
    $stmt->execute();
    $stmt->close();
}

// Function to check if account is locked due to too many failed attempts
function isAccountLocked($conn, $email, $ip) {
    // Check last 5 attempts in the last 15 minutes
    $timeLimit = date('Y-m-d H:i:s', strtotime('-15 minutes'));
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as failed_attempts 
        FROM login_attempts 
        WHERE (email = ? OR ip_address = ?) 
        AND attempt_time > ? 
        AND success = 0
    ");
    $stmt->bind_param("sss", $email, $ip, $timeLimit);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return $data['failed_attempts'] >= 5;
}

// Main login function
function loginAdmin($conn, $email, $password) {
    // Get IP address
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Check if account is locked
    if (isAccountLocked($conn, $email, $ip)) {
        logLoginAttempt($conn, $email, $ip, 0);
        return [
            'success' => false,
            'message' => 'Account temporarily locked due to too many failed attempts. Please try again in 15 minutes.'
        ];
    }
    
    // Validate email
    if (!validateEmail($email)) {
        logLoginAttempt($conn, $email, $ip, 0);
        return [
            'success' => false,
            'message' => 'Invalid email format.'
        ];
    }
    
    // Prepare SQL to get admin user
    $stmt = $conn->prepare("
        SELECT id, email, password_hash, full_name, role, status 
        FROM admin_users 
        WHERE email = ? AND status = 'active'
    ");
    
    if (!$stmt) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $conn->error
        ];
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        logLoginAttempt($conn, $email, $ip, 0);
        return [
            'success' => false,
            'message' => 'Invalid email or password.'
        ];
    }
    
    $admin = $result->fetch_assoc();
    $stmt->close();
    
    // Verify password
    if (password_verify($password, $admin['password_hash'])) {
        // Update last login
        $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
        $updateStmt->bind_param("i", $admin['id']);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Create session token (for API-based authentication)
        $sessionToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $sessionStmt = $conn->prepare("
            INSERT INTO admin_sessions (admin_id, session_token, ip_address, user_agent, expires_at) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $sessionStmt->bind_param("issss", $admin['id'], $sessionToken, $ip, $userAgent, $expiresAt);
        $sessionStmt->execute();
        $sessionStmt->close();
        
        // Set session variables (for traditional PHP sessions)
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['logged_in'] = true;
        
        // Log successful attempt
        logLoginAttempt($conn, $email, $ip, 1);
        
        return [
            'success' => true,
            'message' => 'Login successful! Redirecting to dashboard...',
            'data' => [
                'id' => $admin['id'],
                'name' => $admin['full_name'],
                'email' => $admin['email'],
                'role' => $admin['role'],
                'token' => $sessionToken
            ]
        ];
    } else {
        // Log failed attempt
        logLoginAttempt($conn, $email, $ip, 0);
        return [
            'success' => false,
            'message' => 'Invalid email or password.'
        ];
    }
}

// Main execution
try {
    // Get database connection
    $conn = getConnection();
    
    // Check if request is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request method.'
        ]);
        exit;
    }
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // If JSON decode failed, try form data
    if (!$input) {
        $input = $_POST;
    }
    
    // Validate required fields
    if (empty($input['email']) || empty($input['password'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Email and password are required.'
        ]);
        exit;
    }
    
    // Sanitize inputs
    $email = trim($conn->real_escape_string($input['email']));
    $password = $input['password'];
    
    // Attempt login
    $result = loginAdmin($conn, $email, $password);
    
    // Return JSON response
    echo json_encode($result);
    
    // Close connection
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>