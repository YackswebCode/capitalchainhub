<?php
session_start();
require_once 'config/database.php';

function checkAuth() {
    // Check session first
    if (isset($_SESSION['user_id']) && isset($_SESSION['session_token'])) {
        return true;
    }
    
    // Check remember me cookie
    if (isset($_COOKIE['remember_token']) && isset($_COOKIE['user_id'])) {
        $conn = getConnection();
        if (!$conn) return false;
        
        $stmt = $conn->prepare("SELECT id, email, referral_code, first_name, last_name, username FROM users WHERE id = ? AND remember_token = ? AND remember_expires > NOW()");
        $stmt->bind_param("is", $_COOKIE['user_id'], $_COOKIE['remember_token']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Restore session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['referral_code'] = $user['referral_code'] ?? '';
            $_SESSION['session_token'] = bin2hex(random_bytes(32));
            $_SESSION['login_time'] = time();
            
            $stmt->close();
            $conn->close();
            return true;
        }
        
        $stmt->close();
        $conn->close();
    }
    
    return false;
}

function getUserInfo() {
    if (checkAuth()) {
        return [
            'id' => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'],
            'name' => $_SESSION['user_name'],
            'username' => $_SESSION['username'],
            'referral_code' => $_SESSION['referral_code'] ?? null
        ];
    }
    return null;
}

function requireAuth() {
    if (!checkAuth()) {
        header('Location: login?session_expired=1');
        exit();
    }
}

function isLoggedIn() {
    return checkAuth();
}

// Auto-check on include if we're on a protected page
// Uncomment if you want automatic redirection on protected pages
// requireAuth();
?>