<?php
session_start();
require_once '../config/database.php';

// Uncomment for debugging only (disable in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

header('Content-Type: application/json');

class ForgotPasswordController {
    private $conn;
    private $debug = false; // Set to true to show detailed errors (development only)
    
    public function __construct() {
        try {
            $this->conn = getConnection();
            if (!$this->conn) {
                throw new Exception("Database connection returned null");
            }
        } catch (Exception $e) {
            $this->handleFatalError("Database connection failed: " . $e->getMessage());
        }
    }
    
    private function handleFatalError($message) {
        error_log("FATAL: " . $message);
        if ($this->debug) {
            echo json_encode(['success' => false, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'An internal error occurred. Please try again later.']);
        }
        exit;
    }
    
    private function sendErrorResponse($message, $success = false) {
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
    
    public function handleRequest() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->sendErrorResponse('Invalid request method');
            }
            
            $action = $_POST['action'] ?? '';
            
            switch ($action) {
                case 'request_reset':
                    $this->requestPasswordReset();
                    break;
                case 'reset_password':
                    $this->resetPassword();
                    break;
                default:
                    $this->sendErrorResponse('Invalid action');
            }
        } catch (Exception $e) {
            error_log("ForgotPasswordController Error: " . $e->getMessage());
            if ($this->debug) {
                $this->sendErrorResponse($e->getMessage());
            } else {
                $this->sendErrorResponse('An internal error occurred. Please try again later.');
            }
        }
    }
    
    private function requestPasswordReset() {
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            $this->sendErrorResponse('Email is required');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendErrorResponse('Invalid email format');
        }
        
        // Check if email exists
        $stmt = $this->conn->prepare("SELECT id, first_name, status FROM users WHERE email = ?");
        if (!$stmt) {
            error_log("Prepare failed (requestPasswordReset): " . $this->conn->error);
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->bind_param("s", $email);
        if (!$stmt->execute()) {
            error_log("Execute failed (requestPasswordReset): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $result = $stmt->get_result();
        if (!$result) {
            error_log("Get result failed (requestPasswordReset): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        if ($result->num_rows === 0) {
            $stmt->close();
            // Security: don't reveal non-existence
            $this->sendErrorResponse('If your email exists in our system, you will be able to reset your password.');
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Optional: check account status (if column exists)
        if (isset($user['status']) && $user['status'] !== 'active') {
            $this->sendErrorResponse('Your account is not active. Please contact support.');
        }
        
        // Generate reset token
        $resetToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        // Update user with reset token
        $stmt = $this->conn->prepare("UPDATE users SET reset_token = ?, reset_code = NULL, reset_expires = ? WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed (update reset token): " . $this->conn->error);
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->bind_param("ssi", $resetToken, $expiresAt, $user['id']);
        if (!$stmt->execute()) {
            error_log("Execute failed (update reset token): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Email verified. You can now set a new password.',
            'token' => $resetToken
        ]);
    }
    
    private function resetPassword() {
        $email = $_POST['email'] ?? '';
        $token = $_POST['token'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        
        if (empty($email) || empty($token) || empty($newPassword)) {
            $this->sendErrorResponse('All fields are required');
        }
        
        if (strlen($newPassword) < 8) {
            $this->sendErrorResponse('Password must be at least 8 characters long');
        }
        
        // Get user with valid reset token
        $stmt = $this->conn->prepare("SELECT id, reset_token, reset_expires FROM users WHERE email = ? AND reset_token IS NOT NULL");
        if (!$stmt) {
            error_log("Prepare failed (resetPassword select): " . $this->conn->error);
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->bind_param("s", $email);
        if (!$stmt->execute()) {
            error_log("Execute failed (resetPassword select): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $result = $stmt->get_result();
        if (!$result) {
            error_log("Get result failed (resetPassword select): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        if ($result->num_rows === 0) {
            $stmt->close();
            $this->sendErrorResponse('Invalid or expired reset session');
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Check expiration
        if (strtotime($user['reset_expires']) < time()) {
            $this->sendErrorResponse('Reset session has expired. Please start over.');
        }
        
        // Verify token
        if ($user['reset_token'] !== $token) {
            $this->sendErrorResponse('Invalid reset token');
        }
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update password and clear reset data
        $stmt = $this->conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_code = NULL, reset_expires = NULL, updated_at = NOW() WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed (resetPassword update): " . $this->conn->error);
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->bind_param("si", $hashedPassword, $user['id']);
        if (!$stmt->execute()) {
            error_log("Execute failed (resetPassword update): " . $stmt->error);
            $stmt->close();
            $this->sendErrorResponse('Database error. Please try again.');
        }
        
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Password reset successfully! You can now log in with your new password.'
        ]);
    }
}

// Initialize and handle request
$controller = new ForgotPasswordController();
$controller->handleRequest();
?>