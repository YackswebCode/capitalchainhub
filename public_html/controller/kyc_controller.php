<?php
// controller/kyc_controller.php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login.']);
    exit;
}

// Include required files
require_once '../config/database.php';


// Set JSON header
header('Content-Type: application/json');

// Get action from POST or GET
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// Log the action for debugging
error_log("KYC Controller - Action: " . $action . ", User ID: " . $_SESSION['user_id']);

try {
    switch ($action) {
        case 'submit_kyc':
            submitKYC();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action specified']);
            exit;
    }
} catch (Exception $e) {
    error_log("KYC Controller Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

function submitKYC() {
    $conn = null;
    
    try {
        // Get database connection
        $conn = getConnection();
        $userId = $_SESSION['user_id'];
        
        // Log received data for debugging
        error_log("KYC Submission - User ID: $userId");
        error_log("POST data: " . print_r($_POST, true));
        error_log("FILES data: " . print_r($_FILES, true));
        
        // Validate required fields
        $requiredFields = [
            'document_type', 'document_number', 'document_country', 'date_of_birth',
            'gender', 'address_line1', 'city', 'state', 'postal_code',
            'occupation', 'annual_income', 'source_of_funds'
        ];
        
        $missingFields = [];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missingFields));
        }
        
        // Validate date of birth
        if (!empty($_POST['date_of_birth'])) {
            $dob = new DateTime($_POST['date_of_birth']);
            $minDate = new DateTime();
            $minDate->modify('-18 years');
            if ($dob > $minDate) {
                throw new Exception('You must be at least 18 years old');
            }
        }
        
        // Validate uploaded files
        $documentFrontFile = $_FILES['document_front'] ?? null;
        
        // Check if file was uploaded
        if (!$documentFrontFile || $documentFrontFile['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('ID card front image is required. Please upload a clear image.');
        }
        
        // Validate file types and sizes
        $allowedTypes = [
            'image/jpeg', 
            'image/jpg', 
            'image/png', 
            'image/gif', 
            'application/pdf',
            'image/webp'
        ];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        // Validate front file
        if (!in_array($documentFrontFile['type'], $allowedTypes)) {
            throw new Exception('Invalid file type for ID card front. Allowed: JPG, PNG, GIF, PDF, WEBP');
        }
        
        if ($documentFrontFile['size'] > $maxSize) {
            throw new Exception('ID card front file too large. Maximum size is 5MB');
        }
        
        // Validate back file if provided
        $documentBackFile = $_FILES['document_back'] ?? null;
        $documentBackFileName = '';
        
        if ($documentBackFile && $documentBackFile['error'] === UPLOAD_ERR_OK) {
            if (!in_array($documentBackFile['type'], $allowedTypes)) {
                throw new Exception('Invalid file type for ID card back. Allowed: JPG, PNG, GIF, PDF, WEBP');
            }
            
            if ($documentBackFile['size'] > $maxSize) {
                throw new Exception('ID card back file too large. Maximum size is 5MB');
            }
        }
        
        // Create upload directory if it doesn't exist
        $uploadDir = dirname(__DIR__) . '/uploads/kyc/';
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }
        
        // Ensure directory is writable
        if (!is_writable($uploadDir)) {
            throw new Exception('Upload directory is not writable');
        }
        
        // Generate unique filenames
        $frontFileExt = pathinfo($documentFrontFile['name'], PATHINFO_EXTENSION);
        $documentFrontFileName = 'user_' . $userId . '_front_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $frontFileExt;
        $frontFilePath = $uploadDir . $documentFrontFileName;
        
        // Move uploaded front file
        if (!move_uploaded_file($documentFrontFile['tmp_name'], $frontFilePath)) {
            throw new Exception('Failed to save ID card front image');
        }
        
        // Move uploaded back file if provided
        if ($documentBackFile && $documentBackFile['error'] === UPLOAD_ERR_OK) {
            $backFileExt = pathinfo($documentBackFile['name'], PATHINFO_EXTENSION);
            $documentBackFileName = 'user_' . $userId . '_back_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $backFileExt;
            $backFilePath = $uploadDir . $documentBackFileName;
            
            if (!move_uploaded_file($documentBackFile['tmp_name'], $backFilePath)) {
                // Don't fail if back file fails, just log it
                error_log("Failed to save ID card back image for user $userId");
                $documentBackFileName = '';
            }
        }
        
        // Check if KYC already exists
        $checkStmt = $conn->prepare("SELECT id, kyc_status FROM user_kyc WHERE user_id = ?");
        $checkStmt->bind_param("i", $userId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        $checkStmt->close();
        
        if ($checkResult->num_rows > 0) {
            // Update existing KYC
            $stmt = $conn->prepare("
                UPDATE user_kyc SET 
                    document_type = ?,
                    document_number = ?,
                    document_country = ?,
                    date_of_birth = ?,
                    gender = ?,
                    occupation = ?,
                    annual_income = ?,
                    source_of_funds = ?,
                    address_line1 = ?,
                    address_line2 = ?,
                    city = ?,
                    state = ?,
                    postal_code = ?,
                    document_front_image = ?,
                    document_back_image = ?,
                    kyc_status = 'pending',
                    submitted_at = NOW(),
                    rejection_reason = NULL,
                    reviewed_at = NULL,
                    reviewer_id = NULL,
                    updated_at = NOW()
                WHERE user_id = ?
            ");
        } else {
            // Insert new KYC
            $stmt = $conn->prepare("
                INSERT INTO user_kyc (
                    user_id, document_type, document_number, document_country,
                    date_of_birth, gender, occupation, annual_income, source_of_funds,
                    address_line1, address_line2, city, state, postal_code,
                    document_front_image, document_back_image,
                    kyc_status, submitted_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW(), NOW())
            ");
        }
        
        // Prepare parameters
        $params = [
            $_POST['document_type'],
            $_POST['document_number'],
            $_POST['document_country'],
            $_POST['date_of_birth'],
            $_POST['gender'],
            $_POST['occupation'],
            $_POST['annual_income'],
            $_POST['source_of_funds'],
            $_POST['address_line1'],
            $_POST['address_line2'] ?? '',
            $_POST['city'],
            $_POST['state'],
            $_POST['postal_code'],
            $documentFrontFileName,
            $documentBackFileName
        ];
        
        if ($checkResult->num_rows > 0) {
            // For UPDATE, add user_id at the end
            $params[] = $userId;
            $types = str_repeat('s', count($params));
        } else {
            // For INSERT, add user_id at the beginning
            array_unshift($params, $userId);
            $types = str_repeat('s', count($params));
        }
        
        // Bind parameters
        $stmt->bind_param($types, ...$params);
        
        // Execute the statement
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'KYC submitted successfully! Your verification is now pending review. Please allow 1-3 business days for processing.'
            ]);
        } else {
            // Clean up uploaded files if database insertion fails
            if (file_exists($frontFilePath)) {
                unlink($frontFilePath);
            }
            if (!empty($documentBackFileName) && file_exists($backFilePath)) {
                unlink($backFilePath);
            }
            
            throw new Exception('Database error: ' . $stmt->error);
        }
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        // Clean up any uploaded files on error
        if (isset($frontFilePath) && file_exists($frontFilePath)) {
            unlink($frontFilePath);
        }
        if (isset($backFilePath) && file_exists($backFilePath)) {
            unlink($backFilePath);
        }
        
        // Close connection if open
        if ($conn) {
            $conn->close();
        }
        
        error_log("KYC Submission Error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}
?>