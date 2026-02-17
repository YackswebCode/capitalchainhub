<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Get database connection
$conn = getConnection();

// ============================================
// MASTER FUNCTION HANDLER
// ============================================
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

switch ($action) {
    // Commission Actions
    case 'update_commission_status':
        handleUpdateCommissionStatus($conn);
        break;
    case 'bulk_update_commissions':
        handleBulkUpdateCommissions($conn);
        break;
    case 'delete_commission':
        handleDeleteCommission($conn);
        break;
        
    // Bonus Actions
    case 'update_bonus_status':
        handleUpdateBonusStatus($conn);
        break;
    case 'bulk_update_bonuses':
        handleBulkUpdateBonuses($conn);
        break;
    case 'delete_bonus':
        handleDeleteBonus($conn);
        break;
        
    // Settings Actions
    case 'save_referral_settings':
        handleSaveReferralSettings($conn);
        break;
    case 'add_referral_level':
        handleAddReferralLevel($conn);
        break;
    case 'edit_referral_level':
        handleEditReferralLevel($conn);
        break;
    case 'delete_referral_level':
        handleDeleteReferralLevel($conn);
        break;
    case 'toggle_referral_level':
        handleToggleReferralLevel($conn);
        break;
        
    // Leaderboard Actions
    case 'recalculate_leaderboard':
        handleRecalculateLeaderboard($conn);
        break;
        
    // Manual Actions
    case 'add_manual_commission':
        handleAddManualCommission($conn);
        break;
    case 'add_manual_bonus':
        handleAddManualBonus($conn);
        break;
}

