<?php

session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

// --- Removed auth_check include and isLoggedIn() checks as requested ---

// Attempt to obtain user info from session or request fallback
// NOTE: If you have an existing user structure in session (e.g. $_SESSION['user']),
// keep that. Otherwise provide user_id via POST/GET (for testing) or change the fallback.
$user = $_SESSION['user'] ?? null;
if (!$user) {
    if (!empty($_POST['user_id'])) {
        $user = ['id' => intval($_POST['user_id'])];
    } elseif (!empty($_GET['user_id'])) {
        $user = ['id' => intval($_GET['user_id'])];
    } else {
        // fallback guest user id — change to a valid user id as needed
        $user = ['id' => 0];
    }
}

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'submit_card_application':
                submitCardApplication($conn, $user);
                break;
                
            case 'cancel_application':
                cancelCardApplication($conn, $user);
                break;
                
            case 'get_application_details':
                getApplicationDetails($conn, $user);
                break;
                
            case 'freeze_card':
                freezeCard($conn, $user);
                break;
                
            case 'update_card_settings':
                updateCardSettings($conn, $user);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    }
} catch (Exception $e) {
    error_log("Card Controller Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred: ' . $e->getMessage(),
        'error_details' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

function submitCardApplication($conn, $user) {
    // Debug logging
    error_log("Submit Card Application called for user: " . $user['id']);
    
    // Validate required fields
    $required = ['card_type_id', 'linked_wallet', 'daily_spending_limit', 'monthly_spending_limit', 'atm_withdrawal_limit'];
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
    
    // Get card type details
    $card_type_id = intval($_POST['card_type_id']);
    $stmt = $conn->prepare("SELECT * FROM card_types WHERE id = ? AND is_active = 1");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $card_type_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $card_type = $result->fetch_assoc();
    $stmt->close();
    
    if (!$card_type) {
        echo json_encode(['success' => false, 'message' => 'Invalid card type selected']);
        return;
    }
    
    // Check if user has reached max cards
    $max_cards = getCardSetting($conn, 'max_cards_per_user', 5);
    
    $stmt = $conn->prepare("SELECT COUNT(*) as active_count FROM cards WHERE user_id = ? AND status = 'active'");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $active_count = $result->fetch_assoc()['active_count'];
    $stmt->close();
    
    if ($active_count >= $max_cards) {
        echo json_encode([
            'success' => false, 
            'message' => "You have reached the maximum number of active cards ($max_cards). Please contact support to request additional cards."
        ]);
        return;
    }
    
    // Validate wallet balance for physical cards
    if (in_array($card_type['type'], ['physical', 'business'])) {
        $stmt = $conn->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN wallet_type = 'profit' THEN balance ELSE 0 END), 0) as profit_balance,
                COALESCE(SUM(CASE WHEN wallet_type = 'deposit' THEN balance ELSE 0 END), 0) as deposit_balance
            FROM wallets 
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $wallet_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $selected_wallet = $_POST['linked_wallet'];
        $wallet_balance = ($selected_wallet == 'profit') 
            ? ($wallet_data['profit_balance'] ?? 0) 
            : ($wallet_data['deposit_balance'] ?? 0);
        
        if ($wallet_balance < $card_type['issuance_fee']) {
            echo json_encode([
                'success' => false, 
                'message' => "Insufficient balance to pay issuance fee of $" . number_format($card_type['issuance_fee'], 2)
            ]);
            return;
        }
    }
    
    // Validate delivery address for physical cards
    if ($card_type['type'] == 'physical') {
        if (empty(trim($_POST['delivery_address'] ?? ''))) {
            echo json_encode([
                'success' => false, 
                'message' => "Delivery address is required for physical cards"
            ]);
            return;
        }
    }
    
    // Generate application number
    $application_number = 'CARD-' . date('Ymd') . '-' . str_pad($user['id'], 3, '0', STR_PAD_LEFT) . rand(100, 999);
    
    // Calculate expiry date (3 years from now)
    $expiry_date = date('Y-m-d', strtotime('+3 years'));
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert card application
        $stmt = $conn->prepare("
            INSERT INTO card_applications (
                user_id, card_type_id, application_number, linked_wallet,
                daily_spending_limit, monthly_spending_limit, atm_withdrawal_limit,
                delivery_address, card_design, status, application_date, expiry_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $delivery_address = trim($_POST['delivery_address'] ?? '');
        $card_design = $_POST['card_design'] ?? 'standard';
        
        $stmt->bind_param(
            "iissddssss",
            $user['id'],
            $card_type_id,
            $application_number,
            $_POST['linked_wallet'],
            $_POST['daily_spending_limit'],
            $_POST['monthly_spending_limit'],
            $_POST['atm_withdrawal_limit'],
            $delivery_address,
            $card_design,
            $expiry_date
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $application_id = $stmt->insert_id;
        $stmt->close();
        
        // Deduct issuance fee if applicable
        if ($card_type['issuance_fee'] > 0) {
            $fee = $card_type['issuance_fee'];
            $wallet_type = $_POST['linked_wallet'];
            
            $stmt = $conn->prepare("
                UPDATE wallets 
                SET balance = balance - ? 
                WHERE user_id = ? AND wallet_type = ? AND balance >= ?
            ");
            $stmt->bind_param("diss", $fee, $user['id'], $wallet_type, $fee);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to deduct fee: " . $stmt->error);
            }
            
            if ($stmt->affected_rows === 0) {
                throw new Exception("Insufficient balance to deduct fee");
            }
            
            $stmt->close();
            
            // Record the transaction
            $stmt = $conn->prepare("
                INSERT INTO transactions (
                    user_id, type, amount, description, status, created_at
                ) VALUES (?, 'card_fee', ?, ?, 'completed', NOW())
            ");
            $description = "Card issuance fee for " . $card_type['name'];
            $stmt->bind_param("ids", $user['id'], $fee, $description);
            $stmt->execute();
            $stmt->close();
        }
        
        // Commit transaction
        $conn->commit();
        
        // Log successful application
        error_log("Card application submitted successfully: $application_number");
        
        echo json_encode([
            'success' => true,
            'message' => 'Card application submitted successfully! Application #: ' . $application_number,
            'application_number' => $application_number,
            'application_id' => $application_id
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        throw $e;
    }
}

function cancelCardApplication($conn, $user) {
    if (empty($_POST['application_id'])) {
        echo json_encode(['success' => false, 'message' => 'Application ID is required']);
        return;
    }
    
    $application_id = intval($_POST['application_id']);
    
    // Check if user owns this application
    $stmt = $conn->prepare("
        SELECT ca.*, ct.issuance_fee 
        FROM card_applications ca
        JOIN card_types ct ON ca.card_type_id = ct.id
        WHERE ca.id = ? AND ca.user_id = ? AND ca.status IN ('draft', 'pending')
    ");
    $stmt->bind_param("ii", $application_id, $user['id']);
    $stmt->execute();
    $application = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$application) {
        echo json_encode(['success' => false, 'message' => 'Application not found or cannot be cancelled']);
        return;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Refund issuance fee if paid
        if ($application['status'] == 'pending' && $application['issuance_fee'] > 0) {
            $stmt = $conn->prepare("
                UPDATE wallets 
                SET balance = balance + ? 
                WHERE user_id = ? AND wallet_type = ?
            ");
            $wallet_type = $application['linked_wallet'];
            $stmt->bind_param("dis", $application['issuance_fee'], $user['id'], $wallet_type);
            $stmt->execute();
            $stmt->close();
        }
        
        // Update application status
        $stmt = $conn->prepare("UPDATE card_applications SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $application_id);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Application cancelled successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getApplicationDetails($conn, $user) {
    if (empty($_POST['application_id'])) {
        echo json_encode(['success' => false, 'message' => 'Application ID is required']);
        return;
    }
    
    $application_id = intval($_POST['application_id']);
    
    $stmt = $conn->prepare("
        SELECT ca.*, ct.name as card_type_name, ct.type as card_type, ct.issuance_fee,
               DATE_FORMAT(ca.application_date, '%Y-%m-%d') as application_date,
               CASE 
                   WHEN ca.status = 'pending' THEN 'Under Review'
                   WHEN ca.status = 'approved' THEN 'Approved - Pending Issuance'
                   WHEN ca.status = 'issued' THEN 'Card Issued'
                   ELSE ca.status
               END as display_status
        FROM card_applications ca
        JOIN card_types ct ON ca.card_type_id = ct.id
        WHERE ca.id = ? AND ca.user_id = ?
    ");
    $stmt->bind_param("ii", $application_id, $user['id']);
    $stmt->execute();
    $application = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$application) {
        echo json_encode(['success' => false, 'message' => 'Application not found']);
        return;
    }
    
    echo json_encode(['success' => true, 'data' => $application]);
}

function freezeCard($conn, $user) {
    if (empty($_POST['card_id'])) {
        echo json_encode(['success' => false, 'message' => 'Card ID is required']);
        return;
    }
    
    $card_id = intval($_POST['card_id']);
    
    // Check if user owns this card
    $stmt = $conn->prepare("SELECT * FROM cards WHERE id = ? AND user_id = ? AND status = 'active'");
    $stmt->bind_param("ii", $card_id, $user['id']);
    $stmt->execute();
    $card = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$card) {
        echo json_encode(['success' => false, 'message' => 'Card not found or cannot be frozen']);
        return;
    }
    
    $conn->begin_transaction();
    
    try {
        // Update card status
        $stmt = $conn->prepare("UPDATE cards SET status = 'suspended', suspended_date = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $card_id);
        $stmt->execute();
        $stmt->close();
        
        // Update user's active cards count
        $stmt = $conn->prepare("UPDATE users SET active_cards = active_cards - 1 WHERE id = ?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Card frozen successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function updateCardSettings($conn, $user) {
    // Get user's active cards
    $stmt = $conn->prepare("SELECT id FROM cards WHERE user_id = ? AND status = 'active'");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    if (empty($cards)) {
        echo json_encode(['success' => false, 'message' => 'No active cards found']);
        return;
    }
    
    $settings = [
        'online_transactions' => isset($_POST['online_transactions']) ? 1 : 0,
        'international_transactions' => isset($_POST['international_transactions']) ? 1 : 0,
        'atm_withdrawals' => isset($_POST['atm_withdrawals']) ? 1 : 0,
        'transaction_notifications' => isset($_POST['transaction_notifications']) ? 1 : 0
    ];
    
    $updated_count = 0;
    foreach ($cards as $card) {
        $stmt = $conn->prepare("
            UPDATE cards 
            SET online_transactions = ?, 
                international_transactions = ?,
                atm_withdrawals = ?,
                transaction_notifications = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param(
            "iiiii",
            $settings['online_transactions'],
            $settings['international_transactions'],
            $settings['atm_withdrawals'],
            $settings['transaction_notifications'],
            $card['id']
        );
        $stmt->execute();
        $stmt->close();
        $updated_count++;
    }
    
    echo json_encode([
        'success' => true, 
        'message' => "Card settings updated for $updated_count card(s)"
    ]);
}

function getCardSetting($conn, $key, $default = '') {
    $stmt = $conn->prepare("SELECT setting_value FROM card_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return $result['setting_value'] ?? $default;
}
?>
