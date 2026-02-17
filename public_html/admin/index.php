
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Login</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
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
        
        /* Custom background with gradient */
        .bg-custom {
            background: linear-gradient(135deg, var(--darker-bg) 0%, var(--dark-bg) 50%, var(--card-bg) 100%);
        }
        
        /* Login container */
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        /* Login card */
        .login-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            border: 1px solid rgba(0, 212, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 212, 255, 0.15);
        }
        
        /* Card header */
        .card-header {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            padding: 30px 20px;
            text-align: center;
            border-bottom: none;
        }
        
        .brand-logo {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, #ffffff, #e0e0ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 10px;
        }
        
        .brand-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            letter-spacing: 1px;
        }
        
        /* Card body */
        .card-body {
            padding: 30px;
        }
        
        /* Form styling */
        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-control {
            background-color: rgba(15, 21, 37, 0.7);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--text-color);
            padding: 12px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            background-color: rgba(15, 21, 37, 0.9);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 212, 255, 0.25);
            color: var(--text-color);
        }
        
        /* Input group icons */
        .input-group-text {
            background-color: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.2);
            color: var(--primary-color);
        }
        
        /* Button styling */
        .btn-login {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 12px 20px;
            font-weight: 600;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            background: linear-gradient(90deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(119, 0, 255, 0.4);
        }
        
        /* Links */
        .login-links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        
        .login-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .login-links a:hover {
            color: var(--primary-color);
        }
        
        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: var(--text-muted);
        }
        
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }
        
        .divider span {
            padding: 0 15px;
            font-size: 0.9rem;
        }
        
        /* Social login buttons */
        .social-login {
            display: flex;
            gap: 15px;
        }
        
        .social-btn {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            background-color: rgba(15, 21, 37, 0.7);
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .social-btn:hover {
            background-color: rgba(0, 212, 255, 0.1);
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 212, 255, 0.1);
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .login-card {
                max-width: 100%;
            }
            
            .card-body {
                padding: 25px 20px;
            }
            
            .brand-logo {
                font-size: 2rem;
            }
            
            .social-login {
                flex-direction: column;
            }
            
            .login-links {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }
        }
        
        /* Animation for form elements */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-group {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }
        
        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .btn-login { animation: fadeIn 0.5s ease 0.4s forwards; opacity: 0; }
        .login-links { animation: fadeIn 0.5s ease 0.5s forwards; opacity: 0; }
        .divider { animation: fadeIn 0.5s ease 0.6s forwards; opacity: 0; }
        .social-login { animation: fadeIn 0.5s ease 0.7s forwards; opacity: 0; }
        .login-footer { animation: fadeIn 0.5s ease 0.8s forwards; opacity: 0; }
        
        /* Background decoration elements */
        .bg-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        .bg-element {
            position: absolute;
            border-radius: 50%;
            opacity: 0.05;
        }
        
        .bg-1 {
            width: 300px;
            height: 300px;
            background: var(--primary-color);
            top: 10%;
            left: 5%;
            animation: float 20s infinite linear;
        }
        
        .bg-2 {
            width: 200px;
            height: 200px;
            background: var(--secondary-color);
            bottom: 10%;
            right: 10%;
            animation: float 25s infinite linear reverse;
        }
        
        .bg-3 {
            width: 150px;
            height: 150px;
            background: var(--accent-color);
            top: 50%;
            left: 80%;
            animation: float 30s infinite linear;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(20px, 20px) rotate(90deg); }
            50% { transform: translate(0, 40px) rotate(180deg); }
            75% { transform: translate(-20px, 20px) rotate(270deg); }
            100% { transform: translate(0, 0) rotate(360deg); }
        }
    </style>
