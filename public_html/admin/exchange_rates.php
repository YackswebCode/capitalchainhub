<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Check if user has permission (assuming admin or super_admin can manage exchange rates)
$conn = getConnection();
$admin_id = $_SESSION['admin_id'];
$admin_check = $conn->prepare("SELECT role, full_name FROM admin_users WHERE id = ?");
$admin_check->bind_param("i", $admin_id);
$admin_check->execute();
$admin_result = $admin_check->get_result();
$admin_data = $admin_result->fetch_assoc();

// Allow admin and super_admin roles
if (!in_array($admin_data['role'], ['admin', 'super_admin'])) {
    header('Location: dashboard');
    exit();
}

// Get database connection
$conn = getConnection();

// Define supported currencies
$supported_currencies = [
    'USD' => 'USD – United States Dollar',
    'GBP' => 'GBP – British Pound',
    'ZAR' => 'ZAR – South African Rand',
    'MXN' => 'MXN – Mexican Peso',
    'BWP' => 'BWP – Botswana Pula',
    'ZiG' => 'ZiG – Zimbabwe Gold',
    'INR' => 'INR – Indian Rupee',
    'AUD' => 'AUD – Australian Dollar',
    'CNY' => 'CNY – Chinese Yuan',
    'ZMW' => 'ZMW – Zambian Kwacha',
    'CAD' => 'CAD – Canadian Dollar',
    'PEN' => 'PEN – Peruvian Sol',
    'HNL' => 'HNL – Honduran Lempira',
    'VED' => 'VED – Venezuelan Bolívar',
    'PKR' => 'PKR – Pakistani Rupee',
    'IRR' => 'IRR – Iranian Rial',
    'BRL' => 'BRL – Brazilian Real',
    'ILS' => 'ILS – Israeli New Shekel',
    'BDT' => 'BDT – Bangladeshi Taka',
    'LSL' => 'LSL – Lesotho Loti',
    'USDT' => 'USDT – Tether (USDT)',
    'BTC' => 'BTC – Bitcoin',
    'USDC' => 'USDC – USD Coin'
];

// Handle form submissions
$message = '';
$message_type = '';

