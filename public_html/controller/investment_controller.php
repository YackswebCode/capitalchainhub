<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];
$conn = getConnection();

switch ($action) {
    case 'create_investment':
        createInvestment($conn, $user_id, $_POST);
        break;
    case 'claim_profit':
        claimProfit($conn, $user_id, $_POST);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function generateReferenceId($conn, $prefix = 'INV') {
    $unique_id = $prefix . date('YmdHis') . mt_rand(1000, 9999);
    $check_stmt = $conn->prepare("SELECT id FROM investments WHERE reference_id = ?");
    $check_stmt->bind_param("s", $unique_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $check_stmt->close();
    if ($result->num_rows > 0) {
        return generateReferenceId($conn, $prefix);
    }
    return $unique_id;
}

function createInvestment($conn, $user_id, $data) {
    $required_fields = ['plan_id', 'plan_name', 'amount', 'duration', 'roi_percentage'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    $plan_id = intval($data['plan_id']);
    $plan_name = $conn->real_escape_string($data['plan_name']);
    $amount = floatval($data['amount']);
    $duration = intval($data['duration']);
    $roi_percentage = floatval($data['roi_percentage']);
    $total_profit = floatval($data['total_profit'] ?? ($amount * ($roi_percentage / 100)));
    $daily_profit = floatval($data['daily_profit'] ?? ($total_profit / $duration));
    $compound_option = $conn->real_escape_string($data['compound_option'] ?? 'none');
    $reference_id = generateReferenceId($conn);
    
    $conn->begin_transaction();
    
    try {
        // Check user balance
        $balance_stmt = $conn->prepare("SELECT user_balance FROM users WHERE id = ? FOR UPDATE");
        $balance_stmt->bind_param("i", $user_id);
        $balance_stmt->execute();
        $balance_result = $balance_stmt->get_result();
        $user = $balance_result->fetch_assoc();
        $balance_stmt->close();
        
        if (!$user) throw new Exception("User not found");
        if ($user['user_balance'] < $amount) throw new Exception("Insufficient funds.");
        if ($amount <= 0) throw new Exception("Invalid investment amount");
        
        // Deduct amount
        $update_balance_stmt = $conn->prepare("UPDATE users SET user_balance = user_balance - ? WHERE id = ?");
        $update_balance_stmt->bind_param("di", $amount, $user_id);
        if (!$update_balance_stmt->execute()) throw new Exception("Failed to update user balance");
        $update_balance_stmt->close();
        
        // Create investment
        $start_date = date('Y-m-d H:i:s');
        $end_date = date('Y-m-d H:i:s', strtotime("+$duration days"));
        $next_profit_date = date('Y-m-d'); // today's date, but profit starts tomorrow? Actually we set it to tomorrow in the query? We'll set it to start_date+1 day.
        // Better: next_profit_date = start_date + 1 day (date only)
        $next_profit_date = date('Y-m-d', strtotime('+1 day'));
        
        $stmt = $conn->prepare("INSERT INTO investments (
            user_id, plan_id, plan_name, amount, duration_days, profit_percentage, 
            total_profit, daily_profit, start_date, end_date, status, 
            next_profit_date, compound_option, created_at, reference_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, NOW(), ?)");
        
        $stmt->bind_param(
            "iisdidddsssss", 
            $user_id, $plan_id, $plan_name, $amount, $duration, $roi_percentage,
            $total_profit, $daily_profit, $start_date, $end_date,
            $next_profit_date, $compound_option, $reference_id
        );
        
        if (!$stmt->execute()) throw new Exception("Failed to create investment: " . $conn->error);
        $investment_id = $stmt->insert_id;
        $stmt->close();
        
        // Log (if table exists)
        if (tableExists($conn, 'investment_logs')) {
            $log_stmt = $conn->prepare("INSERT INTO investment_logs (user_id, investment_id, action, amount, details) VALUES (?, ?, 'investment_created', ?, ?)");
            $details = "Created investment in plan: $plan_name for $" . number_format($amount, 2) . " (Ref: $reference_id)";
            $log_stmt->bind_param("iids", $user_id, $investment_id, $amount, $details);
            $log_stmt->execute();
            $log_stmt->close();
        }
        
        // Transaction record (if table exists)
        if (tableExists($conn, 'transactions')) {
            $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, status, description, reference_id, created_at) VALUES (?, 'investment', ?, 'completed', ?, ?, NOW())");
            $description = "Investment in $plan_name";
            $trans_stmt->bind_param("idss", $user_id, $amount, $description, $reference_id);
            $trans_stmt->execute();
            $trans_stmt->close();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Investment created successfully!', 'investment_id' => $investment_id, 'reference_id' => $reference_id]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Investment creation error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function claimProfit($conn, $user_id, $data) {
    $investment_id = intval($data['investment_id']);
    $requested_amount = floatval($data['amount'] ?? 0);
    
    $conn->begin_transaction();
    
    try {
        // Get investment with lock
        $stmt = $conn->prepare("SELECT i.* FROM investments i WHERE i.id = ? AND i.user_id = ? AND i.status = 'active' FOR UPDATE");
        $stmt->bind_param("ii", $investment_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $investment = $result->fetch_assoc();
        $stmt->close();
        
        if (!$investment) throw new Exception("Investment not found or not active");
        
        // Calculate actual days passed and available profit
        $start = new DateTime($investment['start_date']);
        $today = new DateTime();
        $days_passed = $start->diff($today)->days;
        $duration = $investment['duration_days'];
        $effective_days = min($days_passed, $duration);
        $daily_profit = $investment['daily_profit'] ?? ($investment['amount'] * ($investment['profit_percentage'] / 100)) / $duration;
        $total_earned = $daily_profit * $effective_days;
        $claimed_so_far = $investment['claimed_profit'] ?? 0;
        $available_profit = round($total_earned - $claimed_so_far, 2);
        
        if ($available_profit <= 0) throw new Exception("No profit available to claim");
        
        $claim_amount = ($requested_amount > 0) ? min($available_profit, $requested_amount) : $available_profit;
        if ($claim_amount <= 0) throw new Exception("Invalid claim amount");
        
        // Update investment
        $new_claimed = $claimed_so_far + $claim_amount;
        // Next profit date: tomorrow (date only)
        $next_profit_date = date('Y-m-d', strtotime('+1 day'));
        // Days completed should be the actual days passed (capped)
        $new_days_completed = $effective_days;
        $status = ($new_days_completed >= $duration) ? 'completed' : 'active';
        
        $update_stmt = $conn->prepare("
            UPDATE investments 
            SET claimed_profit = ?, 
                last_profit_date = CURDATE(),
                next_profit_date = ?,
                days_completed = ?,
                status = ?
            WHERE id = ?
        ");
        $update_stmt->bind_param("dsisi", $new_claimed, $next_profit_date, $new_days_completed, $status, $investment_id);
        if (!$update_stmt->execute()) throw new Exception("Failed to update investment");
        $update_stmt->close();
        
        // Add profit to user's profit_balance
        $user_stmt = $conn->prepare("UPDATE users SET profit_balance = profit_balance + ? WHERE id = ?");
        $user_stmt->bind_param("di", $claim_amount, $user_id);
        if (!$user_stmt->execute()) throw new Exception("Failed to update user profit balance");
        $user_stmt->close();
        
        // Log profit claim
        if (tableExists($conn, 'investment_logs')) {
            $log_stmt = $conn->prepare("INSERT INTO investment_logs (user_id, investment_id, action, amount, details) VALUES (?, ?, 'profit_claimed', ?, ?)");
            $details = "Claimed profit from investment #$investment_id - Amount: $" . number_format($claim_amount, 2);
            $log_stmt->bind_param("iids", $user_id, $investment_id, $claim_amount, $details);
            $log_stmt->execute();
            $log_stmt->close();
        }
        
        // Transaction record
        if (tableExists($conn, 'transactions')) {
            $ref_stmt = $conn->prepare("SELECT reference_id FROM investments WHERE id = ?");
            $ref_stmt->bind_param("i", $investment_id);
            $ref_stmt->execute();
            $ref_result = $ref_stmt->get_result();
            $ref_data = $ref_result->fetch_assoc();
            $ref_stmt->close();
            $reference_id = $ref_data['reference_id'] ?? '';
            
            $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, status, description, reference_id, created_at) VALUES (?, 'profit', ?, 'completed', ?, ?, NOW())");
            $description = "Profit claim from investment #$investment_id";
            $trans_stmt->bind_param("idss", $user_id, $claim_amount, $description, $reference_id);
            $trans_stmt->execute();
            $trans_stmt->close();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Successfully claimed $" . number_format($claim_amount, 2) . " profit!", 'amount' => $claim_amount, 'status' => $status]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Profit claim error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

$conn->close();
?>