// ============================================
// COMMISSION HANDLERS
// ============================================
function handleUpdateCommissionStatus($conn) {
    if (!isset($_POST['update_commission_status'])) return;
    
    $commission_id = intval($_POST['commission_id']);
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    
    $update_stmt = $conn->prepare("UPDATE referral_commissions SET 
        status = ?,
        notes = CONCAT(IFNULL(CONCAT(notes, '\n'), ''), ?),
        paid_at = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("sssi", $status, $notes, $paid_at, $commission_id);
    
    if ($update_stmt->execute()) {
        // Update leaderboard if commission is paid
        if ($status == 'paid') {
            $commission_stmt = $conn->prepare("SELECT referrer_id, amount FROM referral_commissions WHERE id = ?");
            $commission_stmt->bind_param("i", $commission_id);
            $commission_stmt->execute();
            $commission = $commission_stmt->get_result()->fetch_assoc();
            $commission_stmt->close();
            
            if ($commission) {
                updateLeaderboard($conn, $commission['referrer_id']);
            }
        }
        
        $_SESSION['success_msg'] = "Commission status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating commission status!";
    }
    $update_stmt->close();
    
    header("Location: referrals.php#commissions");
    exit();
}

function handleBulkUpdateCommissions($conn) {
    if (!isset($_POST['bulk_update_commissions'])) return;
    
    $commission_ids = isset($_POST['commission_ids']) ? $_POST['commission_ids'] : [];
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');
    
    if (empty($commission_ids)) {
        $_SESSION['error_msg'] = "No commissions selected!";
        header("Location: referrals.php#commissions");
        exit();
    }
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    $ids = implode(',', array_map('intval', $commission_ids));
    
    $update_query = "UPDATE referral_commissions SET 
        status = ?,
        notes = CONCAT(IFNULL(CONCAT(notes, '\n'), ''), ?),
        paid_at = ?,
        updated_at = NOW()
        WHERE id IN ($ids)";
    
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("sss", $status, $notes, $paid_at);
    
    if ($update_stmt->execute()) {
        // Update leaderboards for paid commissions
        if ($status == 'paid') {
            $commission_stmt = $conn->prepare("SELECT DISTINCT referrer_id FROM referral_commissions WHERE id IN ($ids)");
            $commission_stmt->execute();
            $result = $commission_stmt->get_result();
            $commission_stmt->close();
            
            while ($row = $result->fetch_assoc()) {
                updateLeaderboard($conn, $row['referrer_id']);
            }
        }
        
        $_SESSION['success_msg'] = count($commission_ids) . " commissions updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating commissions!";
    }
    $update_stmt->close();
    
    header("Location: referrals.php#commissions");
    exit();
}

function handleDeleteCommission($conn) {
    if (!isset($_GET['delete_commission_id'])) return;
    
    $commission_id = intval($_GET['delete_commission_id']);
    
    $delete_stmt = $conn->prepare("DELETE FROM referral_commissions WHERE id = ?");
    $delete_stmt->bind_param("i", $commission_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Commission record deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting commission record!";
    }
    $delete_stmt->close();
    
    header("Location: referrals.php#commissions");
    exit();
}

// ============================================
// BONUS HANDLERS
// ============================================
function handleUpdateBonusStatus($conn) {
    if (!isset($_POST['update_bonus_status'])) return;
    
    $bonus_id = intval($_POST['bonus_id']);
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    
    $update_stmt = $conn->prepare("UPDATE referral_bonuses SET 
        status = ?,
        notes = CONCAT(IFNULL(CONCAT(notes, '\n'), ''), ?),
        paid_at = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("sssi", $status, $notes, $paid_at, $bonus_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Bonus status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating bonus status!";
    }
    $update_stmt->close();
    
    header("Location: referrals.php#bonuses");
    exit();
}

function handleBulkUpdateBonuses($conn) {
    if (!isset($_POST['bulk_update_bonuses'])) return;
    
    $bonus_ids = isset($_POST['bonus_ids']) ? $_POST['bonus_ids'] : [];
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');
    
    if (empty($bonus_ids)) {
        $_SESSION['error_msg'] = "No bonuses selected!";
        header("Location: referrals.php#bonuses");
        exit();
    }
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    $ids = implode(',', array_map('intval', $bonus_ids));
    
    $update_query = "UPDATE referral_bonuses SET 
        status = ?,
        notes = CONCAT(IFNULL(CONCAT(notes, '\n'), ''), ?),
        paid_at = ?,
        updated_at = NOW()
        WHERE id IN ($ids)";
    
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("sss", $status, $notes, $paid_at);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = count($bonus_ids) . " bonuses updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating bonuses!";
    }
    $update_stmt->close();
    
    header("Location: referrals.php#bonuses");
    exit();
}

function handleDeleteBonus($conn) {
    if (!isset($_GET['delete_bonus_id'])) return;
    
    $bonus_id = intval($_GET['delete_bonus_id']);
    
    $delete_stmt = $conn->prepare("DELETE FROM referral_bonuses WHERE id = ?");
    $delete_stmt->bind_param("i", $bonus_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Bonus record deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting bonus record!";
    }
    $delete_stmt->close();
    
    header("Location: referrals.php#bonuses");
    exit();
}

// ============================================
// SETTINGS HANDLERS
// ============================================
function handleSaveReferralSettings($conn) {
    if (!isset($_POST['save_referral_settings'])) return;
    
    // Update level settings
    if (isset($_POST['levels']) && is_array($_POST['levels'])) {
        foreach ($_POST['levels'] as $level_id => $level_data) {
            $id = intval($level_id);
            $level = intval($level_data['level']);
            $commission_rate = floatval($level_data['commission_rate']);
            $description = trim($level_data['description']);
            $is_active = isset($level_data['is_active']) ? 1 : 0;
            
            $update_stmt = $conn->prepare("UPDATE referral_settings SET 
                level = ?,
                commission_rate = ?,
                description = ?,
                is_active = ?,
                updated_at = NOW()
                WHERE id = ?");
            $update_stmt->bind_param("idsii", $level, $commission_rate, $description, $is_active, $id);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }
    
    // Update system settings (store in a different table or as separate rows)
    // For now, we'll use the same table with specific level=0 for system settings
    $system_settings = [
        'referral_cookie_days' => intval($_POST['settings']['referral_cookie_days'] ?? 30),
        'min_investment_commission' => floatval($_POST['settings']['min_investment_commission'] ?? 100),
        'payout_delay_days' => intval($_POST['settings']['payout_delay_days'] ?? 7),
        'auto_payout_enabled' => isset($_POST['settings']['auto_payout_enabled']) ? 1 : 0,
        'max_commission_levels' => intval($_POST['settings']['max_commission_levels'] ?? 5),
        'commission_calculation' => $_POST['settings']['commission_calculation'] ?? 'investment',
        'self_referral_allowed' => isset($_POST['settings']['self_referral_allowed']) ? 1 : 0,
        'commission_email_notifications' => isset($_POST['settings']['commission_email_notifications']) ? 1 : 0,
        'milestone_bonuses_enabled' => isset($_POST['settings']['milestone_bonuses_enabled']) ? 1 : 0,
        'milestone_1_referrals' => intval($_POST['settings']['milestone_1_referrals'] ?? 5),
        'milestone_1_bonus' => floatval($_POST['settings']['milestone_1_bonus'] ?? 50),
        'milestone_2_referrals' => intval($_POST['settings']['milestone_2_referrals'] ?? 10),
        'milestone_2_bonus' => floatval($_POST['settings']['milestone_2_bonus'] ?? 100),
        'milestone_3_referrals' => intval($_POST['settings']['milestone_3_referrals'] ?? 25),
        'milestone_3_bonus' => floatval($_POST['settings']['milestone_3_bonus'] ?? 250),
        'welcome_bonus_amount' => floatval($_POST['settings']['welcome_bonus_amount'] ?? 10),
        'top_referrer_bonus' => floatval($_POST['settings']['top_referrer_bonus'] ?? 500),
        'quarterly_leader_bonus' => floatval($_POST['settings']['quarterly_leader_bonus'] ?? 1000),
        'auto_bonus_payment' => isset($_POST['settings']['auto_bonus_payment']) ? 1 : 0
    ];
    
    // Store system settings as JSON in a system_settings table or as level 0
    // For simplicity, we'll update the existing system_settings entry
    $json_settings = json_encode($system_settings);
    
    // Check if system settings exist (level 0)
    $check_stmt = $conn->prepare("SELECT id FROM referral_settings WHERE level = 0");
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $check_stmt->close();
    
    if ($check_result->num_rows > 0) {
        // Update existing
        $update_stmt = $conn->prepare("UPDATE referral_settings SET 
            description = ?, updated_at = NOW() WHERE level = 0");
        $update_stmt->bind_param("s", $json_settings);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new
        $insert_stmt = $conn->prepare("INSERT INTO referral_settings 
            (level, commission_rate, description, is_active, created_at)
            VALUES (0, 0, ?, 1, NOW())");
        $insert_stmt->bind_param("s", $json_settings);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    
    $_SESSION['success_msg'] = "Referral settings saved successfully!";
    header("Location: referrals.php#settings");
    exit();
}

function handleAddReferralLevel($conn) {
    if (!isset($_POST['add_referral_level'])) return;
    
    $level = intval($_POST['level']);
    $commission_rate = floatval($_POST['commission_rate']);
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if level already exists
    $check_stmt = $conn->prepare("SELECT id FROM referral_settings WHERE level = ?");
    $check_stmt->bind_param("i", $level);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error_msg'] = "Referral level with this number already exists!";
        $check_stmt->close();
        header("Location: referrals.php#settings");
        exit();
    }
    $check_stmt->close();
    
    $insert_stmt = $conn->prepare("INSERT INTO referral_settings 
        (level, commission_rate, description, is_active, created_at)
        VALUES (?, ?, ?, ?, NOW())");
    $insert_stmt->bind_param("idsi", $level, $commission_rate, $description, $is_active);
    
    if ($insert_stmt->execute()) {
        $_SESSION['success_msg'] = "Referral level added successfully!";
    } else {
        $_SESSION['error_msg'] = "Error adding referral level!";
    }
    $insert_stmt->close();
    
    header("Location: referrals.php#settings");
    exit();
}

function handleEditReferralLevel($conn) {
    if (!isset($_POST['edit_referral_level'])) return;
    
    $id = intval($_POST['id']);
    $level = intval($_POST['level']);
    $commission_rate = floatval($_POST['commission_rate']);
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if level already exists (excluding current)
    $check_stmt = $conn->prepare("SELECT id FROM referral_settings WHERE level = ? AND id != ?");
    $check_stmt->bind_param("ii", $level, $id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error_msg'] = "Referral level with this number already exists!";
        $check_stmt->close();
        header("Location: referrals.php#settings");
        exit();
    }
    $check_stmt->close();
    
    $update_stmt = $conn->prepare("UPDATE referral_settings SET 
        level = ?,
        commission_rate = ?,
        description = ?,
        is_active = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("idsii", $level, $commission_rate, $description, $is_active, $id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Referral level updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating referral level!";
    }
    $update_stmt->close();
    
    header("Location: referrals.php#settings");
    exit();
}

function handleDeleteReferralLevel($conn) {
    if (!isset($_GET['delete_level_id'])) return;
    
    $id = intval($_GET['delete_level_id']);
    
    // Check if level is being used
    $check_stmt = $conn->prepare("SELECT COUNT(*) as commission_count FROM referral_commissions WHERE level = (SELECT level FROM referral_settings WHERE id = ?)");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['commission_count'] > 0) {
        $_SESSION['error_msg'] = "Cannot delete level! There are " . $check_result['commission_count'] . " commissions using this level.";
        header("Location: referrals.php#settings");
        exit();
    }
    
    $delete_stmt = $conn->prepare("DELETE FROM referral_settings WHERE id = ?");
    $delete_stmt->bind_param("i", $id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Referral level deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting referral level!";
    }
    $delete_stmt->close();
    
    header("Location: referrals.php#settings");
    exit();
}

function handleToggleReferralLevel($conn) {
    if (!isset($_GET['toggle_level_id'])) return;
    
    $id = intval($_GET['toggle_level_id']);
    
    $toggle_stmt = $conn->prepare("UPDATE referral_settings SET is_active = NOT is_active WHERE id = ?");
    $toggle_stmt->bind_param("i", $id);
    
    if ($toggle_stmt->execute()) {
        $_SESSION['success_msg'] = "Referral level status updated!";
    } else {
        $_SESSION['error_msg'] = "Error updating referral level status!";
    }
    $toggle_stmt->close();
    
    header("Location: referrals.php#settings");
    exit();
}

// ============================================
// LEADERBOARD HANDLERS
// ============================================
function handleRecalculateLeaderboard($conn) {
    if (!isset($_GET['recalculate'])) return;
    
    $month_year = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    
    // Calculate leaderboard for given month
    calculateLeaderboard($conn, $month_year);
    
    $_SESSION['success_msg'] = "Leaderboard recalculated for " . date('F Y', strtotime($month_year . '-01'));
    header("Location: referrals.php#leaderboard");
    exit();
}

// ============================================
// MANUAL ENTRY HANDLERS
// ============================================
function handleAddManualCommission($conn) {
    if (!isset($_POST['add_manual_commission'])) return;
    
    $referrer_id = intval($_POST['referrer_id']);
    $referral_id = intval($_POST['referral_id']);
    $level = intval($_POST['level']);
    $amount = floatval($_POST['amount']);
    $commission_rate = floatval($_POST['commission_rate']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    
    $insert_stmt = $conn->prepare("INSERT INTO referral_commissions 
        (referrer_id, referral_id, level, amount, commission_rate, description, status, created_at, paid_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
    $insert_stmt->bind_param("iiiddsss", $referrer_id, $referral_id, $level, $amount, $commission_rate, $description, $status, $paid_at);
    
    if ($insert_stmt->execute()) {
        // Update leaderboard if paid
        if ($status == 'paid') {
            updateLeaderboard($conn, $referrer_id);
        }
        
        $_SESSION['success_msg'] = "Manual commission added successfully!";
    } else {
        $_SESSION['error_msg'] = "Error adding manual commission!";
    }
    $insert_stmt->close();
    
    header("Location: referrals.php#commissions");
    exit();
}

function handleAddManualBonus($conn) {
    if (!isset($_POST['add_manual_bonus'])) return;
    
    $user_id = intval($_POST['user_id']);
    $bonus_type = $_POST['bonus_type'];
    $amount = floatval($_POST['amount']);
    $milestone = intval($_POST['milestone'] ?? 0);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    
    $paid_at = $status == 'paid' ? date('Y-m-d H:i:s') : null;
    
    $insert_stmt = $conn->prepare("INSERT INTO referral_bonuses 
        (user_id, bonus_type, amount, milestone, description, status, created_at, paid_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
    $insert_stmt->bind_param("isdisss", $user_id, $bonus_type, $amount, $milestone, $description, $status, $paid_at);
    
    if ($insert_stmt->execute()) {
        $_SESSION['success_msg'] = "Manual bonus added successfully!";
    } else {
        $_SESSION['error_msg'] = "Error adding manual bonus!";
    }
    $insert_stmt->close();
    
    header("Location: referrals.php#bonuses");
    exit();
}

// ============================================
// HELPER FUNCTIONS
// ============================================
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'paid' => 'success',
        'cancelled' => 'danger'
    ];
    
    return $colors[$status] ?? 'secondary';
}

function getStatusIcon($status) {
    $icons = [
        'pending' => 'fa-clock',
        'paid' => 'fa-check-circle',
        'cancelled' => 'fa-times-circle'
    ];
    
    return $icons[$status] ?? 'fa-clock';
}

function getTierColor($tier) {
    $colors = [
        'member' => 'secondary',
        'bronze' => 'warning',
        'silver' => 'info',
        'gold' => 'success',
        'platinum' => 'purple'
    ];
    
    return $colors[$tier] ?? 'secondary';
}

function calculateReferralStats($conn) {
    $stats = [];
    
    // Total commissions
    $commissions_query = "SELECT 
                        COUNT(*) as total_commissions,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_commissions,
                        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_commissions,
                        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_commissions,
                        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid_amount,
                        SUM(amount) as total_commission_amount
                        FROM referral_commissions";
    $commissions_result = $conn->query($commissions_query);
    $commissions = $commissions_result->fetch_assoc();
    $stats = array_merge($stats, $commissions);
    
    // Total bonuses
    $bonuses_query = "SELECT 
                     COUNT(*) as total_bonuses,
                     SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bonuses,
                     SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_bonuses,
                     SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_bonus_amount
                     FROM referral_bonuses";
    $bonuses_result = $conn->query($bonuses_query);
    $bonuses = $bonuses_result->fetch_assoc();
    $stats = array_merge($stats, $bonuses);
    
    // Active referrers
    $referrers_query = "SELECT COUNT(DISTINCT referrer_id) as active_referrers FROM referral_commissions";
    $referrers_result = $conn->query($referrers_query);
    $referrers = $referrers_result->fetch_assoc();
    $stats = array_merge($stats, $referrers);
    
    // Today's commissions
    $today_query = "SELECT 
                   COUNT(*) as today_commissions,
                   SUM(amount) as today_amount
                   FROM referral_commissions WHERE DATE(created_at) = CURDATE()";
    $today_result = $conn->query($today_query);
    $today = $today_result->fetch_assoc();
    $stats = array_merge($stats, $today);
    
    // This month's commissions
    $month_query = "SELECT 
                   COUNT(*) as month_commissions,
                   SUM(amount) as month_amount
                   FROM referral_commissions WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
    $month_result = $conn->query($month_query);
    $month = $month_result->fetch_assoc();
    $stats = array_merge($stats, $month);
    
    // Top referrer
    $top_query = "SELECT u.username, SUM(rc.amount) as total_amount 
                  FROM referral_commissions rc
                  JOIN users u ON rc.referrer_id = u.id
                  WHERE rc.status = 'paid'
                  GROUP BY rc.referrer_id
                  ORDER BY total_amount DESC
                  LIMIT 1";
    $top_result = $conn->query($top_query);
    if ($top_result->num_rows > 0) {
        $top = $top_result->fetch_assoc();
        $stats['top_referrer'] = $top['username'];
        $stats['top_referrer_amount'] = $top['total_amount'];
    } else {
        $stats['top_referrer'] = 'N/A';
        $stats['top_referrer_amount'] = 0;
    }
    
    return $stats;
}

function updateLeaderboard($conn, $user_id) {
    $month_year = date('Y-m');
    
    // Calculate user's stats for current month
    $stats_query = "SELECT 
                   COUNT(DISTINCT rc.referral_id) as referral_count,
                   SUM(CASE WHEN rc.status = 'paid' THEN rc.amount ELSE 0 END) as total_commission,
                   COALESCE(SUM(inv.amount), 0) as total_investments
                   FROM referral_commissions rc
                   LEFT JOIN investments inv ON rc.referral_id = inv.user_id
                   WHERE rc.referrer_id = ? 
                   AND DATE_FORMAT(rc.created_at, '%Y-%m') = ?
                   AND rc.status = 'paid'";
    $stats_stmt = $conn->prepare($stats_query);
    $stats_stmt->bind_param("is", $user_id, $month_year);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
    $stats_stmt->close();
    
    // Determine tier based on referrals
    $referral_count = $stats['referral_count'] ?? 0;
    $tier = 'member';
    
    if ($referral_count >= 50) $tier = 'platinum';
    elseif ($referral_count >= 20) $tier = 'gold';
    elseif ($referral_count >= 10) $tier = 'silver';
    elseif ($referral_count >= 5) $tier = 'bronze';
    
    // Check if entry exists
    $check_stmt = $conn->prepare("SELECT id FROM referral_leaderboard WHERE user_id = ? AND month_year = ?");
    $check_stmt->bind_param("is", $user_id, $month_year);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        // Update existing
        $update_stmt = $conn->prepare("UPDATE referral_leaderboard SET 
            referral_count = ?,
            total_commission = ?,
            total_investments = ?,
            tier = ?,
            updated_at = NOW()
            WHERE user_id = ? AND month_year = ?");
        $update_stmt->bind_param("iddsis", 
            $stats['referral_count'], 
            $stats['total_commission'], 
            $stats['total_investments'],
            $tier,
            $user_id,
            $month_year
        );
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new
        $insert_stmt = $conn->prepare("INSERT INTO referral_leaderboard 
            (user_id, month_year, referral_count, total_commission, total_investments, tier, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $insert_stmt->bind_param("isidds", 
            $user_id,
            $month_year,
            $stats['referral_count'],
            $stats['total_commission'],
            $stats['total_investments'],
            $tier
        );
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    
    // Recalculate ranks
    recalculateRanks($conn, $month_year);
}

function recalculateRanks($conn, $month_year) {
    // Update ranks based on total commission
    $update_ranks_query = "UPDATE referral_leaderboard rl
                          JOIN (
                              SELECT id, 
                              ROW_NUMBER() OVER (ORDER BY total_commission DESC, referral_count DESC) as new_rank
                              FROM referral_leaderboard 
                              WHERE month_year = ?
                          ) ranks ON rl.id = ranks.id
                          SET rl.rank_position = ranks.new_rank
                          WHERE rl.month_year = ?";
    $update_stmt = $conn->prepare($update_ranks_query);
    $update_stmt->bind_param("ss", $month_year, $month_year);
    $update_stmt->execute();
    $update_stmt->close();
}

function calculateLeaderboard($conn, $month_year) {
    // Get all referrers with commissions in that month
    $referrers_query = "SELECT DISTINCT referrer_id FROM referral_commissions 
                       WHERE DATE_FORMAT(created_at, '%Y-%m') = ?";
    $referrers_stmt = $conn->prepare($referrers_query);
    $referrers_stmt->bind_param("s", $month_year);
    $referrers_stmt->execute();
    $referrers = $referrers_stmt->get_result();
    $referrers_stmt->close();
    
    while ($referrer = $referrers->fetch_assoc()) {
        updateLeaderboard($conn, $referrer['referrer_id']);
    }
}

// ============================================
// DATA FETCHING
// ============================================

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$month_filter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';

// Get referral statistics
$stats = calculateReferralStats($conn);

// Get referral commissions
$commissions_query = "SELECT rc.*, 
                     ru.username as referrer_username, ru.email as referrer_email,
                     reu.username as referral_username, reu.email as referral_email
                     FROM referral_commissions rc
                     LEFT JOIN users ru ON rc.referrer_id = ru.id
                     LEFT JOIN users reu ON rc.referral_id = reu.id
                     WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $commissions_query .= " AND (ru.username LIKE ? OR ru.email LIKE ? OR reu.username LIKE ? OR reu.email LIKE ? OR rc.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $commissions_query .= " AND rc.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($date_from)) {
    $commissions_query .= " AND DATE(rc.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $commissions_query .= " AND DATE(rc.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($min_amount !== '') {
    $commissions_query .= " AND rc.amount >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $commissions_query .= " AND rc.amount <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

$commissions_query .= " ORDER BY rc.created_at DESC LIMIT 50";

$commissions_stmt = $conn->prepare($commissions_query);
if (!empty($params)) {
    $commissions_stmt->bind_param($types, ...$params);
}
$commissions_stmt->execute();
$commissions_result = $commissions_stmt->get_result();
$commissions = [];
while ($row = $commissions_result->fetch_assoc()) {
    $commissions[] = $row;
}
$commissions_stmt->close();

// Get referral bonuses
$bonuses_query = "SELECT rb.*, u.username, u.email
                  FROM referral_bonuses rb
                  LEFT JOIN users u ON rb.user_id = u.id
                  WHERE 1=1";
$params2 = [];
$types2 = '';

if (!empty($search)) {
    $bonuses_query .= " AND (u.username LIKE ? OR u.email LIKE ? OR rb.description LIKE ?)";
    $search_param = "%$search%";
    $params2 = array_merge($params2, [$search_param, $search_param, $search_param]);
    $types2 .= 'sss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $bonuses_query .= " AND rb.status = ?";
    $params2[] = $status_filter;
    $types2 .= 's';
}

$bonuses_query .= " ORDER BY rb.created_at DESC LIMIT 50";

$bonuses_stmt = $conn->prepare($bonuses_query);
if (!empty($params2)) {
    $bonuses_stmt->bind_param($types2, ...$params2);
}
$bonuses_stmt->execute();
$bonuses_result = $bonuses_stmt->get_result();
$bonuses = [];
while ($row = $bonuses_result->fetch_assoc()) {
    $bonuses[] = $row;
}
$bonuses_stmt->close();

// Get leaderboard for current month
$leaderboard_query = "SELECT rl.*, u.username, u.email
                     FROM referral_leaderboard rl
                     LEFT JOIN users u ON rl.user_id = u.id
                     WHERE rl.month_year = ?
                     ORDER BY rl.rank_position ASC, rl.total_commission DESC
                     LIMIT 100";
$leaderboard_stmt = $conn->prepare($leaderboard_query);
$leaderboard_stmt->bind_param("s", $month_filter);
$leaderboard_stmt->execute();
$leaderboard_result = $leaderboard_stmt->get_result();
$leaderboard = [];
while ($row = $leaderboard_result->fetch_assoc()) {
    $leaderboard[] = $row;
}
$leaderboard_stmt->close();

// Get referral levels from referral_settings table (where level > 0)
$levels_query = "SELECT * FROM referral_settings WHERE level > 0 ORDER BY level";
$levels_result = $conn->query($levels_query);
$referral_levels = [];
while ($row = $levels_result->fetch_assoc()) {
    $referral_levels[] = $row;
}

// Get system settings (level = 0)
$system_settings_query = "SELECT description FROM referral_settings WHERE level = 0 LIMIT 1";
$system_settings_result = $conn->query($system_settings_query);
$system_settings = [];
if ($system_settings_result->num_rows > 0) {
    $row = $system_settings_result->fetch_assoc();
    $system_settings = json_decode($row['description'], true) ?: [];
}

// Default system settings
$default_settings = [
    'referral_cookie_days' => 30,
    'min_investment_commission' => 100.00,
    'payout_delay_days' => 7,
    'auto_payout_enabled' => 0,
    'max_commission_levels' => 5,
    'commission_calculation' => 'investment',
    'self_referral_allowed' => 0,
    'commission_email_notifications' => 1,
    'milestone_bonuses_enabled' => 1,
    'milestone_1_referrals' => 5,
    'milestone_1_bonus' => 50.00,
    'milestone_2_referrals' => 10,
    'milestone_2_bonus' => 100.00,
    'milestone_3_referrals' => 25,
    'milestone_3_bonus' => 250.00,
    'welcome_bonus_amount' => 10.00,
    'top_referrer_bonus' => 500.00,
    'quarterly_leader_bonus' => 1000.00,
    'auto_bonus_payment' => 0
];

$referral_settings = array_merge($default_settings, $system_settings);

// Get all users for manual entries
$users_query = "SELECT id, username, email, first_name, last_name FROM users ORDER BY username";
$users_result = $conn->query($users_query);
$all_users = [];
while ($row = $users_result->fetch_assoc()) {
    $all_users[] = $row;
}

// Store messages for display
$success_msg = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$error_msg = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';

// Clear messages after displaying
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Management System | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <style>
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --dark-bg: #0a0e17;
            --darker-bg: #050811;
            --card-bg: #0f1525;
            --text-color: #e0e0ff;
            --text-muted: #8a8aa3;
            --success-color: #00ff88;
            --warning-color: #ffaa00;
            --danger-color: #ff4d6d;
            --info-color: #00d4ff;
            --purple-color: #7700ff;
            --orange-color: #ff6b00;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-color);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            background-color: var(--darker-bg);
            min-height: 100vh;
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            border-right: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            position: sticky;
            top: 0;
            background-color: var(--darker-bg);
            z-index: 1;
        }
        
        .brand-logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .sidebar-menu {
            padding: 20px 0;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover,
        .menu-item.active {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            width: 24px;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        .menu-item .fa-chevron-down {
            margin-left: auto;
            transition: transform 0.3s;
        }
        
        .menu-item[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        
        .submenu {
            padding-left: 40px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .submenu-item {
            padding: 8px 20px;
            color: var(--text-muted);
            text-decoration: none;
            display: block;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .submenu-item:hover {
            color: var(--primary-color);
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        /* Top Navbar */
        .top-navbar {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 15px 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        /* Cards */
        .stat-card {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.1);
            border-color: rgba(0, 212, 255, 0.3);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-icon.commissions { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.bonuses { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.pending { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.paid { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.referrers { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.today { background: rgba(255, 107, 0, 0.1); color: var(--orange-color); }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        /* Tables */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .table {
            color: var(--text-color);
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            padding: 12px 15px;
            font-weight: 600;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
            padding: 12px 15px;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        /* Status badges */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
        }
        
        .badge-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-paid { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-cancelled { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* Tier badges */
        .badge-member { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-bronze { background-color: rgba(205, 127, 50, 0.2); color: #cd7f32; }
        .badge-silver { background-color: rgba(192, 192, 192, 0.2); color: #c0c0c0; }
        .badge-gold { background-color: rgba(255, 215, 0, 0.2); color: #ffd700; }
        .badge-platinum { background-color: rgba(229, 228, 226, 0.2); color: #e5e4e2; }
        
        /* Action buttons */
        .btn-admin {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.3);
            color: white;
        }
        
        .btn-outline-admin {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-admin:hover {
            background-color: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
        }
        
        .btn-success-admin {
            background-color: rgba(0, 255, 136, 0.2);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--success-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-success-admin:hover {
            background-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .btn-danger-admin {
            background-color: rgba(255, 77, 109, 0.2);
            border: 1px solid rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        .btn-warning-admin {
            background-color: rgba(255, 170, 0, 0.2);
            border: 1px solid rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-warning-admin:hover {
            background-color: rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
        }
        
        /* Mobile Toggle Button */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 101;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 99;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Form controls */
        .form-control, .form-select, .form-check-input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: rgba(15, 21, 37, 0.9);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        /* Alert messages */
        .alert-success {
            background-color: rgba(0, 255, 136, 0.2);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(255, 77, 109, 0.2);
            border-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        .alert-info {
            background-color: rgba(0, 212, 255, 0.2);
            border-color: rgba(0, 212, 255, 0.3);
            color: var(--info-color);
        }
        
        .alert-warning {
            background-color: rgba(255, 170, 0, 0.2);
            border-color: rgba(255, 170, 0, 0.3);
            color: var(--warning-color);
        }
        
        /* Progress bars */
        .progress {
            background-color: rgba(0, 212, 255, 0.1);
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-bar {
            background-color: var(--primary-color);
            height: 100%;
        }
        
        /* Leaderboard styles */
        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            transition: background-color 0.3s;
        }
        
        .leaderboard-item:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        .leaderboard-rank {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 15px;
        }
        
        .rank-1 { background: linear-gradient(135deg, #ffd700, #ffaa00); color: #000; }
        .rank-2 { background: linear-gradient(135deg, #c0c0c0, #a0a0a0); color: #000; }
        .rank-3 { background: linear-gradient(135deg, #cd7f32, #a0522d); color: #000; }
        .rank-other { background-color: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        
        .leaderboard-user {
            flex: 1;
        }
        
        .leaderboard-stats {
            text-align: right;
        }
        
        .leaderboard-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 15px;
        }
        
        /* Commission card */
        .commission-card {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .commission-card.paid {
            border-left-color: var(--success-color);
        }
        
        .commission-card.cancelled {
            border-left-color: var(--danger-color);
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
        }
        
        .empty-state-icon {
            font-size: 3rem;
            color: var(--text-muted);
            margin-bottom: 20px;
        }
        
        .empty-state-title {
            font-size: 1.2rem;
            color: var(--text-color);
            margin-bottom: 10px;
        }
        
        .empty-state-text {
            color: var(--text-muted);
            margin-bottom: 20px;
        }
        
        /* Navigation Tabs */
        .nav-tabs-custom {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .nav-tabs-custom .nav-link {
            color: var(--text-muted);
            border: none;
            padding: 12px 24px;
            font-weight: 500;
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
            background: transparent;
        }
        
        .nav-tabs-custom .nav-link:hover {
            color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
        }
        
        .nav-tabs-custom .nav-link.active {
            color: var(--primary-color);
            background-color: var(--card-bg);
            border-bottom: 3px solid var(--primary-color);
        }
        
        /* Tab Content */
        .tab-content {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Modal styling */
        .modal-content {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 12px;
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .modal-footer {
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        /* Pagination */
        .page-link {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .page-item.disabled .page-link {
            background-color: rgba(15, 21, 37, 0.3);
            color: var(--text-muted);
        }
        
        /* DataTables custom */
        .dataTables_wrapper .dataTables_filter input {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 5px 10px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_length select {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 5px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color) !important;
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 4px;
        }
        
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color)) !important;
            color: white !important;
            border: none;
        }
        
        /* Toggle switches */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 77, 109, 0.3);
            transition: .4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: rgba(0, 212, 255, 0.5);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        /* Settings table */
        .settings-table td {
            vertical-align: middle;
            padding: 12px 8px;
        }
        
        .settings-table .form-control {
            padding: 8px 12px;
            font-size: 0.9rem;
        }
        
        /* Card status specific */
        .badge-active { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-suspended { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-blocked { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-expired { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .top-navbar {
                margin-top: 60px;
            }
            
            .leaderboard-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .leaderboard-stats {
                text-align: left;
                margin-top: 10px;
                width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .nav-tabs-custom .nav-link {
                padding: 8px 12px;
                font-size: 0.9rem;
            }
        }
        
        /* Custom scrollbar for sidebar */
        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(0, 212, 255, 0.1);
            border-radius: 10px;
        }
        
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar Toggle for Mobile -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Include Sidebar -->
    <?php 
    $page_title = "Referral Management";
    include('layout/sidebar.php'); 
    ?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Include Navbar -->
        <?php include('layout/navbar.php'); ?>
        
        <!-- Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0">Referral Management</h3>
                <small class="text-muted">Manage referral commissions, bonuses, and settings</small>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon commissions">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_paid_amount']); ?></div>
                    <div class="stat-label">Total Paid</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon bonuses">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_bonus_amount']); ?></div>
                    <div class="stat-label">Bonus Paid</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_commissions']); ?></div>
                    <div class="stat-label">Pending Commissions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon paid">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['paid_commissions']); ?></div>
                    <div class="stat-label">Paid Commissions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon referrers">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['active_referrers']); ?></div>
                    <div class="stat-label">Active Referrers</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon today">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['today_amount']); ?></div>
                    <div class="stat-label">Today's Commissions</div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs nav-tabs-custom" id="referralTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                    <i class="fas fa-chart-line me-2"></i> Overview
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="commissions-tab" data-bs-toggle="tab" data-bs-target="#commissions" type="button" role="tab">
                    <i class="fas fa-money-bill-wave me-2"></i> Commissions
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="bonuses-tab" data-bs-toggle="tab" data-bs-target="#bonuses" type="button" role="tab">
                    <i class="fas fa-gift me-2"></i> Bonuses
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="leaderboard-tab" data-bs-toggle="tab" data-bs-target="#leaderboard" type="button" role="tab">
                    <i class="fas fa-trophy me-2"></i> Leaderboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button" role="tab">
                    <i class="fas fa-cog me-2"></i> Settings
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content" id="referralTabsContent">
            
            <!-- OVERVIEW TAB -->
            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                <div class="row">
                    <div class="col-md-8">
                        <div class="table-container mb-4">
                            <h5 class="mb-3">Recent Commissions</h5>
                            <?php if (empty($commissions)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h5 class="empty-state-title">No commissions yet</h5>
                                <p class="empty-state-text">No referral commissions have been generated yet.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Referrer</th>
                                            <th>Referral</th>
                                            <th>Amount</th>
                                            <th>Level</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($commissions, 0, 10) as $commission): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="leaderboard-avatar" style="width: 30px; height: 30px; font-size: 0.8rem; margin-right: 10px;">
                                                        <?php echo strtoupper(substr($commission['referrer_username'] ?? 'U', 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div><?php echo htmlspecialchars($commission['referrer_username'] ?? 'N/A'); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($commission['referrer_email'] ?? ''); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($commission['referral_username'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="fw-bold"><?php echo formatCurrency($commission['amount']); ?></td>
                                            <td>
                                                <span class="badge bg-info">Level <?php echo $commission['level']; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $commission['status']; ?>">
                                                    <?php echo ucfirst($commission['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($commission['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="#commissions" class="btn btn-outline-admin btn-sm" onclick="showTab('commissions')">
                                    View All Commissions
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="table-container mb-4">
                            <h5 class="mb-3">Top Referrers (This Month)</h5>
                            <?php if (empty($leaderboard)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-trophy"></i>
                                </div>
                                <h5 class="empty-state-title">No leaderboard data</h5>
                                <p class="empty-state-text">No referral activity this month.</p>
                            </div>
                            <?php else: ?>
                            <div class="leaderboard-list">
                                <?php foreach (array_slice($leaderboard, 0, 5) as $item): ?>
                                <div class="leaderboard-item">
                                    <div class="leaderboard-rank rank-<?php echo $item['rank_position'] <= 3 ? $item['rank_position'] : 'other'; ?>">
                                        <?php echo $item['rank_position']; ?>
                                    </div>
                                    <div class="leaderboard-user">
                                        <div class="fw-bold"><?php echo htmlspecialchars($item['username']); ?></div>
                                        <small class="text-muted"><?php echo $item['referral_count']; ?> referrals</small>
                                    </div>
                                    <div class="leaderboard-stats">
                                        <div class="fw-bold"><?php echo formatCurrency($item['total_commission']); ?></div>
                                        <span class="badge badge-<?php echo $item['tier']; ?>"><?php echo ucfirst($item['tier']); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="#leaderboard" class="btn btn-outline-admin btn-sm" onclick="showTab('leaderboard')">
                                    View Full Leaderboard
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="table-container">
                            <h5 class="mb-3">Commission Stats</h5>
                            <table class="table">
                                <tr>
                                    <td>Total Commissions Generated</td>
                                    <td class="text-end"><?php echo number_format($stats['total_commissions']); ?></td>
                                </tr>
                                <tr>
                                    <td>Total Commission Amount</td>
                                    <td class="text-end fw-bold"><?php echo formatCurrency($stats['total_commission_amount']); ?></td>
                                </tr>
                                <tr>
                                    <td>Pending Payouts</td>
                                    <td class="text-end text-warning"><?php echo formatCurrency($stats['total_commission_amount'] - $stats['total_paid_amount']); ?></td>
                                </tr>
                                <tr>
                                    <td>Average Commission</td>
                                    <td class="text-end">
                                        <?php echo $stats['total_commissions'] > 0 ? formatCurrency($stats['total_commission_amount'] / $stats['total_commissions']) : '$0.00'; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="table-container">
                            <h5 class="mb-3">Bonus Stats</h5>
                            <table class="table">
                                <tr>
                                    <td>Total Bonuses Awarded</td>
                                    <td class="text-end"><?php echo number_format($stats['total_bonuses']); ?></td>
                                </tr>
                                <tr>
                                    <td>Total Bonus Amount</td>
                                    <td class="text-end fw-bold"><?php echo formatCurrency($stats['total_bonus_amount']); ?></td>
                                </tr>
                                <tr>
                                    <td>Pending Bonuses</td>
                                    <td class="text-end text-warning"><?php echo number_format($stats['pending_bonuses']); ?></td>
                                </tr>
                                <tr>
                                    <td>Top Referrer</td>
                                    <td class="text-end">
                                        <?php echo $stats['top_referrer']; ?>
                                        <br>
                                        <small class="text-muted">Earned <?php echo formatCurrency($stats['top_referrer_amount']); ?></small>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- COMMISSIONS TAB -->
            <div class="tab-pane fade" id="commissions" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Commission Management</h5>
                    <div>
                        <button class="btn btn-outline-admin me-2" data-bs-toggle="modal" data-bs-target="#bulkCommissionModal">
                            <i class="fas fa-tasks me-1"></i> Bulk Update
                        </button>
                        <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addManualCommissionModal">
                            <i class="fas fa-plus me-1"></i> Add Manual
                        </button>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="table-container mb-4">
                    <form method="GET" action="referrals.php" class="row g-3">
                        <input type="hidden" name="action" value="">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" placeholder="Search commissions..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="date_from" 
                                   value="<?php echo $date_from; ?>" placeholder="Date From">
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="date_to" 
                                   value="<?php echo $date_to; ?>" placeholder="Date To">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-outline-admin w-100">
                                <i class="fas fa-filter"></i>
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="referrals.php#commissions" class="btn btn-outline-admin w-100">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Commissions List -->
                <?php if (empty($commissions)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h5 class="empty-state-title">No commissions found</h5>
                    <p class="empty-state-text">
                        <?php if ($search || $status_filter || $date_from || $date_to): ?>
                            No commissions match your current filters.
                        <?php else: ?>
                            No referral commissions have been generated yet.
                        <?php endif; ?>
                    </p>
                    <?php if ($search || $status_filter || $date_from || $date_to): ?>
                        <a href="referrals.php#commissions" class="btn btn-outline-admin">
                            <i class="fas fa-redo me-2"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table" id="commissionsTable">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAllCommissions">
                                </th>
                                <th>Referrer</th>
                                <th>Referral</th>
                                <th>Level</th>
                                <th>Amount</th>
                                <th>Rate</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commissions as $commission): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="commission-checkbox" value="<?php echo $commission['id']; ?>">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="leaderboard-avatar" style="width: 30px; height: 30px; font-size: 0.8rem; margin-right: 10px;">
                                            <?php echo strtoupper(substr($commission['referrer_username'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($commission['referrer_username'] ?? 'N/A'); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($commission['referrer_email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($commission['referral_username']): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="leaderboard-avatar" style="width: 30px; height: 30px; font-size: 0.8rem; margin-right: 10px; background: linear-gradient(135deg, var(--success-color), var(--primary-color));">
                                            <?php echo strtoupper(substr($commission['referral_username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div><?php echo htmlspecialchars($commission['referral_username']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($commission['referral_email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">Level <?php echo $commission['level']; ?></span>
                                </td>
                                <td class="fw-bold"><?php echo formatCurrency($commission['amount']); ?></td>
                                <td><?php echo $commission['commission_rate']; ?>%</td>
                                <td>
                                    <span class="badge badge-<?php echo $commission['status']; ?>">
                                        <?php echo ucfirst($commission['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($commission['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-admin" data-bs-toggle="modal" 
                                                data-bs-target="#updateCommissionModal<?php echo $commission['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-danger-admin" 
                                                onclick="confirmDeleteCommission(<?php echo $commission['id']; ?>, '<?php echo addslashes($commission['referrer_username'] ?? 'Commission'); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Update Commission Modal -->
                            <div class="modal fade" id="updateCommissionModal<?php echo $commission['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Update Commission Status</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="referrals.php">
                                            <input type="hidden" name="action" value="update_commission_status">
                                            <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Current Status</label>
                                                    <div class="badge badge-<?php echo $commission['status']; ?>">
                                                        <?php echo ucfirst($commission['status']); ?>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">New Status</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="pending" <?php echo $commission['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="paid" <?php echo $commission['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                        <option value="cancelled" <?php echo $commission['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Admin Notes</label>
                                                    <textarea class="form-control" name="notes" rows="3" 
                                                              placeholder="Add notes about this status change..."></textarea>
                                                </div>
                                                <div class="commission-details">
                                                    <p><strong>Referrer:</strong> <?php echo htmlspecialchars($commission['referrer_username'] ?? 'N/A'); ?></p>
                                                    <p><strong>Amount:</strong> <?php echo formatCurrency($commission['amount']); ?></p>
                                                    <p><strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($commission['created_at'])); ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="update_commission_status" class="btn btn-admin">Update Status</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- BONUSES TAB -->
            <div class="tab-pane fade" id="bonuses" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Bonus Management</h5>
                    <div>
                        <button class="btn btn-outline-admin me-2" data-bs-toggle="modal" data-bs-target="#bulkBonusModal">
                            <i class="fas fa-tasks me-1"></i> Bulk Update
                        </button>
                        <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addManualBonusModal">
                            <i class="fas fa-plus me-1"></i> Add Manual
                        </button>
                    </div>
                </div>
                
                <!-- Bonuses List -->
                <?php if (empty($bonuses)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-gift"></i>
                    </div>
                    <h5 class="empty-state-title">No bonuses found</h5>
                    <p class="empty-state-text">
                        No referral bonuses have been generated yet.
                    </p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table" id="bonusesTable">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAllBonuses">
                                </th>
                                <th>User</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Milestone</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bonuses as $bonus): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="bonus-checkbox" value="<?php echo $bonus['id']; ?>">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="leaderboard-avatar" style="width: 30px; height: 30px; font-size: 0.8rem; margin-right: 10px;">
                                            <?php echo strtoupper(substr($bonus['username'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($bonus['username'] ?? 'N/A'); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($bonus['email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-purple"><?php echo ucfirst(str_replace('_', ' ', $bonus['bonus_type'])); ?></span>
                                </td>
                                <td class="fw-bold"><?php echo formatCurrency($bonus['amount']); ?></td>
                                <td>
                                    <?php if ($bonus['milestone'] > 0): ?>
                                    <span class="badge bg-info"><?php echo $bonus['milestone']; ?> referrals</span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $bonus['status']; ?>">
                                        <?php echo ucfirst($bonus['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($bonus['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-admin" data-bs-toggle="modal" 
                                                data-bs-target="#updateBonusModal<?php echo $bonus['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-danger-admin" 
                                                onclick="confirmDeleteBonus(<?php echo $bonus['id']; ?>, '<?php echo addslashes($bonus['username'] ?? 'Bonus'); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Update Bonus Modal -->
                            <div class="modal fade" id="updateBonusModal<?php echo $bonus['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Update Bonus Status</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="referrals.php">
                                            <input type="hidden" name="action" value="update_bonus_status">
                                            <input type="hidden" name="bonus_id" value="<?php echo $bonus['id']; ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Current Status</label>
                                                    <div class="badge badge-<?php echo $bonus['status']; ?>">
                                                        <?php echo ucfirst($bonus['status']); ?>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">New Status</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="pending" <?php echo $bonus['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="paid" <?php echo $bonus['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                        <option value="cancelled" <?php echo $bonus['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Admin Notes</label>
                                                    <textarea class="form-control" name="notes" rows="3" 
                                                              placeholder="Add notes about this status change..."></textarea>
                                                </div>
                                                <div class="bonus-details">
                                                    <p><strong>User:</strong> <?php echo htmlspecialchars($bonus['username'] ?? 'N/A'); ?></p>
                                                    <p><strong>Amount:</strong> <?php echo formatCurrency($bonus['amount']); ?></p>
                                                    <p><strong>Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $bonus['bonus_type'])); ?></p>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="update_bonus_status" class="btn btn-admin">Update Status</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- LEADERBOARD TAB -->
            <div class="tab-pane fade" id="leaderboard" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Referral Leaderboard</h5>
                    <div>
                        <div class="input-group" style="width: 200px;">
                            <input type="month" class="form-control" id="leaderboardMonth" value="<?php echo $month_filter; ?>">
                            <button class="btn btn-outline-admin" type="button" onclick="changeLeaderboardMonth()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <?php if (empty($leaderboard)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h5 class="empty-state-title">No leaderboard data</h5>
                    <p class="empty-state-text">
                        No referral activity for <?php echo date('F Y', strtotime($month_filter . '-01')); ?>.
                    </p>
                    <a href="referrals.php?action=recalculate_leaderboard&month=<?php echo $month_filter; ?>" class="btn btn-admin">
                        <i class="fas fa-sync me-2"></i> Recalculate Leaderboard
                    </a>
                </div>
                <?php else: ?>
                <div class="table-container mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6>Top Referrers - <?php echo date('F Y', strtotime($month_filter . '-01')); ?></h6>
                        <a href="referrals.php?action=recalculate_leaderboard&month=<?php echo $month_filter; ?>" class="btn btn-outline-admin btn-sm">
                            <i class="fas fa-sync me-1"></i> Recalculate
                        </a>
                    </div>
                    <div class="leaderboard-list">
                        <?php foreach ($leaderboard as $item): ?>
                        <div class="leaderboard-item">
                            <div class="leaderboard-rank rank-<?php echo $item['rank_position'] <= 3 ? $item['rank_position'] : 'other'; ?>">
                                <?php echo $item['rank_position']; ?>
                            </div>
                            <div class="leaderboard-avatar">
                                <?php echo strtoupper(substr($item['username'], 0, 1)); ?>
                            </div>
                            <div class="leaderboard-user" style="flex: 1;">
                                <div class="fw-bold"><?php echo htmlspecialchars($item['username']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($item['email']); ?></small>
                            </div>
                            <div class="leaderboard-stats">
                                <div class="row text-end">
                                    <div class="col-6">
                                        <div class="fw-bold"><?php echo $item['referral_count']; ?></div>
                                        <small class="text-muted">Referrals</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="fw-bold"><?php echo formatCurrency($item['total_commission']); ?></div>
                                        <small class="text-muted">Earned</small>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <span class="badge badge-<?php echo $item['tier']; ?>"><?php echo ucfirst($item['tier']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="table-container">
                            <h6 class="mb-3">Tier Distribution</h6>
                            <table class="table">
                                <?php
                                $tiers = ['member', 'bronze', 'silver', 'gold', 'platinum'];
                                $tier_counts = [];
                                foreach ($tiers as $tier) {
                                    $tier_counts[$tier] = 0;
                                }
                                foreach ($leaderboard as $item) {
                                    if (isset($tier_counts[$item['tier']])) {
                                        $tier_counts[$item['tier']]++;
                                    }
                                }
                                ?>
                                <?php foreach ($tier_counts as $tier => $count): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-<?php echo $tier; ?>"><?php echo ucfirst($tier); ?></span>
                                    </td>
                                    <td class="text-end"><?php echo $count; ?> users</td>
                                    <td class="text-end">
                                        <?php echo count($leaderboard) > 0 ? round(($count / count($leaderboard)) * 100, 1) : 0; ?>%
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="table-container">
                            <h6 class="mb-3">Leaderboard Stats</h6>
                            <table class="table">
                                <tr>
                                    <td>Total Active Referrers</td>
                                    <td class="text-end"><?php echo count($leaderboard); ?></td>
                                </tr>
                                <tr>
                                    <td>Total Referrals This Month</td>
                                    <td class="text-end">
                                        <?php echo array_sum(array_column($leaderboard, 'referral_count')); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Total Commissions Paid</td>
                                    <td class="text-end fw-bold">
                                        <?php echo formatCurrency(array_sum(array_column($leaderboard, 'total_commission'))); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Average Commission Per User</td>
                                    <td class="text-end">
                                        <?php echo count($leaderboard) > 0 ? formatCurrency(array_sum(array_column($leaderboard, 'total_commission')) / count($leaderboard)) : '$0.00'; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- SETTINGS TAB -->
            <div class="tab-pane fade" id="settings" role="tabpanel">
                <ul class="nav nav-tabs nav-tabs-custom mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#levels-settings">
                            Commission Levels
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#system-settings">
                            System Settings
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bonus-settings">
                            Bonus Settings
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Commission Levels Settings -->
                    <div class="tab-pane fade show active" id="levels-settings">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5>Commission Levels</h5>
                            <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addLevelModal">
                                <i class="fas fa-plus me-2"></i> Add Level
                            </button>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Level</th>
                                        <th>Commission Rate</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($referral_levels as $level): ?>
                                    <tr>
                                        <td class="fw-bold">Level <?php echo $level['level']; ?></td>
                                        <td><?php echo $level['commission_rate']; ?>%</td>
                                        <td><?php echo htmlspecialchars($level['description'] ?? ''); ?></td>
                                        <td>
                                            <?php if ($level['is_active']): ?>
                                            <span class="badge badge-active">Active</span>
                                            <?php else: ?>
                                            <span class="badge badge-expired">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-admin" data-bs-toggle="modal" 
                                                        data-bs-target="#editLevelModal<?php echo $level['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="referrals.php?action=toggle_referral_level&toggle_level_id=<?php echo $level['id']; ?>" 
                                                   class="btn btn-outline-admin">
                                                    <i class="fas fa-power-off"></i>
                                                </a>
                                                <button class="btn btn-danger-admin" 
                                                        onclick="confirmDeleteLevel(<?php echo $level['id']; ?>, 'Level <?php echo $level['level']; ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Edit Level Modal -->
                                    <div class="modal fade" id="editLevelModal<?php echo $level['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Commission Level</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="referrals.php">
                                                    <input type="hidden" name="action" value="edit_referral_level">
                                                    <input type="hidden" name="id" value="<?php echo $level['id']; ?>">
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label">Level Number</label>
                                                            <input type="number" class="form-control" name="level" 
                                                                   value="<?php echo $level['level']; ?>" min="1" max="10" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Commission Rate (%)</label>
                                                            <input type="number" class="form-control" name="commission_rate" 
                                                                   value="<?php echo $level['commission_rate']; ?>" step="0.01" min="0" max="100" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Description</label>
                                                            <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($level['description'] ?? ''); ?></textarea>
                                                        </div>
                                                        <div class="mb-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="is_active" 
                                                                       id="isActiveLevel<?php echo $level['id']; ?>" value="1" 
                                                                       <?php echo $level['is_active'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="isActiveLevel<?php echo $level['id']; ?>">
                                                                    Active
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="edit_referral_level" class="btn btn-admin">Update Level</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- System Settings -->
                    <div class="tab-pane fade" id="system-settings">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5>System Settings</h5>
                            <button type="button" class="btn btn-admin" onclick="document.getElementById('systemSettingsForm').submit();">
                                <i class="fas fa-save me-2"></i> Save Settings
                            </button>
                        </div>
                        
                        <form method="POST" action="referrals.php" id="systemSettingsForm">
                            <input type="hidden" name="action" value="save_referral_settings">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="table-container mb-4">
                                        <h6 class="mb-3">General Settings</h6>
                                        <table class="table settings-table">
                                            <tr>
                                                <td width="40%">Referral Cookie Duration (Days)</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[referral_cookie_days]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['referral_cookie_days']); ?>" 
                                                           min="1" max="365">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Minimum Investment for Commission</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[min_investment_commission]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['min_investment_commission']); ?>" 
                                                           step="0.01" min="0">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Commission Payout Delay (Days)</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[payout_delay_days]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['payout_delay_days']); ?>" 
                                                           min="0" max="90">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Enable Auto Payout</td>
                                                <td>
                                                    <div class="toggle-switch">
                                                        <input type="checkbox" name="settings[auto_payout_enabled]" 
                                                               value="1" id="autoPayout" 
                                                               <?php echo $referral_settings['auto_payout_enabled'] ? 'checked' : ''; ?>>
                                                        <span class="toggle-slider"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="table-container mb-4">
                                        <h6 class="mb-3">Commission Settings</h6>
                                        <table class="table settings-table">
                                            <tr>
                                                <td width="40%">Maximum Commission Levels</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[max_commission_levels]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['max_commission_levels']); ?>" 
                                                           min="1" max="10">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Commission Calculation Method</td>
                                                <td>
                                                    <select class="form-select" name="settings[commission_calculation]">
                                                        <option value="investment" <?php echo $referral_settings['commission_calculation'] == 'investment' ? 'selected' : ''; ?>>Based on Investment</option>
                                                        <option value="fixed" <?php echo $referral_settings['commission_calculation'] == 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
                                                    </select>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Self-Referral Allowed</td>
                                                <td>
                                                    <div class="toggle-switch">
                                                        <input type="checkbox" name="settings[self_referral_allowed]" 
                                                               value="1" id="selfReferral" 
                                                               <?php echo $referral_settings['self_referral_allowed'] ? 'checked' : ''; ?>>
                                                        <span class="toggle-slider"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Enable Email Notifications</td>
                                                <td>
                                                    <div class="toggle-switch">
                                                        <input type="checkbox" name="settings[commission_email_notifications]" 
                                                               value="1" id="commissionEmails" 
                                                               <?php echo $referral_settings['commission_email_notifications'] ? 'checked' : ''; ?>>
                                                        <span class="toggle-slider"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Bonus Settings -->
                    <div class="tab-pane fade" id="bonus-settings">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5>Bonus Settings</h5>
                            <button type="button" class="btn btn-admin" onclick="document.getElementById('bonusSettingsForm').submit();">
                                <i class="fas fa-save me-2"></i> Save Settings
                            </button>
                        </div>
                        
                        <form method="POST" action="referrals.php" id="bonusSettingsForm">
                            <input type="hidden" name="action" value="save_referral_settings">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="table-container mb-4">
                                        <h6 class="mb-3">Milestone Bonuses</h6>
                                        <table class="table settings-table">
                                            <tr>
                                                <td width="40%">Enable Milestone Bonuses</td>
                                                <td>
                                                    <div class="toggle-switch">
                                                        <input type="checkbox" name="settings[milestone_bonuses_enabled]" 
                                                               value="1" id="milestoneBonuses" 
                                                               <?php echo $referral_settings['milestone_bonuses_enabled'] ? 'checked' : ''; ?>>
                                                        <span class="toggle-slider"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Milestone 1 (Referrals)</td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control" name="settings[milestone_1_referrals]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_1_referrals']); ?>" 
                                                               min="1">
                                                        <span class="input-group-text">=</span>
                                                        <input type="number" class="form-control" name="settings[milestone_1_bonus]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_1_bonus']); ?>" 
                                                               step="0.01" min="0">
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Milestone 2 (Referrals)</td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control" name="settings[milestone_2_referrals]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_2_referrals']); ?>" 
                                                               min="1">
                                                        <span class="input-group-text">=</span>
                                                        <input type="number" class="form-control" name="settings[milestone_2_bonus]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_2_bonus']); ?>" 
                                                               step="0.01" min="0">
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Milestone 3 (Referrals)</td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" class="form-control" name="settings[milestone_3_referrals]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_3_referrals']); ?>" 
                                                               min="1">
                                                        <span class="input-group-text">=</span>
                                                        <input type="number" class="form-control" name="settings[milestone_3_bonus]" 
                                                               value="<?php echo htmlspecialchars($referral_settings['milestone_3_bonus']); ?>" 
                                                               step="0.01" min="0">
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="table-container mb-4">
                                        <h6 class="mb-3">Special Bonuses</h6>
                                        <table class="table settings-table">
                                            <tr>
                                                <td width="40%">Welcome Bonus Amount</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[welcome_bonus_amount]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['welcome_bonus_amount']); ?>" 
                                                           step="0.01" min="0">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Monthly Top Referrer Bonus</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[top_referrer_bonus]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['top_referrer_bonus']); ?>" 
                                                           step="0.01" min="0">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Quarterly Leader Bonus</td>
                                                <td>
                                                    <input type="number" class="form-control" name="settings[quarterly_leader_bonus]" 
                                                           value="<?php echo htmlspecialchars($referral_settings['quarterly_leader_bonus']); ?>" 
                                                           step="0.01" min="0">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Auto Bonus Payment</td>
                                                <td>
                                                    <div class="toggle-switch">
                                                        <input type="checkbox" name="settings[auto_bonus_payment]" 
                                                               value="1" id="autoBonus" 
                                                               <?php echo $referral_settings['auto_bonus_payment'] ? 'checked' : ''; ?>>
                                                        <span class="toggle-slider"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODALS -->
    
    <!-- Add Level Modal -->
    <div class="modal fade" id="addLevelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Commission Level</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="referrals.php">
                    <input type="hidden" name="action" value="add_referral_level">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Level Number</label>
                            <input type="number" class="form-control" name="level" min="1" max="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Commission Rate (%)</label>
                            <input type="number" class="form-control" name="commission_rate" 
                                   value="5.00" step="0.01" min="0" max="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe this commission level..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" 
                                       id="isActiveNewLevel" value="1" checked>
                                <label class="form-check-label" for="isActiveNewLevel">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_referral_level" class="btn btn-admin">Add Level</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bulk Commission Update Modal -->
    <div class="modal fade" id="bulkCommissionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Update Commissions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="referrals.php" id="bulkCommissionForm">
                    <input type="hidden" name="action" value="bulk_update_commissions">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Selected Commissions</label>
                            <div id="selectedCommissionsCount" class="text-warning">0 commissions selected</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Status</label>
                            <select class="form-select" name="status" required>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Admin Notes</label>
                            <textarea class="form-control" name="notes" rows="3" 
                                      placeholder="Add notes for this bulk update..."></textarea>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            This action will update all selected commissions. This cannot be undone!
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="bulk_update_commissions" class="btn btn-admin">Update Selected</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bulk Bonus Update Modal -->
    <div class="modal fade" id="bulkBonusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Update Bonuses</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="referrals.php" id="bulkBonusForm">
                    <input type="hidden" name="action" value="bulk_update_bonuses">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Selected Bonuses</label>
                            <div id="selectedBonusesCount" class="text-warning">0 bonuses selected</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Status</label>
                            <select class="form-select" name="status" required>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Admin Notes</label>
                            <textarea class="form-control" name="notes" rows="3" 
                                      placeholder="Add notes for this bulk update..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="bulk_update_bonuses" class="btn btn-admin">Update Selected</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Manual Commission Modal -->
    <div class="modal fade" id="addManualCommissionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Manual Commission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="referrals.php">
                    <input type="hidden" name="action" value="add_manual_commission">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Referrer</label>
                                <select class="form-select" name="referrer_id" required>
                                    <option value="">Select Referrer</option>
                                    <?php foreach ($all_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['username'] . ' (' . $user['email'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Referral</label>
                                <select class="form-select" name="referral_id">
                                    <option value="">Select Referral (Optional)</option>
                                    <?php foreach ($all_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['username'] . ' (' . $user['email'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Level</label>
                                <input type="number" class="form-control" name="level" 
                                       value="1" min="1" max="10" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Amount</label>
                                <input type="number" class="form-control" name="amount" 
                                       value="0.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Commission Rate (%)</label>
                                <input type="number" class="form-control" name="commission_rate" 
                                       value="5.00" step="0.01" min="0" max="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe this commission..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_manual_commission" class="btn btn-admin">Add Commission</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Manual Bonus Modal -->
    <div class="modal fade" id="addManualBonusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Manual Bonus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="referrals.php">
                    <input type="hidden" name="action" value="add_manual_bonus">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Select User</option>
                                <?php foreach ($all_users as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['username'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Bonus Type</label>
                                <select class="form-select" name="bonus_type" required>
                                    <option value="milestone">Milestone</option>
                                    <option value="welcome">Welcome Bonus</option>
                                    <option value="monthly_top">Monthly Top Referrer</option>
                                    <option value="quarterly_leader">Quarterly Leader</option>
                                    <option value="special">Special Bonus</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Amount</label>
                                <input type="number" class="form-control" name="amount" 
                                       value="0.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Milestone (if applicable)</label>
                            <input type="number" class="form-control" name="milestone" 
                                   value="0" min="0" placeholder="Number of referrals">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe this bonus..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_manual_bonus" class="btn btn-admin">Add Bonus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
   <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('#commissionsTable').DataTable({
                "pageLength": 25,
                "order": [[7, 'desc']],
                "language": {
                    "search": "Search commissions:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
            
            $('#bonusesTable').DataTable({
                "pageLength": 25,
                "order": [[6, 'desc']],
                "language": {
                    "search": "Search bonuses:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
        
        // Tab handling
        function showTab(tabName) {
            const tab = new bootstrap.Tab(document.querySelector(`#${tabName}-tab`));
            tab.show();
            localStorage.setItem('activeReferralTab', tabName);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = localStorage.getItem('activeReferralTab');
            if (activeTab) {
                showTab(activeTab);
            }
            
            // Save active tab on change
            document.querySelectorAll('#referralTabs button[data-bs-toggle="tab"]').forEach(tab => {
                tab.addEventListener('shown.bs.tab', function(event) {
                    const tabName = event.target.id.replace('-tab', '');
                    localStorage.setItem('activeReferralTab', tabName);
                });
            });
        });
        
        // Commission bulk selection
        document.getElementById('selectAllCommissions').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.commission-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCounts();
        });
        
        // Bonus bulk selection
        document.getElementById('selectAllBonuses').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.bonus-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCounts();
        });
        
        function updateSelectedCounts() {
            const commissionCheckboxes = document.querySelectorAll('.commission-checkbox:checked');
            const bonusCheckboxes = document.querySelectorAll('.bonus-checkbox:checked');
            
            document.getElementById('selectedCommissionsCount').textContent = 
                commissionCheckboxes.length + ' commissions selected';
            document.getElementById('selectedBonusesCount').textContent = 
                bonusCheckboxes.length + ' bonuses selected';
            
            // Update forms with selected IDs
            const commissionForm = document.getElementById('bulkCommissionForm');
            const bonusForm = document.getElementById('bulkBonusForm');
            
            commissionForm.querySelectorAll('input[name="commission_ids[]"]').forEach(el => el.remove());
            bonusForm.querySelectorAll('input[name="bonus_ids[]"]').forEach(el => el.remove());
            
            commissionCheckboxes.forEach(checkbox => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'commission_ids[]';
                input.value = checkbox.value;
                commissionForm.appendChild(input);
            });
            
            bonusCheckboxes.forEach(checkbox => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bonus_ids[]';
                input.value = checkbox.value;
                bonusForm.appendChild(input);
            });
        }
        
        // Update counts when checkboxes change
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('commission-checkbox') || e.target.classList.contains('bonus-checkbox')) {
                updateSelectedCounts();
            }
        });
        
        // Change leaderboard month
        function changeLeaderboardMonth() {
            const month = document.getElementById('leaderboardMonth').value;
            window.location.href = `referrals.php?month=${month}#leaderboard`;
        }
        
        // Confirmation dialogs
        function confirmDeleteCommission(id, name) {
            if (confirm(`Are you sure you want to delete commission for "${name}"? This action cannot be undone!`)) {
                window.location.href = `referrals.php?action=delete_commission&delete_commission_id=${id}`;
            }
        }
        
        function confirmDeleteBonus(id, name) {
            if (confirm(`Are you sure you want to delete bonus for "${name}"? This action cannot be undone!`)) {
                window.location.href = `referrals.php?action=delete_bonus&delete_bonus_id=${id}`;
            }
        }
        
        function confirmDeleteLevel(id, name) {
            if (confirm(`Are you sure you want to delete "${name}"? This will affect commission calculations!`)) {
                window.location.href = `referrals.php?action=delete_referral_level&delete_level_id=${id}`;
            }
        }
        
        // Mobile sidebar toggle (if using same sidebar as loans page)
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        if (sidebarToggle && sidebar && sidebarOverlay) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
            });
            
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            });
        }
    </script>
</body>
</html>
<?php 
$conn->close();
?>