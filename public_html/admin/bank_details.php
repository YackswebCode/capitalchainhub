<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index');
    exit();
}

// Check if user has permission (assuming admin or super_admin can manage bank details)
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

// Handle form submissions
$message = '';
$message_type = '';

// Add new bank details
if (isset($_POST['add_bank'])) {
    $bank_name = $conn->real_escape_string(trim($_POST['bank_name']));
    $account_details = $conn->real_escape_string(trim($_POST['account_details']));
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if bank name already exists
    $check_bank = $conn->prepare("SELECT id FROM bank_details WHERE bank_name = ?");
    $check_bank->bind_param("s", $bank_name);
    $check_bank->execute();
    $check_result = $check_bank->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Bank name already exists!';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO bank_details (bank_name, account_details, status) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $bank_name, $account_details, $status);
        
        if ($stmt->execute()) {
            $message = 'Bank details added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error adding bank details: ' . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    $check_bank->close();
}

// Update bank details
if (isset($_POST['update_bank'])) {
    $id = intval($_POST['bank_id']);
    $bank_name = $conn->real_escape_string(trim($_POST['bank_name']));
    $account_details = $conn->real_escape_string(trim($_POST['account_details']));
    $status = $conn->real_escape_string($_POST['status']);
    
    // Check if bank name already exists (excluding current bank)
    $check_bank = $conn->prepare("SELECT id FROM bank_details WHERE bank_name = ? AND id != ?");
    $check_bank->bind_param("si", $bank_name, $id);
    $check_bank->execute();
    $check_result = $check_bank->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = 'Bank name already exists!';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("UPDATE bank_details SET bank_name = ?, account_details = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssi", $bank_name, $account_details, $status, $id);
        
        if ($stmt->execute()) {
            $message = 'Bank details updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating bank details: ' . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    $check_bank->close();
}

// Delete bank details
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM bank_details WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Bank details deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error deleting bank details: ' . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Get bank data for editing
$edit_bank = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM bank_details WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_bank = $result->fetch_assoc();
    $stmt->close();
}

// Get all bank details
$query = "SELECT * FROM bank_details ORDER BY bank_name, created_at DESC";
$result = $conn->query($query);
$banks = [];
while ($row = $result->fetch_assoc()) {
    $banks[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bank Details | CapitalChainHub</title>
    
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
            --bank-color: #00ffaa;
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
        .form-control, .form-select, .form-textarea {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-control:focus, .form-select:focus, .form-textarea:focus {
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
        
        /* Bank Details Display */
        .bank-details-display {
            background-color: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid var(--bank-color);
            font-family: 'Courier New', monospace;
            white-space: pre-line;
            word-break: break-word;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .bank-details-display::-webkit-scrollbar {
            width: 6px;
        }
        
        .bank-details-display::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 3px;
        }
        
        .bank-details-display::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 3px;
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
        
        /* Bank badges */
        .badge-bank {
            background-color: rgba(0, 255, 170, 0.1);
            color: var(--bank-color);
            border: 1px solid rgba(0, 255, 170, 0.3);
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
        
        .btn-bank {
            background: linear-gradient(90deg, var(--bank-color), var(--primary-color));
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-bank:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 255, 170, 0.3);
            color: white;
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
            
            .bank-details-display {
                font-size: 0.9rem;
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
        
        /* Bank name display */
        .bank-name {
            font-weight: 600;
            color: var(--bank-color);
        }
        
        /* Bank icons */
        .bank-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            background: linear-gradient(135deg, var(--bank-color), var(--primary-color));
            color: white;
            font-size: 0.8rem;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        /* Modal for bank details */
        .modal-bank-details {
            white-space: pre-line;
            font-family: 'Courier New', monospace;
            padding: 15px;
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            max-height: 300px;
            overflow-y: auto;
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
                    <h3 class="mb-0">Manage Bank Details</h3>
                    <p class="mb-0 text-muted">Add, edit, and delete bank account information</p>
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
        
        <!-- Add/Edit Bank Form -->
        <div class="form-container">
            <h4 class="form-title">
                <i class="fas fa-<?php echo $edit_bank ? 'edit' : 'university'; ?> me-2"></i>
                <?php echo $edit_bank ? 'Edit Bank Details' : 'Add New Bank Details'; ?>
            </h4>
            
            <form method="POST" action="">
                <?php if ($edit_bank): ?>
                <input type="hidden" name="bank_id" value="<?php echo $edit_bank['id']; ?>">
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="bank_name" class="form-label">Bank Name</label>
                        <input type="text" class="form-control" id="bank_name" name="bank_name" 
                               value="<?php echo $edit_bank ? htmlspecialchars($edit_bank['bank_name']) : ''; ?>" 
                               placeholder="e.g., Chase Bank, Bank of America" 
                               required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($edit_bank && $edit_bank['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_bank && $edit_bank['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="col-12 mb-3">
                        <label for="account_details" class="form-label">Bank Account Details</label>
                        <textarea class="form-control form-textarea" id="account_details" name="account_details" 
                                  placeholder="Enter bank account details in this format:

Account Holder Name: John Doe
Account Number: 1234567890
Routing Number: 021000021
SWIFT Code: CHASUS33
Bank Address: 123 Main St, New York, NY
IBAN: (if applicable)

You can add any additional information needed for wire transfers." 
                                  rows="6" required><?php echo $edit_bank ? htmlspecialchars($edit_bank['account_details']) : ''; ?></textarea>
                        <small class="text-muted">Enter bank details in a clear, readable format. Each piece of information on a new line.</small>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3 mt-4">
                    <?php if ($edit_bank): ?>
                    <a href="bank_details" class="btn btn-outline-admin">
                        <i class="fas fa-times me-2"></i> Cancel
                    </a>
                    <button type="submit" name="update_bank" class="btn btn-bank">
                        <i class="fas fa-save me-2"></i> Update Bank Details
                    </button>
                    <?php else: ?>
                    <button type="submit" name="add_bank" class="btn btn-bank">
                        <i class="fas fa-plus me-2"></i> Add Bank Details
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Bank Details Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">All Bank Accounts</h5>
                <div class="text-muted">
                    <i class="fas fa-university me-2"></i>
                    <?php echo count($banks); ?> bank accounts
                </div>
            </div>
            
            <table class="table dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Bank Name</th>
                        <th>Account Details</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($banks as $bank): ?>
                    <tr>
                        <td><?php echo $bank['id']; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="bank-icon">
                                    <i class="fas fa-university"></i>
                                </span>
                                <div>
                                    <div class="bank-name"><?php echo htmlspecialchars($bank['bank_name']); ?></div>
                                    <small class="text-muted">ID: <?php echo $bank['id']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="bank-details-display">
                                <?php 
                                $details = htmlspecialchars($bank['account_details']);
                                $lines = explode("\n", $details);
                                $preview = implode("\n", array_slice($lines, 0, 3));
                                echo $preview;
                                if (count($lines) > 3) {
                                    echo "\n...";
                                }
                                ?>
                            </div>
                            <?php if (strlen($bank['account_details']) > 150): ?>
                            <small class="text-primary cursor-pointer" 
                                   data-bs-toggle="modal" 
                                   data-bs-target="#detailsModal<?php echo $bank['id']; ?>"
                                   style="cursor: pointer;">
                                <i class="fas fa-eye me-1"></i> View Full Details
                            </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $bank['status'] == 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($bank['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($bank['created_at'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($bank['updated_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="bank_details?edit=<?php echo $bank['id']; ?>" 
                                   class="btn btn-icon btn-outline-admin" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <a href="bank_details?delete=<?php echo $bank['id']; ?>" 
                                   class="btn btn-icon btn-danger-admin" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this bank details? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                
                                <button class="btn btn-icon btn-outline-admin copy-details" 
                                        title="Copy Details"
                                        data-details="<?php echo htmlspecialchars($bank['account_details']); ?>">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Bank Details Modal -->
                    <div class="modal fade" id="detailsModal<?php echo $bank['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content" style="background-color: var(--card-bg);">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fas fa-university me-2"></i>
                                        <?php echo htmlspecialchars($bank['bank_name']); ?> - Full Details
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="modal-bank-details">
                                        <?php echo htmlspecialchars($bank['account_details']); ?>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">
                                        <i class="fas fa-times me-2"></i> Close
                                    </button>
                                    <button type="button" class="btn btn-bank copy-all-details" 
                                            data-details="<?php echo htmlspecialchars($bank['account_details']); ?>">
                                        <i class="fas fa-copy me-2"></i> Copy All Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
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
        
        // Copy bank details to clipboard
        document.querySelectorAll('.copy-details').forEach(button => {
            button.addEventListener('click', function() {
                const details = this.getAttribute('data-details');
                navigator.clipboard.writeText(details).then(() => {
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
        
        // Copy all details from modal
        document.querySelectorAll('.copy-all-details').forEach(button => {
            button.addEventListener('click', function() {
                const details = this.getAttribute('data-details');
                navigator.clipboard.writeText(details).then(() => {
                    // Show feedback
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-check me-2"></i>Copied!';
                    this.classList.remove('btn-bank');
                    this.classList.add('btn-success');
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.classList.remove('btn-success');
                        this.classList.add('btn-bank');
                    }, 2000);
                });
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
        
        // Format textarea on focus for better editing
        document.getElementById('account_details')?.addEventListener('focus', function() {
            if (this.value.trim() === '') {
                this.value = "Account Holder Name: \nAccount Number: \nRouting Number: \nSWIFT Code: \nBank Address: \n\nAdditional Notes:";
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>