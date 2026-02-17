<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            min-height: 100vh;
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
  
        /* Navbar styling */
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

        /* Button styling */
        .btn-glow {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 0 15px rgba(0, 212, 255, 0.5);
        }

        .btn-glow:hover {
            transform: translateY(-3px);
            box-shadow: 0 0 25px rgba(0, 212, 255, 0.8);
            color: white;
        }

        .btn-glow::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(30deg);
            transition: all 0.5s ease;
        }

        .btn-glow:hover::after {
            transform: rotate(30deg) translate(10px, 10px);
        }

        /* Forgot Password Container */
        .forgot-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 100px);
            padding: 40px 20px;
        }

        .forgot-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .forgot-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .forgot-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 30px;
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

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        .forgot-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .forgot-footer a {
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .forgot-footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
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

        .alert-info {
            background-color: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: var(--primary-color);
        }

        /* Steps Container */
        .steps-container {
            display: flex;
            justify-content: space-between;
            margin: 30px 0;
            position: relative;
        }

        .steps-container::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: rgba(255, 255, 255, 0.1);
            z-index: 1;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .step.active .step-number {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 0 15px rgba(0, 212, 255, 0.5);
        }

        .step.completed .step-number {
            background: linear-gradient(135deg, #00ff88, #00cc66);
        }

        .step-label {
            font-size: 12px;
            color: var(--text-color);
            text-align: center;
        }

        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Password Strength */
        .password-strength {
            margin-top: 5px;
        }

        .strength-bar {
            height: 5px;
            border-radius: 3px;
            background-color: rgba(255, 255, 255, 0.1);
            margin-bottom: 5px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            border-radius: 3px;
            transition: all 0.3s ease;
        }

        .strength-text {
            font-size: 12px;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .forgot-card {
                padding: 30px 20px;
            }
            
            .step-label {
                font-size: 10px;
            }
        }

        .btn-outline-glow {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .btn-outline-glow:hover {
            background: rgba(0, 212, 255, 0.1);
            color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 0 15px rgba(0, 212, 255, 0.3);
        }

        .btn-outline-glow:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand glow-text" href="index"><img src="assets/images/logo.png" width="100px"></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="privacy">Privacy and Policy</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="terms">Terms and Condition</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login">Login</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn btn-glow" href="register">Get Started</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Forgot Password Container -->
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <div class="forgot-icon">
                    <i class="fas fa-key"></i>
                </div>
                <h2 class="glow-text">Reset Your Password</h2>
                <p class="">Secure password recovery process</p>
            </div>

            <!-- Alert Messages -->
            <div class="alert-message" id="alertMessage"></div>

            <!-- Steps Indicator (now only two steps) -->
            <div class="steps-container">
                <div class="step active" id="step1-indicator">
                    <div class="step-number">1</div>
                    <div class="step-label">Enter Email</div>
                </div>
                <div class="step" id="step2-indicator">
                    <div class="step-number">2</div>
                    <div class="step-label">New Password</div>
                </div>
            </div>

            <!-- Step 1: Enter Email -->
            <div class="step-content active" id="step1">
                <h4 class="mb-4">Enter Your Email</h4>
                <p class="mb-4">Enter the email address associated with your account to reset your password.</p>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" placeholder="Enter your email address" required>
                </div>
                
                <button type="button" class="btn btn-submit" id="sendCodeBtn">
                    <i class="fas fa-paper-plane me-2"></i> Continue
                </button>
                
                <div class="forgot-footer">
                    <p class="mb-0">Remember your password? <a href="login">Back to Login</a></p>
                </div>
            </div>

            <!-- Step 2: New Password (formerly step 3) -->
            <div class="step-content" id="step2" style="display: none;">
                <h4 class="mb-4">Create New Password</h4>
                <p class="mb-4">Please enter your new password. Make sure it's strong and unique.</p>
                
                <div class="mb-3">
                    <label for="newPassword" class="form-label">New Password</label>
                    <input type="password" class="form-control" id="newPassword" placeholder="Enter new password" required>
                    
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="passwordStrengthBar"></div>
                        </div>
                        <div class="strength-text" id="passwordStrengthText">Password strength: Very weak</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="confirmPassword" class="form-label">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm new password" required>
                    <div class="form-text" id="passwordMatchText"></div>
                </div>
                
                <div class="d-flex gap-3">
                    <button type="button" class="btn btn-outline-glow flex-grow-1" id="backToEmailBtn">
                        <i class="fas fa-arrow-left me-2"></i> Back
                    </button>
                    <button type="button" class="btn btn-submit flex-grow-1" id="resetPasswordBtn">
                        <i class="fas fa-check me-2"></i> Reset Password
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Global variables
        let currentStep = 1;
        let userEmail = '';
        let resetToken = '';
        
        // Initialize when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            // Button event listeners
            document.getElementById('sendCodeBtn').addEventListener('click', requestPasswordReset);
            document.getElementById('backToEmailBtn').addEventListener('click', () => goToStep(1));
            document.getElementById('resetPasswordBtn').addEventListener('click', resetPassword);
            
            // Password strength checker
            document.getElementById('newPassword').addEventListener('input', checkPasswordStrength);
            
            // Password match checker
            document.getElementById('confirmPassword').addEventListener('input', checkPasswordMatch);
        });
        
        function goToStep(step) {
            // Hide current step
            document.getElementById(`step${currentStep}`).style.display = 'none';
            document.getElementById(`step${currentStep}-indicator`).classList.remove('active');
            
            // Show target step
            document.getElementById(`step${step}`).style.display = 'block';
            document.getElementById(`step${step}-indicator`).classList.add('active');
            
            // Mark previous steps as completed
            for (let i = 1; i < step; i++) {
                document.getElementById(`step${i}-indicator`).classList.add('completed');
            }
            
            // Remove completed class from steps after current
            for (let i = step + 1; i <= 2; i++) {
                document.getElementById(`step${i}-indicator`).classList.remove('completed');
            }
            
            currentStep = step;
        }
        
        function requestPasswordReset() {
            const email = document.getElementById('email').value.trim();
            
            if (!email) {
                showAlert('Please enter your email address.', 'danger');
                return;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showAlert('Please enter a valid email address.', 'danger');
                return;
            }
            
            // Show loading state
            const sendBtn = document.getElementById('sendCodeBtn');
            const originalText = sendBtn.innerHTML;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Checking...';
            sendBtn.disabled = true;
            
            // Send AJAX request
            $.ajax({
                url: 'controller/forgot_password_controller.php',
                type: 'POST',
                data: {
                    action: 'request_reset',
                    email: email
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        userEmail = email;
                        resetToken = response.token;  // Store token for later verification
                        showAlert(response.message, 'success');
                        goToStep(2);  // Proceed directly to new password step
                    } else {
                        showAlert(response.message, 'danger');
                        sendBtn.innerHTML = originalText;
                        sendBtn.disabled = false;
                    }
                },
                error: function() {
                    showAlert('An error occurred. Please try again.', 'danger');
                    sendBtn.innerHTML = originalText;
                    sendBtn.disabled = false;
                }
            });
        }
        
        function resetPassword() {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (!newPassword || !confirmPassword) {
                showAlert('Please enter and confirm your new password.', 'danger');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                showAlert('Passwords do not match.', 'danger');
                return;
            }
            
            if (newPassword.length < 8) {
                showAlert('Password must be at least 8 characters long.', 'danger');
                return;
            }
            
            // Show loading state
            const resetBtn = document.getElementById('resetPasswordBtn');
            const originalText = resetBtn.innerHTML;
            resetBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting...';
            resetBtn.disabled = true;
            
            // Send AJAX request
            $.ajax({
                url: 'controller/forgot_password_controller.php',
                type: 'POST',
                data: {
                    action: 'reset_password',
                    email: userEmail,
                    token: resetToken,
                    new_password: newPassword
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success');
                        
                        // Mark all steps as completed
                        document.getElementById('step1-indicator').classList.add('completed');
                        document.getElementById('step2-indicator').classList.add('completed');
                        
                        // Redirect to login after 3 seconds
                        setTimeout(() => {
                            window.location.href = 'login?password_reset=1';
                        }, 3000);
                    } else {
                        showAlert(response.message, 'danger');
                        resetBtn.innerHTML = originalText;
                        resetBtn.disabled = false;
                    }
                },
                error: function() {
                    showAlert('An error occurred. Please try again.', 'danger');
                    resetBtn.innerHTML = originalText;
                    resetBtn.disabled = false;
                }
            });
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('newPassword').value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            const strengthText = document.getElementById('passwordStrengthText');
            
            let strength = 0;
            let color = '#ff0000';
            let text = 'Very weak';
            
            // Length check
            if (password.length >= 8) strength += 25;
            if (password.length >= 12) strength += 10;
            
            // Character variety checks
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 25;
            if (/[^A-Za-z0-9]/.test(password)) strength += 15;
            
            // Set color and text based on strength
            if (strength >= 80) {
                color = '#00ff88';
                text = 'Very strong';
            } else if (strength >= 60) {
                color = '#00cc66';
                text = 'Strong';
            } else if (strength >= 40) {
                color = '#ffaa00';
                text = 'Fair';
            } else if (strength >= 20) {
                color = '#ff5500';
                text = 'Weak';
            }
            
            strengthBar.style.width = strength + '%';
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = `Password strength: ${text}`;
            strengthText.style.color = color;
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchText = document.getElementById('passwordMatchText');
            
            if (!confirmPassword) {
                matchText.textContent = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchText.textContent = '✓ Passwords match!';
                matchText.style.color = '#00ff88';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.style.color = '#ff5555';
            }
        }
        
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alertMessage');
            alertDiv.textContent = message;
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.style.display = 'block';
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                alertDiv.style.display = 'none';
            }, 5000);
        }
    </script>
</body>
</html>