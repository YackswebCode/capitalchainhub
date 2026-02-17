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

// Handle form actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$contact_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$department_id = isset($_GET['dept_id']) ? intval($_GET['dept_id']) : 0;
$team_id = isset($_GET['team_id']) ? intval($_GET['team_id']) : 0;

// Handle contact deletion
if ($action == 'delete_contact' && $contact_id > 0) {
    $delete_stmt = $conn->prepare("DELETE FROM support_contacts WHERE id = ?");
    $delete_stmt->bind_param("i", $contact_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Contact deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting contact!";
    }
    $delete_stmt->close();
    
    header("Location: support_contacts.php");
    exit();
}

// Handle department deletion
if ($action == 'delete_department' && $department_id > 0) {
    // Check if department has contacts
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM support_contacts WHERE id = ?");
    $check_stmt->bind_param("i", $department_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['count'] > 0) {
        $_SESSION['error_msg'] = "Cannot delete department! It has associated contacts.";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM support_departments WHERE id = ?");
        $delete_stmt->bind_param("i", $department_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Department deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting department!";
        }
        $delete_stmt->close();
    }
    
    header("Location: support_contacts.php");
    exit();
}

// Handle team member deletion
if ($action == 'delete_team' && $team_id > 0) {
    $delete_stmt = $conn->prepare("DELETE FROM support_team WHERE id = ?");
    $delete_stmt->bind_param("i", $team_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Team member deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting team member!";
    }
    $delete_stmt->close();
    
    header("Location: support_contacts.php");
    exit();
}

