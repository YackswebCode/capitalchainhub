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
// HANDLE CARD MANAGEMENT ACTIONS
// ============================================

// Handle card status change
if (isset($_POST['change_card_status'])) {
    $card_id = intval($_POST['card_id']);
    $new_status = $_POST['status'];
    $status_reason = isset($_POST['status_reason']) ? trim($_POST['status_reason']) : '';
    
    $update_stmt = $conn->prepare("UPDATE cards SET 
        status = ?, 
        updated_at = NOW(),
        suspended_date = CASE WHEN ? = 'suspended' THEN NOW() ELSE suspended_date END,
        last_used = CASE WHEN ? IN ('blocked', 'lost', 'stolen') THEN NOW() ELSE last_used END
        WHERE id = ?");
    $update_stmt->bind_param("sssi", $new_status, $new_status, $new_status, $card_id);
    
    if ($update_stmt->execute()) {
        // Log the status change
        $log_stmt = $conn->prepare("INSERT INTO card_status_logs 
            (card_id, old_status, new_status, reason, admin_id) 
            VALUES (?, ?, ?, ?, ?)");
        $log_stmt->bind_param("isssi", $card_id, $_POST['old_status'], $new_status, $status_reason, $_SESSION['admin_id']);
        $log_stmt->execute();
        $log_stmt->close();
        
        $_SESSION['success_msg'] = "Card status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating card status!";
    }
    $update_stmt->close();
    
    header("Location: cards.php");
    exit();
}

// Handle card limits updates
if (isset($_POST['update_card_limits'])) {
    $card_id = intval($_POST['card_id']);
    $daily_limit = floatval($_POST['daily_limit']);
    $monthly_limit = floatval($_POST['monthly_limit']);
    $atm_limit = floatval($_POST['atm_limit']);
    
    $update_stmt = $conn->prepare("UPDATE cards SET 
        daily_spending_limit = ?, 
        monthly_spending_limit = ?, 
        atm_withdrawal_limit = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("dddi", $daily_limit, $monthly_limit, $atm_limit, $card_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Card limits updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating card limits!";
    }
    $update_stmt->close();
    
    header("Location: cards.php");
    exit();
}

// Handle reset spending counters
if (isset($_POST['reset_counters'])) {
    $card_id = intval($_POST['card_id']);
    
    $update_stmt = $conn->prepare("UPDATE cards SET 
        current_daily_spent = 0.00, 
        current_monthly_spent = 0.00,
        current_daily_atm = 0.00,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("i", $card_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Spending counters reset successfully!";
    } else {
        $_SESSION['error_msg'] = "Error resetting spending counters!";
    }
    $update_stmt->close();
    
    header("Location: cards.php");
    exit();
}

// Handle feature toggles
if (isset($_POST['toggle_card_features'])) {
    $card_id = intval($_POST['card_id']);
    $online = isset($_POST['online_transactions']) ? 1 : 0;
    $international = isset($_POST['international_transactions']) ? 1 : 0;
    $atm = isset($_POST['atm_withdrawals']) ? 1 : 0;
    $notifications = isset($_POST['transaction_notifications']) ? 1 : 0;
    
    $update_stmt = $conn->prepare("UPDATE cards SET 
        online_transactions = ?, 
        international_transactions = ?, 
        atm_withdrawals = ?,
        transaction_notifications = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("iiiii", $online, $international, $atm, $notifications, $card_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Card features updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating card features!";
    }
    $update_stmt->close();
    
    header("Location: cards.php");
    exit();
}

// Handle card deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete_card' && isset($_GET['id'])) {
    $card_id = intval($_GET['id']);
    
    // Check if card exists
    $check_stmt = $conn->prepare("SELECT id, card_number FROM cards WHERE id = ?");
    $check_stmt->bind_param("i", $card_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $card = $check_result->fetch_assoc();
        
        // Delete card limits first
        $delete_limits = $conn->prepare("DELETE FROM card_limits WHERE card_id = ?");
        $delete_limits->bind_param("i", $card_id);
        $delete_limits->execute();
        $delete_limits->close();
        
        // Delete card
        $delete_stmt = $conn->prepare("DELETE FROM cards WHERE id = ?");
        $delete_stmt->bind_param("i", $card_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Card deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting card!";
        }
        $delete_stmt->close();
    } else {
        $_SESSION['error_msg'] = "Card not found!";
    }
    
    $check_stmt->close();
    
    header("Location: cards.php");
    exit();
}

// ============================================
// HANDLE CARD TYPES MANAGEMENT ACTIONS
// ============================================

// Handle add/edit card type
if (isset($_POST['save_card_type'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $type = $_POST['type'];
    $card_network = $_POST['card_network'];
    $issuance_fee = floatval($_POST['issuance_fee']);
    $annual_fee = floatval($_POST['annual_fee']);
    $daily_limit = floatval($_POST['daily_limit']);
    $monthly_limit = floatval($_POST['monthly_limit']);
    $atl_limit = floatval($_POST['atl_limit']);
    $max_balance = floatval($_POST['max_balance']);
    $delivery_days = intval($_POST['delivery_days']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $edit_id = isset($_POST['card_type_id']) ? intval($_POST['card_type_id']) : 0;
    
    // Validate
    $errors = [];
    if (empty($name)) $errors[] = "Card type name is required";
    if ($issuance_fee < 0) $errors[] = "Issuance fee cannot be negative";
    if ($annual_fee < 0) $errors[] = "Annual fee cannot be negative";
    if ($daily_limit <= 0) $errors[] = "Daily limit must be greater than 0";
    if ($monthly_limit <= 0) $errors[] = "Monthly limit must be greater than 0";
    if ($atl_limit <= 0) $errors[] = "ATM limit must be greater than 0";
    if ($max_balance <= 0) $errors[] = "Maximum balance must be greater than 0";
    if ($delivery_days < 0) $errors[] = "Delivery days cannot be negative";
    
    // Check if name already exists (for new types or when name is changed)
    if (empty($errors)) {
        $check_name = $conn->prepare("SELECT id FROM card_types WHERE name = ? AND id != ?");
        $check_name->bind_param("si", $name, $edit_id);
        $check_name->execute();
        $check_name_result = $check_name->get_result();
        
        if ($check_name_result->num_rows > 0) {
            $errors[] = "Card type name already exists!";
        }
        $check_name->close();
    }
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing card type
            $update_stmt = $conn->prepare("UPDATE card_types SET 
                name = ?, 
                description = ?, 
                type = ?, 
                card_network = ?, 
                issuance_fee = ?, 
                annual_fee = ?, 
                daily_limit = ?, 
                monthly_limit = ?, 
                atl_limit = ?, 
                max_balance = ?, 
                delivery_days = ?, 
                is_active = ?,
                created_at = created_at
                WHERE id = ?");
            $update_stmt->bind_param("ssssddddddiii", 
                $name, $description, $type, $card_network, 
                $issuance_fee, $annual_fee, $daily_limit, $monthly_limit, 
                $atl_limit, $max_balance, $delivery_days, $is_active, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Card type updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating card type!";
            }
            $update_stmt->close();
        } else {
            // Add new card type
            $insert_stmt = $conn->prepare("INSERT INTO card_types 
                (name, description, type, card_network, issuance_fee, annual_fee, 
                daily_limit, monthly_limit, atl_limit, max_balance, delivery_days, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("ssssddddddii", 
                $name, $description, $type, $card_network, 
                $issuance_fee, $annual_fee, $daily_limit, $monthly_limit, 
                $atl_limit, $max_balance, $delivery_days, $is_active);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Card type added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding card type!";
            }
            $insert_stmt->close();
        }
        
        header("Location: cards.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
        header("Location: cards.php");
        exit();
    }
}

// Handle card type deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete_card_type' && isset($_GET['id'])) {
    $type_id = intval($_GET['id']);
    
    // Check if card type is being used
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM cards WHERE card_type_id = ?");
    $check_stmt->bind_param("i", $type_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['count'] > 0) {
        $_SESSION['error_msg'] = "Cannot delete card type! It is being used by existing cards.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM card_types WHERE id = ?");
        $delete_stmt->bind_param("i", $type_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Card type deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting card type!";
        }
        $delete_stmt->close();
    }
    
    header("Location: cards.php");
    exit();
}

// ============================================
// HANDLE CARD SETTINGS MANAGEMENT ACTIONS
// ============================================

// Handle save card settings
if (isset($_POST['save_card_settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $value = trim($value);
        
        // Check if setting exists
        $check_stmt = $conn->prepare("SELECT id FROM card_settings WHERE setting_key = ?");
        $check_stmt->bind_param("s", $key);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing setting
            $update_stmt = $conn->prepare("UPDATE card_settings SET setting_value = ? WHERE setting_key = ?");
            $update_stmt->bind_param("ss", $value, $key);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new setting
            $insert_stmt = $conn->prepare("INSERT INTO card_settings (setting_key, setting_value) VALUES (?, ?)");
            $insert_stmt->bind_param("ss", $key, $value);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        
        $check_stmt->close();
    }
    
    $_SESSION['success_msg'] = "Card settings updated successfully!";
    header("Location: cards.php");
    exit();
}

// ============================================
// GET DATA FOR DISPLAY
// ============================================

// Get filter parameters for cards
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$card_type_filter = isset($_GET['card_type']) ? $_GET['card_type'] : '';
$linked_wallet_filter = isset($_GET['linked_wallet']) ? $_GET['linked_wallet'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build WHERE clause for cards filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (c.card_number LIKE ? OR c.masked_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR ct.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND c.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($card_type_filter) && $card_type_filter != 'all') {
    $where_clause .= " AND ct.id = ?";
    $params[] = $card_type_filter;
    $types .= 'i';
}

if (!empty($linked_wallet_filter) && $linked_wallet_filter != 'all') {
    $where_clause .= " AND c.linked_wallet = ?";
    $params[] = $linked_wallet_filter;
    $types .= 's';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(c.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(c.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Get total cards count for pagination
$count_query = "SELECT COUNT(*) as total FROM cards c
                LEFT JOIN users u ON c.user_id = u.id
                LEFT JOIN card_types ct ON c.card_type_id = ct.id
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_cards = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination for cards
$limit = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_cards / $limit);
$offset = ($page - 1) * $limit;

// Get cards with user and type details
$query = "SELECT c.*, 
          u.first_name, u.last_name, u.email, u.username, u.status as user_status,
          ct.name as card_type_name, ct.type as card_type, ct.card_network,
          ca.status as application_status,
          DATEDIFF(c.expiry_date, CURDATE()) as days_until_expiry,
          (c.current_daily_spent / c.daily_spending_limit * 100) as daily_usage_percent,
          (c.current_monthly_spent / c.monthly_spending_limit * 100) as monthly_usage_percent,
          (c.current_daily_atm / c.atm_withdrawal_limit * 100) as atm_usage_percent,
          CASE 
            WHEN c.status = 'active' THEN 1
            WHEN c.status = 'suspended' THEN 2
            WHEN c.status = 'blocked' THEN 3
            WHEN c.status = 'expired' THEN 4
            WHEN c.status = 'lost' THEN 5
            WHEN c.status = 'stolen' THEN 6
            ELSE 7
          END as status_order
          FROM cards c
          LEFT JOIN users u ON c.user_id = u.id
          LEFT JOIN card_types ct ON c.card_type_id = ct.id
          LEFT JOIN card_applications ca ON c.card_application_id = ca.id
          $where_clause 
          ORDER BY status_order, c.created_at DESC 
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$cards = [];
while ($row = $result->fetch_assoc()) {
    $cards[] = $row;
}
$stmt->close();

// Get total statistics for cards
$stats_query = "SELECT 
    COUNT(*) as total_cards,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_cards,
    SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_cards,
    SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked_cards,
    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_cards,
    SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost_cards,
    SUM(CASE WHEN status = 'stolen' THEN 1 ELSE 0 END) as stolen_cards,
    AVG(daily_spending_limit) as avg_daily_limit,
    AVG(monthly_spending_limit) as avg_monthly_limit,
    AVG(atm_withdrawal_limit) as avg_atm_limit,
    SUM(current_daily_spent) as total_daily_spent,
    SUM(current_monthly_spent) as total_monthly_spent,
    SUM(current_daily_atm) as total_daily_atm
    FROM cards";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get card status counts for chart data
$status_counts_query = "SELECT 
    status, 
    COUNT(*) as count 
    FROM cards 
    GROUP BY status 
    ORDER BY count DESC";
$status_counts_result = $conn->query($status_counts_query);
$status_counts = [];
while ($row = $status_counts_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}

// Get card types for filter dropdown
$types_result = $conn->query("SELECT id, name FROM card_types WHERE is_active = 1 ORDER BY name");
$card_types = [];
while ($row = $types_result->fetch_assoc()) {
    $card_types[] = $row;
}

// ============================================
// GET CARD TYPES DATA
// ============================================

// Get all card types for management
$card_types_query = "SELECT * FROM card_types ORDER BY created_at DESC";
$card_types_result = $conn->query($card_types_query);
$all_card_types = [];
while ($row = $card_types_result->fetch_assoc()) {
    $all_card_types[] = $row;
}

// Get card type for editing if action is edit
$edit_card_type = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit_card_type' && isset($_GET['id'])) {
    $type_id = intval($_GET['id']);
    $edit_stmt = $conn->prepare("SELECT * FROM card_types WHERE id = ?");
    $edit_stmt->bind_param("i", $type_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_card_type = $edit_result->fetch_assoc();
    $edit_stmt->close();
}

// ============================================
// GET CARD SETTINGS DATA
// ============================================

// Get card settings
$settings_query = "SELECT * FROM card_settings ORDER BY setting_key";
$settings_result = $conn->query($settings_query);
$card_settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $card_settings[$row['setting_key']] = $row;
}

// Default settings if not exist
$default_settings = [
    'daily_spending_limit_default' => '1000.00',
    'monthly_spending_limit_default' => '10000.00',
    'atm_withdrawal_limit_default' => '500.00',
    'card_expiry_years' => '3',
    'max_cards_per_user' => '5',
    'card_activation_fee' => '10.00',
    'card_replacement_fee' => '25.00',
    'international_transaction_fee' => '3.00',
    'atm_withdrawal_fee' => '2.50',
    'inactive_card_days' => '180',
    'auto_suspend_on_fraud' => '1',
    'require_pin_for_transactions' => '1',
    'enable_3d_secure' => '1',
    'transaction_timeout_minutes' => '30',
    'max_daily_transactions' => '10',
    'max_monthly_transactions' => '100'
];

// Merge with existing settings
foreach ($default_settings as $key => $value) {
    if (!isset($card_settings[$key])) {
        $card_settings[$key] = [
            'setting_key' => $key,
            'setting_value' => $value,
            'description' => ''
        ];
    }
}

// ============================================
// GET CARD LIMITS DATA (from card_limits table)
// ============================================

// Get card limits for display
$limits_query = "SELECT cl.*, c.card_number, c.masked_number, u.first_name, u.last_name
                 FROM card_limits cl
                 LEFT JOIN cards c ON cl.card_id = c.id
                 LEFT JOIN users u ON c.user_id = u.id
                 ORDER BY cl.reset_date DESC, cl.card_id
                 LIMIT 100";
$limits_result = $conn->query($limits_query);
$card_limits = [];
while ($row = $limits_result->fetch_assoc()) {
    $card_limits[] = $row;
}

// ============================================
// STORE MESSAGES FOR DISPLAY
// ============================================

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
    <title>Cards Management System | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
 
    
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
        
        .stat-icon.cards { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.active { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.suspended { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.blocked { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .stat-icon.spent { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        .stat-icon.limits { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        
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
        
        .badge-success { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-warning { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-danger { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-info { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-secondary { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-purple { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        .badge-pink { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        
        /* Card status specific */
        .badge-active { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-suspended { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-blocked { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-expired { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-lost { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        .badge-stolen { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        
        /* Network badges */
        .badge-visa { background-color: rgba(26, 83, 255, 0.2); color: #1a53ff; }
        .badge-mastercard { background-color: rgba(255, 0, 0, 0.2); color: #ff0000; }
        .badge-amex { background-color: rgba(0, 174, 239, 0.2); color: #00aeef; }
        
        /* Type badges */
        .badge-virtual { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-physical { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-business { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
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
        
        .btn-sm-admin {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        
        .btn-danger-admin {
            background-color: rgba(255, 77, 109, 0.2);
            border: 1px solid rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
            padding: 5px 10px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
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
        
        /* Progress bars */
        .progress {
            background-color: rgba(0, 212, 255, 0.1);
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 3px;
        }
        
        .progress-bar.warning {
            background: linear-gradient(90deg, var(--warning-color), #ff6600);
        }
        
        .progress-bar.danger {
            background: linear-gradient(90deg, var(--danger-color), #ff0066);
        }
        
        /* Card display */
        .card-display {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 12px;
            padding: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .card-display::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.3;
            transform: rotate(15deg);
        }
        
        .card-display.suspended {
            background: linear-gradient(135deg, var(--warning-color), #ff6600);
        }
        
        .card-display.blocked {
            background: linear-gradient(135deg, var(--danger-color), #ff0066);
        }
        
        .card-display.expired {
            background: linear-gradient(135deg, var(--text-muted), #666699);
        }
        
        .card-display.visa {
            background: linear-gradient(135deg, #1a53ff, #002080);
        }
        
        .card-display.mastercard {
            background: linear-gradient(135deg, #ff0000, #990000);
        }
        
        .card-display.amex {
            background: linear-gradient(135deg, #00aeef, #0066cc);
        }
        
        .card-number {
            font-family: 'Courier New', monospace;
            font-size: 1.3rem;
            letter-spacing: 2px;
            margin-bottom: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .card-details {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        
        .card-chip {
            width: 40px;
            height: 30px;
            background: linear-gradient(135deg, #ffd700, #ffaa00);
            border-radius: 5px;
            position: relative;
            overflow: hidden;
        }
        
        .card-chip::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 1px;
            background: rgba(0,0,0,0.3);
            top: 50%;
            transform: translateY(-50%);
        }
        
        .card-chip::after {
            content: '';
            position: absolute;
            width: 1px;
            height: 100%;
            background: rgba(0,0,0,0.3);
            left: 50%;
            transform: translateX(-50%);
        }
        
        /* Feature badges */
        .feature-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .feature-enabled {
            background-color: rgba(0, 255, 136, 0.2);
            color: var(--success-color);
        }
        
        .feature-disabled {
            background-color: rgba(255, 77, 109, 0.2);
            color: var(--danger-color);
        }
        
        /* Chart container */
        .chart-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            height: 100%;
        }
        
        /* Tab styling */
        .nav-tabs {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .nav-tabs .nav-link {
            color: var(--text-muted);
            background-color: transparent;
            border: 1px solid transparent;
            border-radius: 8px 8px 0 0;
            padding: 12px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--text-color);
            border-color: rgba(0, 212, 255, 0.2);
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
            border-color: rgba(0, 212, 255, 0.2);
            border-bottom-color: transparent;
        }
        
        .tab-content {
            padding-top: 20px;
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
        
        /* Card type card */
        .card-type-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            height: 100%;
        }
        
        .card-type-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .card-type-card.active {
            border-color: var(--success-color);
            background-color: rgba(0, 255, 136, 0.05);
        }
        
        .card-type-card.inactive {
            opacity: 0.7;
            border-color: var(--text-muted);
        }
        
        .card-type-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .card-type-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .card-type-fees {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .fee-item {
            text-align: center;
        }
        
        .fee-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .fee-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .card-type-limits {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .limit-item {
            text-align: center;
        }
        
        .limit-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .limit-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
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
            
            .card-type-limits {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .card-number {
                font-size: 1rem;
            }
            
            .nav-tabs .nav-link {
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
        
        /* Card stats */
        .card-stat {
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            background-color: rgba(0, 212, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .card-stat-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .card-stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 5px;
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
        
        /* Limits table */
        .limits-table .progress {
            height: 8px;
            margin: 5px 0;
        }
        
        .usage-badge {
            font-size: 0.75rem;
            padding: 2px 6px;
            border-radius: 10px;
        }
        
        .usage-low { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .usage-medium { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .usage-high { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
    </style>
</head>
<body>
    <!-- Sidebar Toggle for Mobile -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <?php 
    // Update sidebar to highlight cards
    $page_title = "Cards Management System";
    include('layout/sidebar.php'); 
    ?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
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
                <h3 class="mb-0">Cards Management System</h3>
                <small class="text-muted">Manage cards, card types, settings, and limits</small>
            </div>
            <div>
                <a href="card_applications.php" class="btn btn-outline-admin me-2">
                    <i class="fas fa-file-alt me-2"></i> Applications
                </a>
                <a href="card_transactions.php" class="btn btn-outline-admin">
                    <i class="fas fa-exchange-alt me-2"></i> Transactions
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon cards">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_cards']); ?></div>
                    <div class="stat-label">Total Cards</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon active">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['active_cards']); ?></div>
                    <div class="stat-label">Active Cards</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon suspended">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['suspended_cards']); ?></div>
                    <div class="stat-label">Suspended</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon blocked">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['blocked_cards']); ?></div>
                    <div class="stat-label">Blocked Cards</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon spent">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_monthly_spent'], 2); ?></div>
                    <div class="stat-label">Monthly Spent</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon limits">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['avg_daily_limit'], 2); ?></div>
                    <div class="stat-label">Avg Daily Limit</div>
                </div>
            </div>
        </div>
        
     
        
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs" id="cardsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="cards-tab" data-bs-toggle="tab" data-bs-target="#cards" type="button" role="tab">
                    <i class="fas fa-credit-card me-2"></i> Cards Management
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="types-tab" data-bs-toggle="tab" data-bs-target="#types" type="button" role="tab">
                    <i class="fas fa-layer-group me-2"></i> Card Types
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button" role="tab">
                    <i class="fas fa-cogs me-2"></i> Card Settings
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="limits-tab" data-bs-toggle="tab" data-bs-target="#limits" type="button" role="tab">
                    <i class="fas fa-sliders-h me-2"></i> Card Limits
                </button>
            </li>
        </ul>
        
        <div class="tab-content" id="cardsTabContent">
            <!-- ============================================
                TAB 1: CARDS MANAGEMENT
            ============================================ -->
            <div class="tab-pane fade show active" id="cards" role="tabpanel">
                <!-- Filters Card -->
                <div class="table-container mb-4">
                    <form method="GET" action="cards.php" class="row g-3">
                        <input type="hidden" name="page" value="1">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" placeholder="Search card or user..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                <option value="blocked" <?php echo $status_filter == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                                <option value="expired" <?php echo $status_filter == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                <option value="lost" <?php echo $status_filter == 'lost' ? 'selected' : ''; ?>>Lost</option>
                                <option value="stolen" <?php echo $status_filter == 'stolen' ? 'selected' : ''; ?>>Stolen</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="card_type">
                                <option value="all" <?php echo $card_type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                                <?php foreach ($card_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                        <?php echo $card_type_filter == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="linked_wallet">
                                <option value="all" <?php echo $linked_wallet_filter == 'all' ? 'selected' : ''; ?>>All Wallets</option>
                                <option value="profit" <?php echo $linked_wallet_filter == 'profit' ? 'selected' : ''; ?>>Profit Only</option>
                                <option value="deposit" <?php echo $linked_wallet_filter == 'deposit' ? 'selected' : ''; ?>>Deposit Only</option>
                                <option value="both" <?php echo $linked_wallet_filter == 'both' ? 'selected' : ''; ?>>Both Wallets</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-admin w-100">
                                <i class="fas fa-filter me-2"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-1">
                            <a href="cards.php" class="btn btn-outline-admin w-100">
                                <i class="fas fa-redo"></i>
                            </a>
                        </div>
                    </form>
                    
                    <!-- Date Range Filter -->
                    <div class="row g-3 mt-2">
                        <div class="col-md-3">
                            <input type="date" class="form-control" name="date_from" placeholder="From Date" 
                                   value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-3">
                            <input type="date" class="form-control" name="date_to" placeholder="To Date" 
                                   value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-outline-admin flex-grow-1">
                                    <i class="fas fa-calendar-alt me-2"></i> Filter Date
                                </button>
                                <button type="button" class="btn btn-outline-admin" onclick="exportCards()">
                                    <i class="fas fa-download me-2"></i> Export
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cards Table -->
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-hover" id="cardsTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Card Details</th>
                                    <th>User Information</th>
                                    <th>Spending Limits</th>
                                    <th>Features</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cards)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-credit-card fa-2x mb-3 text-muted"></i>
                                        <p class="text-muted">No cards found</p>
                                        <?php if ($search || $status_filter || $card_type_filter || $linked_wallet_filter || $date_from || $date_to): ?>
                                            <a href="cards.php" class="btn btn-outline-admin mt-2">
                                                <i class="fas fa-redo me-2"></i> Clear Filters
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($cards as $index => $card): ?>
                                    <tr>
                                        <td><?php echo $offset + $index + 1; ?></td>
                                        <td>
                                            <div class="d-flex">
                                                <div class="card-display <?php echo $card['status'] . ' ' . $card['card_network']; ?> me-3" style="min-width: 200px;">
                                                    <div>
                                                        <div class="small"><?php echo htmlspecialchars($card['card_type_name']); ?></div>
                                                        <div class="card-number"><?php echo htmlspecialchars($card['masked_number']); ?></div>
                                                    </div>
                                                    <div class="card-details">
                                                        <div>
                                                            <div class="small">Expires</div>
                                                            <div class="small fw-bold"><?php echo date('m/y', strtotime($card['expiry_date'])); ?></div>
                                                        </div>
                                                        <div class="card-chip"></div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div class="small text-muted mb-1">Full Number</div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($card['card_number']); ?></div>
                                                    <div class="small text-muted mt-2">
                                                        <div>CVV: ***</div>
                                                        <div>Issued: <?php echo date('M d, Y', strtotime($card['issued_date'])); ?></div>
                                                        <?php if ($card['days_until_expiry'] < 30 && $card['status'] == 'active'): ?>
                                                            <div class="text-danger">
                                                                <i class="fas fa-exclamation-triangle"></i> 
                                                                Expires in <?php echo $card['days_until_expiry']; ?> days
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($card['user_id'] && !empty($card['first_name'])): ?>
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="user-avatar me-2">
                                                    <?php echo strtoupper(substr($card['first_name'], 0, 1) . substr($card['last_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="small fw-bold"><?php echo htmlspecialchars($card['first_name'] . ' ' . $card['last_name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($card['email']); ?></small>
                                                </div>
                                            </div>
                                            <div class="small">
                                                <div class="text-muted">Linked Wallet:</div>
                                                <div class="fw-bold"><?php echo ucfirst($card['linked_wallet']); ?></div>
                                                <div class="text-muted mt-1">Last Used:</div>
                                                <div><?php echo $card['last_used'] ? date('M d, Y H:i', strtotime($card['last_used'])) : 'Never'; ?></div>
                                            </div>
                                            <?php else: ?>
                                            <span class="text-muted">User Deleted</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <!-- Daily Limit -->
                                                <div class="mb-2">
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <span>Daily: $<?php echo number_format($card['current_daily_spent'], 2); ?> / $<?php echo number_format($card['daily_spending_limit'], 2); ?></span>
                                                        <span><?php echo number_format($card['daily_usage_percent'], 1); ?>%</span>
                                                    </div>
                                                    <div class="progress">
                                                        <div class="progress-bar <?php echo $card['daily_usage_percent'] > 80 ? 'danger' : ($card['daily_usage_percent'] > 50 ? 'warning' : ''); ?>" 
                                                             style="width: <?php echo min($card['daily_usage_percent'], 100); ?>%"></div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Monthly Limit -->
                                                <div class="mb-2">
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <span>Monthly: $<?php echo number_format($card['current_monthly_spent'], 2); ?> / $<?php echo number_format($card['monthly_spending_limit'], 2); ?></span>
                                                        <span><?php echo number_format($card['monthly_usage_percent'], 1); ?>%</span>
                                                    </div>
                                                    <div class="progress">
                                                        <div class="progress-bar <?php echo $card['monthly_usage_percent'] > 80 ? 'danger' : ($card['monthly_usage_percent'] > 50 ? 'warning' : ''); ?>" 
                                                             style="width: <?php echo min($card['monthly_usage_percent'], 100); ?>%"></div>
                                                    </div>
                                                </div>
                                                
                                                <!-- ATM Limit -->
                                                <div>
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <span>ATM Daily: $<?php echo number_format($card['current_daily_atm'], 2); ?> / $<?php echo number_format($card['atm_withdrawal_limit'], 2); ?></span>
                                                        <span><?php echo number_format($card['atm_usage_percent'], 1); ?>%</span>
                                                    </div>
                                                    <div class="progress">
                                                        <div class="progress-bar <?php echo $card['atm_usage_percent'] > 80 ? 'danger' : ($card['atm_usage_percent'] > 50 ? 'warning' : ''); ?>" 
                                                             style="width: <?php echo min($card['atm_usage_percent'], 100); ?>%"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 mb-2">
                                                <span class="feature-badge <?php echo $card['online_transactions'] ? 'feature-enabled' : 'feature-disabled'; ?>">
                                                    <i class="fas fa-<?php echo $card['online_transactions'] ? 'check' : 'times'; ?>"></i>
                                                    Online
                                                </span>
                                                <span class="feature-badge <?php echo $card['international_transactions'] ? 'feature-enabled' : 'feature-disabled'; ?>">
                                                    <i class="fas fa-<?php echo $card['international_transactions'] ? 'check' : 'times'; ?>"></i>
                                                    International
                                                </span>
                                                <span class="feature-badge <?php echo $card['atm_withdrawals'] ? 'feature-enabled' : 'feature-disabled'; ?>">
                                                    <i class="fas fa-<?php echo $card['atm_withdrawals'] ? 'check' : 'times'; ?>"></i>
                                                    ATM
                                                </span>
                                                <span class="feature-badge <?php echo $card['transaction_notifications'] ? 'feature-enabled' : 'feature-disabled'; ?>">
                                                    <i class="fas fa-<?php echo $card['transaction_notifications'] ? 'check' : 'times'; ?>"></i>
                                                    Notifications
                                                </span>
                                            </div>
                                            <div class="small text-muted">
                                                <div>Card Design: <?php echo htmlspecialchars($card['card_design']); ?></div>
                                                <div>Updated: <?php echo date('M d, Y', strtotime($card['updated_at'])); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $card['status']; ?>">
                                                <?php echo ucfirst($card['status']); ?>
                                            </span>
                                            <?php if ($card['status'] == 'active' && $card['days_until_expiry'] < 30): ?>
                                            <div class="small text-danger mt-1">
                                                <i class="fas fa-clock"></i> Expiring Soon
                                            </div>
                                            <?php endif; ?>
                                            <?php if ($card['status'] == 'suspended' && $card['suspended_date']): ?>
                                            <div class="small text-muted mt-1">
                                                Since: <?php echo date('M d, Y', strtotime($card['suspended_date'])); ?>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-2">
                                                <button class="btn btn-sm btn-outline-admin" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#statusModal<?php echo $card['id']; ?>">
                                                    <i class="fas fa-cog me-1"></i> Status
                                                </button>
                                                
                                                <button class="btn btn-sm btn-outline-admin" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#limitsModal<?php echo $card['id']; ?>">
                                                    <i class="fas fa-sliders-h me-1"></i> Limits
                                                </button>
                                                
                                                <button class="btn btn-sm btn-outline-admin" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#featuresModal<?php echo $card['id']; ?>">
                                                    <i class="fas fa-tools me-1"></i> Features
                                                </button>
                                                
                                                <button class="btn btn-sm btn-danger-admin" 
                                                        onclick="confirmDelete(<?php echo $card['id']; ?>, 'Card <?php echo htmlspecialchars($card['masked_number']); ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Status Change Modal -->
                                    <div class="modal fade" id="statusModal<?php echo $card['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Change Card Status</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="cards.php">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                                        <input type="hidden" name="old_status" value="<?php echo $card['status']; ?>">
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Current Status</label>
                                                            <div class="fw-bold">
                                                                <span class="badge badge-<?php echo $card['status']; ?>">
                                                                    <?php echo ucfirst($card['status']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">New Status</label>
                                                            <select class="form-select" name="status" required>
                                                                <option value="active" <?php echo $card['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                                <option value="suspended" <?php echo $card['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                                <option value="blocked" <?php echo $card['status'] == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                                                                <option value="expired" <?php echo $card['status'] == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                                                <option value="lost" <?php echo $card['status'] == 'lost' ? 'selected' : ''; ?>>Lost</option>
                                                                <option value="stolen" <?php echo $card['status'] == 'stolen' ? 'selected' : ''; ?>>Stolen</option>
                                                            </select>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason (Optional)</label>
                                                            <textarea class="form-control" name="status_reason" rows="3" 
                                                                      placeholder="Reason for status change..."></textarea>
                                                        </div>
                                                        
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle me-2"></i>
                                                            <small>Status changes will be logged and may affect card functionality.</small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="change_card_status" class="btn btn-admin">Update Status</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Limits Update Modal -->
                                    <div class="modal fade" id="limitsModal<?php echo $card['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Update Card Limits</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="cards.php">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Daily Spending Limit ($)</label>
                                                                <input type="number" class="form-control" name="daily_limit" 
                                                                       value="<?php echo $card['daily_spending_limit']; ?>" step="0.01" min="0" required>
                                                                <div class="form-text">Current: $<?php echo number_format($card['current_daily_spent'], 2); ?> spent</div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Monthly Spending Limit ($)</label>
                                                                <input type="number" class="form-control" name="monthly_limit" 
                                                                       value="<?php echo $card['monthly_spending_limit']; ?>" step="0.01" min="0" required>
                                                                <div class="form-text">Current: $<?php echo number_format($card['current_monthly_spent'], 2); ?> spent</div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Daily ATM Withdrawal Limit ($)</label>
                                                            <input type="number" class="form-control" name="atm_limit" 
                                                                   value="<?php echo $card['atm_withdrawal_limit']; ?>" step="0.01" min="0" required>
                                                            <div class="form-text">Current: $<?php echo number_format($card['current_daily_atm'], 2); ?> withdrawn</div>
                                                        </div>
                                                        
                                                        <div class="alert alert-warning">
                                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                                            <small>Note: These limits apply from the next transaction cycle.</small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_card_limits" class="btn btn-admin">Update Limits</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Features Toggle Modal -->
                                    <div class="modal fade" id="featuresModal<?php echo $card['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Manage Card Features</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="cards.php">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                                        
                                                        <div class="mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" name="online_transactions" 
                                                                       id="online<?php echo $card['id']; ?>" <?php echo $card['online_transactions'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="online<?php echo $card['id']; ?>">
                                                                    Online Transactions
                                                                </label>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" name="international_transactions" 
                                                                       id="international<?php echo $card['id']; ?>" <?php echo $card['international_transactions'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="international<?php echo $card['id']; ?>">
                                                                    International Transactions
                                                                </label>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" name="atm_withdrawals" 
                                                                       id="atm<?php echo $card['id']; ?>" <?php echo $card['atm_withdrawals'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="atm<?php echo $card['id']; ?>">
                                                                    ATM Withdrawals
                                                                </label>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" name="transaction_notifications" 
                                                                       id="notifications<?php echo $card['id']; ?>" <?php echo $card['transaction_notifications'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="notifications<?php echo $card['id']; ?>">
                                                                    Transaction Notifications
                                                                </label>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle me-2"></i>
                                                            <small>Changes take effect immediately for new transactions.</small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="toggle_card_features" class="btn btn-admin">Update Features</button>
                                                        <button type="submit" name="reset_counters" class="btn btn-outline-admin" 
                                                                onclick="return confirm('Reset all spending counters to zero?')">
                                                            Reset Counters
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&linked_wallet=<?php echo $linked_wallet_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&linked_wallet=<?php echo $linked_wallet_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><?php echo $i; ?></a>
                                </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&linked_wallet=<?php echo $linked_wallet_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                    
                    <!-- Summary -->
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                        <div class="text-muted">
                            Showing <?php echo count($cards); ?> of <?php echo $total_cards; ?> cards
                        </div>
                        <div class="text-muted">
                            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- ============================================
                TAB 2: CARD TYPES MANAGEMENT
            ============================================ -->
            <div class="tab-pane fade" id="types" role="tabpanel">
                <!-- Add New Card Type Button -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5>Card Types Management</h5>
                    <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addCardTypeModal">
                        <i class="fas fa-plus-circle me-2"></i> Add New Card Type
                    </button>
                </div>
                
                <!-- Card Types Grid -->
                <div class="row">
                    <?php if (empty($all_card_types)): ?>
                    <div class="col-12">
                        <div class="table-container text-center py-5">
                            <i class="fas fa-layer-group fa-3x mb-3 text-muted"></i>
                            <h5 class="text-muted">No card types found</h5>
                            <p class="text-muted">Create your first card type to get started</p>
                            <button class="btn btn-admin mt-3" data-bs-toggle="modal" data-bs-target="#addCardTypeModal">
                                <i class="fas fa-plus-circle me-2"></i> Create Card Type
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                        <?php foreach ($all_card_types as $type): ?>
                        <div class="col-xl-4 col-lg-6 col-md-6">
                            <div class="card-type-card <?php echo $type['is_active'] ? 'active' : 'inactive'; ?>">
                                <div class="card-type-header">
                                    <div>
                                        <div class="card-type-title"><?php echo htmlspecialchars($type['name']); ?></div>
                                        <div class="d-flex gap-2">
                                            <span class="badge badge-<?php echo $type['type']; ?>">
                                                <?php echo ucfirst($type['type']); ?>
                                            </span>
                                            <span class="badge badge-<?php echo $type['card_network']; ?>">
                                                <?php echo ucfirst($type['card_network']); ?>
                                            </span>
                                            <span class="badge badge-<?php echo $type['is_active'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $type['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($type['description'])): ?>
                                <div class="mb-3">
                                    <div class="text-muted small"><?php echo htmlspecialchars($type['description']); ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="card-type-fees">
                                    <div class="fee-item">
                                        <div class="fee-value">$<?php echo number_format($type['issuance_fee'], 2); ?></div>
                                        <div class="fee-label">Issuance Fee</div>
                                    </div>
                                    <div class="fee-item">
                                        <div class="fee-value">$<?php echo number_format($type['annual_fee'], 2); ?></div>
                                        <div class="fee-label">Annual Fee</div>
                                    </div>
                                    <div class="fee-item">
                                        <div class="fee-value"><?php echo $type['delivery_days']; ?> days</div>
                                        <div class="fee-label">Delivery</div>
                                    </div>
                                </div>
                                
                                <div class="card-type-limits">
                                    <div class="limit-item">
                                        <div class="limit-value">$<?php echo number_format($type['daily_limit'], 2); ?></div>
                                        <div class="limit-label">Daily Limit</div>
                                    </div>
                                    <div class="limit-item">
                                        <div class="limit-value">$<?php echo number_format($type['monthly_limit'], 2); ?></div>
                                        <div class="limit-label">Monthly Limit</div>
                                    </div>
                                    <div class="limit-item">
                                        <div class="limit-value">$<?php echo number_format($type['atl_limit'], 2); ?></div>
                                        <div class="limit-label">ATM Limit</div>
                                    </div>
                                    <div class="limit-item">
                                        <div class="limit-value">$<?php echo number_format($type['max_balance'], 2); ?></div>
                                        <div class="limit-label">Max Balance</div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2 mt-3">
                                    <button class="btn btn-sm btn-outline-admin flex-grow-1" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCardTypeModal<?php echo $type['id']; ?>">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                    
                                    <button class="btn btn-sm btn-danger-admin" 
                                            onclick="confirmDeleteType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name']); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Edit Card Type Modal -->
                            <div class="modal fade" id="editCardTypeModal<?php echo $type['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Card Type</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="cards.php">
                                            <div class="modal-body">
                                                <input type="hidden" name="card_type_id" value="<?php echo $type['id']; ?>">
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Card Type Name *</label>
                                                        <input type="text" class="form-control" name="name" 
                                                               value="<?php echo htmlspecialchars($type['name']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Card Network</label>
                                                        <select class="form-select" name="card_network">
                                                            <option value="visa" <?php echo $type['card_network'] == 'visa' ? 'selected' : ''; ?>>Visa</option>
                                                            <option value="mastercard" <?php echo $type['card_network'] == 'mastercard' ? 'selected' : ''; ?>>Mastercard</option>
                                                            <option value="amex" <?php echo $type['card_network'] == 'amex' ? 'selected' : ''; ?>>American Express</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Card Type</label>
                                                        <select class="form-select" name="type">
                                                            <option value="virtual" <?php echo $type['type'] == 'virtual' ? 'selected' : ''; ?>>Virtual Card</option>
                                                            <option value="physical" <?php echo $type['type'] == 'physical' ? 'selected' : ''; ?>>Physical Card</option>
                                                            <option value="business" <?php echo $type['type'] == 'business' ? 'selected' : ''; ?>>Business Card</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Delivery Days</label>
                                                        <input type="number" class="form-control" name="delivery_days" 
                                                               value="<?php echo $type['delivery_days']; ?>" min="0" max="30">
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Issuance Fee ($)</label>
                                                        <input type="number" class="form-control" name="issuance_fee" 
                                                               value="<?php echo $type['issuance_fee']; ?>" step="0.01" min="0">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Annual Fee ($)</label>
                                                        <input type="number" class="form-control" name="annual_fee" 
                                                               value="<?php echo $type['annual_fee']; ?>" step="0.01" min="0">
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Daily Limit ($) *</label>
                                                        <input type="number" class="form-control" name="daily_limit" 
                                                               value="<?php echo $type['daily_limit']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Monthly Limit ($) *</label>
                                                        <input type="number" class="form-control" name="monthly_limit" 
                                                               value="<?php echo $type['monthly_limit']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">ATM Limit ($) *</label>
                                                        <input type="number" class="form-control" name="atl_limit" 
                                                               value="<?php echo $type['atl_limit']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Maximum Balance ($) *</label>
                                                        <input type="number" class="form-control" name="max_balance" 
                                                               value="<?php echo $type['max_balance']; ?>" step="0.01" min="0" required>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Description</label>
                                                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($type['description']); ?></textarea>
                                                </div>
                                                <div class="mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActiveType<?php echo $type['id']; ?>"
                                                               <?php echo $type['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="isActiveType<?php echo $type['id']; ?>">
                                                            Active Card Type
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="save_card_type" class="btn btn-admin">Update Card Type</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- ============================================
                TAB 3: CARD SETTINGS MANAGEMENT
            ============================================ -->
            <div class="tab-pane fade" id="settings" role="tabpanel">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5>Card System Settings</h5>
                        <button type="submit" form="settingsForm" class="btn btn-admin">
                            <i class="fas fa-save me-2"></i> Save All Settings
                        </button>
                    </div>
                    
                    <form method="POST" action="cards.php" id="settingsForm">
                        <input type="hidden" name="save_card_settings" value="1">
                        
                        <div class="table-responsive">
                            <table class="table settings-table">
                                <thead>
                                    <tr>
                                        <th width="30%">Setting</th>
                                        <th width="60%">Value</th>
                                        <th width="10%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Default Limits -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Default Daily Spending Limit</div>
                                            <small class="text-muted">Default daily spending limit for new cards</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[daily_spending_limit_default]" 
                                                   value="<?php echo htmlspecialchars($card_settings['daily_spending_limit_default']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('daily_spending_limit_default', '1000.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Default Monthly Spending Limit</div>
                                            <small class="text-muted">Default monthly spending limit for new cards</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[monthly_spending_limit_default]" 
                                                   value="<?php echo htmlspecialchars($card_settings['monthly_spending_limit_default']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('monthly_spending_limit_default', '10000.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Default ATM Withdrawal Limit</div>
                                            <small class="text-muted">Default daily ATM withdrawal limit for new cards</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[atm_withdrawal_limit_default]" 
                                                   value="<?php echo htmlspecialchars($card_settings['atm_withdrawal_limit_default']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('atm_withdrawal_limit_default', '500.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Card Expiry -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Card Expiry Years</div>
                                            <small class="text-muted">Number of years before card expires</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[card_expiry_years]" 
                                                   value="<?php echo htmlspecialchars($card_settings['card_expiry_years']['setting_value']); ?>" 
                                                   min="1" max="10" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('card_expiry_years', '3')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Limits -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Max Cards Per User</div>
                                            <small class="text-muted">Maximum number of cards a user can have</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[max_cards_per_user]" 
                                                   value="<?php echo htmlspecialchars($card_settings['max_cards_per_user']['setting_value']); ?>" 
                                                   min="1" max="20" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('max_cards_per_user', '5')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Fees -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Card Activation Fee</div>
                                            <small class="text-muted">Fee for activating a new card</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[card_activation_fee]" 
                                                   value="<?php echo htmlspecialchars($card_settings['card_activation_fee']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('card_activation_fee', '10.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Card Replacement Fee</div>
                                            <small class="text-muted">Fee for replacing a lost/stolen card</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[card_replacement_fee]" 
                                                   value="<?php echo htmlspecialchars($card_settings['card_replacement_fee']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('card_replacement_fee', '25.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">International Transaction Fee (%)</div>
                                            <small class="text-muted">Fee percentage for international transactions</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[international_transaction_fee]" 
                                                   value="<?php echo htmlspecialchars($card_settings['international_transaction_fee']['setting_value']); ?>" 
                                                   step="0.01" min="0" max="10" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('international_transaction_fee', '3.00')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">ATM Withdrawal Fee</div>
                                            <small class="text-muted">Flat fee for ATM withdrawals</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[atm_withdrawal_fee]" 
                                                   value="<?php echo htmlspecialchars($card_settings['atm_withdrawal_fee']['setting_value']); ?>" 
                                                   step="0.01" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('atm_withdrawal_fee', '2.50')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Security Settings -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Inactive Card Days</div>
                                            <small class="text-muted">Days of inactivity before card is suspended</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[inactive_card_days]" 
                                                   value="<?php echo htmlspecialchars($card_settings['inactive_card_days']['setting_value']); ?>" 
                                                   min="0" max="365" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('inactive_card_days', '180')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Auto Suspend on Fraud</div>
                                            <small class="text-muted">Automatically suspend card on fraud detection</small>
                                        </td>
                                        <td>
                                            <select class="form-select" name="settings[auto_suspend_on_fraud]">
                                                <option value="1" <?php echo $card_settings['auto_suspend_on_fraud']['setting_value'] == '1' ? 'selected' : ''; ?>>Enabled</option>
                                                <option value="0" <?php echo $card_settings['auto_suspend_on_fraud']['setting_value'] == '0' ? 'selected' : ''; ?>>Disabled</option>
                                            </select>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('auto_suspend_on_fraud', '1')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Require PIN for Transactions</div>
                                            <small class="text-muted">Require PIN for card transactions</small>
                                        </td>
                                        <td>
                                            <select class="form-select" name="settings[require_pin_for_transactions]">
                                                <option value="1" <?php echo $card_settings['require_pin_for_transactions']['setting_value'] == '1' ? 'selected' : ''; ?>>Enabled</option>
                                                <option value="0" <?php echo $card_settings['require_pin_for_transactions']['setting_value'] == '0' ? 'selected' : ''; ?>>Disabled</option>
                                            </select>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('require_pin_for_transactions', '1')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Enable 3D Secure</div>
                                            <small class="text-muted">Enable 3D Secure for online transactions</small>
                                        </td>
                                        <td>
                                            <select class="form-select" name="settings[enable_3d_secure]">
                                                <option value="1" <?php echo $card_settings['enable_3d_secure']['setting_value'] == '1' ? 'selected' : ''; ?>>Enabled</option>
                                                <option value="0" <?php echo $card_settings['enable_3d_secure']['setting_value'] == '0' ? 'selected' : ''; ?>>Disabled</option>
                                            </select>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('enable_3d_secure', '1')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Transaction Limits -->
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Transaction Timeout (Minutes)</div>
                                            <small class="text-muted">Timeout for pending transactions</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[transaction_timeout_minutes]" 
                                                   value="<?php echo htmlspecialchars($card_settings['transaction_timeout_minutes']['setting_value']); ?>" 
                                                   min="1" max="120" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('transaction_timeout_minutes', '30')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Max Daily Transactions</div>
                                            <small class="text-muted">Maximum number of transactions per day</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[max_daily_transactions]" 
                                                   value="<?php echo htmlspecialchars($card_settings['max_daily_transactions']['setting_value']); ?>" 
                                                   min="1" max="100" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('max_daily_transactions', '10')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="fw-bold">Max Monthly Transactions</div>
                                            <small class="text-muted">Maximum number of transactions per month</small>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" name="settings[max_monthly_transactions]" 
                                                   value="<?php echo htmlspecialchars($card_settings['max_monthly_transactions']['setting_value']); ?>" 
                                                   min="1" max="1000" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-admin" title="Reset to default"
                                                    onclick="resetSetting('max_monthly_transactions', '100')">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-admin">
                                <i class="fas fa-save me-2"></i> Save All Settings
                            </button>
                            <button type="button" class="btn btn-outline-admin" onclick="resetAllSettings()">
                                <i class="fas fa-redo me-2"></i> Reset All to Default
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- ============================================
                TAB 4: CARD LIMITS MANAGEMENT
            ============================================ -->
            <div class="tab-pane fade" id="limits" role="tabpanel">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5>Card Limits Tracking</h5>
                        <div class="text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            <small>This shows current usage against limits for all cards</small>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover limits-table">
                            <thead>
                                <tr>
                                    <th>Card</th>
                                    <th>Limit Type</th>
                                    <th>Limit Amount</th>
                                    <th>Used Amount</th>
                                    <th>Remaining</th>
                                    <th>Usage %</th>
                                    <th>Reset Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($card_limits)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-sliders-h fa-2x mb-3 text-muted"></i>
                                        <p class="text-muted">No card limits found</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($card_limits as $limit): ?>
                                    <?php 
                                    $remaining = $limit['limit_amount'] - $limit['used_amount'];
                                    $usage_percent = $limit['limit_amount'] > 0 ? ($limit['used_amount'] / $limit['limit_amount']) * 100 : 0;
                                    $usage_class = $usage_percent > 80 ? 'usage-high' : ($usage_percent > 50 ? 'usage-medium' : 'usage-low');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="small">
                                                <div class="fw-bold"><?php echo htmlspecialchars($limit['masked_number']); ?></div>
                                                <div class="text-muted">
                                                    <?php echo htmlspecialchars($limit['first_name'] . ' ' . $limit['last_name']); ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?php 
                                                $type_map = [
                                                    'daily_spending' => 'Daily Spending',
                                                    'monthly_spending' => 'Monthly Spending',
                                                    'daily_atm' => 'Daily ATM',
                                                    'monthly_atm' => 'Monthly ATM'
                                                ];
                                                echo $type_map[$limit['limit_type']] ?? ucfirst(str_replace('_', ' ', $limit['limit_type']));
                                                ?>
                                            </span>
                                        </td>
                                        <td class="fw-bold">$<?php echo number_format($limit['limit_amount'], 2); ?></td>
                                        <td class="text-warning">$<?php echo number_format($limit['used_amount'], 2); ?></td>
                                        <td class="text-success">$<?php echo number_format($remaining, 2); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-grow-1 me-2">
                                                    <div class="progress">
                                                        <div class="progress-bar <?php echo $usage_percent > 80 ? 'danger' : ($usage_percent > 50 ? 'warning' : ''); ?>" 
                                                             style="width: <?php echo min($usage_percent, 100); ?>%"></div>
                                                    </div>
                                                </div>
                                                <span class="usage-badge <?php echo $usage_class; ?>">
                                                    <?php echo number_format($usage_percent, 1); ?>%
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <?php echo date('M d, Y', strtotime($limit['reset_date'])); ?>
                                                <?php 
                                                $days_to_reset = ceil((strtotime($limit['reset_date']) - time()) / (60 * 60 * 24));
                                                if ($days_to_reset <= 3): 
                                                ?>
                                                    <div class="text-danger small">
                                                        Resets in <?php echo $days_to_reset; ?> day<?php echo $days_to_reset != 1 ? 's' : ''; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="alert alert-info mt-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>
                            <strong>Note:</strong> Limits are automatically reset based on their reset date. 
                            Daily limits reset every day at midnight, monthly limits reset on the 1st of each month.
                            You can manually reset limits for individual cards in the Cards Management tab.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ============================================
        MODALS
    ============================================ -->
    
    <!-- Add Card Type Modal -->
    <div class="modal fade" id="addCardTypeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Card Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="cards.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Card Type Name *</label>
                                <input type="text" class="form-control" name="name" 
                                       placeholder="e.g., Platinum Card" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Card Network</label>
                                <select class="form-select" name="card_network">
                                    <option value="visa">Visa</option>
                                    <option value="mastercard">Mastercard</option>
                                    <option value="amex">American Express</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Card Type</label>
                                <select class="form-select" name="type">
                                    <option value="virtual">Virtual Card</option>
                                    <option value="physical">Physical Card</option>
                                    <option value="business">Business Card</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Delivery Days</label>
                                <input type="number" class="form-control" name="delivery_days" 
                                       value="7" min="0" max="30">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Issuance Fee ($)</label>
                                <input type="number" class="form-control" name="issuance_fee" 
                                       value="0.00" step="0.01" min="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Annual Fee ($)</label>
                                <input type="number" class="form-control" name="annual_fee" 
                                       value="0.00" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Daily Limit ($) *</label>
                                <input type="number" class="form-control" name="daily_limit" 
                                       value="2500.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Monthly Limit ($) *</label>
                                <input type="number" class="form-control" name="monthly_limit" 
                                       value="50000.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ATM Limit ($) *</label>
                                <input type="number" class="form-control" name="atl_limit" 
                                       value="20000.00" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Maximum Balance ($) *</label>
                                <input type="number" class="form-control" name="max_balance" 
                                       value="100000.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe the card type features and benefits..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActiveNew" checked>
                                <label class="form-check-label" for="isActiveNew">
                                    Activate Card Type Immediately
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_card_type" class="btn btn-admin">Create Card Type</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

       <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });
        
        // Close sidebar when clicking overlay
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Function to confirm card deletion
        function confirmDelete(cardId, cardNumber) {
            if (confirm(`Are you sure you want to delete card "${cardNumber}"? This action cannot be undone!`)) {
                window.location.href = `cards.php?action=delete_card&id=${cardId}`;
            }
        }
        
        // Function to confirm card type deletion
        function confirmDeleteType(typeId, typeName) {
            if (confirm(`Are you sure you want to delete card type "${typeName}"? This action cannot be undone!`)) {
                window.location.href = `cards.php?action=delete_card_type&id=${typeId}`;
            }
        }
        
        // Function to export cards data
        function exportCards() {
            alert('Export functionality will generate a CSV file with all filtered cards.');
            // window.location.href = `export_cards.php?search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&linked_wallet=<?php echo $linked_wallet_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>`;
        }
        
        // Function to reset a single setting
        function resetSetting(settingName, defaultValue) {
            const input = document.querySelector(`input[name="settings[${settingName}]"]`) || 
                         document.querySelector(`select[name="settings[${settingName}]"]`);
            if (input) {
                input.value = defaultValue;
            }
        }
        
        // Function to reset all settings to default
        function resetAllSettings() {
            if (confirm('Are you sure you want to reset ALL settings to default values? This will overwrite all current settings.')) {
                const defaultValues = {
                    'daily_spending_limit_default': '1000.00',
                    'monthly_spending_limit_default': '10000.00',
                    'atm_withdrawal_limit_default': '500.00',
                    'card_expiry_years': '3',
                    'max_cards_per_user': '5',
                    'card_activation_fee': '10.00',
                    'card_replacement_fee': '25.00',
                    'international_transaction_fee': '3.00',
                    'atm_withdrawal_fee': '2.50',
                    'inactive_card_days': '180',
                    'auto_suspend_on_fraud': '1',
                    'require_pin_for_transactions': '1',
                    'enable_3d_secure': '1',
                    'transaction_timeout_minutes': '30',
                    'max_daily_transactions': '10',
                    'max_monthly_transactions': '100'
                };
                
                for (const [key, value] of Object.entries(defaultValues)) {
                    const input = document.querySelector(`input[name="settings[${key}]"]`) || 
                                 document.querySelector(`select[name="settings[${key}]"]`);
                    if (input) {
                        input.value = value;
                    }
                }
                
                alert('All settings have been reset to default values. Click "Save All Settings" to apply.');
            }
        }
        
            
            // Auto-open edit modal if editing card type
            <?php if (isset($_GET['action']) && $_GET['action'] == 'edit_card_type' && $edit_card_type): ?>
            document.addEventListener('DOMContentLoaded', function() {
                // Switch to card types tab
                const typesTab = new bootstrap.Tab(document.getElementById('types-tab'));
                typesTab.show();
                
                // Show edit modal
                setTimeout(function() {
                    const editModal = new bootstrap.Modal(document.getElementById('editCardTypeModal<?php echo $edit_card_type['id']; ?>'));
                    editModal.show();
                }, 500);
            });
            <?php endif; ?>
            
            // Auto-open add modal if there's an add action
            <?php if (isset($_GET['action']) && $_GET['action'] == 'add_card_type'): ?>
            document.addEventListener('DOMContentLoaded', function() {
                // Switch to card types tab
                const typesTab = new bootstrap.Tab(document.getElementById('types-tab'));
                typesTab.show();
                
                // Show add modal
                setTimeout(function() {
                    const addModal = new bootstrap.Modal(document.getElementById('addCardTypeModal'));
                    addModal.show();
                }, 500);
            });
            <?php endif; ?>
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Quick status change function
        function quickStatusChange(cardId, newStatus) {
            if (confirm(`Change card status to ${newStatus}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'cards.php';
                
                const cardIdInput = document.createElement('input');
                cardIdInput.type = 'hidden';
                cardIdInput.name = 'card_id';
                cardIdInput.value = cardId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = newStatus;
                
                const oldStatusInput = document.createElement('input');
                oldStatusInput.type = 'hidden';
                oldStatusInput.name = 'old_status';
                oldStatusInput.value = document.querySelector(`#card-${cardId}-status`).textContent.trim().toLowerCase();
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'change_card_status';
                actionInput.value = '1';
                
                form.appendChild(cardIdInput);
                form.appendChild(statusInput);
                form.appendChild(oldStatusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // View card details function
        function viewCardDetails(cardId) {
            // This would typically open a modal with detailed card information
            alert('Detailed card view would open here for card ID: ' + cardId);
        }
        
        // Tab functionality - remember active tab
        document.addEventListener('DOMContentLoaded', function() {
            const tabEl = document.querySelector('button[data-bs-target="#cards"]');
            if (tabEl) {
                tabEl.addEventListener('shown.bs.tab', function (event) {
                    localStorage.setItem('activeTab', event.target.getAttribute('data-bs-target'));
                });
            }
            
            const activeTab = localStorage.getItem('activeTab');
            if (activeTab) {
                const tabTrigger = document.querySelector(`[data-bs-target="${activeTab}"]`);
                if (tabTrigger) {
                    bootstrap.Tab.getInstance(tabTrigger).show();
                }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>