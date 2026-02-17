<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once '../config/database.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit;
    }
    
    if (!isset($_POST['data'])) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit;
    }
    
    $data = json_decode($_POST['data'], true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Invalid data format']);
        exit;
    }
    
    // Connect to database
    $conn = getConnection();
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }
    $stmt->close();
    
    // Check if username exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $data['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already taken']);
        exit;
    }
    $stmt->close();
    
    // Hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Check referral code
    $referredBy = null;
    if (!empty($data['referralCode'])) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->bind_param("s", $data['referralCode']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $referredBy = $user['id'];
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid referral code']);
            exit;
        }
        $stmt->close();
    }
    
    // Generate IDs
    $userId = 'CCH' . strtoupper(bin2hex(random_bytes(4)));
    $referralCode = "CCH-" . str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    // Insert user - SIMPLIFIED VERSION
    $sql = "INSERT INTO users (first_name, last_name, email, phone, country, currency, username, password, referral_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("sssssssss", 
        $data['firstName'],
        $data['lastName'],
        $data['email'],
        $data['phone'],
        $data['country'],
        $data['currency'],
        $data['username'],
        $hashedPassword,
        $referralCode
    );
    
    if ($stmt->execute()) {
        // Set session
        $_SESSION['user_id'] = $userId;
        $_SESSION['email'] = $data['email'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['first_name'] = $data['firstName'];
        $_SESSION['last_name'] = $data['lastName'];
        $_SESSION['referral_code'] = $referralCode;
        $_SESSION['logged_in'] = true;
        
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful!',
            'redirect' => 'dashboard'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>