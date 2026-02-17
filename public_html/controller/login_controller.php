<?php
session_start();
require_once '../config/database.php';

// Set header for JSON response
header('Content-Type: application/json');

class LoginController {
    private $conn;
    
    public function __construct() {
        $this->conn = getConnection();
    }
    
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            return;
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'login':
                $this->loginUser();
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    }
    
    private function loginUser() {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']) ? (int)$_POST['remember_me'] : 0;
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please enter both email/username and password']);
            return;
        }
        
        // Check if input is email or username
        $isEmail = filter_var($email, FILTER_VALIDATE_EMAIL);
        
        if ($isEmail) {
            $stmt = $this->conn->prepare("SELECT id, first_name, last_name, email, username, password, status FROM users WHERE email = ?");
        } else {
            $stmt = $this->conn->prepare("SELECT id, first_name, last_name, email, username, password, status FROM users WHERE username = ?");
        }
        
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
            return;
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid email/username or password']);
            $stmt->close();
            return;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            // Log failed login attempt
            $this->logFailedAttempt($user['id'], $user['email']);
            echo json_encode(['success' => false, 'message' => 'Invalid email/username or password']);
            return;
        }
        
        // Check account status
    
        
        // Clear failed attempts on successful login
        $this->clearFailedAttempts($user['id']);
        
        // Create session
        $sessionToken = bin2hex(random_bytes(32));
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['login_time'] = time();
        
        // Remember me cookie (30 days)
        if ($rememberMe) {
            $cookieToken = bin2hex(random_bytes(32));
            $cookieExpires = time() + (30 * 24 * 60 * 60); // 30 days
            
            // Store remember me token in database
            $stmt = $this->conn->prepare("UPDATE users SET remember_token = ?, remember_expires = ? WHERE id = ?");
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
                return;
            }
            
            $cookieExpiresDB = date('Y-m-d H:i:s', $cookieExpires);
            $stmt->bind_param("ssi", $cookieToken, $cookieExpiresDB, $user['id']);
            $stmt->execute();
            $stmt->close();
            
            setcookie('remember_token', $cookieToken, $cookieExpires, '/', '', true, true);
            setcookie('user_id', $user['id'], $cookieExpires, '/', '', true, true);
        }
        
        // Update last login
        $stmt = $this->conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
            return;
        }
        
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful! Redirecting...',
            'redirect' => 'dashboard'
        ]);
    }
    
    private function logFailedAttempt($userId, $email) {
        $stmt = $this->conn->prepare("INSERT INTO failed_login_attempts (user_id, email, attempt_time, ip_address) VALUES (?, ?, NOW(), ?)");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return;
        }
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt->bind_param("iss", $userId, $email, $ipAddress);
        $stmt->execute();
        $stmt->close();
        
        // Check if account should be locked (5 failed attempts in 15 minutes)
        $stmt = $this->conn->prepare("SELECT COUNT(*) as attempt_count FROM failed_login_attempts WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return;
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $attempts = $result->fetch_assoc();
        $stmt->close();
        
        if ($attempts['attempt_count'] >= 5) {
            // Lock account temporarily
            $stmt = $this->conn->prepare("UPDATE users SET status = 'suspended' WHERE email = ?");
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return;
            }
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    private function clearFailedAttempts($userId) {
        $stmt = $this->conn->prepare("DELETE FROM failed_login_attempts WHERE user_id = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return;
        }
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
    }
}

// Initialize and handle request
$controller = new LoginController();
$controller->handleRequest();
?>