</head>
<body class="bg-custom">
    <!-- Background decorative elements -->
    <div class="bg-elements">
        <div class="bg-element bg-1"></div>
        <div class="bg-element bg-2"></div>
        <div class="bg-element bg-3"></div>
    </div>
    
    <!-- Login container -->
    <div class="login-container">
        <div class="login-card">
            <!-- Card header -->
            <div class="card-header">
                <div class="brand-logo">
                    <i class="fas fa-cube me-2"></i>ADMIN DASH
                </div>
                <div class="brand-subtitle">Secure Admin Login Portal</div>
            </div>
            
            <!-- Card body with form -->
            <div class="card-body">
                <h4 class="mb-4 text-center">Sign in to your account</h4>
                
                <!-- Login form -->
                <form id="loginForm">
                    <!-- Email input -->
                    <div class="form-group mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" id="email" placeholder="admin@example.com" required>
                        </div>
                    </div>
                    
                    <!-- Password input -->
                    <div class="form-group mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="password" class="form-label">Password</label>
                            <a href="#" class="text-decoration-none" id="showPasswordToggle">Show</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" placeholder="Enter your password" required>
                        </div>
                    </div>
                   
                    
                    <!-- Login button -->
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i>Sign In
                    </button>
                    
                    <!-- Footer -->
                    <div class="login-footer">
                        <p>© <?php echo date('Y');?> Admin Capitalchainhub. All rights reserved.<br>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add this after Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form submission
        const loginForm = document.getElementById('loginForm');
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            // Simple validation
            if (!email || !password) {
                showAlert('Please fill in all fields', 'warning');
                return;
            }
            
            // Validate email format
            if (!validateEmail(email)) {
                showAlert('Please enter a valid email address', 'warning');
                return;
            }
            
            // Show loading state
            const submitBtn = loginForm.querySelector('.btn-login');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Authenticating...';
            submitBtn.disabled = true;
            
            // Send AJAX request
            $.ajax({
                url: 'controller/admin_login.php',
                type: 'POST',
                data: {
                    email: email,
                    password: password
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success');
                        // Redirect to dashboard after successful login
                        setTimeout(function() {
                            window.location.href = 'dashboard';
                        }, 1500);
                    } else {
                        showAlert(response.message, 'danger');
                        // Reset button
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }
                },
                error: function(xhr, status, error) {
                    showAlert('Connection error. Please try again.', 'danger');
                    console.error('AJAX Error:', error);
                    // Reset button
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        });
        
        // Email validation function
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Show/hide password toggle
        const showPasswordToggle = document.getElementById('showPasswordToggle');
        const passwordInput = document.getElementById('password');
        
        if (showPasswordToggle) {
            showPasswordToggle.addEventListener('click', function(e) {
                e.preventDefault();
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    showPasswordToggle.textContent = 'Hide';
                } else {
                    passwordInput.type = 'password';
                    showPasswordToggle.textContent = 'Show';
                }
            });
        }
        
        // Show alert function
        function showAlert(message, type) {
            // Remove any existing alerts
            const existingAlert = document.querySelector('.alert');
            if (existingAlert) {
                existingAlert.remove();
            }
            
            // Map type to Bootstrap classes
            const typeMap = {
                'success': 'success',
                'warning': 'warning',
                'danger': 'danger',
                'info': 'info'
            };
            
            const bsType = typeMap[type] || 'info';
            
            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${bsType} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Style the alert based on type
            const styles = {
                'success': { bg: 'rgba(25, 135, 84, 0.2)', border: 'rgba(25, 135, 84, 0.3)', text: '#d1e7dd' },
                'warning': { bg: 'rgba(255, 193, 7, 0.2)', border: 'rgba(255, 193, 7, 0.3)', text: '#fff3cd' },
                'danger': { bg: 'rgba(220, 53, 69, 0.2)', border: 'rgba(220, 53, 69, 0.3)', text: '#f8d7da' },
                'info': { bg: 'rgba(0, 212, 255, 0.2)', border: 'rgba(0, 212, 255, 0.3)', text: '#cff4fc' }
            };
            
            if (styles[type]) {
                alertDiv.style.backgroundColor = styles[type].bg;
                alertDiv.style.borderColor = styles[type].border;
                alertDiv.style.color = styles[type].text;
            }
            
            // Insert alert
            const cardBody = document.querySelector('.card-body');
            cardBody.insertBefore(alertDiv, cardBody.firstChild);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        // Auto-fill demo credentials for testing (remove in production)
        document.getElementById('email').addEventListener('focus', function() {
            if (this.value === '') {
                this.value = 'admin@capitalchainhub.com';
            }
        });
        
        document.getElementById('password').addEventListener('focus', function() {
            if (this.value === '') {
                this.value = 'Admin@1234';
            }
        });
    });
</script>
</body>
</html>