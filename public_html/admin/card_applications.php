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
// HANDLE CARD APPLICATION ACTIONS
// ============================================

// Handle application approval
if (isset($_POST['approve_application'])) {
    $application_id = intval($_POST['application_id']);
    $approved_date = date('Y-m-d H:i:s');
    $expiry_date = date('Y-m-d', strtotime('+3 years'));
    
    // Generate unique application number if not exists
    $check_app_stmt = $conn->prepare("SELECT application_number FROM card_applications WHERE id = ?");
    $check_app_stmt->bind_param("i", $application_id);
    $check_app_stmt->execute();
    $app_result = $check_app_stmt->get_result();
    $application = $app_result->fetch_assoc();
    $check_app_stmt->close();
    
    $application_number = $application['application_number'];
    if (empty($application_number)) {
        $application_number = 'APP-' . date('Ymd') . '-' . str_pad($application_id, 6, '0', STR_PAD_LEFT);
    }
    
    // Generate card details
    $card_number = generateCardNumber($conn);
    $cvv = generateCVV();
    $pin_hash = password_hash(rand(1000, 9999), PASSWORD_DEFAULT);
    
    // Update application
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        status = 'approved',
        approved_date = ?,
        expiry_date = ?,
        card_number = ?,
        cvv = ?,
        pin_hash = ?,
        application_number = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssssssi", $approved_date, $expiry_date, $card_number, $cvv, $pin_hash, $application_number, $application_id);
    
    if ($update_stmt->execute()) {
        // Create card in cards table
        $app_stmt = $conn->prepare("SELECT * FROM card_applications WHERE id = ?");
        $app_stmt->bind_param("i", $application_id);
        $app_stmt->execute();
        $app_data = $app_stmt->get_result()->fetch_assoc();
        $app_stmt->close();
        
        if ($app_data) {
            // Get card type details
            $type_stmt = $conn->prepare("SELECT * FROM card_types WHERE id = ?");
            $type_stmt->bind_param("i", $app_data['card_type_id']);
            $type_stmt->execute();
            $type_data = $type_stmt->get_result()->fetch_assoc();
            $type_stmt->close();
            
            // Mask card number for display
            $masked_number = maskCardNumber($card_number);
            
            // Insert into cards table
            $insert_card_stmt = $conn->prepare("INSERT INTO cards 
                (card_application_id, user_id, card_type_id, card_number, masked_number, cvv, pin_hash, expiry_date,
                linked_wallet, daily_spending_limit, monthly_spending_limit, atm_withdrawal_limit,
                card_design, status, online_transactions, international_transactions, atm_withdrawals,
                transaction_notifications, issued_date, activated_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, 0, 1, 1, NOW(), NOW())");
            $insert_card_stmt->bind_param("iiissssssddds", 
                $application_id,
                $app_data['user_id'],
                $app_data['card_type_id'],
                $card_number,
                $masked_number,
                $cvv,
                $pin_hash,
                $expiry_date,
                $app_data['linked_wallet'],
                $app_data['daily_spending_limit'],
                $app_data['monthly_spending_limit'],
                $app_data['atm_withdrawal_limit'],
                $app_data['card_design']
            );
            
            if ($insert_card_stmt->execute()) {
                $_SESSION['success_msg'] = "Application approved and card created successfully! Card #: $masked_number";
            } else {
                $_SESSION['error_msg'] = "Application approved but error creating card!";
            }
            $insert_card_stmt->close();
        }
    } else {
        $_SESSION['error_msg'] = "Error approving application!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle application rejection
if (isset($_POST['reject_application'])) {
    $application_id = intval($_POST['application_id']);
    $rejection_reason = trim($_POST['rejection_reason']);
    $rejected_date = date('Y-m-d H:i:s');
    
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        status = 'rejected',
        rejected_date = ?,
        rejection_reason = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssi", $rejected_date, $rejection_reason, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Application rejected successfully!";
    } else {
        $_SESSION['error_msg'] = "Error rejecting application!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle application cancellation
if (isset($_POST['cancel_application'])) {
    $application_id = intval($_POST['application_id']);
    
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        status = 'cancelled',
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("i", $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Application cancelled successfully!";
    } else {
        $_SESSION['error_msg'] = "Error cancelling application!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $application_id = intval($_POST['application_id']);
    $new_status = $_POST['status'];
    $admin_notes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';
    
    // Handle dates based on status
    $approved_date = $new_status == 'approved' ? date('Y-m-d H:i:s') : null;
    $rejected_date = $new_status == 'rejected' ? date('Y-m-d H:i:s') : null;
    $issued_date = $new_status == 'issued' ? date('Y-m-d H:i:s') : null;
    
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        status = ?,
        admin_notes = ?,
        approved_date = ?,
        rejected_date = ?,
        issued_date = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("sssssi", $new_status, $admin_notes, $approved_date, $rejected_date, $issued_date, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Application status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating application status!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle KYC verification
if (isset($_POST['update_kyc'])) {
    $application_id = intval($_POST['application_id']);
    $kyc_verified = isset($_POST['kyc_verified']) ? 1 : 0;
    $credit_score = intval($_POST['credit_score']);
    
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        kyc_verified = ?,
        credit_score = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("iii", $kyc_verified, $credit_score, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "KYC status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating KYC status!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle limits update
if (isset($_POST['update_limits'])) {
    $application_id = intval($_POST['application_id']);
    $daily_limit = floatval($_POST['daily_limit']);
    $monthly_limit = floatval($_POST['monthly_limit']);
    $atm_limit = floatval($_POST['atm_limit']);
    $linked_wallet = $_POST['linked_wallet'];
    $card_design = $_POST['card_design'];
    
    $update_stmt = $conn->prepare("UPDATE card_applications SET 
        daily_spending_limit = ?,
        monthly_spending_limit = ?,
        atm_withdrawal_limit = ?,
        linked_wallet = ?,
        card_design = ?,
        updated_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("dddssi", $daily_limit, $monthly_limit, $atm_limit, $linked_wallet, $card_design, $application_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Application limits updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating application limits!";
    }
    $update_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// Handle delete application
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $application_id = intval($_GET['id']);
    
    // Check if application exists
    $check_stmt = $conn->prepare("SELECT id FROM card_applications WHERE id = ?");
    $check_stmt->bind_param("i", $application_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        // Delete application
        $delete_stmt = $conn->prepare("DELETE FROM card_applications WHERE id = ?");
        $delete_stmt->bind_param("i", $application_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Application deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting application!";
        }
        $delete_stmt->close();
    } else {
        $_SESSION['error_msg'] = "Application not found!";
    }
    
    $check_stmt->close();
    
    header("Location: card_applications.php");
    exit();
}

// ============================================
// HELPER FUNCTIONS
// ============================================

// Generate unique card number
function generateCardNumber($conn) {
    $prefix = '4'; // Visa starts with 4
    $unique = false;
    $card_number = '';
    
    while (!$unique) {
        // Generate 15 random digits
        $random_digits = '';
        for ($i = 0; $i < 15; $i++) {
            $random_digits .= rand(0, 9);
        }
        
        $card_number = $prefix . $random_digits;
        
        // Check Luhn algorithm
        if (isValidLuhn($card_number)) {
            // Check if card number already exists
            $check_stmt = $conn->prepare("SELECT id FROM cards WHERE card_number = ?");
            $check_stmt->bind_param("s", $card_number);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows == 0) {
                $unique = true;
            }
            $check_stmt->close();
        }
    }
    
    return $card_number;
}

// Generate CVV
function generateCVV() {
    return str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
}

// Mask card number for display
function maskCardNumber($card_number) {
    return substr($card_number, 0, 4) . ' **** **** ' . substr($card_number, -4);
}

// Luhn algorithm validation
function isValidLuhn($number) {
    $sum = 0;
    $num_digits = strlen($number);
    $parity = $num_digits % 2;
    
    for ($i = 0; $i < $num_digits; $i++) {
        $digit = $number[$i];
        
        if ($i % 2 == $parity) {
            $digit *= 2;
            if ($digit > 9) {
                $digit -= 9;
            }
        }
        
        $sum += $digit;
    }
    
    return ($sum % 10 == 0);
}

// ============================================
// GET FILTER PARAMETERS
// ============================================

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$card_type_filter = isset($_GET['card_type']) ? $_GET['card_type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$kyc_filter = isset($_GET['kyc']) ? $_GET['kyc'] : '';
$min_score = isset($_GET['min_score']) ? intval($_GET['min_score']) : '';
$max_score = isset($_GET['max_score']) ? intval($_GET['max_score']) : '';

// Build WHERE clause
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (ca.application_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR ct.name LIKE ? OR ca.card_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssssss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    $where_clause .= " AND ca.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($card_type_filter) && $card_type_filter != 'all') {
    $where_clause .= " AND ct.id = ?";
    $params[] = $card_type_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(ca.application_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(ca.application_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($kyc_filter !== '') {
    if ($kyc_filter == 'verified') {
        $where_clause .= " AND ca.kyc_verified = 1";
    } elseif ($kyc_filter == 'not_verified') {
        $where_clause .= " AND ca.kyc_verified = 0";
    }
}

if ($min_score !== '') {
    $where_clause .= " AND ca.credit_score >= ?";
    $params[] = $min_score;
    $types .= 'i';
}

if ($max_score !== '') {
    $where_clause .= " AND ca.credit_score <= ?";
    $params[] = $max_score;
    $types .= 'i';
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM card_applications ca
                LEFT JOIN users u ON ca.user_id = u.id
                LEFT JOIN card_types ct ON ca.card_type_id = ct.id
                $where_clause";
$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_applications = $count_result->fetch_assoc()['total'];
$count_stmt->close();

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_applications / $limit);
$offset = ($page - 1) * $limit;

// Get applications with details
$query = "SELECT ca.*, 
          u.first_name, u.last_name, u.email, u.username, u.phone, u.country,
          ct.name as card_type_name, ct.type as card_type, ct.card_network, ct.daily_limit as type_daily_limit,
          ct.monthly_limit as type_monthly_limit, ct.atl_limit as type_atl_limit,
          DATEDIFF(NOW(), ca.application_date) as days_since_application,
          c.id as card_id, c.status as card_status,
          CASE 
            WHEN ca.status = 'draft' THEN 1
            WHEN ca.status = 'pending' THEN 2
            WHEN ca.status = 'under_review' THEN 3
            WHEN ca.status = 'approved' THEN 4
            WHEN ca.status = 'rejected' THEN 5
            WHEN ca.status = 'issued' THEN 6
            WHEN ca.status = 'active' THEN 7
            WHEN ca.status = 'suspended' THEN 8
            WHEN ca.status = 'expired' THEN 9
            WHEN ca.status = 'cancelled' THEN 10
            ELSE 11
          END as status_order
          FROM card_applications ca
          LEFT JOIN users u ON ca.user_id = u.id
          LEFT JOIN card_types ct ON ca.card_type_id = ct.id
          LEFT JOIN cards c ON ca.id = c.card_application_id
          $where_clause 
          ORDER BY status_order, ca.application_date DESC 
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

$applications = [];
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}
$stmt->close();

// Get total statistics
$stats_query = "SELECT 
    COUNT(*) as total_applications,
    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_applications,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
    SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review_applications,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_applications,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_applications,
    SUM(CASE WHEN status = 'issued' THEN 1 ELSE 0 END) as issued_applications,
    SUM(CASE WHEN kyc_verified = 1 THEN 1 ELSE 0 END) as kyc_verified_applications,
    AVG(credit_score) as avg_credit_score,
    MIN(application_date) as oldest_application,
    MAX(application_date) as latest_application
    FROM card_applications";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get card types for filter dropdown
$types_result = $conn->query("SELECT id, name FROM card_types WHERE is_active = 1 ORDER BY name");
$card_types = [];
while ($row = $types_result->fetch_assoc()) {
    $card_types[] = $row;
}

// Get status counts for chart data
$status_counts_query = "SELECT 
    status, 
    COUNT(*) as count 
    FROM card_applications 
    GROUP BY status 
    ORDER BY count DESC";
$status_counts_result = $conn->query($status_counts_query);
$status_counts = [];
while ($row = $status_counts_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}

// Get card designs
$designs = ['standard', 'gold', 'platinum', 'black', 'blue', 'red', 'green', 'silver'];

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
    <title>Card Applications | Admin Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        
        .stat-icon.applications { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.pending { background: rgba(255, 170, 0, 0.1); color: var(--warning-color); }
        .stat-icon.approved { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.rejected { background: rgba(255, 77, 109, 0.1); color: var(--danger-color); }
        .stat-icon.kyc { background: rgba(119, 0, 255, 0.1); color: var(--secondary-color); }
        .stat-icon.score { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        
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
        .badge-blue { background-color: rgba(0, 100, 255, 0.2); color: #0064ff; }
        .badge-orange { background-color: rgba(255, 100, 0, 0.2); color: #ff6400; }
        .badge-teal { background-color: rgba(0, 200, 200, 0.2); color: #00c8c8; }
        .badge-gray { background-color: rgba(100, 100, 100, 0.2); color: #646464; }
        
        /* Application status specific */
        .badge-draft { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-pending { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-under_review { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-approved { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-rejected { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-issued { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        .badge-active { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-suspended { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-expired { background-color: rgba(138, 138, 163, 0.2); color: var(--text-muted); }
        .badge-cancelled { background-color: rgba(255, 0, 204, 0.2); color: var(--accent-color); }
        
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
        
        .btn-success-admin {
            background-color: rgba(0, 255, 136, 0.2);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: var(--success-color);
            padding: 5px 10px;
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
            padding: 5px 10px;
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
            padding: 5px 10px;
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
        
        /* Chart container */
        .chart-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            height: 100%;
        }
        
        /* Application card */
        .application-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .application-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .application-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .application-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .application-number {
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .application-details {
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
        
        .detail-value.limit {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .detail-value.kyc-verified {
            color: var(--success-color);
        }
        
        .detail-value.kyc-not-verified {
            color: var(--warning-color);
        }
        
        /* KYC badge */
        .kyc-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .kyc-verified {
            background-color: rgba(0, 255, 136, 0.2);
            color: var(--success-color);
        }
        
        .kyc-not-verified {
            background-color: rgba(255, 170, 0, 0.2);
            color: var(--warning-color);
        }
        
        /* Credit score indicator */
        .credit-score {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .credit-excellent { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .credit-good { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .credit-fair { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .credit-poor { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        
        /* Timeline */
        .timeline {
            position: relative;
            padding-left: 30px;
            margin: 15px 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: rgba(0, 212, 255, 0.2);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 15px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: var(--primary-color);
        }
        
        .timeline-item.completed::before {
            background-color: var(--success-color);
        }
        
        .timeline-item.rejected::before {
            background-color: var(--danger-color);
        }
        
        .timeline-date {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .timeline-text {
            font-size: 0.9rem;
            color: var(--text-color);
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
            
            .application-details {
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
        
        /* Card display */
        .card-preview {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 12px;
            padding: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            min-height: 160px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .card-preview::before {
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
        
        .card-number-preview {
            font-family: 'Courier New', monospace;
            font-size: 1.2rem;
            letter-spacing: 2px;
            margin-bottom: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .card-chip-small {
            width: 30px;
            height: 22px;
            background: linear-gradient(135deg, #ffd700, #ffaa00);
            border-radius: 4px;
            position: relative;
            overflow: hidden;
        }
        
        .card-chip-small::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 1px;
            background: rgba(0,0,0,0.3);
            top: 50%;
            transform: translateY(-50%);
        }
        
        .card-chip-small::after {
            content: '';
            position: absolute;
            width: 1px;
            height: 100%;
            background: rgba(0,0,0,0.3);
            left: 50%;
            transform: translateX(-50%);
        }
        
        /* Notes section */
        .notes-section {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            border-left: 3px solid var(--primary-color);
        }
        
        .notes-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-color);
            margin-bottom: 8px;
        }
        
        .notes-content {
            font-size: 0.9rem;
            color: var(--text-muted);
            white-space: pre-line;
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
        
        /* Delivery address */
        .delivery-address {
            background-color: rgba(0, 212, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            border: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        .address-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .address-content {
            font-size: 0.9rem;
            color: var(--text-color);
            white-space: pre-line;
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
    // Update sidebar to highlight card applications
    $page_title = "Card Applications Management";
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
                <h3 class="mb-0">Card Applications Management</h3>
                <small class="text-muted">Review and manage card applications</small>
            </div>
            <div>
                <a href="cards.php" class="btn btn-outline-admin me-2">
                    <i class="fas fa-credit-card me-2"></i> Manage Cards
                </a>
                <a href="card_transactions.php" class="btn btn-outline-admin">
                    <i class="fas fa-exchange-alt me-2"></i> Card Transactions
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon applications">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_applications']); ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_applications']); ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon approved">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['approved_applications']); ?></div>
                    <div class="stat-label">Approved</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon rejected">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['rejected_applications']); ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon kyc">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['kyc_verified_applications']); ?></div>
                    <div class="stat-label">KYC Verified</div>
                </div>
            </div>
            
            <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon score">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['avg_credit_score'], 0); ?></div>
                    <div class="stat-label">Avg Credit Score</div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h6 class="mb-3">Application Status Distribution</h6>
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h6 class="mb-3">Application Timeline</h6>
                    <canvas id="timelineChart" height="200"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="table-container mb-4">
            <form method="GET" action="card_applications.php" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search applications..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="under_review" <?php echo $status_filter == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="issued" <?php echo $status_filter == 'issued' ? 'selected' : ''; ?>>Issued</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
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
                    <select class="form-select" name="kyc">
                        <option value="" <?php echo $kyc_filter == '' ? 'selected' : ''; ?>>All KYC</option>
                        <option value="verified" <?php echo $kyc_filter == 'verified' ? 'selected' : ''; ?>>Verified Only</option>
                        <option value="not_verified" <?php echo $kyc_filter == 'not_verified' ? 'selected' : ''; ?>>Not Verified</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="card_applications.php" class="btn btn-outline-admin w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
            
            <!-- Additional Filters -->
            <div class="row g-3 mt-2">
                <div class="col-md-3">
                    <input type="date" class="form-control" name="date_from" placeholder="From Date" 
                           value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control" name="date_to" placeholder="To Date" 
                           value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" name="min_score" placeholder="Min Credit Score" 
                           value="<?php echo $min_score !== '' ? $min_score : ''; ?>" min="0" max="850">
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control" name="max_score" placeholder="Max Credit Score" 
                           value="<?php echo $max_score !== '' ? $max_score : ''; ?>" min="0" max="850">
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="row g-3 mt-2">
                <div class="col-md-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-outline-admin flex-grow-1">
                            <i class="fas fa-filter me-2"></i> Apply All Filters
                        </button>
                        <button type="button" class="btn btn-outline-admin" onclick="exportApplications()">
                            <i class="fas fa-download me-2"></i> Export
                        </button>
                        <button type="button" class="btn btn-admin" onclick="showBulkActions()">
                            <i class="fas fa-cogs me-2"></i> Bulk Actions
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Applications List -->
        <div class="table-container">
            <?php if (empty($applications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-file-alt fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No applications found</h5>
                <?php if ($search || $status_filter || $card_type_filter || $date_from || $date_to || $kyc_filter || $min_score !== '' || $max_score !== ''): ?>
                    <a href="card_applications.php" class="btn btn-outline-admin mt-2">
                        <i class="fas fa-redo me-2"></i> Clear Filters
                    </a>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <?php foreach ($applications as $index => $app): ?>
                <div class="application-card">
                    <div class="application-header">
                        <div>
                            <div class="application-title">
                                Application #<?php echo $app['application_number'] ? htmlspecialchars($app['application_number']) : 'N/A'; ?>
                                <?php if ($app['card_id']): ?>
                                    <span class="badge badge-info ms-2">
                                        <i class="fas fa-credit-card me-1"></i> Card Created
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="application-number">
                                ID: <?php echo $app['id']; ?> | 
                                Applied: <?php echo date('M d, Y', strtotime($app['application_date'])); ?>
                                (<?php echo $app['days_since_application']; ?> days ago)
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <span class="badge badge-<?php echo $app['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
                            </span>
                            <span class="badge badge-<?php echo $app['card_type']; ?>">
                                <?php echo ucfirst($app['card_type']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-4">
                            <!-- User Information -->
                            <div class="detail-item">
                                <div class="detail-label">Applicant Information</div>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="user-avatar me-2">
                                        <?php echo strtoupper(substr($app['first_name'], 0, 1) . substr($app['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($app['email']); ?></div>
                                    </div>
                                </div>
                                <div class="small">
                                    <div>Phone: <?php echo htmlspecialchars($app['phone']); ?></div>
                                    <div>Country: <?php echo htmlspecialchars($app['country']); ?></div>
                                </div>
                            </div>
                            
                            <!-- KYC & Credit Score -->
                            <div class="detail-item">
                                <div class="detail-label">Verification Status</div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <span class="kyc-badge <?php echo $app['kyc_verified'] ? 'kyc-verified' : 'kyc-not-verified'; ?>">
                                            <i class="fas fa-<?php echo $app['kyc_verified'] ? 'check' : 'times'; ?> me-1"></i>
                                            KYC <?php echo $app['kyc_verified'] ? 'Verified' : 'Not Verified'; ?>
                                        </span>
                                    </div>
                                    <div>
                                        <?php 
                                        $score_class = '';
                                        if ($app['credit_score'] >= 750) $score_class = 'credit-excellent';
                                        elseif ($app['credit_score'] >= 700) $score_class = 'credit-good';
                                        elseif ($app['credit_score'] >= 650) $score_class = 'credit-fair';
                                        else $score_class = 'credit-poor';
                                        ?>
                                        <span class="credit-score <?php echo $score_class; ?>">
                                            <i class="fas fa-chart-bar me-1"></i>
                                            Score: <?php echo $app['credit_score']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Timeline -->
                            <div class="detail-item">
                                <div class="detail-label">Application Timeline</div>
                                <div class="timeline">
                                    <div class="timeline-item completed">
                                        <div class="timeline-date"><?php echo date('M d, Y', strtotime($app['application_date'])); ?></div>
                                        <div class="timeline-text">Application Submitted</div>
                                    </div>
                                    
                                    <?php if ($app['approved_date']): ?>
                                    <div class="timeline-item completed">
                                        <div class="timeline-date"><?php echo date('M d, Y', strtotime($app['approved_date'])); ?></div>
                                        <div class="timeline-text">Application Approved</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['rejected_date']): ?>
                                    <div class="timeline-item rejected">
                                        <div class="timeline-date"><?php echo date('M d, Y', strtotime($app['rejected_date'])); ?></div>
                                        <div class="timeline-text">Application Rejected</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['issued_date']): ?>
                                    <div class="timeline-item completed">
                                        <div class="timeline-date"><?php echo date('M d, Y', strtotime($app['issued_date'])); ?></div>
                                        <div class="timeline-text">Card Issued</div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['expiry_date']): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-date"><?php echo date('M d, Y', strtotime($app['expiry_date'])); ?></div>
                                        <div class="timeline-text">Card Expiry Date</div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Card Details -->
                            <div class="detail-item">
                                <div class="detail-label">Card Information</div>
                                <div class="mb-3">
                                    <div class="fw-bold"><?php echo htmlspecialchars($app['card_type_name']); ?></div>
                                    <div class="small text-muted">
                                        <span class="badge badge-<?php echo $app['card_network']; ?> me-1">
                                            <?php echo strtoupper($app['card_network']); ?>
                                        </span>
                                        Type: <?php echo ucfirst($app['card_type']); ?>
                                    </div>
                                </div>
                                
                                <?php if ($app['card_number']): ?>
                                <div class="card-preview mb-3">
                                    <div>
                                        <div class="small"><?php echo htmlspecialchars($app['card_type_name']); ?></div>
                                        <div class="card-number-preview"><?php echo maskCardNumber($app['card_number']); ?></div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-end">
                                        <div>
                                            <div class="small">Expires</div>
                                            <div class="small fw-bold"><?php echo date('m/y', strtotime($app['expiry_date'])); ?></div>
                                        </div>
                                        <div class="card-chip-small"></div>
                                    </div>
                                </div>
                                
                                <div class="small text-muted">
                                    <div>Full Number: <?php echo htmlspecialchars($app['card_number']); ?></div>
                                    <div>CVV: <?php echo $app['cvv']; ?></div>
                                    <div>PIN: ****</div>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Card details will be generated upon approval
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Limits -->
                            <div class="detail-item">
                                <div class="detail-label">Requested Limits</div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between">
                                        <span>Daily Spending:</span>
                                        <span class="detail-value limit">$<?php echo number_format($app['daily_spending_limit'], 2); ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        Type Limit: $<?php echo number_format($app['type_daily_limit'], 2); ?>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between">
                                        <span>Monthly Spending:</span>
                                        <span class="detail-value limit">$<?php echo number_format($app['monthly_spending_limit'], 2); ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        Type Limit: $<?php echo number_format($app['type_monthly_limit'], 2); ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="d-flex justify-content-between">
                                        <span>ATM Withdrawal:</span>
                                        <span class="detail-value limit">$<?php echo number_format($app['atm_withdrawal_limit'], 2); ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        Type Limit: $<?php echo number_format($app['type_atl_limit'], 2); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Application Details -->
                            <div class="detail-item">
                                <div class="detail-label">Application Details</div>
                                <div class="mb-2">
                                    <span class="fw-bold">Linked Wallet:</span>
                                    <span class="badge badge-info ms-2"><?php echo ucfirst($app['linked_wallet']); ?></span>
                                </div>
                                <div class="mb-2">
                                    <span class="fw-bold">Card Design:</span>
                                    <span class="ms-2"><?php echo ucfirst($app['card_design']); ?></span>
                                </div>
                                <div class="mb-2">
                                    <span class="fw-bold">Status:</span>
                                    <span class="badge badge-<?php echo $app['status']; ?> ms-2">
                                        <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
                                    </span>
                                </div>
                                <?php if ($app['rejection_reason']): ?>
                                <div class="mb-2">
                                    <span class="fw-bold">Rejection Reason:</span>
                                    <div class="text-danger small mt-1"><?php echo htmlspecialchars($app['rejection_reason']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Delivery Address -->
                            <?php if ($app['delivery_address']): ?>
                            <div class="delivery-address">
                                <div class="address-label">Delivery Address</div>
                                <div class="address-content"><?php echo nl2br(htmlspecialchars($app['delivery_address'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Admin Notes -->
                            <?php if ($app['admin_notes']): ?>
                            <div class="notes-section">
                                <div class="notes-label">Admin Notes</div>
                                <div class="notes-content"><?php echo nl2br(htmlspecialchars($app['admin_notes'])); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Quick Actions -->
                            <div class="quick-actions">
                                <?php if (in_array($app['status'], ['draft', 'pending', 'under_review'])): ?>
                                <button class="btn btn-success-admin action-button" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#approveModal<?php echo $app['id']; ?>">
                                    <i class="fas fa-check me-1"></i> Approve
                                </button>
                                
                                <button class="btn btn-danger-admin action-button" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#rejectModal<?php echo $app['id']; ?>">
                                    <i class="fas fa-times me-1"></i> Reject
                                </button>
                                <?php endif; ?>
                                
                                <button class="btn btn-outline-admin action-button" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#statusModal<?php echo $app['id']; ?>">
                                    <i class="fas fa-cog me-1"></i> Status
                                </button>
                                
                                <button class="btn btn-outline-admin action-button" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#kycModal<?php echo $app['id']; ?>">
                                    <i class="fas fa-user-check me-1"></i> KYC
                                </button>
                                
                                <button class="btn btn-outline-admin action-button" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#limitsModal<?php echo $app['id']; ?>">
                                    <i class="fas fa-sliders-h me-1"></i> Limits
                                </button>
                                
                                <button class="btn btn-danger-admin action-button" 
                                        onclick="confirmDelete(<?php echo $app['id']; ?>, 'Application #<?php echo $app['application_number'] ? htmlspecialchars($app['application_number']) : $app['id']; ?>')">
                                    <i class="fas fa-trash me-1"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- ============================================
                    MODALS FOR EACH APPLICATION
                ============================================ -->
                
                <!-- Approve Modal -->
                <div class="modal fade" id="approveModal<?php echo $app['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Approve Application</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="card_applications.php">
                                <div class="modal-body">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <strong>Confirm Approval</strong>
                                        <p class="mb-0 mt-2">
                                            Approving this application will:
                                        </p>
                                        <ul class="mb-0">
                                            <li>Generate a new card number and CVV</li>
                                            <li>Set card expiry to 3 years from now</li>
                                            <li>Create a card in the system</li>
                                            <li>Change application status to "approved"</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Application Details</label>
                                        <div class="small text-muted">
                                            <div>Applicant: <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></div>
                                            <div>Card Type: <?php echo htmlspecialchars($app['card_type_name']); ?></div>
                                            <div>Requested Limits: 
                                                Daily: $<?php echo number_format($app['daily_spending_limit'], 2); ?>, 
                                                Monthly: $<?php echo number_format($app['monthly_spending_limit'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="confirm_approve" id="confirmApprove<?php echo $app['id']; ?>" required>
                                            <label class="form-check-label" for="confirmApprove<?php echo $app['id']; ?>">
                                                I confirm that I want to approve this application
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" name="approve_application" class="btn btn-admin">Approve Application</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Reject Modal -->
                <div class="modal fade" id="rejectModal<?php echo $app['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Reject Application</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="card_applications.php">
                                <div class="modal-body">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Confirm Rejection</strong>
                                        <p class="mb-0 mt-2">
                                            Rejecting this application will:
                                        </p>
                                        <ul class="mb-0">
                                            <li>Change application status to "rejected"</li>
                                            <li>Record the rejection reason</li>
                                            <li>Notify the applicant</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Rejection Reason *</label>
                                        <textarea class="form-control" name="rejection_reason" rows="4" 
                                                  placeholder="Provide reason for rejection..." required></textarea>
                                        <div class="form-text">
                                            This reason will be visible to the applicant.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="confirm_reject" id="confirmReject<?php echo $app['id']; ?>" required>
                                            <label class="form-check-label" for="confirmReject<?php echo $app['id']; ?>">
                                                I confirm that I want to reject this application
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" name="reject_application" class="btn btn-danger-admin">Reject Application</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Status Update Modal -->
                <div class="modal fade" id="statusModal<?php echo $app['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Update Application Status</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="card_applications.php">
                                <div class="modal-body">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Current Status</label>
                                        <div class="fw-bold">
                                            <span class="badge badge-<?php echo $app['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">New Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="draft" <?php echo $app['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                            <option value="pending" <?php echo $app['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="under_review" <?php echo $app['status'] == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                            <option value="approved" <?php echo $app['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                            <option value="rejected" <?php echo $app['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            <option value="issued" <?php echo $app['status'] == 'issued' ? 'selected' : ''; ?>>Issued</option>
                                            <option value="cancelled" <?php echo $app['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Admin Notes (Optional)</label>
                                        <textarea class="form-control" name="admin_notes" rows="3"><?php echo htmlspecialchars($app['admin_notes']); ?></textarea>
                                        <div class="form-text">Internal notes only, not visible to applicant.</div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <small>Status changes will be logged in the application timeline.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" name="update_status" class="btn btn-admin">Update Status</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- KYC Update Modal -->
                <div class="modal fade" id="kycModal<?php echo $app['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Update KYC Status</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="card_applications.php">
                                <div class="modal-body">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="kyc_verified" 
                                                   id="kycVerified<?php echo $app['id']; ?>" <?php echo $app['kyc_verified'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="kycVerified<?php echo $app['id']; ?>">
                                                KYC Verified
                                            </label>
                                        </div>
                                        <div class="form-text">
                                            Mark this application as KYC verified. This affects approval eligibility.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Credit Score</label>
                                        <input type="number" class="form-control" name="credit_score" 
                                               value="<?php echo $app['credit_score']; ?>" min="300" max="850">
                                        <div class="form-text">
                                            Credit score range: 300-850. Used for risk assessment.
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <small>Note: KYC verification is required for card approval.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" name="update_kyc" class="btn btn-admin">Update KYC Status</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Limits Update Modal -->
                <div class="modal fade" id="limitsModal<?php echo $app['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Update Application Limits</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="card_applications.php">
                                <div class="modal-body">
                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Daily Spending Limit ($)</label>
                                            <input type="number" class="form-control" name="daily_limit" 
                                                   value="<?php echo $app['daily_spending_limit']; ?>" step="0.01" min="0" max="<?php echo $app['type_daily_limit']; ?>" required>
                                            <div class="form-text">
                                                Type Limit: $<?php echo number_format($app['type_daily_limit'], 2); ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Monthly Spending Limit ($)</label>
                                            <input type="number" class="form-control" name="monthly_limit" 
                                                   value="<?php echo $app['monthly_spending_limit']; ?>" step="0.01" min="0" max="<?php echo $app['type_monthly_limit']; ?>" required>
                                            <div class="form-text">
                                                Type Limit: $<?php echo number_format($app['type_monthly_limit'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">ATM Withdrawal Limit ($)</label>
                                            <input type="number" class="form-control" name="atm_limit" 
                                                   value="<?php echo $app['atm_withdrawal_limit']; ?>" step="0.01" min="0" max="<?php echo $app['type_atl_limit']; ?>" required>
                                            <div class="form-text">
                                                Type Limit: $<?php echo number_format($app['type_atl_limit'], 2); ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Linked Wallet</label>
                                            <select class="form-select" name="linked_wallet">
                                                <option value="profit" <?php echo $app['linked_wallet'] == 'profit' ? 'selected' : ''; ?>>Profit Only</option>
                                                <option value="deposit" <?php echo $app['linked_wallet'] == 'deposit' ? 'selected' : ''; ?>>Deposit Only</option>
                                                <option value="both" <?php echo $app['linked_wallet'] == 'both' ? 'selected' : ''; ?>>Both Wallets</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Card Design</label>
                                        <select class="form-select" name="card_design">
                                            <?php foreach ($designs as $design): ?>
                                                <option value="<?php echo $design; ?>" <?php echo $app['card_design'] == $design ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($design); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <small>Note: These limits cannot exceed the card type's maximum limits.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" name="update_limits" class="btn btn-admin">Update Limits</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&kyc=<?php echo $kyc_filter; ?>&min_score=<?php echo $min_score; ?>&max_score=<?php echo $max_score; ?>">Previous</a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&kyc=<?php echo $kyc_filter; ?>&min_score=<?php echo $min_score; ?>&max_score=<?php echo $max_score; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&card_type=<?php echo $card_type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&kyc=<?php echo $kyc_filter; ?>&min_score=<?php echo $min_score; ?>&max_score=<?php echo $max_score; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                
                <!-- Summary -->
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                    <div class="text-muted">
                        Showing <?php echo count($applications); ?> of <?php echo $total_applications; ?> applications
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
                    <div class="mb-3">
                        <label class="form-label">Select Action</label>
                        <select class="form-select" id="bulkAction">
                            <option value="">Choose action...</option>
                            <option value="approve">Approve Selected</option>
                            <option value="reject">Reject Selected</option>
                            <option value="cancel">Cancel Selected</option>
                            <option value="update_status">Update Status</option>
                            <option value="export">Export Selected</option>
                        </select>
                    </div>
                    
                    <div id="bulkActionDetails" style="display: none;">
                        <!-- Dynamic content will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-admin" id="executeBulkAction">Execute</button>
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
        
        // Function to confirm application deletion
        function confirmDelete(applicationId, applicationName) {
            if (confirm(`Are you sure you want to delete "${applicationName}"? This action cannot be undone!`)) {
                window.location.href = `card_applications.php?action=delete&id=${applicationId}`;
            }
        }
        
        // Function to export applications data
        function exportApplications() {
            alert('Export functionality will generate a CSV file with all filtered applications.');
        }
        
        // Function to show bulk actions modal
        function showBulkActions() {
            const modal = new bootstrap.Modal(document.getElementById('bulkActionsModal'));
            modal.show();
        }
        
        // Bulk action selection handler
        document.getElementById('bulkAction').addEventListener('change', function() {
            const action = this.value;
            const detailsDiv = document.getElementById('bulkActionDetails');
            
            if (action === '') {
                detailsDiv.style.display = 'none';
                return;
            }
            
            let html = '';
            
            switch(action) {
                case 'approve':
                    html = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Approve all selected applications. This will generate cards for each approved application.
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="confirmBulkApprove">
                            <label class="form-check-label" for="confirmBulkApprove">
                                I confirm I want to approve all selected applications
                            </label>
                        </div>
                    `;
                    break;
                    
                case 'reject':
                    html = `
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle me-2"></i>
                            Reject all selected applications. A reason is required.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rejection Reason</label>
                            <textarea class="form-control" id="bulkRejectionReason" rows="3" 
                                      placeholder="Reason for rejection..."></textarea>
                        </div>
                    `;
                    break;
                    
                case 'update_status':
                    html = `
                        <div class="mb-3">
                            <label class="form-label">New Status</label>
                            <select class="form-select" id="bulkNewStatus">
                                <option value="pending">Pending</option>
                                <option value="under_review">Under Review</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Admin Notes (Optional)</label>
                            <textarea class="form-control" id="bulkAdminNotes" rows="3"></textarea>
                        </div>
                    `;
                    break;
                    
                case 'export':
                    html = `
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Export all selected applications to CSV format.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Export Format</label>
                            <select class="form-select" id="exportFormat">
                                <option value="csv">CSV (Excel)</option>
                                <option value="json">JSON</option>
                                <option value="pdf">PDF</option>
                            </select>
                        </div>
                    `;
                    break;
            }
            
            detailsDiv.innerHTML = html;
            detailsDiv.style.display = 'block';
        });
        
        // Execute bulk action
        document.getElementById('executeBulkAction').addEventListener('click', function() {
            const action = document.getElementById('bulkAction').value;
            
            if (!action) {
                alert('Please select an action first.');
                return;
            }
            
            // In a real implementation, this would collect selected application IDs
            // and submit them via AJAX or form submission
            alert(`Bulk action "${action}" would be executed on selected applications.`);
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('bulkActionsModal'));
            modal.hide();
        });
        
        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Status Distribution Chart
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            const statusColors = {
                'draft': '#8a8aa3',
                'pending': '#ffaa00',
                'under_review': '#00d4ff',
                'approved': '#00ff88',
                'rejected': '#ff4d6d',
                'issued': '#7700ff',
                'active': '#00ff88',
                'suspended': '#ffaa00',
                'expired': '#8a8aa3',
                'cancelled': '#ff00cc'
            };
            
            const statusLabels = {
                'draft': 'Draft',
                'pending': 'Pending',
                'under_review': 'Under Review',
                'approved': 'Approved',
                'rejected': 'Rejected',
                'issued': 'Issued',
                'active': 'Active',
                'suspended': 'Suspended',
                'expired': 'Expired',
                'cancelled': 'Cancelled'
            };
            
            const statusData = {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [],
                    borderWidth: 1,
                    borderColor: 'rgba(255, 255, 255, 0.1)'
                }]
            };
            
            // Add data for each status
            for (const [status, label] of Object.entries(statusLabels)) {
                if (<?php echo isset($status_counts[$status]) ? 'true' : 'false'; ?>) {
                    statusData.labels.push(label);
                    statusData.datasets[0].data.push(<?php echo $status_counts[$status] ?? 0; ?>);
                    statusData.datasets[0].backgroundColor.push(statusColors[status]);
                }
            }
            
            new Chart(statusCtx, {
                type: 'doughnut',
                data: statusData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: 'var(--text-color)',
                                padding: 20
                            }
                        }
                    }
                }
            });
            
            // Timeline Chart (Applications over time)
            const timelineCtx = document.getElementById('timelineChart').getContext('2d');
            
            // In a real implementation, you would fetch actual timeline data
            // For now, we'll create sample data
            const timelineData = {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Applications',
                    data: [12, 19, 15, 25, 22, 30, 28, 35, 32, 40, 38, 45],
                    backgroundColor: 'rgba(0, 212, 255, 0.2)',
                    borderColor: 'rgba(0, 212, 255, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            };
            
            new Chart(timelineCtx, {
                type: 'line',
                data: timelineData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 212, 255, 0.1)'
                            },
                            ticks: {
                                color: 'var(--text-color)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 212, 255, 0.1)'
                            },
                            ticks: {
                                color: 'var(--text-color)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: 'var(--text-color)'
                            }
                        }
                    }
                }
            });
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
        
        // Quick status change function
        function quickStatusChange(applicationId, newStatus) {
            if (confirm(`Change application status to ${newStatus}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'card_applications.php';
                
                const appIdInput = document.createElement('input');
                appIdInput.type = 'hidden';
                appIdInput.name = 'application_id';
                appIdInput.value = applicationId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = newStatus;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'update_status';
                actionInput.value = '1';
                
                form.appendChild(appIdInput);
                form.appendChild(statusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // View application details in full screen
        function viewApplicationDetails(applicationId) {
            // This would typically open a modal or redirect to a detailed view
            window.open(`view_application.php?id=${applicationId}`, '_blank');
        }
        
        // Auto-generate application number if missing
        function generateAppNumber(appId) {
            const today = new Date();
            const dateStr = today.getFullYear() + 
                           String(today.getMonth() + 1).padStart(2, '0') + 
                           String(today.getDate()).padStart(2, '0');
            const appNumber = 'APP-' + dateStr + '-' + String(appId).padStart(6, '0');
            
            if (confirm(`Generate application number: ${appNumber}?`)) {
                // This would typically be an AJAX call
                alert('Application number generated: ' + appNumber);
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>