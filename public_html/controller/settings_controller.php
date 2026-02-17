<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// --- AUTH REMOVED ---
// require_once '../includes/auth_check.php';
// isLoggedIn() checks removed

// Resolve user (session → POST → GET → fallback)
$user = $_SESSION['user'] ?? null;
if (!$user) {
    if (!empty($_POST['user_id'])) {
        $user = ['id' => intval($_POST['user_id'])];
    } elseif (!empty($_GET['user_id'])) {
        $user = ['id' => intval($_GET['user_id'])];
    } else {
        // ⚠️ Change to a valid user id in production or force authentication
        $user = ['id' => 0];
    }
}
// Ensure email key exists to avoid undefined index
$user['email'] = $user['email'] ?? '';

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_profile':
                updateProfile($conn, $user);
                break;
                
            case 'change_password':
                changePassword($conn, $user);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    }
} catch (Exception $e) {
    error_log("Settings Controller Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred',
        'error_details' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

function updateProfile($conn, $user) {
    // Validate required fields
    $required = ['first_name', 'last_name', 'email', 'phone', 'country', 'currency'];
    $missing = [];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: ' . implode(', ', $missing)
        ]);
        return;
    }
    
    // Prefer explicit user_id from POST, otherwise fallback to resolved $user['id']
    $user_id = intval($_POST['user_id'] ?? $user['id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $country = $_POST['country'];
    $currency = $_POST['currency'];
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Fetch the current user email from DB for a safe comparison (fallback to $user['email'] if not found)
    $current_email = $user['email'];
    $stmtGet = $conn->prepare("SELECT email FROM users WHERE id = ?");
    if ($stmtGet) {
        $stmtGet->bind_param("i", $user_id);
        $stmtGet->execute();
        $res = $stmtGet->get_result()->fetch_assoc();
        if ($res && !empty($res['email'])) {
            $current_email = $res['email'];
        }
        $stmtGet->close();
    }
    
    // Check if email is already taken by another user
    if ($email !== $current_email) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            return;
        }
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Email address is already in use']);
            return;
        }
        $stmt->close();
    }
    
    // Update user profile
    $stmt = $conn->prepare("
        UPDATE users 
        SET first_name = ?, 
            last_name = ?, 
            email = ?, 
            phone = ?, 
            country = ?, 
            currency = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
        return;
    }
    
    $stmt->bind_param(
        "ssssssi",
        $first_name,
        $last_name,
        $email,
        $phone,
        $country,
        $currency,
        $user_id
    );
    
    if (!$stmt->execute()) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
        return;
    }
    
    if ($stmt->affected_rows > 0) {
        // Update session data if email changed
        if ($email !== $current_email) {
            // keep both structures updated if present
            $_SESSION['user_email'] = $email;
            if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                $_SESSION['user']['email'] = $email;
            }
            // Reset email verification if email changed
            $stmt2 = $conn->prepare("UPDATE users SET email_verified = 0 WHERE id = ?");
            if ($stmt2) {
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $stmt2->close();
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'No changes were made to your profile'
        ]);
    }
    
    $stmt->close();
}

function changePassword($conn, $user) {
    // Validate required fields
    if (empty($_POST['current_password']) || empty($_POST['new_password'])) {
        echo json_encode(['success' => false, 'message' => 'Current and new password are required']);
        return;
    }
    
    // Prefer explicit user_id from POST, otherwise fallback to resolved $user['id']
    $user_id = intval($_POST['user_id'] ?? $user['id']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        return;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user_data) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    if (!password_verify($current_password, $user_data['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        return;
    }
    
    // Validate new password strength
    if (strlen($new_password) < 8) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long']);
        return;
    }
    
    if (!preg_match('/[A-Z]/', $new_password) || 
        !preg_match('/[a-z]/', $new_password) || 
        !preg_match('/[0-9]/', $new_password)) {
        echo json_encode(['success' => false, 'message' => 'Password must contain uppercase, lowercase, and numbers']);
        return;
    }
    
    // Check if new password is same as old password
    if (password_verify($new_password, $user_data['password'])) {
        echo json_encode(['success' => false, 'message' => 'New password cannot be the same as current password']);
        return;
    }
    
    // Hash new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password
    $stmt = $conn->prepare("
        UPDATE users 
        SET password = ?, 
            updated_at = NOW(),
            reset_token = NULL,
            reset_code = NULL,
            reset_expires = NULL
        WHERE id = ?
    ");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
        return;
    }
    
    $stmt->bind_param("si", $hashed_password, $user_id);
    
    if ($stmt->execute()) {
        // Log password change activity
        logActivity($conn, $user_id, 'password_change', 'Password changed successfully');
        
        echo json_encode([
            'success' => true,
            'message' => 'Password changed successfully. You will be logged out shortly.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to change password']);
    }
    
    $stmt->close();
}

function logActivity($conn, $user_id, $activity_type, $description) {
    $stmt = $conn->prepare("
        INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    if ($stmt) {
        $stmt->bind_param("issss", $user_id, $activity_type, $description, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
    }
}
?>
