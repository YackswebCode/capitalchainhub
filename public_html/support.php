<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get database connection
require_once 'config/database.php';
$conn = getConnection();

// Fetch support contacts from database
$stmt = $conn->prepare("
    SELECT * FROM support_contacts 
    WHERE is_active = 1 
    ORDER BY sort_order ASC, contact_type
");
$stmt->execute();
$support_contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch support departments
$stmt = $conn->prepare("
    SELECT * FROM support_departments 
    WHERE is_active = 1 
    ORDER BY id ASC
");
$stmt->execute();
$support_departments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch support team members
$stmt = $conn->prepare("
    SELECT * FROM support_team 
    WHERE is_active = 1 
    ORDER BY id ASC
");
$stmt->execute();
$support_team = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Process contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_contact_message') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $department = trim($_POST['department']);
    
    // Basic validation
    $errors = [];
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (empty($subject)) $errors[] = 'Subject is required';
    if (empty($message)) $errors[] = 'Message is required';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("
            INSERT INTO contact_messages (user_id, name, email, phone, subject, message, department, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $user_id = $user['id'] ?? NULL;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt->bind_param(
            "issssssss",
            $user_id,
            $name,
            $email,
            $phone,
            $subject,
            $message,
            $department,
            $ip_address,
            $user_agent
        );
        
        if ($stmt->execute()) {
            $message_success = 'Your message has been sent successfully! We will respond within 24 hours.';
            // Clear form data
            unset($_POST);
        } else {
            $message_error = 'Failed to send your message. Please try again.';
        }
        $stmt->close();
    } else {
        $message_error = implode('<br>', $errors);
    }
}

//$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00d4ff;
            --secondary-color: #7700ff;
            --accent-color: #ff00cc;
            --dark-bg: #0a0e17;
            --darker-bg: #050811;
            --card-bg: #0f1525;
            --text-color: #e0e0ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-color);
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 30%, rgba(119, 0, 255, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 80% 70%, rgba(0, 212, 255, 0.1) 0%, transparent 50%);
            z-index: -1;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
        }

        .glow-text {
            text-shadow: 0 0 10px var(--primary-color), 0 0 20px var(--primary-color);
        }

        /* Navbar */
        .navbar {
            background-color: rgba(10, 14, 23, 0.9);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }

        .navbar-brand {
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 28px;
            color: var(--primary-color) !important;
        }

        .nav-link {
            color: var(--text-color) !important;
            font-weight: 500;
            margin: 0 10px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary-color) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* Sidebar Toggle Button */
        .sidebar-toggle {
            display: none;
            background: transparent;
            border: none;
            color: var(--primary-color);
            font-size: 24px;
            margin-right: 15px;
            cursor: pointer;
        }

        /* Sidebar Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1040;
            backdrop-filter: blur(5px);
        }

        /* Support Layout */
        .support-container {
            padding: 30px 0;
        }

        /* Support Cards */
        .support-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
            height: 100%;
        }

        .support-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.1);
        }

        .support-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }

        .support-icon.whatsapp {
            background: linear-gradient(135deg, #25D366, #128C7E);
        }

        .support-icon.phone {
            background: linear-gradient(135deg, #34B7F1, #0088CC);
        }

        .support-icon.email {
            background: linear-gradient(135deg, #EA4335, #FBBC05);
        }

        .support-icon.address {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .support-icon.telegram {
            background: linear-gradient(135deg, #0088cc, #00aced);
        }

        .support-icon.skype {
            background: linear-gradient(135deg, #00aff0, #0078d7);
        }

        .btn-support {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-support:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Contact Info */
        .contact-info {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 12px;
            border-radius: 8px;
            background-color: rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .contact-info:hover {
            background-color: rgba(0, 212, 255, 0.1);
        }

        .contact-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .contact-details {
            flex-grow: 1;
        }

        .contact-label {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2px;
        }

        .contact-value {
            font-weight: 500;
            word-break: break-word;
        }

        .contact-meta {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.5);
            margin-top: 2px;
        }

        /* FAQ */
        .faq-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .faq-item {
            margin-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .faq-question {
            padding: 20px 0;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .faq-question:hover {
            color: var(--primary-color);
        }

        .faq-answer {
            padding: 0 0 20px 0;
            display: none;
        }

        .faq-item.active .faq-answer {
            display: block;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        /* Contact Form */
        .contact-form {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
        }

        .form-control {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--text-color);
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background-color: rgba(0, 0, 0, 0.5);
            border-color: var(--primary-color);
            color: var(--text-color);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }

        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }

        /* Support Team */
        .team-member {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            background-color: rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .team-member:hover {
            background-color: rgba(0, 212, 255, 0.1);
            transform: translateY(-5px);
        }

        .team-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 15px;
        }

        /* Support Departments */
        .department-card {
            background-color: rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 100%;
        }

        .department-card:hover {
            background-color: rgba(0, 212, 255, 0.1);
            transform: translateY(-5px);
        }

        .department-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 15px;
        }

        /* Alert Messages */
        .alert-message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .alert-success {
            background-color: rgba(0, 255, 136, 0.1);
            border: 1px solid rgba(0, 255, 136, 0.3);
            color: #00ff88;
        }

        .alert-danger {
            background-color: rgba(255, 0, 68, 0.1);
            border: 1px solid rgba(255, 0, 68, 0.3);
            color: #ff4455;
        }

        /* Dashboard Layout */
        .dashboard-container {
            padding: 30px 0;
        }

        .sidebar {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
            z-index: 1030;
        }

        .sidebar-item {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--text-color);
        }

        .sidebar-item:hover, .sidebar-item.active {
            background: linear-gradient(90deg, rgba(0, 212, 255, 0.1), transparent);
            border-left: 4px solid var(--primary-color);
        }

        .sidebar-icon {
            width: 30px;
            margin-right: 15px;
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            align-items: center;
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
        }

        .btn-apply {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-apply:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }
            
            .sidebar-col {
                position: fixed;
                top: 0;
                left: -300px;
                height: 100vh;
                width: 280px;
                padding: 20px;
                z-index: 1050;
                overflow-y: auto;
                transition: left 0.3s ease;
                background-color: var(--card-bg);
                border-radius: 0 16px 16px 0;
                border-left: none;
            }
            
            .sidebar-col.active {
                left: 0;
                box-shadow: 0 0 30px rgba(0, 212, 255, 0.2);
            }
            
            .sidebar-overlay.active {
                display: block;
            }
            
            .main-content {
                width: 100%;
                transition: all 0.3s ease;
            }
            
            .support-card {
                padding: 20px;
            }
        }

        @media (min-width: 769px) {
            .sidebar-col {
                position: sticky;
                top: 20px;
                height: fit-content;
            }
        }
    </style>
</head>
<body>
    <?php include("layout/navbar.php");?>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <div class="container">
            <div class="row">
                <?php include("layout/sidebar.php");?>
                
                <!-- Main Content -->
                <div class="col-lg-9 main-content" id="mainContent">
                    <!-- Alert Message -->
                    <?php if (isset($message_success)): ?>
                    <div class="alert-message alert-success" style="display: block;">
                        <i class="fas fa-check-circle me-2"></i><?php echo $message_success; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($message_error)): ?>
                    <div class="alert-message alert-danger" style="display: block;">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $message_error; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row mb-4">
                        <div class="col">
                            <h2 class="glow-text">Help & Support</h2>
                            <p class="">We're here to help. Contact us through any of these channels</p>
                        </div>
                    </div>
                    
                    <!-- Contact Information from Database -->
                    <div class="row mb-5">
                        <div class="col-12">
                            <div class="support-card">
                                <h4 class="mb-4">Contact Information</h4>
                                <p class="mb-4">Get in touch with our support team through these channels</p>
                                
                                <div class="row">
                                    <?php foreach ($support_contacts as $contact): ?>
                                        <?php 
                                        // Determine icon class based on contact type
                                        $icon_class = '';
                                        $action_link = '';
                                        $action_text = 'Contact';
                                        
                                        switch ($contact['contact_type']) {
                                            case 'whatsapp':
                                                $icon_class = 'whatsapp';
                                                $action_link = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contact['contact_value']);
                                                $action_text = 'Chat on WhatsApp';
                                                break;
                                            case 'phone':
                                                $icon_class = 'phone';
                                                $action_link = 'tel:' . $contact['contact_value'];
                                                $action_text = 'Call Now';
                                                break;
                                            case 'email':
                                                $icon_class = 'email';
                                                $action_link = 'mailto:' . $contact['contact_value'];
                                                $action_text = 'Send Email';
                                                break;
                                            case 'address':
                                                $icon_class = 'address';
                                                $action_link = 'https://maps.google.com/?q=' . urlencode($contact['contact_value']);
                                                $action_text = 'View on Map';
                                                break;
                                            case 'telegram':
                                                $icon_class = 'telegram';
                                                $action_link = 'https://t.me/' . ltrim($contact['contact_value'], '@');
                                                $action_text = 'Join Telegram';
                                                break;
                                            case 'skype':
                                                $icon_class = 'skype';
                                                $action_link = 'skype:' . $contact['contact_value'] . '?call';
                                                $action_text = 'Call on Skype';
                                                break;
                                            default:
                                                $icon_class = 'address';
                                                $action_link = '#';
                                        }
                                        ?>
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <div class="contact-info">
                                                <div class="contact-icon <?php echo $icon_class; ?>">
                                                    <?php if ($contact['contact_type'] == 'whatsapp'): ?>
                                                        <i class="fab fa-whatsapp"></i>
                                                    <?php elseif ($contact['contact_type'] == 'phone'): ?>
                                                        <i class="fas fa-phone"></i>
                                                    <?php elseif ($contact['contact_type'] == 'email'): ?>
                                                        <i class="fas fa-envelope"></i>
                                                    <?php elseif ($contact['contact_type'] == 'address'): ?>
                                                        <i class="fas fa-map-marker-alt"></i>
                                                    <?php elseif ($contact['contact_type'] == 'telegram'): ?>
                                                        <i class="fab fa-telegram"></i>
                                                    <?php elseif ($contact['contact_type'] == 'skype'): ?>
                                                        <i class="fab fa-skype"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-info-circle"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="contact-details">
                                                    <div class="contact-label"><?php echo htmlspecialchars($contact['display_name']); ?></div>
                                                    <div class="contact-value"><?php echo htmlspecialchars($contact['contact_value']); ?></div>
                                                    <?php if ($contact['working_hours']): ?>
                                                    <div class="contact-meta">
                                                        <i class="fas fa-clock me-1"></i> <?php echo htmlspecialchars($contact['working_hours']); ?>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($contact['response_time']): ?>
                                                    <div class="contact-meta">
                                                        <i class="fas fa-bolt me-1"></i> Response: <?php echo htmlspecialchars($contact['response_time']); ?>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if ($action_link != '#'): ?>
                                            <a href="<?php echo $action_link; ?>" target="_blank" class="btn-support w-100">
                                                <i class="fas fa-paper-plane me-2"></i><?php echo $action_text; ?>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Support Departments -->
                    <div class="row mb-5">
                        <div class="col-12">
                            <div class="support-card">
                                <h4 class="mb-4">Support Departments</h4>
                                <p class="mb-4">Select the department that best matches your inquiry</p>
                                
                                <div class="row">
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:info@capitalchainhub.pro" style="text-decoration: none;color:white">
                                                <div class="department-card">
                                                    <div class="department-icon">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <h5 class="mb-2">Account Support</h5>
                                                    <p class="mb-0">Issues related to your account, login, verification</p>
                                                </div>
                                            </a>
                                        </div>

                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:finance@capitalchainhub.pro" style="text-decoration: none;color:white">
                                                <div class="department-card">
                                                    <div class="department-icon">
                                                        <i class="fas fa-chart-line"></i>
                                                    </div>
                                                    <h5 class="mb-2">Investment Support</h5>
                                                    <p class="mb-0">Questions about investment plans, returns, strategies</p>
                                                </div>
                                            </a>
                                        </div>

                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:finance@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="department-card">
                                                <div class="department-icon">
                                                    <i class="fas fa-wallet"></i>
                                                </div>
                                                <h5 class="mb-2">Wallet &amp; Funds</h5>
                                                <p class="mb-0">Deposits, withdrawals, wallet transfers, balances</p>
                                            </div>
                                            </a>
                                        </div>

                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:finance@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="department-card">
                                                <div class="department-icon">
                                                    <i class="fas fa-credit-card"></i>
                                                </div>
                                                <h5 class="mb-2">Cards &amp; Loans</h5>
                                                <p class="mb-0">Card applications, loan inquiries, repayment</p>
                                            </div>
                                            </a>
                                        </div>

                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="department-card">
                                                <div class="department-icon">
                                                    <i class="fas fa-cogs"></i>
                                                </div>
                                                <h5 class="mb-2">Technical Support</h5>
                                                <p class="mb-0">Website issues, bugs, technical problems</p>
                                            </div>
                                            </a>
                                        </div>

                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="department-card">
                                                <div class="department-icon">
                                                    <i class="fas fa-shield-alt"></i>
                                                </div>
                                                <h5 class="mb-2">Security Support</h5>
                                                <p class="mb-0">Security concerns, suspicious activity, 2FA</p>
                                            </div>
                                            </a>
                                        </div>

                                        
                                    </div>
                            </div>
                        </div>
                    </div>
                    
                   

                    <div class="col-lg-12">
                            <!-- Support Team -->
                            <div class="contact-form">
                                <h4 class="mb-4">Our Support Team</h4>
                                <p class="mb-4">Meet our dedicated support specialists</p>
                                
                                <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="team-member">
                                                <div class="team-avatar">
                                                    S                                                </div>
                                                <h5 class="mb-2">Sarah Johnson</h5>
                                                <p class="mb-2" style="color: var(--primary-color); font-size: 14px;">
                                                    Head of Customer Support                                                </p>
                                                <p class="mb-2" style="font-size: 13px;">
                                                    <i class="fas fa-building me-1"></i> Account Support                                                </p>
                                                                                                <p class="mb-1" style="font-size: 12px;">
                                                    <i class="fas fa-envelope me-1"></i> sarah@capitalchainhub.pro                                                </p>
                                                                                                                                                <p class="mb-0" style="font-size: 12px; color: rgba(255,255,255,0.7);">
                                                    With 10+ years in financial services, Sarah leads our support team.                                                </p>
                                                                                            </div>
                                                                                            </a>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="team-member">
                                                <div class="team-avatar">
                                                    M                                                </div>
                                                <h5 class="mb-2">Michael Chen</h5>
                                                <p class="mb-2" style="color: var(--primary-color); font-size: 14px;">
                                                    Investment Specialist                                                </p>
                                                <p class="mb-2" style="font-size: 13px;">
                                                    <i class="fas fa-building me-1"></i> Investment Support                                                </p>
                                                                                                <p class="mb-1" style="font-size: 12px;">
                                                    <i class="fas fa-envelope me-1"></i> michael@capitalchainhub.pro                                                </p>
                                                                                                                                                <p class="mb-0" style="font-size: 12px; color: rgba(255,255,255,0.7);">
                                                    Michael has 8 years of investment advisory experience.                                                </p>
                                                                                            </div>
                                                                                            </a>
                                        </div>
                                                                            <div class="col-md-6 mb-4">
                                                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="team-member">
                                                <div class="team-avatar">
                                                    E                                                </div>
                                                <h5 class="mb-2">Emily Rodriguez</h5>
                                                <p class="mb-2" style="color: var(--primary-color); font-size: 14px;">
                                                    Technical Support Lead                                                </p>
                                                <p class="mb-2" style="font-size: 13px;">
                                                    <i class="fas fa-building me-1"></i> Technical Support                                                </p>
                                                                                                <p class="mb-1" style="font-size: 12px;">
                                                    <i class="fas fa-envelope me-1"></i> emily@capitalchainhub.pro                                                </p>
                                                                                                                                                <p class="mb-0" style="font-size: 12px; color: rgba(255,255,255,0.7);">
                                                    Emily manages all technical aspects of our platform.                                                </p>
                                                                                            </div>
                                                                                            </a>
                                        </div>
                                                                            <div class="col-md-6 mb-4">

                                                                            <a href="mailto:support@capitalchainhub.pro" style="text-decoration: none;color:white">
                                            <div class="team-member">
                                                <div class="team-avatar">
                                                    D                                                </div>
                                                <h5 class="mb-2">David Wilson</h5>
                                                <p class="mb-2" style="color: var(--primary-color); font-size: 14px;">
                                                    Security Specialist                                                </p>
                                                <p class="mb-2" style="font-size: 13px;">
                                                    <i class="fas fa-building me-1"></i> Security Support                                                </p>
                                                                                                <p class="mb-1" style="font-size: 12px;">
                                                    <i class="fas fa-envelope me-1"></i> david@capitalchainhub.pro                                                </p>
                                                                                                                                                <p class="mb-0" style="font-size: 12px; color: rgba(255,255,255,0.7);">
                                                    David ensures the highest security standards for our users.                                                </p>
                                                                                            </div>
                                                                                            </a>
                                        </div>
                                                                    </div>
                            </div>    
                    
                            
                            <!-- FAQ -->
                            <div class="contact-form mt-4">
                                <h4 class="mb-4">Frequently Asked Questions</h4>
                                
                                <div class="faq-item active">
                                    <div class="faq-question">
                                        <span>How do I deposit funds into my account?</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-answer">
                                        <p>You can deposit funds via bank transfer, credit/debit card, or cryptocurrency. Go to Wallet → Deposit Funds and choose your preferred method. Bank transfers may take 1-3 business days to process, while crypto deposits are usually confirmed within 30 minutes.</p>
                                    </div>
                                </div>
                                
                                <div class="faq-item">
                                    <div class="faq-question">
                                        <span>How long do withdrawals take to process?</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-answer">
                                        <p>Withdrawal requests are processed within 24 hours by our admin team. Once approved, bank transfers take 1-3 business days to reach your account. Crypto withdrawals are usually completed within 30 minutes to 2 hours, depending on network congestion.</p>
                                    </div>
                                </div>
                                
                                <div class="faq-item">
                                    <div class="faq-question">
                                        <span>What is the minimum investment amount?</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </div>
                                    <div class="faq-answer">
                                        <p>Our minimum and maximum investment amount is not static as it is specified on each investment plan for real estate and crypto investment which might vary from time to time.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar Toggle Functionality
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarCol = document.getElementById('sidebarCol');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            // Toggle sidebar on button click
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebarCol.classList.toggle('active');
                    sidebarOverlay.classList.toggle('active');
                });
            }
            
            // Close sidebar when clicking on overlay
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                });
            }
            
            // Close sidebar when clicking on sidebar items (for mobile)
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            sidebarItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebarCol.classList.remove('active');
                        sidebarOverlay.classList.remove('active');
                    }
                });
            });
            
            // Close sidebar on window resize if screen becomes larger
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebarCol.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                }
            });
            
            // FAQ toggle
            const faqQuestions = document.querySelectorAll('.faq-question');
            
            faqQuestions.forEach(question => {
                question.addEventListener('click', function() {
                    const faqItem = this.parentElement;
                    
                    // Close all other FAQ items
                    document.querySelectorAll('.faq-item').forEach(item => {
                        if (item !== faqItem) {
                            item.classList.remove('active');
                        }
                    });
                    
                    // Toggle current FAQ item
                    faqItem.classList.toggle('active');
                });
            });
            
            // Department card click
            const departmentCards = document.querySelectorAll('.department-card');
            departmentCards.forEach(card => {
                card.addEventListener('click', function() {
                    const deptName = this.querySelector('h5').textContent;
                    const deptSelect = document.querySelector('select[name="department"]');
                    
                    if (deptSelect) {
                        deptSelect.value = deptName;
                        // Scroll to contact form
                        document.getElementById('contactForm').scrollIntoView({ behavior: 'smooth' });
                    }
                });
            });
            
            // Contact form validation
            const contactForm = document.getElementById('contactForm');
            if (contactForm) {
                contactForm.addEventListener('submit', function(e) {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    
                    // Show loading state
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
                    submitBtn.disabled = true;
                    
                    // The form will submit normally via POST
                });
            }
        });
    </script>
</body>
</html>