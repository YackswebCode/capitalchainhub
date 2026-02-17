<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Check if user has permission (assuming admin or super_admin can manage wallets)
$conn = getConnection();
$admin_id = $_SESSION['admin_id'];
$admin_check = $conn->prepare("SELECT role FROM admin_users WHERE id = ?");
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

// Configuration
$upload_dir = 'uploads/wallet_qr/';
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$max_file_size = 2 * 1024 * 1024; // 2MB

// Create upload directory if it doesn't exist
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle form submissions
$message = '';
$message_type = '';

// Add new wallet address
if (isset($_POST['add_wallet'])) {
    $name = $conn->real_escape_string(trim($_POST['name']));          // NEW: wallet name
    $address = $conn->real_escape_string(trim($_POST['address']));
    $network = $conn->real_escape_string($_POST['network']);
    $status = $conn->real_escape_string($_POST['status']);
    $qr_code = '';
    
    // Check if address already exists for this network
    $check_address = $conn->prepare("SELECT id FROM wallet_addresses WHERE address = ? AND network = ?");
    $check_address->bind_param("ss", $address, $network);
    $check_address->execute();
    $check_result = $check_address->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Wallet address already exists for this network!';
        $message_type = 'error';
    } else {
        // Handle QR code upload
        if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['qr_code'];
            
            // Validate file type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mime_type, $allowed_types)) {
                $message = 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.';
                $message_type = 'error';
            } elseif ($file['size'] > $max_file_size) {
                $message = 'File is too large. Maximum size is 2MB.';
                $message_type = 'error';
            } else {
                // Generate unique filename
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'qr_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $qr_code = $filename;
                } else {
                    $message = 'Failed to upload QR code image.';
                    $message_type = 'error';
                }
            }
        }
        
        if (!$message) { // Only proceed if no errors occurred
            // Insert with name field
            $stmt = $conn->prepare("INSERT INTO wallet_addresses (name, address, network, qr_code, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $address, $network, $qr_code, $status);
            
            if ($stmt->execute()) {
                $message = 'Wallet address added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding wallet address: ' . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
    $check_address->close();
}

// Update wallet address
if (isset($_POST['update_wallet'])) {
    $id = intval($_POST['wallet_id']);
    $name = $conn->real_escape_string(trim($_POST['name']));          // NEW: wallet name
    $address = $conn->real_escape_string(trim($_POST['address']));
    $network = $conn->real_escape_string($_POST['network']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if address already exists for this network (excluding current wallet)
    $check_address = $conn->prepare("SELECT id FROM wallet_addresses WHERE address = ? AND network = ? AND id != ?");
    $check_address->bind_param("ssi", $address, $network, $id);
    $check_address->execute();
    $check_result = $check_address->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Wallet address already exists for this network!';
        $message_type = 'error';
    } else {
        // Get current QR code
        $current_qr = '';
        $get_qr = $conn->prepare("SELECT qr_code FROM wallet_addresses WHERE id = ?");
        $get_qr->bind_param("i", $id);
        $get_qr->execute();
        $qr_result = $get_qr->get_result();
        if ($qr_row = $qr_result->fetch_assoc()) {
            $current_qr = $qr_row['qr_code'];
        }
        $get_qr->close();
        
        $new_qr = $current_qr;
        
        // Handle QR code upload if new file is provided
        if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['qr_code'];
            
            // Validate file type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mime_type, $allowed_types)) {
                $message = 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.';
                $message_type = 'error';
            } elseif ($file['size'] > $max_file_size) {
                $message = 'File is too large. Maximum size is 2MB.';
                $message_type = 'error';
            } else {
                // Delete old QR code if exists
                if ($current_qr && file_exists($upload_dir . $current_qr)) {
                    unlink($upload_dir . $current_qr);
                }
                
                // Generate unique filename
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'qr_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $new_qr = $filename;
                } else {
                    $message = 'Failed to upload QR code image.';
                    $message_type = 'error';
                }
            }
        }
        
        if (!$message) { // Only proceed if no errors occurred
            // Update with name field
            $stmt = $conn->prepare("UPDATE wallet_addresses SET name = ?, address = ?, network = ?, qr_code = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $name, $address, $network, $new_qr, $status, $id);
            
            if ($stmt->execute()) {
                $message = 'Wallet address updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating wallet address: ' . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
    $check_address->close();
}

// Delete wallet address
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get QR code filename before deleting
    $get_qr = $conn->prepare("SELECT qr_code FROM wallet_addresses WHERE id = ?");
    $get_qr->bind_param("i", $id);
    $get_qr->execute();
    $qr_result = $get_qr->get_result();
    $qr_data = $qr_result->fetch_assoc();
    $get_qr->close();
    
    // Delete the record
    $stmt = $conn->prepare("DELETE FROM wallet_addresses WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Delete QR code file if exists
        if ($qr_data['qr_code'] && file_exists($upload_dir . $qr_data['qr_code'])) {
            unlink($upload_dir . $qr_data['qr_code']);
        }
        
        $message = 'Wallet address deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error deleting wallet address: ' . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Get wallet data for editing
$edit_wallet = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM wallet_addresses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_wallet = $result->fetch_assoc();
    $stmt->close();
}

// Get all wallet addresses
$query = "SELECT * FROM wallet_addresses ORDER BY network, created_at DESC";
$result = $conn->query($query);
$wallets = [];
while ($row = $result->fetch_assoc()) {
    $wallets[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Wallet Addresses | CapitalChainHub</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables for tables -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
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
            min-width: 900px;  /* Increased width to accommodate new column */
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
        
        /* QR Code Preview */
        .qr-preview-container {
            text-align: center;
            margin-top: 20px;
        }
        
        .qr-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid rgba(0, 212, 255, 0.2);
            padding: 5px;
            background: white;
        }
        
        .qr-placeholder {
            width: 200px;
            height: 200px;
            border: 2px dashed rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background-color: rgba(0, 0, 0, 0.2);
        }
        
        /* File Upload */
        .file-upload {
            position: relative;
            overflow: hidden;
        }
        
        .file-upload-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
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
        .badge-info { background-color: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .badge-primary { background-color: rgba(119, 0, 255, 0.2); color: var(--secondary-color); }
        
        /* Network badges */
        .badge-network {
            background-color: rgba(119, 0, 255, 0.1);
            color: var(--secondary-color);
            border: 1px solid rgba(119, 0, 255, 0.3);
        }
        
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
            
            .qr-preview {
                max-width: 150px;
                max-height: 150px;
            }
            
            .qr-placeholder {
                width: 150px;
                height: 150px;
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
        
        /* Address display */
        .wallet-address {
            font-family: 'Courier New', monospace;
            background-color: rgba(0, 0, 0, 0.2);
            padding: 5px 10px;
            border-radius: 4px;
            word-break: break-all;
            font-size: 0.9rem;
        }
        
        /* Network icons */
        .network-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .btc-icon { background-color: #f7931a; color: white; }
        .eth-icon { background-color: #627eea; color: white; }
        .bnb-icon { background-color: #f0b90b; color: #000; }
        .sol-icon { background-color: #00ffa3; color: #000; }
        .matic-icon { background-color: #8247e5; color: white; }
        .default-icon { background-color: var(--primary-color); color: white; }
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
                    <h3 class="mb-0">Manage Wallet Addresses</h3>
                    <p class="mb-0 text-muted">Add, edit, and delete cryptocurrency wallet addresses</p>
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
        
        <!-- Add/Edit Wallet Form -->
        <div class="form-container">
            <h4 class="form-title">
                <i class="fas fa-<?php echo $edit_wallet ? 'edit' : 'wallet'; ?> me-2"></i>
                <?php echo $edit_wallet ? 'Edit Wallet Address' : 'Add New Wallet Address'; ?>
            </h4>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if ($edit_wallet): ?>
                <input type="hidden" name="wallet_id" value="<?php echo $edit_wallet['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <!-- NEW: Name field -->
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">Wallet Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_wallet ? htmlspecialchars($edit_wallet['name']) : ''; ?>" 
                               placeholder="e.g., Main BTC Wallet, USDT (ERC20)" 
                               required>
                        <small class="text-muted">A descriptive name for this wallet address</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="network" class="form-label">Network</label>
                        <input class="form-control" id="network" name="network" 
                               value="<?php echo $edit_wallet ? htmlspecialchars($edit_wallet['network']) : ''; ?>" 
                               required>
                        <!-- In your original code, network was an input, not a select. Keeping it as input. -->
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($edit_wallet && $edit_wallet['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_wallet && $edit_wallet['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="col-12 mb-3">
                        <label for="address" class="form-label">Wallet Address</label>
                        <input type="text" class="form-control" id="address" name="address" 
                               value="<?php echo $edit_wallet ? htmlspecialchars($edit_wallet['address']) : ''; ?>" 
                               placeholder="e.g., 0x742d35Cc6634C0532925a3b844Bc9e8F2C2F3A1F" 
                               required>
                        <small class="text-muted">Enter the full wallet address for the selected network</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="qr_code" class="form-label">QR Code Image</label>
                        <div class="file-upload">
                            <input type="file" class="form-control file-upload-input" id="qr_code" name="qr_code" 
                                   accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Choose QR code image" readonly id="qr_filename">
                                <button class="btn btn-outline-admin" type="button" onclick="document.getElementById('qr_code').click()">
                                    <i class="fas fa-upload"></i> Browse
                                </button>
                            </div>
                        </div>
                        <small class="text-muted">Upload QR code image (JPG, PNG, GIF, WebP, max 2MB)</small>
                        
                        <?php if ($edit_wallet && $edit_wallet['qr_code']): ?>
                        <div class="mt-2">
                            <small class="text-success">
                                <i class="fas fa-check-circle"></i> QR code already uploaded
                            </small>
                            <br>
                            <small class="text-muted">
                                Upload a new image only if you want to replace the existing one
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <div class="qr-preview-container">
                            <div id="qr_preview">
                                <?php if ($edit_wallet && $edit_wallet['qr_code']): ?>
                                <img src="<?php echo $upload_dir . $edit_wallet['qr_code']; ?>" 
                                     alt="QR Code" 
                                     class="qr-preview"
                                     onerror="this.style.display='none'; document.getElementById('qr_placeholder').style.display='flex';">
                                <div id="qr_placeholder" class="qr-placeholder" style="display: none;">
                                    <i class="fas fa-qrcode fa-3x"></i>
                                </div>
                                <?php else: ?>
                                <div id="qr_placeholder" class="qr-placeholder">
                                    <i class="fas fa-qrcode fa-3x"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3 mt-4">
                    <?php if ($edit_wallet): ?>
                    <a href="wallet_address.php" class="btn btn-outline-admin">
                        <i class="fas fa-times me-2"></i> Cancel
                    </a>
                    <button type="submit" name="update_wallet" class="btn btn-admin">
                        <i class="fas fa-save me-2"></i> Update Wallet
                    </button>
                    <?php else: ?>
                    <button type="submit" name="add_wallet" class="btn btn-admin">
                        <i class="fas fa-plus me-2"></i> Add Wallet Address
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Wallet Addresses Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">All Wallet Addresses</h5>
                <div class="text-muted">
                    <i class="fas fa-wallet me-2"></i>
                    <?php echo count($wallets); ?> wallet addresses
                </div>
            </div>
            
            <table class="table dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>          <!-- NEW column -->
                        <th>Network</th>
                        <th>Wallet Address</th>
                        <th>QR Code</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wallets as $wallet): ?>
                    <tr>
                        <td><?php echo $wallet['id']; ?></td>
                        <td>
                            <span class="fw-bold"><?php echo htmlspecialchars($wallet['name']); ?></span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php
                                $network_icon = 'default-icon';
                                $network_abbr = substr($wallet['network'], 0, 3);
                                
                                switch(strtolower($wallet['network'])) {
                                    case 'bitcoin': 
                                        $network_icon = 'btc-icon';
                                        $network_abbr = 'BTC';
                                        break;
                                    case 'ethereum': 
                                        $network_icon = 'eth-icon';
                                        $network_abbr = 'ETH';
                                        break;
                                    case 'bnb smart chain': 
                                        $network_icon = 'bnb-icon';
                                        $network_abbr = 'BNB';
                                        break;
                                    case 'solana': 
                                        $network_icon = 'sol-icon';
                                        $network_abbr = 'SOL';
                                        break;
                                    case 'polygon': 
                                        $network_icon = 'matic-icon';
                                        $network_abbr = 'MATIC';
                                        break;
                                }
                                ?>
                                <span class="network-icon <?php echo $network_icon; ?>">
                                    <?php echo $network_abbr; ?>
                                </span>
                                <span class="badge badge-network">
                                    <?php echo htmlspecialchars($wallet['network']); ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="wallet-address" title="<?php echo htmlspecialchars($wallet['address']); ?>">
                                <?php 
                                $address = htmlspecialchars($wallet['address']);
                                if (strlen($address) > 30) {
                                    echo substr($address, 0, 15) . '...' . substr($address, -15);
                                } else {
                                    echo $address;
                                }
                                ?>
                            </div>
                            <small class="text-muted">Click to copy</small>
                        </td>
                        <td>
                            <?php if ($wallet['qr_code']): ?>
                            <a href="#" class="btn btn-icon btn-outline-admin" 
                               data-bs-toggle="modal" 
                               data-bs-target="#qrModal<?php echo $wallet['id']; ?>"
                               title="View QR Code">
                                <i class="fas fa-qrcode"></i>
                            </a>
                            
                            <!-- QR Code Modal -->
                            <div class="modal fade" id="qrModal<?php echo $wallet['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content" style="background-color: var(--card-bg);">
                                        <div class="modal-header">
                                            <h6 class="modal-title">QR Code</h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-center">
                                            <img src="<?php echo $upload_dir . $wallet['qr_code']; ?>" 
                                                 alt="QR Code" 
                                                 class="img-fluid rounded"
                                                 style="max-width: 250px;"
                                                 onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"250\" height=\"250\" viewBox=\"0 0 100 100\"><rect width=\"100\" height=\"100\" fill=\"%230f1525\"/><text x=\"50\" y=\"50\" font-family=\"Arial\" font-size=\"10\" fill=\"%238a8aa3\" text-anchor=\"middle\" dy=\".3em\">QR Not Found</text></svg>'">
                                            <p class="mt-3 text-muted small"><?php echo htmlspecialchars($wallet['name']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php else: ?>
                            <span class="text-muted small">No QR</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $wallet['status'] == 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($wallet['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($wallet['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="wallet_address.php?edit=<?php echo $wallet['id']; ?>" 
                                   class="btn btn-icon btn-outline-admin" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <a href="wallet_address.php?delete=<?php echo $wallet['id']; ?>" 
                                   class="btn btn-icon btn-danger-admin" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this wallet address? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                
                                <button class="btn btn-icon btn-outline-admin copy-address" 
                                        title="Copy Address"
                                        data-address="<?php echo htmlspecialchars($wallet['address']); ?>">
                                    <i class="fas fa-copy"></i>
                                </button>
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
        
        // File upload preview
        const qrCodeInput = document.getElementById('qr_code');
        const qrFilename = document.getElementById('qr_filename');
        const qrPreview = document.getElementById('qr_preview');
        
        qrCodeInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                qrFilename.value = file.name;
                
                // Check file size
                if (file.size > 2 * 1024 * 1024) {
                    alert('File size must be less than 2MB');
                    this.value = '';
                    qrFilename.value = '';
                    return;
                }
                
                // Check file type
                const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Invalid file type. Please select an image file (JPG, PNG, GIF, or WebP)');
                    this.value = '';
                    qrFilename.value = '';
                    return;
                }
                
                // Preview image
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'qr-preview';
                    img.alt = 'QR Code Preview';
                    
                    // Clear existing preview
                    qrPreview.innerHTML = '';
                    qrPreview.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Copy address to clipboard
        document.querySelectorAll('.copy-address').forEach(button => {
            button.addEventListener('click', function() {
                const address = this.getAttribute('data-address');
                navigator.clipboard.writeText(address).then(() => {
                    // Show feedback
                    const originalHTML = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check"></i>';
                    this.classList.remove('btn-outline-admin');
                    this.classList.add('btn-admin');
                    
                    setTimeout(() => {
                        this.innerHTML = originalHTML;
                        this.classList.remove('btn-admin');
                        this.classList.add('btn-outline-admin');
                    }, 2000);
                });
            });
        });
        
        // Address click to copy (full address display)
        document.querySelectorAll('.wallet-address').forEach(div => {
            div.addEventListener('click', function() {
                const address = this.getAttribute('title');
                if (address) {
                    navigator.clipboard.writeText(address).then(() => {
                        const originalText = this.querySelector('small').textContent;
                        this.querySelector('small').textContent = 'Copied!';
                        this.querySelector('small').style.color = 'var(--success-color)';
                        
                        setTimeout(() => {
                            this.querySelector('small').textContent = originalText;
                            this.querySelector('small').style.color = '';
                        }, 2000);
                    });
                }
            });
        });
        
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
        
        // Address validation based on network (optional, but we keep the existing placeholder change)
        document.getElementById('network').addEventListener('change', function() {
            const network = this.value;
            const addressInput = document.getElementById('address');
            
            // Update placeholder based on network
            switch(network.toLowerCase()) {
                case 'bitcoin':
                    addressInput.placeholder = 'e.g., bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh';
                    break;
                case 'ethereum':
                case 'bnb smart chain':
                case 'polygon':
                case 'arbitrum':
                case 'optimism':
                case 'base':
                    addressInput.placeholder = 'e.g., 0x742d35Cc6634C0532925a3b844Bc9e8F2C2F3A1F';
                    break;
                case 'solana':
                    addressInput.placeholder = 'e.g., 9WzDXwBbmkg8ZTbNMqUxvQRAyrZzDsGYdLVL9zYtAWWM';
                    break;
                case 'tron':
                    addressInput.placeholder = 'e.g., TAcxiVrT8E8uSitGGW4wCq6Kv1xWrZ8K5b';
                    break;
                default:
                    addressInput.placeholder = 'Enter wallet address';
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>