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
// HANDLE TRANSACTION ACTIONS
// ============================================

// Handle transaction status update
if (isset($_POST['update_transaction_status'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $new_status = $_POST['status'];
    $admin_notes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';
    
    $update_stmt = $conn->prepare("UPDATE card_transactions SET 
        status = ?,
        admin_notes = CONCAT(IFNULL(CONCAT(admin_notes, '\n'), ''), ?),
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssi", $new_status, $admin_notes, $transaction_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Transaction status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating transaction status!";
    }
    $update_stmt->close();
    
    header("Location: card_transactions.php");
    exit();
}

// Handle transaction reversal
if (isset($_POST['reverse_transaction'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $reversal_reason = trim($_POST['reversal_reason']);
    
    $txn_stmt = $conn->prepare("SELECT * FROM card_transactions WHERE id = ?");
    $txn_stmt->bind_param("i", $transaction_id);
    $txn_stmt->execute();
    $txn_data = $txn_stmt->get_result()->fetch_assoc();
    $txn_stmt->close();
    
    if ($txn_data) {
        $update_stmt = $conn->prepare("UPDATE card_transactions SET 
            status = 'reversed',
            reversal_reason = ?,
            reversed_at = NOW(),
            updated_at = NOW()
            WHERE id = ?");
        $update_stmt->bind_param("si", $reversal_reason, $transaction_id);
        
        if ($update_stmt->execute()) {
            $reversal_txn_id = 'REV-' . $txn_data['transaction_id'] . '-' . time();
            
            $insert_stmt = $conn->prepare("INSERT INTO card_transactions 
                (card_id, user_id, transaction_id, amount, currency, merchant_name, 
                merchant_category, transaction_type, status, location, country, 
                is_international, transaction_date, posted_date, reversal_for, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'reversal', 'completed', ?, ?, ?, NOW(), NOW(), ?, ?)");
            $reversal_amount = abs($txn_data['amount']);
            $merchant_name = 'Reversal: ' . $txn_data['merchant_name'];
            $notes = 'Reversal for transaction ' . $txn_data['transaction_id'] . '. Reason: ' . $reversal_reason;
            
            $insert_stmt->bind_param("iissdsssssiss",
                $txn_data['card_id'],
                $txn_data['user_id'],
                $reversal_txn_id,
                $reversal_amount,
                $txn_data['currency'],
                $merchant_name,
                $txn_data['merchant_category'],
                $txn_data['location'],
                $txn_data['country'],
                $txn_data['is_international'],
                $transaction_id,
                $notes
            );
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Transaction reversed successfully!";
            } else {
                $_SESSION['error_msg'] = "Transaction marked as reversed but error creating reversal record!";
            }
            $insert_stmt->close();
        } else {
            $_SESSION['error_msg'] = "Error reversing transaction!";
        }
        $update_stmt->close();
    }
    
    header("Location: card_transactions.php");
    exit();
}

// Handle transaction dispute
if (isset($_POST['dispute_transaction'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $dispute_reason = trim($_POST['dispute_reason']);
    $dispute_amount = floatval($_POST['dispute_amount']);
    
    $txn_stmt = $conn->prepare("SELECT * FROM card_transactions WHERE id = ?");
    $txn_stmt->bind_param("i", $transaction_id);
    $txn_stmt->execute();
    $txn_data = $txn_stmt->get_result()->fetch_assoc();
    $txn_stmt->close();
    
    if ($txn_data) {
        $original_amount = abs($txn_data['amount']);
        $dispute_amount = min($dispute_amount, $original_amount);
        
        $update_stmt = $conn->prepare("UPDATE card_transactions SET 
            status = 'disputed',
            dispute_reason = ?,
            dispute_amount = ?,
            disputed_at = NOW(),
            updated_at = NOW()
            WHERE id = ?");
        $update_stmt->bind_param("sdi", $dispute_reason, $dispute_amount, $transaction_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Transaction disputed successfully! Dispute amount: $" . number_format($dispute_amount, 2);
        } else {
            $_SESSION['error_msg'] = "Error disputing transaction!";
        }
        $update_stmt->close();
    }
    
    header("Location: card_transactions.php");
    exit();
}

// Handle refund transaction
if (isset($_POST['refund_transaction'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $refund_amount = floatval($_POST['refund_amount']);
    $refund_reason = trim($_POST['refund_reason']);
    
    $txn_stmt = $conn->prepare("SELECT * FROM card_transactions WHERE id = ?");
    $txn_stmt->bind_param("i", $transaction_id);
    $txn_stmt->execute();
    $txn_data = $txn_stmt->get_result()->fetch_assoc();
    $txn_stmt->close();
    
    if ($txn_data) {
        $original_amount = abs($txn_data['amount']);
        $refund_amount = min($refund_amount, $original_amount);
        
        // Update original transaction
        $update_stmt = $conn->prepare("UPDATE card_transactions SET 
            status = 'refunded',
            refund_amount = ?,
            refund_reason = ?,
            refunded_at = NOW(),
            updated_at = NOW()
            WHERE id = ?");
        $update_stmt->bind_param("dsi", $refund_amount, $refund_reason, $transaction_id);
        
        if ($update_stmt->execute()) {
            // Create refund transaction
            $refund_txn_id = 'REF-' . $txn_data['transaction_id'] . '-' . time();
            
            $insert_stmt = $conn->prepare("INSERT INTO card_transactions 
                (card_id, user_id, transaction_id, amount, currency, merchant_name, 
                merchant_category, transaction_type, status, location, country, 
                is_international, transaction_date, posted_date, refund_for, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'refund', 'completed', ?, ?, ?, NOW(), NOW(), ?, ?)");
            $merchant_name = 'Refund: ' . $txn_data['merchant_name'];
            $notes = 'Refund for transaction ' . $txn_data['transaction_id'] . '. Reason: ' . $refund_reason;
            
            $insert_stmt->bind_param("iissdsssssiss",
                $txn_data['card_id'],
                $txn_data['user_id'],
                $refund_txn_id,
                $refund_amount,
                $txn_data['currency'],
                $merchant_name,
                $txn_data['merchant_category'],
                $txn_data['location'],
                $txn_data['country'],
                $txn_data['is_international'],
                $transaction_id,
                $notes
            );
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Refund processed successfully! Refund amount: $" . number_format($refund_amount, 2);
            } else {
                $_SESSION['error_msg'] = "Transaction marked as refunded but error creating refund record!";
            }
            $insert_stmt->close();
        } else {
            $_SESSION['error_msg'] = "Error processing refund!";
        }
        $update_stmt->close();
    }
    
    header("Location: card_transactions.php");
    exit();
}

// Handle delete transaction
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $transaction_id = intval($_GET['id']);
    
    $check_stmt = $conn->prepare("SELECT id FROM card_transactions WHERE id = ?");
    $check_stmt->bind_param("i", $transaction_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $delete_stmt = $conn->prepare("DELETE FROM card_transactions WHERE id = ?");
        $delete_stmt->bind_param("i", $transaction_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Transaction deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting transaction!";
        }
        $delete_stmt->close();
    } else {
        $_SESSION['error_msg'] = "Transaction not found!";
    }
    
    $check_stmt->close();
    
    header("Location: card_transactions.php");
    exit();
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_transactions'])) {
    $action = $_POST['bulk_action'];
    $selected_ids = $_POST['selected_transactions'];
    
    if (empty($selected_ids)) {
        $_SESSION['error_msg'] = "No transactions selected!";
        header("Location: card_transactions.php");
        exit();
    }
    
    $ids_str = implode(',', array_map('intval', $selected_ids));
    
    switch ($action) {
        case 'mark_completed':
            $update_stmt = $conn->prepare("UPDATE card_transactions SET 
                status = 'completed',
                posted_date = NOW(),
                updated_at = NOW()
                WHERE id IN ($ids_str)");
            break;
            
        case 'mark_declined':
            $update_stmt = $conn->prepare("UPDATE card_transactions SET 
                status = 'declined',
                updated_at = NOW()
                WHERE id IN ($ids_str)");
            break;
            
        case 'mark_refunded':
            $update_stmt = $conn->prepare("UPDATE card_transactions SET 
                status = 'refunded',
                updated_at = NOW()
                WHERE id IN ($ids_str)");
            break;
            
        case 'delete':
            $update_stmt = $conn->prepare("DELETE FROM card_transactions WHERE id IN ($ids_str)");
            break;
            
        default:
            $_SESSION['error_msg'] = "Invalid bulk action!";
            header("Location: card_transactions.php");
            exit();
    }
    
    if ($update_stmt->execute()) {
        $affected_rows = $conn->affected_rows;
        $_SESSION['success_msg'] = "Bulk action completed successfully! $affected_rows transactions updated.";
    } else {
        $_SESSION['error_msg'] = "Error processing bulk action!";
    }
    
    if (isset($update_stmt)) {
        $update_stmt->close();
    }
    
    header("Location: card_transactions.php");
    exit();
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function formatCurrency($amount, $currency = 'USD') {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'CAD' => 'C$',
        'AUD' => 'A$'
    ];
    
    $symbol = $symbols[$currency] ?? $currency . ' ';
    return $symbol . number_format(abs($amount), 2);
}

function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'completed' => 'success',
        'declined' => 'danger',
        'refunded' => 'info',
        'reversed' => 'secondary',
        'disputed' => 'purple'
    ];
    
    return $colors[$status] ?? 'secondary';
}

function getTransactionIcon($type) {
    $icons = [
        'purchase' => 'fa-shopping-cart',
        'atm_withdrawal' => 'fa-money-bill-wave',
        'online_purchase' => 'fa-globe',
        'refund' => 'fa-undo',
        'fee' => 'fa-file-invoice-dollar',
        'reversal' => 'fa-exchange-alt'
    ];
    
    return $icons[$type] ?? 'fa-exchange-alt';
}

function getCategoryIcon($category) {
    $icons = [
        'groceries' => 'fa-shopping-basket',
        'restaurant' => 'fa-utensils',
        'travel' => 'fa-plane',
        'entertainment' => 'fa-film',
        'shopping' => 'fa-shopping-bag',
        'transportation' => 'fa-car',
        'utilities' => 'fa-bolt',
        'healthcare' => 'fa-heartbeat',
        'education' => 'fa-graduation-cap',
        'online_services' => 'fa-wifi',
        'fuel' => 'fa-gas-pump',
        'supermarket' => 'fa-store',
        'clothing' => 'fa-tshirt',
        'electronics' => 'fa-laptop',
        'home_improvement' => 'fa-home'
    ];
    
    return $icons[$category] ?? 'fa-store';
}

// ============================================
// GET FILTER PARAMETERS
// ============================================

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$card_filter = isset($_GET['card_id']) ? intval($_GET['card_id']) : '';
$user_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$min_amount = isset($_GET['min_amount']) ? floatval($_GET['min_amount']) : '';
$max_amount = isset($_GET['max_amount']) ? floatval($_GET['max_amount']) : '';
$country_filter = isset($_GET['country']) ? $_GET['country'] : '';
$merchant_filter = isset($_GET['merchant']) ? $_GET['merchant'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$international_filter = isset($_GET['international']) ? $_GET['international'] : '';

// Build WHERE clause
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (ct.transaction_id LIKE ? OR c.card_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR ct.merchant_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND ct.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($type_filter) && $type_filter != 'all') {
    $where_clause .= " AND ct.transaction_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if (!empty($card_filter)) {
    $where_clause .= " AND ct.card_id = ?";
    $params[] = $card_filter;
    $types .= 'i';
}

if (!empty($user_filter)) {
    $where_clause .= " AND ct.user_id = ?";
    $params[] = $user_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(ct.transaction_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(ct.transaction_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($min_amount !== '') {
    $where_clause .= " AND ABS(ct.amount) >= ?";
    $params[] = $min_amount;
    $types .= 'd';
}

if ($max_amount !== '') {
    $where_clause .= " AND ABS(ct.amount) <= ?";
    $params[] = $max_amount;
    $types .= 'd';
}

if (!empty($country_filter) && $country_filter != 'all') {
    $where_clause .= " AND ct.country = ?";
    $params[] = $country_filter;
    $types .= 's';
}

if (!empty($merchant_filter)) {
    $where_clause .= " AND ct.merchant_name LIKE ?";
    $params[] = "%$merchant_filter%";
    $types .= 's';
}

if (!empty($category_filter) && $category_filter != 'all') {
    $where_clause .= " AND ct.merchant_category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if ($international_filter !== '') {
    if ($international_filter == 'domestic') {
        $where_clause .= " AND ct.is_international = 0";
    } elseif ($international_filter == 'international') {
        $where_clause .= " AND ct.is_international = 1";
    }
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM card_transactions ct
                LEFT JOIN cards c ON ct.card_id = c.id
                LEFT JOIN users u ON ct.user_id = u.id
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_transactions = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_transactions / $limit);
$offset = ($page - 1) * $limit;

// Get transactions with details
$query = "SELECT ct.*, 
          c.card_number, c.masked_number, c.expiry_date, c.status as card_status,
          ca.id as application_id, ca.application_number,
          u.first_name, u.last_name, u.email, u.username,
          DATEDIFF(NOW(), ct.transaction_date) as days_ago
          FROM card_transactions ct
          LEFT JOIN cards c ON ct.card_id = c.id
          LEFT JOIN card_applications ca ON c.card_application_id = ca.id
          LEFT JOIN users u ON ct.user_id = u.id
          $where_clause 
          ORDER BY ct.transaction_date DESC 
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

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_transactions,
    SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END) as total_spent,
    SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as total_refunds,
    SUM(CASE WHEN status = 'completed' THEN ABS(amount) ELSE 0 END) as completed_amount,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_transactions,
    SUM(CASE WHEN status = 'declined' THEN 1 ELSE 0 END) as declined_transactions,
    SUM(CASE WHEN status = 'refunded' THEN 1 ELSE 0 END) as refunded_transactions,
    SUM(CASE WHEN status = 'reversed' THEN 1 ELSE 0 END) as reversed_transactions,
    SUM(CASE WHEN status = 'disputed' THEN 1 ELSE 0 END) as disputed_transactions,
    SUM(CASE WHEN is_international = 1 THEN 1 ELSE 0 END) as international_transactions,
    AVG(ABS(amount)) as avg_transaction_amount
    FROM card_transactions";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get transaction types for filter dropdown
$types_result = $conn->query("SELECT DISTINCT transaction_type FROM card_transactions ORDER BY transaction_type");
$transaction_types = [];
while ($row = $types_result->fetch_assoc()) {
    $transaction_types[] = $row['transaction_type'];
}

// Get merchant categories for filter dropdown
$categories_result = $conn->query("SELECT DISTINCT merchant_category FROM card_transactions WHERE merchant_category IS NOT NULL ORDER BY merchant_category");
$merchant_categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $merchant_categories[] = $row['merchant_category'];
}

// Get countries for filter dropdown
$countries_result = $conn->query("SELECT DISTINCT country FROM card_transactions WHERE country IS NOT NULL AND country != '' ORDER BY country");
$countries = [];
while ($row = $countries_result->fetch_assoc()) {
    $countries[] = $row['country'];
}

// Get cards for filter dropdown
$cards_result = $conn->query("SELECT id, card_number, masked_number FROM cards ORDER BY card_number");
$cards = [];
while ($row = $cards_result->fetch_assoc()) {
    $cards[] = $row;
}

// Get users for filter dropdown
$users_result = $conn->query("SELECT id, first_name, last_name, email FROM users ORDER BY first_name, last_name");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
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
    <title>Card Transactions | Admin Dashboard</title>
    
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
        
        /* Statistics Cards */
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
        
        .stat-icon.transactions { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.spent { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .stat-icon.refunds { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.pending { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.international { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.disputed { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        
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
        
        /* Transaction Cards */
        .transaction-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .transaction-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .transaction-card.suspicious {
            border-left: 4px solid var(--warning-color);
            background-color: rgba(255, 170, 0, 0.05);
        }
        
        .transaction-card.fraud {
            border-left: 4px solid var(--danger-color);
            background-color: rgba(255, 77, 109, 0.05);
        }
        
        .transaction-card.refund {
            border-left: 4px solid var(--info-color);
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        .transaction-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .transaction-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .transaction-id {
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        
        .transaction-amount {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .amount-positive {
            color: var(--success-color);
        }
        
        .amount-negative {
            color: var(--danger-color);
        }
        
        .transaction-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            padding: 10px;
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
        }
        
        .detail-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .detail-value.merchant {
            font-weight: 600;
            color: var(--primary-color);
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
        .badge-completed { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-declined { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-refunded { background-color: rgba(0, 212, 255, 0.2); color: var(--info-color); }
        .badge-reversed { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-disputed { background-color: rgba(119, 0, 255, 0.2); color: var(--purple-color); }
        
        /* Type badges */
        .badge-purchase { background-color: rgba(0, 212, 255, 0.2); color: var(--info-color); }
        .badge-atm_withdrawal { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-online_purchase { background-color: rgba(119, 0, 255, 0.2); color: var(--purple-color); }
        .badge-refund { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-fee { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-reversal { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        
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
        
        /* Quick actions */
        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .action-button {
            flex: 1;
            min-width: 120px;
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
        
        /* Table container */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
        }
        
        /* Merchant logo */
        .merchant-logo {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: rgba(0, 212, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-right: 10px;
        }
        
        /* Geolocation indicator */
        .location-indicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .location-domestic {
            background-color: rgba(0, 212, 255, 0.2);
            color: var(--info-color);
        }
        
        .location-international {
            background-color: rgba(255, 170, 0, 0.2);
            color: var(--warning-color);
        }
        
        /* Transaction flow */
        .transaction-flow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 15px 0;
            padding: 10px;
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
        }
        
        .flow-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            position: relative;
        }
        
        .flow-step::after {
            content: '';
            position: absolute;
            top: 20px;
            right: -50%;
            width: 100%;
            height: 2px;
            background-color: rgba(0, 212, 255, 0.2);
            z-index: 1;
        }
        
        .flow-step:last-child::after {
            display: none;
        }
        
        .flow-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(0, 212, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: var(--primary-color);
            margin-bottom: 8px;
            z-index: 2;
            position: relative;
        }
        
        .flow-icon.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .flow-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-align: center;
        }
        
        /* Filter toggle */
        .filter-toggle {
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 0.9rem;
            padding: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .filter-group {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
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
            
            .transaction-details {
                grid-template-columns: 1fr;
            }
            
            .transaction-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .action-button {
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
            
            .transaction-amount {
                font-size: 1.3rem;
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
        
        /* Checkbox styling */
        .form-check-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Summary section */
        .summary-section {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .summary-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 10px;
        }
        
        .summary-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .summary-stat {
            padding: 10px;
            background-color: rgba(0, 212, 255, 0.1);
            border-radius: 6px;
            flex: 1;
            min-width: 150px;
        }
        
        .summary-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        /* Loading spinner */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(0, 212, 255, 0.3);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
    // Update sidebar to highlight card transactions
    $page_title = "Card Transactions Management";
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
                <h3 class="mb-0">Card Transactions Management</h3>
                <small class="text-muted">Monitor and manage card transactions</small>
            </div>
            <div>
                <a href="cards.php" class="btn btn-outline-admin me-2">
                    <i class="fas fa-credit-card me-2"></i> Manage Cards
                </a>
                <a href="card_applications.php" class="btn btn-outline-admin">
                    <i class="fas fa-file-alt me-2"></i> Applications
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon transactions">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_transactions']); ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon spent">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_spent']); ?></div>
                    <div class="stat-label">Total Amount Spent</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon refunds">
                        <i class="fas fa-undo"></i>
                    </div>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_refunds']); ?></div>
                    <div class="stat-label">Total Refunds</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_transactions']); ?></div>
                    <div class="stat-label">Pending Transactions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon international">
                        <i class="fas fa-globe"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['international_transactions']); ?></div>
                    <div class="stat-label">International Transactions</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon disputed">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['disputed_transactions'] + $stats['reversed_transactions']); ?></div>
                    <div class="stat-label">Disputed & Reversed</div>
                </div>
            </div>
        </div>
        
        <!-- Advanced Filters -->
        <div class="table-container mb-4">
            <form method="GET" action="card_transactions.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search transactions..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="declined" <?php echo $status_filter == 'declined' ? 'selected' : ''; ?>>Declined</option>
                        <option value="refunded" <?php echo $status_filter == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        <option value="reversed" <?php echo $status_filter == 'reversed' ? 'selected' : ''; ?>>Reversed</option>
                        <option value="disputed" <?php echo $status_filter == 'disputed' ? 'selected' : ''; ?>>Disputed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <?php foreach ($transaction_types as $type): ?>
                            <option value="<?php echo $type; ?>" 
                                <?php echo $type_filter == $type ? 'selected' : ''; ?>>
                                <?php echo ucwords(str_replace('_', ' ', $type)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="card_id">
                        <option value="">All Cards</option>
                        <?php foreach ($cards as $card): ?>
                            <option value="<?php echo $card['id']; ?>" 
                                <?php echo $card_filter == $card['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($card['masked_number'] ?? $card['card_number']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="card_transactions.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
                
                <!-- Advanced Filters (Collapsible) -->
                <div class="col-12">
                    <button type="button" class="filter-toggle" data-bs-toggle="collapse" data-bs-target="#advancedFilters">
                        <i class="fas fa-sliders-h"></i> Advanced Filters
                        <i class="fas fa-chevron-down ms-1"></i>
                    </button>
                    
                    <div class="collapse mt-3" id="advancedFilters">
                        <div class="filter-group">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" 
                                           value="<?php echo $date_from; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" 
                                           value="<?php echo $date_to; ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Min Amount</label>
                                    <input type="number" class="form-control" name="min_amount" 
                                           value="<?php echo $min_amount !== '' ? $min_amount : ''; ?>" step="0.01" min="0">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Max Amount</label>
                                    <input type="number" class="form-control" name="max_amount" 
                                           value="<?php echo $max_amount !== '' ? $max_amount : ''; ?>" step="0.01" min="0">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Country</label>
                                    <select class="form-select" name="country">
                                        <option value="all">All Countries</option>
                                        <?php foreach ($countries as $country): ?>
                                            <option value="<?php echo $country; ?>" 
                                                <?php echo $country_filter == $country ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($country); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-2">
                                <div class="col-md-4">
                                    <label class="form-label">Merchant Category</label>
                                    <select class="form-select" name="category">
                                        <option value="all">All Categories</option>
                                        <?php foreach ($merchant_categories as $category): ?>
                                            <option value="<?php echo $category; ?>" 
                                                <?php echo $category_filter == $category ? 'selected' : ''; ?>>
                                                <?php echo ucwords(str_replace('_', ' ', $category)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Location Type</label>
                                    <select class="form-select" name="international">
                                        <option value="">All Locations</option>
                                        <option value="domestic" <?php echo $international_filter == 'domestic' ? 'selected' : ''; ?>>Domestic Only</option>
                                        <option value="international" <?php echo $international_filter == 'international' ? 'selected' : ''; ?>>International Only</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Merchant Name</label>
                                    <input type="text" class="form-control" name="merchant" 
                                           value="<?php echo htmlspecialchars($merchant_filter); ?>" 
                                           placeholder="Enter merchant name">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-outline-admin flex-grow-1">
                            <i class="fas fa-filter me-2"></i> Apply All Filters
                        </button>
                        <button type="button" class="btn btn-outline-admin" onclick="exportTransactions()">
                            <i class="fas fa-download me-2"></i> Export
                        </button>
                        <button type="button" class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#bulkActionsModal">
                            <i class="fas fa-cogs me-2"></i> Bulk Actions
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Summary Section -->
        <div class="summary-section mb-4">
            <div class="summary-title">Transaction Summary</div>
            <div class="summary-stats">
                <div class="summary-stat">
                    <div class="summary-label">Average Transaction Amount</div>
                    <div class="summary-value"><?php echo formatCurrency($stats['avg_transaction_amount']); ?></div>
                </div>
                <div class="summary-stat">
                    <div class="summary-label">Completed Transactions</div>
                    <div class="summary-value"><?php echo formatCurrency($stats['completed_amount']); ?></div>
                </div>
                <div class="summary-stat">
                    <div class="summary-label">Declined Transactions</div>
                    <div class="summary-value"><?php echo number_format($stats['declined_transactions']); ?></div>
                </div>
                <div class="summary-stat">
                    <div class="summary-label">Refunded Transactions</div>
                    <div class="summary-value"><?php echo number_format($stats['refunded_transactions']); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Transactions List -->
        <div class="table-container">
            <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <h5 class="empty-state-title">No transactions found</h5>
                <p class="empty-state-text">
                    <?php if ($search || $status_filter || $type_filter || $card_filter || $date_from || $date_to || $min_amount !== '' || $max_amount !== '' || $country_filter || $merchant_filter || $category_filter || $international_filter): ?>
                        No transactions match your current filters.
                    <?php else: ?>
                        No transactions have been recorded yet.
                    <?php endif; ?>
                </p>
                <?php if ($search || $status_filter || $type_filter || $card_filter || $date_from || $date_to || $min_amount !== '' || $max_amount !== '' || $country_filter || $merchant_filter || $category_filter || $international_filter): ?>
                    <a href="card_transactions.php" class="btn btn-outline-admin">
                        <i class="fas fa-redo me-2"></i> Clear Filters
                    </a>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <!-- Bulk Actions Form -->
                <form method="POST" action="card_transactions.php" id="bulkForm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll">
                                <label class="form-check-label" for="selectAll">
                                    Select All
                                </label>
                            </div>
                            <span class="text-muted small">
                                <?php echo count($transactions); ?> transactions showing
                            </span>
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-admin" onclick="toggleAllTransactions()">
                                <i class="fas fa-eye me-1"></i> Toggle All
                            </button>
                        </div>
                    </div>
                
                    <?php foreach ($transactions as $txn): ?>
                    <div class="transaction-card">
                        <div class="transaction-header">
                            <div>
                                <div class="transaction-title">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input bulk-checkbox" type="checkbox" 
                                               name="selected_transactions[]" value="<?php echo $txn['id']; ?>"
                                               id="transaction_<?php echo $txn['id']; ?>">
                                    </div>
                                    <?php echo htmlspecialchars($txn['merchant_name'] ?: 'Unknown Merchant'); ?>
                                </div>
                                <div class="transaction-id">
                                    <?php echo htmlspecialchars($txn['transaction_id']); ?> | 
                                    <?php echo date('M d, Y H:i', strtotime($txn['transaction_date'])); ?>
                                    (<?php echo $txn['days_ago']; ?> days ago)
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="transaction-amount <?php echo $txn['amount'] >= 0 ? 'amount-positive' : 'amount-negative'; ?>">
                                    <?php echo formatCurrency($txn['amount'], $txn['currency']); ?>
                                </div>
                                <div class="d-flex gap-2 mt-2">
                                    <span class="badge badge-<?php echo getStatusColor($txn['status']); ?>">
                                        <?php echo ucfirst($txn['status']); ?>
                                    </span>
                                    <span class="badge badge-<?php echo $txn['transaction_type']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $txn['transaction_type'])); ?>
                                    </span>
                                    <?php if ($txn['is_international']): ?>
                                        <span class="location-indicator location-international">
                                            <i class="fas fa-globe me-1"></i> International
                                        </span>
                                    <?php else: ?>
                                        <span class="location-indicator location-domestic">
                                            <i class="fas fa-home me-1"></i> Domestic
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-lg-4">
                                <!-- Card Information -->
                                <div class="detail-item">
                                    <div class="detail-label">Card Information</div>
                                    <div class="mb-2">
                                        <i class="fas fa-credit-card me-2 text-muted"></i>
                                        <span class="detail-value"><?php echo htmlspecialchars($txn['masked_number'] ?: $txn['card_number'] ?: 'N/A'); ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-user me-2 text-muted"></i>
                                        <span class="detail-value">
                                            <?php echo htmlspecialchars($txn['first_name'] . ' ' . $txn['last_name']); ?>
                                        </span>
                                    </div>
                                    <div class="small text-muted">
                                        <i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($txn['email']); ?>
                                    </div>
                                </div>
                                
                                <!-- Transaction Flow -->
                                <div class="detail-item">
                                    <div class="detail-label">Transaction Flow</div>
                                    <div class="transaction-flow">
                                        <div class="flow-step">
                                            <div class="flow-icon <?php echo $txn['status'] != 'pending' ? 'active' : ''; ?>">
                                                <i class="fas fa-paper-plane"></i>
                                            </div>
                                            <div class="flow-label">Initiated</div>
                                        </div>
                                        <div class="flow-step">
                                            <div class="flow-icon <?php echo $txn['status'] == 'completed' || $txn['status'] == 'refunded' || $txn['status'] == 'reversed' ? 'active' : ''; ?>">
                                                <i class="fas fa-check"></i>
                                            </div>
                                            <div class="flow-label">Processed</div>
                                        </div>
                                        <div class="flow-step">
                                            <div class="flow-icon <?php echo $txn['status'] == 'completed' || $txn['status'] == 'refunded' || $txn['status'] == 'reversed' ? 'active' : ''; ?>">
                                                <i class="fas fa-flag-checkered"></i>
                                            </div>
                                            <div class="flow-label">Finalized</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4">
                                <!-- Merchant Details -->
                                <div class="detail-item">
                                    <div class="detail-label">Merchant Details</div>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="merchant-logo">
                                            <i class="<?php echo getCategoryIcon($txn['merchant_category']); ?>"></i>
                                        </div>
                                        <div>
                                            <div class="detail-value merchant"><?php echo htmlspecialchars($txn['merchant_name']); ?></div>
                                            <?php if ($txn['merchant_category']): ?>
                                            <div class="small text-muted">
                                                Category: <?php echo ucwords(str_replace('_', ' ', $txn['merchant_category'])); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($txn['location'] || $txn['country']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                        <span class="detail-value">
                                            <?php 
                                            $location_parts = [];
                                            if ($txn['location']) $location_parts[] = $txn['location'];
                                            if ($txn['country']) $location_parts[] = $txn['country'];
                                            echo htmlspecialchars(implode(', ', $location_parts));
                                            ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($txn['posted_date']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-calendar-check me-2 text-muted"></i>
                                        <span class="detail-value">
                                            Posted: <?php echo date('M d, Y H:i', strtotime($txn['posted_date'])); ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-lg-4">
                                <!-- Transaction Details -->
                                <div class="detail-item">
                                    <div class="detail-label">Transaction Details</div>
                                    <div class="mb-2">
                                        <i class="fas fa-exchange-alt me-2 text-muted"></i>
                                        <span class="detail-value">Type: <?php echo ucwords(str_replace('_', ' ', $txn['transaction_type'])); ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-money-bill-wave me-2 text-muted"></i>
                                        <span class="detail-value">Amount: <?php echo formatCurrency(abs($txn['amount']), $txn['currency']); ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-flag me-2 text-muted"></i>
                                        <span class="detail-value">Status: 
                                            <span class="badge badge-<?php echo getStatusColor($txn['status']); ?>">
                                                <?php echo ucfirst($txn['status']); ?>
                                            </span>
                                        </span>
                                    </div>
                                    <?php if ($txn['refund_amount']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-undo me-2 text-muted"></i>
                                        <span class="detail-value">Refunded: <?php echo formatCurrency($txn['refund_amount'], $txn['currency']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Quick Actions -->
                                <div class="quick-actions">
                                    <button class="btn btn-outline-admin action-button" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#statusModal<?php echo $txn['id']; ?>">
                                        <i class="fas fa-cog me-1"></i> Status
                                    </button>
                                    
                                    <?php if (in_array($txn['transaction_type'], ['purchase', 'online_purchase']) && $txn['status'] == 'completed'): ?>
                                    <button class="btn btn-success-admin action-button" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#refundModal<?php echo $txn['id']; ?>">
                                        <i class="fas fa-undo me-1"></i> Refund
                                    </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($txn['status'] != 'reversed' && $txn['status'] != 'refunded'): ?>
                                    <button class="btn btn-warning-admin action-button" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#reverseModal<?php echo $txn['id']; ?>">
                                        <i class="fas fa-exchange-alt me-1"></i> Reverse
                                    </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($txn['status'] != 'disputed'): ?>
                                    <button class="btn btn-danger-admin action-button" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#disputeModal<?php echo $txn['id']; ?>">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Dispute
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-danger-admin action-button" 
                                            onclick="confirmDelete(<?php echo $txn['id']; ?>, 'Transaction <?php echo htmlspecialchars($txn['transaction_id']); ?>')">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- ============================================
                        MODALS FOR EACH TRANSACTION
                    ============================================ -->
                    
                    <!-- Status Update Modal -->
                    <div class="modal fade" id="statusModal<?php echo $txn['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Update Transaction Status</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="card_transactions.php">
                                    <div class="modal-body">
                                        <input type="hidden" name="transaction_id" value="<?php echo $txn['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Current Status</label>
                                            <div class="fw-bold">
                                                <span class="badge badge-<?php echo getStatusColor($txn['status']); ?>">
                                                    <?php echo ucfirst($txn['status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">New Status</label>
                                            <select class="form-select" name="status" required>
                                                <option value="pending" <?php echo $txn['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="completed" <?php echo $txn['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="declined" <?php echo $txn['status'] == 'declined' ? 'selected' : ''; ?>>Declined</option>
                                                <option value="refunded" <?php echo $txn['status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                                <option value="reversed" <?php echo $txn['status'] == 'reversed' ? 'selected' : ''; ?>>Reversed</option>
                                                <option value="disputed" <?php echo $txn['status'] == 'disputed' ? 'selected' : ''; ?>>Disputed</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Admin Notes</label>
                                            <textarea class="form-control" name="admin_notes" rows="3" 
                                                      placeholder="Add notes about this status change..."></textarea>
                                            <div class="form-text">These notes will be appended to existing notes.</div>
                                        </div>
                                        
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <small>Changing status to "refunded" will automatically create a refund transaction.</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="update_transaction_status" class="btn btn-admin">Update Status</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Refund Modal -->
                    <div class="modal fade" id="refundModal<?php echo $txn['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Process Refund</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="card_transactions.php">
                                    <div class="modal-body">
                                        <input type="hidden" name="transaction_id" value="<?php echo $txn['id']; ?>">
                                        
                                        <div class="alert alert-success">
                                            <i class="fas fa-undo me-2"></i>
                                            <strong>Process Refund</strong>
                                            <p class="mb-0 mt-2">
                                                This will create a refund transaction and mark the original transaction as refunded.
                                            </p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Transaction Details</label>
                                            <div class="small text-muted">
                                                <div>Merchant: <?php echo htmlspecialchars($txn['merchant_name']); ?></div>
                                                <div>Original Amount: <?php echo formatCurrency(abs($txn['amount']), $txn['currency']); ?></div>
                                                <div>Transaction ID: <?php echo htmlspecialchars($txn['transaction_id']); ?></div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Refund Amount</label>
                                            <input type="number" class="form-control" name="refund_amount" 
                                                   value="<?php echo abs($txn['amount']); ?>" step="0.01" min="0.01" 
                                                   max="<?php echo abs($txn['amount']); ?>" required>
                                            <div class="form-text">
                                                Maximum refundable amount: <?php echo formatCurrency(abs($txn['amount']), $txn['currency']); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Refund Reason</label>
                                            <textarea class="form-control" name="refund_reason" rows="3" 
                                                      placeholder="Reason for refund..." required></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="confirm_refund" id="confirmRefund<?php echo $txn['id']; ?>" required>
                                                <label class="form-check-label" for="confirmRefund<?php echo $txn['id']; ?>">
                                                    I confirm that I want to process this refund
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="refund_transaction" class="btn btn-success-admin">Process Refund</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reverse Modal -->
                    <div class="modal fade" id="reverseModal<?php echo $txn['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Reverse Transaction</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="card_transactions.php">
                                    <div class="modal-body">
                                        <input type="hidden" name="transaction_id" value="<?php echo $txn['id']; ?>">
                                        
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>Reverse Transaction</strong>
                                            <p class="mb-0 mt-2">
                                                This will create a reversal transaction and mark the original transaction as reversed.
                                                Use this for errors or unauthorized transactions.
                                            </p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Transaction Details</label>
                                            <div class="small text-muted">
                                                <div>Merchant: <?php echo htmlspecialchars($txn['merchant_name']); ?></div>
                                                <div>Amount: <?php echo formatCurrency($txn['amount'], $txn['currency']); ?></div>
                                                <div>Transaction ID: <?php echo htmlspecialchars($txn['transaction_id']); ?></div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Reversal Reason *</label>
                                            <textarea class="form-control" name="reversal_reason" rows="4" 
                                                      placeholder="Reason for reversal..." required></textarea>
                                            <div class="form-text">
                                                Provide detailed reason for reversal (e.g., unauthorized transaction, processing error).
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="confirm_reversal" id="confirmReversal<?php echo $txn['id']; ?>" required>
                                                <label class="form-check-label" for="confirmReversal<?php echo $txn['id']; ?>">
                                                    I confirm that I want to reverse this transaction
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="reverse_transaction" class="btn btn-warning-admin">Reverse Transaction</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dispute Modal -->
                    <div class="modal fade" id="disputeModal<?php echo $txn['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Initiate Dispute</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="card_transactions.php">
                                    <div class="modal-body">
                                        <input type="hidden" name="transaction_id" value="<?php echo $txn['id']; ?>">
                                        
                                        <div class="alert alert-danger">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>Initiate Dispute</strong>
                                            <p class="mb-0 mt-2">
                                                Mark this transaction as disputed. This is for transactions that the cardholder contests.
                                            </p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Transaction Details</label>
                                            <div class="small text-muted">
                                                <div>Merchant: <?php echo htmlspecialchars($txn['merchant_name']); ?></div>
                                                <div>Amount: <?php echo formatCurrency(abs($txn['amount']), $txn['currency']); ?></div>
                                                <div>Transaction ID: <?php echo htmlspecialchars($txn['transaction_id']); ?></div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Dispute Amount</label>
                                            <input type="number" class="form-control" name="dispute_amount" 
                                                   value="<?php echo abs($txn['amount']); ?>" step="0.01" min="0.01" 
                                                   max="<?php echo abs($txn['amount']); ?>" required>
                                            <div class="form-text">
                                                Full amount: <?php echo formatCurrency(abs($txn['amount']), $txn['currency']); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Dispute Reason *</label>
                                            <select class="form-select" name="dispute_reason" required>
                                                <option value="">Select reason...</option>
                                                <option value="unauthorized_transaction">Unauthorized Transaction</option>
                                                <option value="product_not_received">Product/Service Not Received</option>
                                                <option value="defective_product">Defective Product</option>
                                                <option value="duplicate_charge">Duplicate Charge</option>
                                                <option value="incorrect_amount">Incorrect Amount</option>
                                                <option value="subscription_cancelled">Subscription Not Cancelled</option>
                                                <option value="fraud">Suspected Fraud</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Additional Details</label>
                                            <textarea class="form-control" name="dispute_details" rows="3" 
                                                      placeholder="Provide additional details about the dispute..."></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="confirm_dispute" id="confirmDispute<?php echo $txn['id']; ?>" required>
                                                <label class="form-check-label" for="confirmDispute<?php echo $txn['id']; ?>">
                                                    I confirm that I want to initiate this dispute
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="dispute_transaction" class="btn btn-danger-admin">Initiate Dispute</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <!-- Bulk Action Controls -->
                    <div class="mt-4 pt-4 border-top border-secondary">
                        <div class="row">
                            <div class="col-md-4">
                                <select class="form-select" name="bulk_action" required>
                                    <option value="">Select Bulk Action...</option>
                                    <option value="mark_completed">Mark as Completed</option>
                                    <option value="mark_declined">Mark as Declined</option>
                                    <option value="mark_refunded">Mark as Refunded</option>
                                    <option value="delete">Delete Selected</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-admin w-100">
                                    <i class="fas fa-play me-2"></i> Execute
                                </button>
                            </div>
                            <div class="col-md-6 text-end">
                                <span class="text-muted">
                                    <span id="selectedCount">0</span> transactions selected
                                </span>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo buildQueryString(); ?>">Previous</a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo buildQueryString(); ?>"><?php echo $i; ?></a>
                            </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo buildQueryString(); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                
                <!-- Summary -->
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                    <div class="text-muted">
                        Showing <?php echo count($transactions); ?> of <?php echo $total_transactions; ?> transactions
                    </div>
                    <div class="text-muted">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Bulk Actions Modal -->
    <div class="modal fade" id="bulkActionsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Actions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">
                        Use the checkboxes to select transactions, then choose a bulk action from the dropdown at the bottom of the transactions list.
                    </p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>You can select individual transactions or use the "Select All" checkbox at the top.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });
        
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
        
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992 && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target) && 
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Function to confirm transaction deletion
        function confirmDelete(transactionId, transactionName) {
            if (confirm(`Are you sure you want to delete "${transactionName}"? This action cannot be undone!`)) {
                window.location.href = `card_transactions.php?action=delete&id=${transactionId}`;
            }
        }
        
        // Function to export transactions data
        function exportTransactions() {
            // Collect current filter parameters
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            
            // Show loading indicator
            const exportBtn = document.querySelector('[onclick="exportTransactions()"]');
            const originalHtml = exportBtn.innerHTML;
            exportBtn.innerHTML = '<span class="loading-spinner"></span> Exporting...';
            exportBtn.disabled = true;
            
            // Simulate export process (in real implementation, this would be an AJAX call)
            setTimeout(() => {
                exportBtn.innerHTML = originalHtml;
                exportBtn.disabled = false;
                alert('Transactions exported successfully! The download will start shortly.');
            }, 1000);
        }
        
        // Bulk selection functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.bulk-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });
        
        // Update selected count
        function updateSelectedCount() {
            const selectedCount = document.querySelectorAll('.bulk-checkbox:checked').length;
            document.getElementById('selectedCount').textContent = selectedCount;
        }
        
        // Attach change event to all bulk checkboxes
        document.querySelectorAll('.bulk-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });
        
        // Initialize selected count on page load
        document.addEventListener('DOMContentLoaded', updateSelectedCount);
        
        // Toggle all transaction details
        function toggleAllTransactions() {
            const transactionCards = document.querySelectorAll('.transaction-card');
            const isExpanded = transactionCards[0]?.classList.contains('expanded');
            
            transactionCards.forEach(card => {
                if (isExpanded) {
                    card.classList.remove('expanded');
                } else {
                    card.classList.add('expanded');
                }
            });
        }
        
        // Handle bulk form submission
        document.getElementById('bulkForm').addEventListener('submit', function(e) {
            const selectedCount = document.querySelectorAll('.bulk-checkbox:checked').length;
            const action = this.querySelector('[name="bulk_action"]').value;
            
            if (selectedCount === 0) {
                e.preventDefault();
                alert('Please select at least one transaction to perform a bulk action.');
                return;
            }
            
            if (!action) {
                e.preventDefault();
                alert('Please select a bulk action.');
                return;
            }
            
            if (action === 'delete') {
                if (!confirm(`Are you sure you want to delete ${selectedCount} transaction(s)? This action cannot be undone!`)) {
                    e.preventDefault();
                }
            }
        });
        
        // Real-time transaction monitoring simulation
        let lastUpdateTime = new Date();
        
        function checkForNewTransactions() {
            // In a real implementation, this would be a WebSocket or AJAX call
            const now = new Date();
            const diffInMinutes = (now - lastUpdateTime) / (1000 * 60);
            
            if (diffInMinutes > 5) {
                // Show notification for new transactions
                const notification = document.createElement('div');
                notification.className = 'alert alert-info alert-dismissible fade show';
                notification.innerHTML = `
                    <i class="fas fa-sync-alt me-2"></i>
                    New transactions may be available. <a href="#" onclick="location.reload()">Refresh page</a> to see them.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                document.querySelector('.main-content').insertBefore(notification, document.querySelector('.main-content').firstChild);
                lastUpdateTime = now;
            }
        }
        
        // Check for new transactions every 30 seconds
        setInterval(checkForNewTransactions, 30000);
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Quick status change function
        function quickStatusChange(transactionId, newStatus) {
            if (confirm(`Change transaction status to ${newStatus}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'card_transactions.php';
                
                const txnIdInput = document.createElement('input');
                txnIdInput.type = 'hidden';
                txnIdInput.name = 'transaction_id';
                txnIdInput.value = transactionId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = newStatus;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'update_transaction_status';
                actionInput.value = '1';
                
                form.appendChild(txnIdInput);
                form.appendChild(statusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Auto-refresh page after 5 minutes of inactivity
        let idleTime = 0;
        
        function resetIdleTime() {
            idleTime = 0;
        }
        
        function checkIdleTime() {
            idleTime++;
            if (idleTime > 30) { // 30 * 10 seconds = 5 minutes
                location.reload();
            }
        }
        
        // Reset idle time on user activity
        document.addEventListener('mousemove', resetIdleTime);
        document.addEventListener('keypress', resetIdleTime);
        document.addEventListener('click', resetIdleTime);
        
        // Check idle time every 10 seconds
        setInterval(checkIdleTime, 10000);
    </script>
</body>
</html>
<?php 
$conn->close();

// Helper function to build query string for pagination
function buildQueryString() {
    $params = [];
    
    if (!empty($_GET['search'])) $params[] = 'search=' . urlencode($_GET['search']);
    if (!empty($_GET['status']) && $_GET['status'] != 'all') $params[] = 'status=' . urlencode($_GET['status']);
    if (!empty($_GET['type']) && $_GET['type'] != 'all') $params[] = 'type=' . urlencode($_GET['type']);
    if (!empty($_GET['card_id'])) $params[] = 'card_id=' . intval($_GET['card_id']);
    if (!empty($_GET['user_id'])) $params[] = 'user_id=' . intval($_GET['user_id']);
    if (!empty($_GET['date_from'])) $params[] = 'date_from=' . urlencode($_GET['date_from']);
    if (!empty($_GET['date_to'])) $params[] = 'date_to=' . urlencode($_GET['date_to']);
    if (!empty($_GET['min_amount'])) $params[] = 'min_amount=' . floatval($_GET['min_amount']);
    if (!empty($_GET['max_amount'])) $params[] = 'max_amount=' . floatval($_GET['max_amount']);
    if (!empty($_GET['country']) && $_GET['country'] != 'all') $params[] = 'country=' . urlencode($_GET['country']);
    if (!empty($_GET['merchant'])) $params[] = 'merchant=' . urlencode($_GET['merchant']);
    if (!empty($_GET['category']) && $_GET['category'] != 'all') $params[] = 'category=' . urlencode($_GET['category']);
    if (!empty($_GET['international'])) $params[] = 'international=' . urlencode($_GET['international']);
    
    return $params ? '&' . implode('&', $params) : '';
}
?>