// Handle add/edit contact
if (isset($_POST['save_contact'])) {
    $contact_type = trim($_POST['contact_type']);
    $contact_value = trim($_POST['contact_value']);
    $display_name = trim($_POST['display_name']);
    $description = trim($_POST['description']);
    $working_hours = trim($_POST['working_hours']);
    $response_time = trim($_POST['response_time']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order']);
    
    // Check if editing existing contact or adding new
    $edit_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
    
    // Validate required fields
    $errors = [];
    if (empty($contact_type)) $errors[] = "Contact type is required";
    if (empty($contact_value)) $errors[] = "Contact value is required";
    
    // Validate based on contact type
    if ($contact_type == 'email' && !filter_var($contact_value, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    if ($contact_type == 'phone' && !preg_match('/^[\d\s\-\+\(\)]+$/', $contact_value)) {
        $errors[] = "Invalid phone number format";
    }
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing contact
            $update_stmt = $conn->prepare("UPDATE support_contacts SET 
                contact_type = ?, 
                contact_value = ?, 
                display_name = ?, 
                description = ?, 
                working_hours = ?, 
                response_time = ?, 
                is_active = ?,
                sort_order = ?
                WHERE id = ?");
            $update_stmt->bind_param("ssssssiii", $contact_type, $contact_value, $display_name, $description, $working_hours, $response_time, $is_active, $sort_order, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Contact updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating contact!";
            }
            $update_stmt->close();
        } else {
            // Add new contact
            $insert_stmt = $conn->prepare("INSERT INTO support_contacts 
                (contact_type, contact_value, display_name, description, working_hours, response_time, is_active, sort_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("ssssssii", $contact_type, $contact_value, $display_name, $description, $working_hours, $response_time, $is_active, $sort_order);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Contact added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding contact!";
            }
            $insert_stmt->close();
        }
        
        header("Location: support_contacts.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// Handle add/edit department
if (isset($_POST['save_department'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $icon_class = trim($_POST['icon_class']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if editing existing department or adding new
    $edit_id = isset($_POST['department_id']) ? intval($_POST['department_id']) : 0;
    
    // Validate required fields
    $errors = [];
    if (empty($name)) $errors[] = "Department name is required";
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing department
            $update_stmt = $conn->prepare("UPDATE support_departments SET 
                name = ?, 
                description = ?, 
                icon_class = ?, 
                is_active = ?
                WHERE id = ?");
            $update_stmt->bind_param("sssii", $name, $description, $icon_class, $is_active, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Department updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating department!";
            }
            $update_stmt->close();
        } else {
            // Add new department
            $insert_stmt = $conn->prepare("INSERT INTO support_departments 
                (name, description, icon_class, is_active) 
                VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("sssi", $name, $description, $icon_class, $is_active);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Department added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding department!";
            }
            $insert_stmt->close();
        }
        
        header("Location: support_contacts.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// Handle add/edit team member
if (isset($_POST['save_team'])) {
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $department = trim($_POST['department']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $photo_url = trim($_POST['photo_url']);
    $bio = trim($_POST['bio']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if editing existing team member or adding new
    $edit_id = isset($_POST['team_id']) ? intval($_POST['team_id']) : 0;
    
    // Validate required fields
    $errors = [];
    if (empty($name)) $errors[] = "Team member name is required";
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($errors)) {
        if ($edit_id > 0) {
            // Update existing team member
            $update_stmt = $conn->prepare("UPDATE support_team SET 
                name = ?, 
                position = ?, 
                department = ?, 
                email = ?, 
                phone = ?, 
                photo_url = ?, 
                bio = ?, 
                is_active = ?
                WHERE id = ?");
            $update_stmt->bind_param("sssssssii", $name, $position, $department, $email, $phone, $photo_url, $bio, $is_active, $edit_id);
            
            if ($update_stmt->execute()) {
                $_SESSION['success_msg'] = "Team member updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating team member!";
            }
            $update_stmt->close();
        } else {
            // Add new team member
            $insert_stmt = $conn->prepare("INSERT INTO support_team 
                (name, position, department, email, phone, photo_url, bio, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("sssssssi", $name, $position, $department, $email, $phone, $photo_url, $bio, $is_active);
            
            if ($insert_stmt->execute()) {
                $_SESSION['success_msg'] = "Team member added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding team member!";
            }
            $insert_stmt->close();
        }
        
        header("Location: support_contacts.php");
        exit();
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'contacts';

// Get filter parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Get total statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM support_contacts) as total_contacts,
    (SELECT COUNT(*) FROM support_contacts WHERE is_active = 1) as active_contacts,
    (SELECT COUNT(*) FROM support_departments) as total_departments,
    (SELECT COUNT(*) FROM support_team) as total_team
    FROM DUAL";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get contact for editing if action is edit
$edit_contact = null;
if ($action == 'edit_contact' && $contact_id > 0) {
    $edit_stmt = $conn->prepare("SELECT * FROM support_contacts WHERE id = ?");
    $edit_stmt->bind_param("i", $contact_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_contact = $edit_result->fetch_assoc();
    $edit_stmt->close();
}

// Get department for editing if action is edit
$edit_department = null;
if ($action == 'edit_department' && $department_id > 0) {
    $edit_stmt = $conn->prepare("SELECT * FROM support_departments WHERE id = ?");
    $edit_stmt->bind_param("i", $department_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_department = $edit_result->fetch_assoc();
    $edit_stmt->close();
}

// Get team member for editing if action is edit
$edit_team = null;
if ($action == 'edit_team' && $team_id > 0) {
    $edit_stmt = $conn->prepare("SELECT * FROM support_team WHERE id = ?");
    $edit_stmt->bind_param("i", $team_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_team = $edit_result->fetch_assoc();
    $edit_stmt->close();
}

// Get all contacts with optional filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (contact_value LIKE ? OR display_name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if (!empty($status_filter) && $status_filter != 'all') {
    if ($status_filter == 'active') {
        $where_clause .= " AND is_active = 1";
    } elseif ($status_filter == 'inactive') {
        $where_clause .= " AND is_active = 0";
    }
}

if (!empty($type_filter) && $type_filter != 'all') {
    $where_clause .= " AND contact_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

$contacts_query = "SELECT * FROM support_contacts $where_clause ORDER BY sort_order ASC, created_at DESC";
$contacts_stmt = $conn->prepare($contacts_query);

if (!empty($params)) {
    $contacts_stmt->bind_param($types, ...$params);
}
$contacts_stmt->execute();
$contacts_result = $contacts_stmt->get_result();
$contacts = [];
while ($row = $contacts_result->fetch_assoc()) {
    $contacts[] = $row;
}
$contacts_stmt->close();

// Get all departments
$departments_query = "SELECT * FROM support_departments ORDER BY is_active DESC, name ASC";
$departments_result = $conn->query($departments_query);
$departments = [];
while ($row = $departments_result->fetch_assoc()) {
    $departments[] = $row;
}

// Get all team members
$team_query = "SELECT * FROM support_team ORDER BY is_active DESC, name ASC";
$team_result = $conn->query($team_query);
$team_members = [];
while ($row = $team_result->fetch_assoc()) {
    $team_members[] = $row;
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
    <title>Support Contacts | Admin Dashboard</title>
    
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
        
        .stat-icon.contacts { background: rgba(0, 212, 255, 0.1); color: var(--primary-color); }
        .stat-icon.departments { background: rgba(0, 255, 136, 0.1); color: var(--success-color); }
        .stat-icon.team { background: rgba(255, 0, 204, 0.1); color: var(--accent-color); }
        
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
        }
        
        .table thead th {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            background-color: rgba(0, 212, 255, 0.05);
        }
        
        .table tbody td {
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
            vertical-align: middle;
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
        
        .btn-sm-admin {
            padding: 5px 10px;
            font-size: 0.85rem;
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
        
        /* Nav tabs */
        .nav-tabs {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .nav-tabs .nav-link {
            color: var(--text-muted);
            background-color: transparent;
            border: 1px solid transparent;
            border-radius: 8px 8px 0 0;
            padding: 10px 20px;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            border-color: transparent;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background-color: rgba(0, 212, 255, 0.1);
            border-color: rgba(0, 212, 255, 0.2);
            border-bottom-color: transparent;
        }
        
        /* Contact cards */
        .contact-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .contact-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .contact-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 15px;
        }
        
        .contact-icon.whatsapp { background: rgba(37, 211, 102, 0.2); color: #25D366; }
        .contact-icon.phone { background: rgba(0, 212, 255, 0.2); color: var(--primary-color); }
        .contact-icon.email { background: rgba(255, 77, 109, 0.2); color: var(--danger-color); }
        .contact-icon.address { background: rgba(255, 170, 0, 0.2); color: var(--warning-color); }
        .contact-icon.telegram { background: rgba(0, 136, 204, 0.2); color: #0088cc; }
        .contact-icon.skype { background: rgba(0, 175, 240, 0.2); color: #00AFF0; }
        
        .contact-title {
            flex: 1;
        }
        
        .contact-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .contact-type {
            font-size: 0.85rem;
            color: var(--text-muted);
            text-transform: capitalize;
        }
        
        .contact-value {
            font-size: 1.2rem;
            font-weight: 500;
            color: var(--text-color);
            margin-bottom: 10px;
            word-break: break-all;
        }
        
        .contact-details {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 10px;
        }
        
        .contact-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: var(--text-muted);
            padding-top: 10px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
        }
        
        /* Team cards */
        .team-card {
            background-color: var(--card-bg);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            text-align: center;
        }
        
        .team-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.1);
        }
        
        .team-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 3px solid var(--primary-color);
        }
        
        .team-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .team-position {
            font-size: 0.9rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .team-department {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 15px;
        }
        
        .team-contact {
            font-size: 0.9rem;
            color: var(--text-color);
            margin-bottom: 5px;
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
            .main-content {
                padding: 15px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .contact-header {
                flex-direction: column;
                text-align: center;
            }
            
            .contact-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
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
        
        /* Preview for team photo */
        .photo-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px dashed var(--primary-color);
            display: none;
            margin: 10px auto;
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
    // Update sidebar to highlight support contacts
    $page_title = "Support Contacts Management";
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
                <h3 class="mb-0">Support Contacts Management</h3>
                <small class="text-muted">Manage contact information, departments, and support team</small>
            </div>
            <div class="btn-group" role="group">
                <a href="support_contacts.php?tab=contacts" class="btn btn-outline-admin <?php echo $active_tab == 'contacts' ? 'active' : ''; ?>">
                    <i class="fas fa-phone-alt me-2"></i> Contacts
                </a>
                <a href="support_contacts.php?tab=departments" class="btn btn-outline-admin <?php echo $active_tab == 'departments' ? 'active' : ''; ?>">
                    <i class="fas fa-building me-2"></i> Departments
                </a>
                <a href="support_contacts.php?tab=team" class="btn btn-outline-admin <?php echo $active_tab == 'team' ? 'active' : ''; ?>">
                    <i class="fas fa-users me-2"></i> Team
                </a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-4 col-lg-4 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon contacts">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_contacts']); ?></div>
                    <div class="stat-label">Total Contacts</div>
                    <div class="text-muted small"><?php echo number_format($stats['active_contacts']); ?> active</div>
                </div>
            </div>
            
            <div class="col-xl-4 col-lg-4 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon departments">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_departments']); ?></div>
                    <div class="stat-label">Departments</div>
                </div>
            </div>
            
            <div class="col-xl-4 col-lg-4 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon team">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_team']); ?></div>
                    <div class="stat-label">Team Members</div>
                </div>
            </div>
        </div>
        
        <!-- Contacts Tab -->
        <?php if ($active_tab == 'contacts'): ?>
        <div class="table-container mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Contact List</h5>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addContactModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Contact
                </button>
            </div>
            
            <!-- Filters -->
            <form method="GET" action="support_contacts.php" class="row g-3 mb-4">
                <input type="hidden" name="tab" value="contacts">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" placeholder="Search contacts..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="type">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="whatsapp" <?php echo $type_filter == 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                        <option value="phone" <?php echo $type_filter == 'phone' ? 'selected' : ''; ?>>Phone</option>
                        <option value="email" <?php echo $type_filter == 'email' ? 'selected' : ''; ?>>Email</option>
                        <option value="address" <?php echo $type_filter == 'address' ? 'selected' : ''; ?>>Address</option>
                        <option value="telegram" <?php echo $type_filter == 'telegram' ? 'selected' : ''; ?>>Telegram</option>
                        <option value="skype" <?php echo $type_filter == 'skype' ? 'selected' : ''; ?>>Skype</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active Only</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-admin w-100">
                        <i class="fas fa-filter me-2"></i> Filter
                    </button>
                </div>
            </form>
            
            <!-- Contacts Grid -->
            <?php if (empty($contacts)): ?>
            <div class="text-center py-5">
                <i class="fas fa-phone-alt fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No contacts found</h5>
                <p class="text-muted">Add your first contact to get started</p>
                <button class="btn btn-admin mt-3" data-bs-toggle="modal" data-bs-target="#addContactModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Contact
                </button>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($contacts as $contact): ?>
                <div class="col-xl-6 col-lg-6 col-md-6">
                    <div class="contact-card">
                        <div class="contact-header">
                            <div class="contact-icon <?php echo $contact['contact_type']; ?>">
                                <i class="fas 
                                    <?php echo $contact['contact_type'] == 'whatsapp' ? 'fa-whatsapp' : ''; ?>
                                    <?php echo $contact['contact_type'] == 'phone' ? 'fa-phone-alt' : ''; ?>
                                    <?php echo $contact['contact_type'] == 'email' ? 'fa-envelope' : ''; ?>
                                    <?php echo $contact['contact_type'] == 'address' ? 'fa-map-marker-alt' : ''; ?>
                                    <?php echo $contact['contact_type'] == 'telegram' ? 'fa-telegram' : ''; ?>
                                    <?php echo $contact['contact_type'] == 'skype' ? 'fa-skype' : ''; ?>
                                "></i>
                            </div>
                            <div class="contact-title">
                                <div class="contact-name">
                                    <?php echo htmlspecialchars($contact['display_name'] ?: ucfirst($contact['contact_type'])); ?>
                                </div>
                                <div class="contact-type"><?php echo ucfirst($contact['contact_type']); ?></div>
                            </div>
                            <span class="badge badge-<?php echo $contact['is_active'] ? 'success' : 'warning'; ?>">
                                <?php echo $contact['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        
                        <div class="contact-value">
                            <?php if ($contact['contact_type'] == 'email'): ?>
                                <a href="mailto:<?php echo htmlspecialchars($contact['contact_value']); ?>" class="text-primary">
                                    <?php echo htmlspecialchars($contact['contact_value']); ?>
                                </a>
                            <?php elseif ($contact['contact_type'] == 'phone'): ?>
                                <a href="tel:<?php echo htmlspecialchars($contact['contact_value']); ?>" class="text-primary">
                                    <?php echo htmlspecialchars($contact['contact_value']); ?>
                                </a>
                            <?php elseif ($contact['contact_type'] == 'whatsapp'): ?>
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $contact['contact_value']); ?>" 
                                   target="_blank" class="text-success">
                                    <?php echo htmlspecialchars($contact['contact_value']); ?>
                                </a>
                            <?php elseif ($contact['contact_type'] == 'telegram'): ?>
                                <a href="https://t.me/<?php echo ltrim($contact['contact_value'], '@'); ?>" 
                                   target="_blank" class="text-info">
                                    <?php echo htmlspecialchars($contact['contact_value']); ?>
                                </a>
                            <?php elseif ($contact['contact_type'] == 'skype'): ?>
                                <a href="skype:<?php echo htmlspecialchars($contact['contact_value']); ?>?call" class="text-info">
                                    <?php echo htmlspecialchars($contact['contact_value']); ?>
                                </a>
                            <?php else: ?>
                                <?php echo htmlspecialchars($contact['contact_value']); ?>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($contact['description']): ?>
                        <div class="contact-details">
                            <?php echo htmlspecialchars($contact['description']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="contact-meta">
                            <div>
                                <?php if ($contact['working_hours']): ?>
                                <i class="fas fa-clock me-1"></i> <?php echo htmlspecialchars($contact['working_hours']); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($contact['response_time']): ?>
                                <i class="fas fa-hourglass-half me-1"></i> <?php echo htmlspecialchars($contact['response_time']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-sm btn-outline-admin flex-grow-1" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editContactModal<?php echo $contact['id']; ?>">
                                <i class="fas fa-edit me-1"></i> Edit
                            </button>
                            
                            <?php if ($contact['is_active']): ?>
                            <form method="POST" action="support_contacts.php" class="d-inline">
                                <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                <input type="hidden" name="is_active" value="0">
                                <input type="hidden" name="save_contact">
                                <button type="submit" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Deactivate this contact?')">
                                    <i class="fas fa-toggle-on"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <form method="POST" action="support_contacts.php" class="d-inline">
                                <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                <input type="hidden" name="is_active" value="1">
                                <input type="hidden" name="save_contact">
                                <button type="submit" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Activate this contact?')">
                                    <i class="fas fa-toggle-off"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <button class="btn btn-sm btn-outline-admin" 
                                    onclick="confirmDeleteContact(<?php echo $contact['id']; ?>, '<?php echo htmlspecialchars($contact['display_name'] ?: $contact['contact_type']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        
                        <!-- Edit Contact Modal -->
                        <div class="modal fade" id="editContactModal<?php echo $contact['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Contact</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="support_contacts.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Contact Type *</label>
                                                    <select class="form-select" name="contact_type" required>
                                                        <option value="whatsapp" <?php echo $contact['contact_type'] == 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                                        <option value="phone" <?php echo $contact['contact_type'] == 'phone' ? 'selected' : ''; ?>>Phone</option>
                                                        <option value="email" <?php echo $contact['contact_type'] == 'email' ? 'selected' : ''; ?>>Email</option>
                                                        <option value="address" <?php echo $contact['contact_type'] == 'address' ? 'selected' : ''; ?>>Address</option>
                                                        <option value="telegram" <?php echo $contact['contact_type'] == 'telegram' ? 'selected' : ''; ?>>Telegram</option>
                                                        <option value="skype" <?php echo $contact['contact_type'] == 'skype' ? 'selected' : ''; ?>>Skype</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Sort Order</label>
                                                    <input type="number" class="form-control" name="sort_order" 
                                                           value="<?php echo $contact['sort_order']; ?>" min="0">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Display Name</label>
                                                <input type="text" class="form-control" name="display_name" 
                                                       value="<?php echo htmlspecialchars($contact['display_name']); ?>" 
                                                       placeholder="e.g., Sales Department, Technical Support">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Contact Value *</label>
                                                <input type="text" class="form-control" name="contact_value" 
                                                       value="<?php echo htmlspecialchars($contact['contact_value']); ?>" required
                                                       placeholder="e.g., +1234567890, email@example.com">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($contact['description']); ?></textarea>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Working Hours</label>
                                                    <input type="text" class="form-control" name="working_hours" 
                                                           value="<?php echo htmlspecialchars($contact['working_hours']); ?>"
                                                           placeholder="e.g., Mon-Fri 9am-5pm">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Response Time</label>
                                                    <input type="text" class="form-control" name="response_time" 
                                                           value="<?php echo htmlspecialchars($contact['response_time']); ?>"
                                                           placeholder="e.g., Within 24 hours">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_active" 
                                                           id="contactActive<?php echo $contact['id']; ?>"
                                                           <?php echo $contact['is_active'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="contactActive<?php echo $contact['id']; ?>">
                                                        Active Contact
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="save_contact" class="btn btn-admin">Update Contact</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Departments Tab -->
        <?php if ($active_tab == 'departments'): ?>
        <div class="table-container mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Departments List</h5>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Department
                </button>
            </div>
            
            <?php if (empty($departments)): ?>
            <div class="text-center py-5">
                <i class="fas fa-building fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No departments found</h5>
                <p class="text-muted">Add your first department to get started</p>
                <button class="btn btn-admin mt-3" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Department
                </button>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Department Name</th>
                            <th>Icon</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $index => $dept): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td>
                                <div class="fw-medium"><?php echo htmlspecialchars($dept['name']); ?></div>
                            </td>
                            <td>
                                <?php if ($dept['icon_class']): ?>
                                <i class="<?php echo htmlspecialchars($dept['icon_class']); ?>"></i>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($dept['description'] ?: 'N/A'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $dept['is_active'] ? 'success' : 'warning'; ?>">
                                    <?php echo $dept['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($dept['created_at'])); ?></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-admin" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editDepartmentModal<?php echo $dept['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <?php if ($dept['is_active']): ?>
                                    <form method="POST" action="support_contacts.php" class="d-inline">
                                        <input type="hidden" name="department_id" value="<?php echo $dept['id']; ?>">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="hidden" name="save_department">
                                        <button type="submit" class="btn btn-sm btn-outline-admin" 
                                                onclick="return confirm('Deactivate this department?')">
                                            <i class="fas fa-toggle-on"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" action="support_contacts.php" class="d-inline">
                                        <input type="hidden" name="department_id" value="<?php echo $dept['id']; ?>">
                                        <input type="hidden" name="is_active" value="1">
                                        <input type="hidden" name="save_department">
                                        <button type="submit" class="btn btn-sm btn-outline-admin" 
                                                onclick="return confirm('Activate this department?')">
                                            <i class="fas fa-toggle-off"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-admin" 
                                            onclick="confirmDeleteDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name']); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Edit Department Modal -->
                        <div class="modal fade" id="editDepartmentModal<?php echo $dept['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Department</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="support_contacts.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="department_id" value="<?php echo $dept['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Department Name *</label>
                                                <input type="text" class="form-control" name="name" 
                                                       value="<?php echo htmlspecialchars($dept['name']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Icon Class</label>
                                                <input type="text" class="form-control" name="icon_class" 
                                                       value="<?php echo htmlspecialchars($dept['icon_class']); ?>"
                                                       placeholder="e.g., fas fa-headset, fas fa-shopping-cart">
                                                <small class="text-muted">Font Awesome class names</small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($dept['description']); ?></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_active" 
                                                           id="deptActive<?php echo $dept['id']; ?>"
                                                           <?php echo $dept['is_active'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="deptActive<?php echo $dept['id']; ?>">
                                                        Active Department
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="save_department" class="btn btn-admin">Update Department</button>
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
        <?php endif; ?>
        
        <!-- Team Tab -->
        <?php if ($active_tab == 'team'): ?>
        <div class="table-container mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Support Team</h5>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#addTeamModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Team Member
                </button>
            </div>
            
            <?php if (empty($team_members)): ?>
            <div class="text-center py-5">
                <i class="fas fa-users fa-3x mb-3 text-muted"></i>
                <h5 class="text-muted">No team members found</h5>
                <p class="text-muted">Add your first team member to get started</p>
                <button class="btn btn-admin mt-3" data-bs-toggle="modal" data-bs-target="#addTeamModal">
                    <i class="fas fa-plus-circle me-2"></i> Add Team Member
                </button>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($team_members as $member): ?>
                <div class="col-xl-4 col-lg-4 col-md-6">
                    <div class="team-card">
                        <?php if ($member['photo_url']): ?>
                        <img src="<?php echo htmlspecialchars($member['photo_url']); ?>" 
                             class="team-photo" 
                             alt="<?php echo htmlspecialchars($member['name']); ?>">
                        <?php else: ?>
                        <div class="team-photo d-flex align-items-center justify-content-center" 
                             style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
                            <span class="text-white fw-bold" style="font-size: 2rem;">
                                <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="team-name"><?php echo htmlspecialchars($member['name']); ?></div>
                        <div class="team-position"><?php echo htmlspecialchars($member['position']); ?></div>
                        <div class="team-department"><?php echo htmlspecialchars($member['department']); ?></div>
                        
                        <div class="team-contact">
                            <?php if ($member['email']): ?>
                            <div class="mb-2">
                                <i class="fas fa-envelope me-2 text-muted"></i>
                                <a href="mailto:<?php echo htmlspecialchars($member['email']); ?>" class="text-primary">
                                    <?php echo htmlspecialchars($member['email']); ?>
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($member['phone']): ?>
                            <div class="mb-2">
                                <i class="fas fa-phone-alt me-2 text-muted"></i>
                                <a href="tel:<?php echo htmlspecialchars($member['phone']); ?>" class="text-primary">
                                    <?php echo htmlspecialchars($member['phone']); ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($member['bio']): ?>
                        <div class="team-bio mt-3 text-muted small">
                            <?php echo htmlspecialchars($member['bio']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex gap-2 mt-3">
                            <span class="badge badge-<?php echo $member['is_active'] ? 'success' : 'warning'; ?> me-auto">
                                <?php echo $member['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                            
                            <button class="btn btn-sm btn-outline-admin" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editTeamModal<?php echo $member['id']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            
                            <?php if ($member['is_active']): ?>
                            <form method="POST" action="support_contacts.php" class="d-inline">
                                <input type="hidden" name="team_id" value="<?php echo $member['id']; ?>">
                                <input type="hidden" name="is_active" value="0">
                                <input type="hidden" name="save_team">
                                <button type="submit" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Deactivate this team member?')">
                                    <i class="fas fa-toggle-on"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <form method="POST" action="support_contacts.php" class="d-inline">
                                <input type="hidden" name="team_id" value="<?php echo $member['id']; ?>">
                                <input type="hidden" name="is_active" value="1">
                                <input type="hidden" name="save_team">
                                <button type="submit" class="btn btn-sm btn-outline-admin" 
                                        onclick="return confirm('Activate this team member?')">
                                    <i class="fas fa-toggle-off"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <button class="btn btn-sm btn-outline-admin" 
                                    onclick="confirmDeleteTeam(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['name']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        
                        <!-- Edit Team Modal -->
                        <div class="modal fade" id="editTeamModal<?php echo $member['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Team Member</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="support_contacts.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="team_id" value="<?php echo $member['id']; ?>">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Name *</label>
                                                    <input type="text" class="form-control" name="name" 
                                                           value="<?php echo htmlspecialchars($member['name']); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Position</label>
                                                    <input type="text" class="form-control" name="position" 
                                                           value="<?php echo htmlspecialchars($member['position']); ?>"
                                                           placeholder="e.g., Support Manager, Technical Specialist">
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Department</label>
                                                    <input type="text" class="form-control" name="department" 
                                                           value="<?php echo htmlspecialchars($member['department']); ?>"
                                                           placeholder="e.g., Technical Support, Sales">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Photo URL</label>
                                                    <input type="url" class="form-control" name="photo_url" 
                                                           value="<?php echo htmlspecialchars($member['photo_url']); ?>"
                                                           placeholder="https://example.com/photo.jpg"
                                                           onchange="previewTeamPhoto(this, 'preview<?php echo $member['id']; ?>')">
                                                    <img src="<?php echo htmlspecialchars($member['photo_url']); ?>" 
                                                         class="photo-preview mt-2" 
                                                         id="preview<?php echo $member['id']; ?>"
                                                         <?php echo $member['photo_url'] ? '' : 'style="display: none;"'; ?>
                                                         onerror="this.style.display='none'">
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" class="form-control" name="email" 
                                                           value="<?php echo htmlspecialchars($member['email']); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Phone</label>
                                                    <input type="text" class="form-control" name="phone" 
                                                           value="<?php echo htmlspecialchars($member['phone']); ?>">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Bio/Description</label>
                                                <textarea class="form-control" name="bio" rows="3"><?php echo htmlspecialchars($member['bio']); ?></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_active" 
                                                           id="teamActive<?php echo $member['id']; ?>"
                                                           <?php echo $member['is_active'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="teamActive<?php echo $member['id']; ?>">
                                                        Active Team Member
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="save_team" class="btn btn-admin">Update Team Member</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Add Contact Modal -->
    <div class="modal fade" id="addContactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="support_contacts.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Type *</label>
                                <select class="form-select" name="contact_type" required>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="phone">Phone</option>
                                    <option value="email" selected>Email</option>
                                    <option value="address">Address</option>
                                    <option value="telegram">Telegram</option>
                                    <option value="skype">Skype</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sort Order</label>
                                <input type="number" class="form-control" name="sort_order" value="0" min="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Display Name</label>
                            <input type="text" class="form-control" name="display_name" 
                                   placeholder="e.g., Sales Department, Technical Support">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Value *</label>
                            <input type="text" class="form-control" name="contact_value" required
                                   placeholder="e.g., +1234567890, email@example.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2" 
                                      placeholder="Brief description about this contact"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Working Hours</label>
                                <input type="text" class="form-control" name="working_hours" 
                                       placeholder="e.g., Mon-Fri 9am-5pm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Response Time</label>
                                <input type="text" class="form-control" name="response_time" 
                                       placeholder="e.g., Within 24 hours">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                <label class="form-check-label" for="isActive">
                                    Activate Contact Immediately
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_contact" class="btn btn-admin">Add Contact</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="support_contacts.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Department Name *</label>
                            <input type="text" class="form-control" name="name" required
                                   placeholder="e.g., Technical Support, Sales, Billing">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Icon Class</label>
                            <input type="text" class="form-control" name="icon_class" 
                                   placeholder="e.g., fas fa-headset, fas fa-shopping-cart">
                            <small class="text-muted">Font Awesome class names (fas fa-*)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe the department's responsibilities"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="deptActive" checked>
                                <label class="form-check-label" for="deptActive">
                                    Activate Department Immediately
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_department" class="btn btn-admin">Add Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Team Modal -->
    <div class="modal fade" id="addTeamModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="support_contacts.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Name *</label>
                                <input type="text" class="form-control" name="name" required
                                       placeholder="e.g., John Doe">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position</label>
                                <input type="text" class="form-control" name="position" 
                                       placeholder="e.g., Support Manager, Technical Specialist">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" name="department" 
                                       placeholder="e.g., Technical Support, Sales">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Photo URL</label>
                                <input type="url" class="form-control" name="photo_url" 
                                       placeholder="https://example.com/photo.jpg"
                                       onchange="previewTeamPhoto(this, 'previewNew')">
                                <img src="" class="photo-preview mt-2" id="previewNew" style="display: none;">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       placeholder="team.member@example.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone" 
                                       placeholder="+1234567890">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bio/Description</label>
                            <textarea class="form-control" name="bio" rows="3" 
                                      placeholder="Brief bio about the team member"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="teamActive" checked>
                                <label class="form-check-label" for="teamActive">
                                    Activate Team Member Immediately
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_team" class="btn btn-admin">Add Team Member</button>
                    </div>
                </form>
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
        
        // Function to preview team photo
        function previewTeamPhoto(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.value) {
                preview.src = input.value;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Function to confirm contact deletion
        function confirmDeleteContact(contactId, contactName) {
            if (confirm(`Are you sure you want to delete the contact "${contactName}"? This action cannot be undone!`)) {
                window.location.href = `support_contacts.php?action=delete_contact&id=${contactId}&tab=contacts`;
            }
        }
        
        // Function to confirm department deletion
        function confirmDeleteDepartment(departmentId, departmentName) {
            if (confirm(`Are you sure you want to delete the department "${departmentName}"? This action cannot be undone!`)) {
                window.location.href = `support_contacts.php?action=delete_department&dept_id=${departmentId}&tab=departments`;
            }
        }
        
        // Function to confirm team member deletion
        function confirmDeleteTeam(teamId, teamName) {
            if (confirm(`Are you sure you want to delete the team member "${teamName}"? This action cannot be undone!`)) {
                window.location.href = `support_contacts.php?action=delete_team&team_id=${teamId}&tab=team`;
            }
        }
        
        // Auto-open appropriate modal if editing
        <?php if ($action == 'edit_contact' && $edit_contact): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editContactModal<?php echo $edit_contact['id']; ?>'));
            editModal.show();
        });
        <?php endif; ?>
        
        <?php if ($action == 'edit_department' && $edit_department): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editDepartmentModal<?php echo $edit_department['id']; ?>'));
            editModal.show();
        });
        <?php endif; ?>
        
        <?php if ($action == 'edit_team' && $edit_team): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = new bootstrap.Modal(document.getElementById('editTeamModal<?php echo $edit_team['id']; ?>'));
            editModal.show();
        });
        <?php endif; ?>
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>