// Add new exchange rate
if (isset($_POST['add_exchange_rate'])) {
    $from_currency = $conn->real_escape_string($_POST['from_currency']);
    $to_currency = $conn->real_escape_string($_POST['to_currency']);
    $rate = floatval($_POST['rate']);
    $fee_percentage = floatval($_POST['fee_percentage']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = !empty($_POST['max_amount']) ? floatval($_POST['max_amount']) : NULL;
    $status = $conn->real_escape_string($_POST['status']);
    
    // Validate currency pair
    if ($from_currency === $to_currency) {
        $message = 'From and To currencies cannot be the same!';
        $message_type = 'error';
    } else {
        // Check if exchange rate already exists for this pair
        $check_rate = $conn->prepare("SELECT id FROM exchange_rates WHERE from_currency = ? AND to_currency = ?");
        $check_rate->bind_param("ss", $from_currency, $to_currency);
        $check_rate->execute();
        $check_result = $check_rate->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = 'Exchange rate already exists for this currency pair!';
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare("INSERT INTO exchange_rates (from_currency, to_currency, rate, fee_percentage, min_amount, max_amount, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddddss", $from_currency, $to_currency, $rate, $fee_percentage, $min_amount, $max_amount, $status, $admin_id);
            
            if ($stmt->execute()) {
                // Also create the reverse rate if it doesn't exist
                $reverse_rate = 1 / $rate;
                $reverse_fee = $fee_percentage; // You might want different fee for reverse
                
                $check_reverse = $conn->prepare("SELECT id FROM exchange_rates WHERE from_currency = ? AND to_currency = ?");
                $check_reverse->bind_param("ss", $to_currency, $from_currency);
                $check_reverse->execute();
                $reverse_result = $check_reverse->get_result();
                
                if ($reverse_result->num_rows === 0) {
                    $reverse_stmt = $conn->prepare("INSERT INTO exchange_rates (from_currency, to_currency, rate, fee_percentage, min_amount, max_amount, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $reverse_stmt->bind_param("ssddddss", $to_currency, $from_currency, $reverse_rate, $reverse_fee, $min_amount, $max_amount, $status, $admin_id);
                    $reverse_stmt->execute();
                    $reverse_stmt->close();
                }
                $check_reverse->close();
                
                $message = 'Exchange rate added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding exchange rate: ' . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
        $check_rate->close();
    }
}

// Update exchange rate
if (isset($_POST['update_exchange_rate'])) {
    $id = intval($_POST['exchange_rate_id']);
    $rate = floatval($_POST['rate']);
    $fee_percentage = floatval($_POST['fee_percentage']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = !empty($_POST['max_amount']) ? floatval($_POST['max_amount']) : NULL;
    $status = $conn->real_escape_string($_POST['status']);
    
    // Get current exchange rate to update reverse rate
    $get_current = $conn->prepare("SELECT from_currency, to_currency, rate FROM exchange_rates WHERE id = ?");
    $get_current->bind_param("i", $id);
    $get_current->execute();
    $current_result = $get_current->get_result();
    $current_data = $current_result->fetch_assoc();
    $get_current->close();
    
    $stmt = $conn->prepare("UPDATE exchange_rates SET rate = ?, fee_percentage = ?, min_amount = ?, max_amount = ?, status = ?, updated_by = ? WHERE id = ?");
    $stmt->bind_param("ddddssi", $rate, $fee_percentage, $min_amount, $max_amount, $status, $admin_id, $id);
    
    if ($stmt->execute()) {
        // Update reverse rate if exists
        $reverse_rate = 1 / $rate;
        $update_reverse = $conn->prepare("UPDATE exchange_rates SET rate = ?, updated_by = ? WHERE from_currency = ? AND to_currency = ?");
        $update_reverse->bind_param("dsss", $reverse_rate, $admin_id, $current_data['to_currency'], $current_data['from_currency']);
        $update_reverse->execute();
        $update_reverse->close();
        
        $message = 'Exchange rate updated successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error updating exchange rate: ' . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Delete exchange rate
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get the exchange rate to also delete reverse
    $get_rate = $conn->prepare("SELECT from_currency, to_currency FROM exchange_rates WHERE id = ?");
    $get_rate->bind_param("i", $id);
    $get_rate->execute();
    $rate_result = $get_rate->get_result();
    $rate_data = $rate_result->fetch_assoc();
    $get_rate->close();
    
    $stmt = $conn->prepare("DELETE FROM exchange_rates WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Also delete reverse rate
        $delete_reverse = $conn->prepare("DELETE FROM exchange_rates WHERE from_currency = ? AND to_currency = ?");
        $delete_reverse->bind_param("ss", $rate_data['to_currency'], $rate_data['from_currency']);
        $delete_reverse->execute();
        $delete_reverse->close();
        
        $message = 'Exchange rate deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error deleting exchange rate: ' . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Toggle exchange rate status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    
    // Get current status
    $get_status = $conn->prepare("SELECT status, from_currency, to_currency FROM exchange_rates WHERE id = ?");
    $get_status->bind_param("i", $id);
    $get_status->execute();
    $status_result = $get_status->get_result();
    $status_data = $status_result->fetch_assoc();
    $get_status->close();
    
    $new_status = $status_data['status'] == 'active' ? 'inactive' : 'active';
    
    $stmt = $conn->prepare("UPDATE exchange_rates SET status = ?, updated_by = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_status, $admin_id, $id);
    
    if ($stmt->execute()) {
        // Also toggle reverse rate
        $toggle_reverse = $conn->prepare("UPDATE exchange_rates SET status = ?, updated_by = ? WHERE from_currency = ? AND to_currency = ?");
        $toggle_reverse->bind_param("ssss", $new_status, $admin_id, $status_data['to_currency'], $status_data['from_currency']);
        $toggle_reverse->execute();
        $toggle_reverse->close();
        
        $message = 'Exchange rate status updated successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error updating exchange rate status: ' . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Get exchange rate data for editing
$edit_rate = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM exchange_rates WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_rate = $result->fetch_assoc();
    $stmt->close();
}

// Get all exchange rates with admin names
$query = "SELECT er.*, 
          creator.full_name as created_by_name,
          updater.full_name as updated_by_name
          FROM exchange_rates er
          LEFT JOIN admin_users creator ON er.created_by = creator.id
          LEFT JOIN admin_users updater ON er.updated_by = updater.id
          ORDER BY er.from_currency, er.to_currency";
$result = $conn->query($query);
$exchange_rates = [];
while ($row = $result->fetch_assoc()) {
    $exchange_rates[] = $row;
}

// Calculate conversion for preview
$preview_amount = 100;
$preview_from = 'USD';
$preview_to = 'GBP';
$preview_result = '';
if (isset($_GET['preview'])) {
    $preview_from = $_GET['preview_from'] ?? 'USD';
    $preview_to = $_GET['preview_to'] ?? 'GBP';
    $preview_amount = floatval($_GET['preview_amount'] ?? 100);
    
    if ($preview_from !== $preview_to) {
        $preview_stmt = $conn->prepare("SELECT rate, fee_percentage FROM exchange_rates WHERE from_currency = ? AND to_currency = ? AND status = 'active'");
        $preview_stmt->bind_param("ss", $preview_from, $preview_to);
        $preview_stmt->execute();
        $preview_result_set = $preview_stmt->get_result();
        
        if ($preview_result_set->num_rows > 0) {
            $preview_data = $preview_result_set->fetch_assoc();
            $converted = $preview_amount * $preview_data['rate'];
            $fee = $converted * ($preview_data['fee_percentage'] / 100);
            $final_amount = $converted - $fee;
            
            $preview_result = [
                'rate' => $preview_data['rate'],
                'fee_percentage' => $preview_data['fee_percentage'],
                'converted' => $converted,
                'fee' => $fee,
                'final' => $final_amount
            ];
        }
        $preview_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exchange Rates | CapitalChainHub</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables for tables -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <!-- Select2 for better dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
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
        }
        
        .form-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 25px;
        }
        
        .form-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-color);
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Tables */
        .table-container {
            background-color: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            margin-bottom: 20px;
            overflow-x: auto;
        }
        
        .table {
            color: var(--text-color);
            width: 100%;
            min-width: 800px;
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
            padding: 15px 12px;
            font-weight: 600;
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            padding: 12px;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        /* Form Controls */
        .form-control, .form-select {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            background-color: rgba(0, 0, 0, 0.4);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        .form-label {
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        /* Currency pair display */
        .currency-pair {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .currency-from, .currency-to {
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            min-width: 80px;
            text-align: center;
        }
        
        .currency-from {
            background-color: rgba(0, 212, 255, 0.1);
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
        }
        
        .currency-to {
            background-color: rgba(119, 0, 255, 0.1);
            border: 1px solid var(--secondary-color);
            color: var(--secondary-color);
        }
        
        .exchange-arrow {
            color: var(--text-muted);
            font-size: 1.2rem;
        }
        
        /* Rate display */
        .rate-display {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--success-color);
            background-color: rgba(0, 255, 136, 0.1);
            padding: 8px 12px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid rgba(0, 255, 136, 0.3);
        }
        
        /* Fee display */
        .fee-display {
            font-size: 0.9rem;
            color: var(--warning-color);
            background-color: rgba(255, 170, 0, 0.1);
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid rgba(255, 170, 0, 0.3);
        }
        
        /* Amount limits */
        .amount-limits {
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        
        /* Status badges */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
        }
        
        .badge-success { background-color: rgba(0, 255, 136, 0.2); color: var(--success-color); }
        .badge-warning { background-color: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .badge-danger { background-color: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .badge-info { background-color: rgba(0, 212, 255, 0.2); color: var(--info-color); }
        .badge-primary { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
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
        
        .btn-danger-admin {
            background: linear-gradient(90deg, var(--danger-color), #ff2a6d);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-danger-admin:hover {
            background: linear-gradient(90deg, #ff2a6d, var(--danger-color));
            color: white;
        }
        
        .btn-success-admin {
            background: linear-gradient(90deg, var(--success-color), #00cc6a);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-success-admin:hover {
            background: linear-gradient(90deg, #00cc6a, var(--success-color));
            color: white;
        }
        
        /* Message alerts */
        .alert-message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background-color: rgba(0, 255, 136, 0.1);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--success-color);
        }
        
        .alert-error {
            background-color: rgba(255, 77, 109, 0.1);
            border-color: rgba(255, 77, 109, 0.3);
            color: var(--danger-color);
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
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
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 20px;
            }
            
            .main-content {
                padding: 15px;
            }
            
            .currency-pair {
                flex-direction: column;
                gap: 5px;
            }
        }
        
        /* Page Loading Animation */
        .page-content {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Action buttons in table */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: nowrap;
        }
        
        .btn-icon {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            padding: 0;
        }
        
        /* Preview Calculator */
        .preview-calculator {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .preview-result {
            background-color: var(--card-bg);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            border-left: 4px solid var(--success-color);
        }
        
        /* Select2 customization */
        .select2-container--default .select2-selection--single {
            background-color: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(0, 212, 255, 0.2) !important;
            border-radius: 8px !important;
            height: 45px !important;
            color: var(--text-color) !important;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: var(--text-color) !important;
            line-height: 45px !important;
            padding-left: 15px !important;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 45px !important;
            right: 10px !important;
        }
        
        .select2-container--default .select2-results__option--selected {
            background-color: rgba(0, 212, 255, 0.2) !important;
        }
        
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: rgba(0, 212, 255, 0.1) !important;
            color: var(--primary-color) !important;
        }
        
        .select2-dropdown {
            background-color: var(--card-bg) !important;
            border: 1px solid rgba(0, 212, 255, 0.2) !important;
            color: var(--text-color) !important;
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
    
    <?php include('layout/sidebar.php');?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php include('layout/navbar.php');?>
        
        <!-- Page Title -->
        <div class="top-navbar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0">Manage Exchange Rates</h3>
                    <p class="mb-0 text-muted">Add, edit, and delete currency exchange rates</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo substr($_SESSION['admin_email'] ?? 'A', 0, 1); ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?php echo $_SESSION['admin_email'] ?? 'Admin'; ?></div>
                        <small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $admin_data['role'])); ?></small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Message Alert -->
        <?php if ($message): ?>
        <div class="alert-message alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
            <div class="d-flex align-items-center">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <span><?php echo $message; ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Preview Calculator -->
        <div class="preview-calculator">
            <h5 class="mb-3"><i class="fas fa-calculator me-2"></i> Exchange Rate Calculator</h5>
            <form method="GET" action="" class="row g-3">
                <input type="hidden" name="preview" value="1">
                <div class="col-md-3">
                    <label class="form-label">From Currency</label>
                    <select class="form-select" name="preview_from">
                        <?php foreach ($supported_currencies as $code => $name): ?>
                        <option value="<?php echo $code; ?>" <?php echo $preview_from == $code ? 'selected' : ''; ?>>
                            <?php echo $code; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">To Currency</label>
                    <select class="form-select" name="preview_to">
                        <?php foreach ($supported_currencies as $code => $name): ?>
                        <option value="<?php echo $code; ?>" <?php echo $preview_to == $code ? 'selected' : ''; ?>>
                            <?php echo $code; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Amount</label>
                    <input type="number" class="form-control" name="preview_amount" value="<?php echo $preview_amount; ?>" step="0.01" min="0.01">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-admin w-100">
                        <i class="fas fa-calculator me-2"></i> Calculate
                    </button>
                </div>
            </form>
            
            <?php if ($preview_result): ?>
            <div class="preview-result">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Exchange Rate:</strong> 1 <?php echo $preview_from; ?> = <?php echo number_format($preview_result['rate'], 8); ?> <?php echo $preview_to; ?></p>
                        <p class="mb-1"><strong>Fee Percentage:</strong> <?php echo number_format($preview_result['fee_percentage'], 2); ?>%</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Amount:</strong> <?php echo number_format($preview_amount, 2); ?> <?php echo $preview_from; ?></p>
                        <p class="mb-1"><strong>Converted:</strong> <?php echo number_format($preview_result['converted'], 8); ?> <?php echo $preview_to; ?></p>
                        <p class="mb-1"><strong>Fee:</strong> <?php echo number_format($preview_result['fee'], 8); ?> <?php echo $preview_to; ?></p>
                        <p class="mb-0"><strong>Final Amount:</strong> <span class="text-success"><?php echo number_format($preview_result['final'], 8); ?> <?php echo $preview_to; ?></span></p>
                    </div>
                </div>
            </div>
            <?php elseif (isset($_GET['preview']) && $preview_from !== $preview_to): ?>
            <div class="preview-result mt-3">
                <p class="mb-0 text-warning"><i class="fas fa-exclamation-triangle me-2"></i> No active exchange rate found for this currency pair.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Add/Edit Exchange Rate Form -->
        <div class="form-container">
            <h4 class="form-title">
                <i class="fas fa-<?php echo $edit_rate ? 'edit' : 'money-bill-wave'; ?> me-2"></i>
                <?php echo $edit_rate ? 'Edit Exchange Rate' : 'Add New Exchange Rate'; ?>
            </h4>
            
            <form method="POST" action="">
                <?php if ($edit_rate): ?>
                <input type="hidden" name="exchange_rate_id" value="<?php echo $edit_rate['id']; ?>">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="currency-pair">
                            <div class="currency-from"><?php echo $edit_rate['from_currency']; ?></div>
                            <div class="exchange-arrow"><i class="fas fa-exchange-alt"></i></div>
                            <div class="currency-to"><?php echo $edit_rate['to_currency']; ?></div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="from_currency" class="form-label">From Currency</label>
                        <select class="form-select select2-currency" id="from_currency" name="from_currency" required>
                            <option value="">Select Currency</option>
                            <?php foreach ($supported_currencies as $code => $name): ?>
                            <option value="<?php echo $code; ?>">
                                <?php echo $name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="to_currency" class="form-label">To Currency</label>
                        <select class="form-select select2-currency" id="to_currency" name="to_currency" required>
                            <option value="">Select Currency</option>
                            <?php foreach ($supported_currencies as $code => $name): ?>
                            <option value="<?php echo $code; ?>">
                                <?php echo $name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="rate" class="form-label">Exchange Rate</label>
                        <div class="input-group">
                            <span class="input-group-text">1 <?php echo $edit_rate ? $edit_rate['from_currency'] : '...'; ?> =</span>
                            <input type="number" class="form-control" id="rate" name="rate" 
                                   value="<?php echo $edit_rate ? number_format($edit_rate['rate'], 8, '.', '') : ''; ?>" 
                                   step="0.00000001" min="0.00000001" required>
                            <span class="input-group-text"><?php echo $edit_rate ? $edit_rate['to_currency'] : '...'; ?></span>
                        </div>
                        <small class="text-muted">Enter the exchange rate (1 From = ? To)</small>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="fee_percentage" class="form-label">Fee Percentage (%)</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="fee_percentage" name="fee_percentage" 
                                   value="<?php echo $edit_rate ? number_format($edit_rate['fee_percentage'], 2, '.', '') : '0.00'; ?>" 
                                   step="0.01" min="0" max="100" required>
                            <span class="input-group-text">%</span>
                        </div>
                        <small class="text-muted">Service fee percentage (0-100%)</small>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($edit_rate && $edit_rate['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_rate && $edit_rate['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="min_amount" class="form-label">Minimum Amount</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="min_amount" name="min_amount" 
                                   value="<?php echo $edit_rate ? number_format($edit_rate['min_amount'], 8, '.', '') : '0.00000000'; ?>" 
                                   step="0.00000001" min="0" required>
                            <span class="input-group-text"><?php echo $edit_rate ? $edit_rate['from_currency'] : '...'; ?></span>
                        </div>
                        <small class="text-muted">Minimum amount for exchange</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="max_amount" class="form-label">Maximum Amount (Optional)</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="max_amount" name="max_amount" 
                                   value="<?php echo $edit_rate && $edit_rate['max_amount'] ? number_format($edit_rate['max_amount'], 8, '.', '') : ''; ?>" 
                                   step="0.00000001" min="0">
                            <span class="input-group-text"><?php echo $edit_rate ? $edit_rate['from_currency'] : '...'; ?></span>
                        </div>
                        <small class="text-muted">Leave empty for no maximum limit</small>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3 mt-4">
                    <?php if ($edit_rate): ?>
                    <a href="exchange_rates.php" class="btn btn-outline-admin">
                        <i class="fas fa-times me-2"></i> Cancel
                    </a>
                    <button type="submit" name="update_exchange_rate" class="btn btn-admin">
                        <i class="fas fa-save me-2"></i> Update Rate
                    </button>
                    <?php else: ?>
                    <button type="submit" name="add_exchange_rate" class="btn btn-admin">
                        <i class="fas fa-plus me-2"></i> Add Exchange Rate
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Exchange Rates Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">All Exchange Rates</h5>
                <div class="text-muted">
                    <i class="fas fa-exchange-alt me-2"></i>
                    <?php echo count($exchange_rates); ?> exchange rates
                </div>
            </div>
            
            <table class="table dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Currency Pair</th>
                        <th>Exchange Rate</th>
                        <th>Fee</th>
                        <th>Amount Limits</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exchange_rates as $rate): ?>
                    <tr>
                        <td><?php echo $rate['id']; ?></td>
                        <td>
                            <div class="currency-pair">
                                <div class="currency-from"><?php echo $rate['from_currency']; ?></div>
                                <div class="exchange-arrow"><i class="fas fa-exchange-alt"></i></div>
                                <div class="currency-to"><?php echo $rate['to_currency']; ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="rate-display">
                                1 <?php echo $rate['from_currency']; ?> = <?php echo number_format($rate['rate'], 8); ?> <?php echo $rate['to_currency']; ?>
                            </div>
                        </td>
                        <td>
                            <div class="fee-display">
                                <?php echo number_format($rate['fee_percentage'], 2); ?>%
                            </div>
                        </td>
                        <td>
                            <div class="amount-limits">
                                Min: <?php echo number_format($rate['min_amount'], 8); ?> <?php echo $rate['from_currency']; ?>
                                <?php if ($rate['max_amount']): ?>
                                <br>Max: <?php echo number_format($rate['max_amount'], 8); ?> <?php echo $rate['from_currency']; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $rate['status'] == 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($rate['status']); ?>
                            </span>
                            <br>
                            <small class="text-muted">
                                <a href="exchange_rates.php?toggle=<?php echo $rate['id']; ?>" 
                                   class="text-<?php echo $rate['status'] == 'active' ? 'warning' : 'success'; ?>"
                                   title="<?php echo $rate['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>">
                                    <?php echo $rate['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>
                                </a>
                            </small>
                        </td>
                        <td>
                            <?php echo date('M d, Y', strtotime($rate['created_at'])); ?>
                            <br>
                            <small class="text-muted" title="Created by <?php echo $rate['created_by_name'] ?? 'System'; ?>">
                                <i class="fas fa-user"></i> <?php echo $rate['created_by_name'] ?? 'System'; ?>
                            </small>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="exchange_rates.php?edit=<?php echo $rate['id']; ?>" 
                                   class="btn btn-icon btn-outline-admin" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <a href="exchange_rates.php?delete=<?php echo $rate['id']; ?>" 
                                   class="btn btn-icon btn-danger-admin" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this exchange rate? This will also delete the reverse rate. This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                
                                <a href="#preview-calculator" 
                                   class="btn btn-icon btn-success-admin preview-rate" 
                                   title="Preview"
                                   data-from="<?php echo $rate['from_currency']; ?>"
                                   data-to="<?php echo $rate['to_currency']; ?>">
                                    <i class="fas fa-calculator"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mainContent = document.getElementById('mainContent');
        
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
        
        // Initialize Select2
        $(document).ready(function() {
            $('.select2-currency').select2({
                theme: 'dark',
                width: '100%'
            });
            
            // Customize Select2 dropdown for dark theme
            $('.select2-currency').on('select2:open', function() {
                $('.select2-results__options').css('background-color', '#0f1525');
                $('.select2-results__option').css('color', '#e0e0ff');
            });
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const fromCurrency = document.getElementById('from_currency');
            const toCurrency = document.getElementById('to_currency');
            const rate = document.getElementById('rate');
            const feePercentage = document.getElementById('fee_percentage');
            const minAmount = document.getElementById('min_amount');
            
            if (fromCurrency && toCurrency && fromCurrency.value === toCurrency.value) {
                alert('From and To currencies cannot be the same!');
                e.preventDefault();
                return false;
            }
            
            if (rate && parseFloat(rate.value) <= 0) {
                alert('Exchange rate must be greater than 0!');
                e.preventDefault();
                return false;
            }
            
            if (feePercentage && (parseFloat(feePercentage.value) < 0 || parseFloat(feePercentage.value) > 100)) {
                alert('Fee percentage must be between 0 and 100!');
                e.preventDefault();
                return false;
            }
            
            if (minAmount && parseFloat(minAmount.value) < 0) {
                alert('Minimum amount cannot be negative!');
                e.preventDefault();
                return false;
            }
            
            const maxAmount = document.getElementById('max_amount');
            if (maxAmount && maxAmount.value && parseFloat(maxAmount.value) > 0 && parseFloat(maxAmount.value) < parseFloat(minAmount.value)) {
                alert('Maximum amount cannot be less than minimum amount!');
                e.preventDefault();
                return false;
            }
        });
        
        // Preview rate button
        document.querySelectorAll('.preview-rate').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const fromCurrency = this.getAttribute('data-from');
                const toCurrency = this.getAttribute('data-to');
                
                // Set the calculator values
                document.querySelector('select[name="preview_from"]').value = fromCurrency;
                document.querySelector('select[name="preview_to"]').value = toCurrency;
                document.querySelector('input[name="preview_amount"]').value = '100';
                
                // Trigger form submission
                document.querySelector('input[name="preview"]').value = '1';
                document.querySelector('.preview-calculator form').submit();
                
                // Scroll to calculator
                document.querySelector('.preview-calculator').scrollIntoView({ behavior: 'smooth' });
            });
        });
        
        // Update currency symbols in form
        const fromCurrencySelect = document.getElementById('from_currency');
        const toCurrencySelect = document.getElementById('to_currency');
        
        function updateCurrencySymbols() {
            const fromCurrency = fromCurrencySelect ? fromCurrencySelect.value : '<?php echo $edit_rate ? $edit_rate["from_currency"] : "..."; ?>';
            const toCurrency = toCurrencySelect ? toCurrencySelect.value : '<?php echo $edit_rate ? $edit_rate["to_currency"] : "..."; ?>';
            
            // Update rate input group text
            document.querySelectorAll('.input-group-text').forEach(span => {
                if (span.textContent.includes('...') || span.textContent.includes('<?php echo $edit_rate ? $edit_rate["from_currency"] : "..."; ?>')) {
                    if (span.previousElementSibling && span.previousElementSibling.id === 'rate') {
                        span.textContent = toCurrency;
                    } else if (span.nextElementSibling && span.nextElementSibling.id === 'rate') {
                        span.textContent = '1 ' + fromCurrency + ' =';
                    } else if (span.previousElementSibling && span.previousElementSibling.id === 'min_amount') {
                        span.textContent = fromCurrency;
                    } else if (span.previousElementSibling && span.previousElementSibling.id === 'max_amount') {
                        span.textContent = fromCurrency;
                    }
                }
            });
            
            // Update help text
            document.querySelectorAll('small.text-muted').forEach(small => {
                if (small.textContent.includes('From') || small.textContent.includes('...')) {
                    if (small.previousElementSibling && small.previousElementSibling.id === 'min_amount') {
                        small.textContent = 'Minimum amount for exchange';
                    } else if (small.previousElementSibling && small.previousElementSibling.id === 'max_amount') {
                        small.textContent = 'Leave empty for no maximum limit';
                    } else if (small.previousElementSibling && small.previousElementSibling.id === 'rate') {
                        small.textContent = 'Enter the exchange rate (1 ' + fromCurrency + ' = ? ' + toCurrency + ')';
                    }
                }
            });
        }
        
        if (fromCurrencySelect) {
            fromCurrencySelect.addEventListener('change', updateCurrencySymbols);
            toCurrencySelect.addEventListener('change', updateCurrencySymbols);
        }
        
        // Initialize DataTables
        $(document).ready(function() {
            $('.dataTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "(filtered from _MAX_ total entries)",
                    zeroRecords: "No matching records found",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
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
        
        // Auto-calculate reverse rate
        const rateInput = document.getElementById('rate');
        if (rateInput && !<?php echo $edit_rate ? 'true' : 'false'; ?>) {
            rateInput.addEventListener('change', function() {
                const rate = parseFloat(this.value);
                if (rate > 0) {
                    // Show reverse rate
                    const fromCurrency = document.getElementById('from_currency') ? document.getElementById('from_currency').value : '<?php echo $edit_rate ? $edit_rate["from_currency"] : "..."; ?>';
                    const toCurrency = document.getElementById('to_currency') ? document.getElementById('to_currency').value : '<?php echo $edit_rate ? $edit_rate["to_currency"] : "..."; ?>';
                    
                    if (fromCurrency && toCurrency && fromCurrency !== '...' && toCurrency !== '...') {
                        const reverseRate = 1 / rate;
                        const message = `Note: The reverse rate (1 ${toCurrency} = ${reverseRate.toFixed(8)} ${fromCurrency}) will be automatically created.`;
                        
                        // Show notification
                        if (!document.getElementById('reverse-rate-notice')) {
                            const notice = document.createElement('div');
                            notice.id = 'reverse-rate-notice';
                            notice.className = 'alert alert-info mt-2';
                            notice.innerHTML = `<i class="fas fa-info-circle me-2"></i> ${message}`;
                            rateInput.parentNode.parentNode.appendChild(notice);
                        } else {
                            document.getElementById('reverse-rate-notice').innerHTML = `<i class="fas fa-info-circle me-2"></i> ${message}`;
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>