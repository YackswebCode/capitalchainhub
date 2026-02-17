<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CapitalChainHub</title>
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

        /* Login Container */
        .login-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 100px);
            padding: 40px 20px;
        }

        .login-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-icon {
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

        .btn-login {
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

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .login-footer a {
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        .security-notice {
            background-color: rgba(0, 212, 255, 0.1);
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--primary-color);
        }

        .security-notice h6 {
            display: flex;
            align-items: center;
        }

        .security-notice i {
            margin-right: 10px;
            color: var(--primary-color);
        }

        /* Checkbox styling */
        .form-check-input {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .form-check-label {
            color: var(--text-color);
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

        /* Loading Spinner */
        .spinner-border {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            vertical-align: text-bottom;
            border: 0.2em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-border .75s linear infinite;
        }

        @keyframes spinner-border {
            to { transform: rotate(360deg); }
        }

        /* 2FA Container */
        #twoFactorContainer {
            display: none;
        }

        .verification-inputs {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px 0;
        }

        .verification-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            background-color: rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(0, 212, 255, 0.3);
            border-radius: 8px;
            color: var(--text-color);
        }

        .verification-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.5);
            outline: none;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-card {
                padding: 30px 20px;
            }
            
            .verification-inputs {
                gap: 8px;
            }
            
            .verification-input {
                width: 40px;
                height: 50px;
                font-size: 20px;
            }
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
                    <li>
                    <!-- GTranslate: https://gtranslate.io/ -->
                    <select onchange="doGTranslate(this);" class="notranslate site-btn-sm nav-link" id="gtranslate_selector" aria-label="Website Language Selector">
                        <option value="en|en"><i class="fa fa-language"></i> Select language</option>
                        <option value="en|af">Afrikaans</option>
                        <option value="en|sq">Albanian</option>
                        <option value="en|am">Amharic</option>
                        <option value="en|ar">Arabic</option>
                        <option value="en|hy">Armenian</option>
                        <option value="en|az">Azerbaijani</option>
                        <option value="en|eu">Basque</option>
                        <option value="en|be">Belarusian</option>
                        <option value="en|bn">Bengali</option>
                        <option value="en|bs">Bosnian</option>
                        <option value="en|bg">Bulgarian</option>
                        <option value="en|ca">Catalan</option>
                        <option value="en|ceb">Cebuano</option>
                        <option value="en|ny">Chichewa</option>
                        <option value="en|zh-CN">Chinese (Simplified)</option>
                        <option value="en|zh-TW">Chinese (Traditional)</option>
                        <option value="en|co">Corsican</option>
                        <option value="en|hr">Croatian</option>
                        <option value="en|cs">Czech</option>
                        <option value="en|da">Danish</option>
                        <option value="en|nl">Dutch</option>
                        <option value="en|en">English</option>
                        <option value="en|eo">Esperanto</option>
                        <option value="en|et">Estonian</option>
                        <option value="en|tl">Filipino</option>
                        <option value="en|fi">Finnish</option>
                        <option value="en|fr">French</option>
                        <option value="en|fy">Frisian</option>
                        <option value="en|gl">Galician</option>
                        <option value="en|ka">Georgian</option>
                        <option value="en|de">German</option>
                        <option value="en|el">Greek</option>
                        <option value="en|gu">Gujarati</option>
                        <option value="en|ht">Haitian Creole</option>
                        <option value="en|ha">Hausa</option>
                        <option value="en|haw">Hawaiian</option>
                        <option value="en|iw">Hebrew</option>
                        <option value="en|hi">Hindi</option>
                        <option value="en|hmn">Hmong</option>
                        <option value="en|hu">Hungarian</option>
                        <option value="en|is">Icelandic</option>
                        <option value="en|ig">Igbo</option>
                        <option value="en|id">Indonesian</option>
                        <option value="en|ga">Irish</option>
                        <option value="en|it">Italian</option>
                        <option value="en|ja">Japanese</option>
                        <option value="en|jw">Javanese</option>
                        <option value="en|kn">Kannada</option>
                        <option value="en|kk">Kazakh</option>
                        <option value="en|km">Khmer</option>
                        <option value="en|ko">Korean</option>
                        <option value="en|ku">Kurdish (Kurmanji)</option>
                        <option value="en|ky">Kyrgyz</option>
                        <option value="en|lo">Lao</option>
                        <option value="en|la">Latin</option>
                        <option value="en|lv">Latvian</option>
                        <option value="en|lt">Lithuanian</option>
                        <option value="en|lb">Luxembourgish</option>
                        <option value="en|mk">Macedonian</option>
                        <option value="en|mg">Malagasy</option>
                        <option value="en|ms">Malay</option>
                        <option value="en|ml">Malayalam</option>
                        <option value="en|mt">Maltese</option>
                        <option value="en|mi">Maori</option>
                        <option value="en|mr">Marathi</option>
                        <option value="en|mn">Mongolian</option>
                        <option value="en|my">Myanmar (Burmese)</option>
                        <option value="en|ne">Nepali</option>
                        <option value="en|no">Norwegian</option>
                        <option value="en|ps">Pashto</option>
                        <option value="en|fa">Persian</option>
                        <option value="en|pl">Polish</option>
                        <option value="en|pt">Portuguese</option>
                        <option value="en|pa">Punjabi</option>
                        <option value="en|ro">Romanian</option>
                        <option value="en|ru">Russian</option>
                        <option value="en|sm">Samoan</option>
                        <option value="en|gd">Scottish Gaelic</option>
                        <option value="en|sr">Serbian</option>
                        <option value="en|st">Sesotho</option>
                        <option value="en|sn">Shona</option>
                        <option value="en|sd">Sindhi</option>
                        <option value="en|si">Sinhala</option>
                        <option value="en|sk">Slovak</option>
                        <option value="en|sl">Slovenian</option>
                        <option value="en|so">Somali</option>
                        <option value="en|es">Spanish</option>
                        <option value="en|su">Sudanese</option>
                        <option value="en|sw">Swahili</option>
                        <option value="en|sv">Swedish</option>
                        <option value="en|tg">Tajik</option>
                        <option value="en|ta">Tamil</option>
                        <option value="en|te">Telugu</option>
                        <option value="en|th">Thai</option>
                        <option value="en|tr">Turkish</option>
                        <option value="en|uk">Ukrainian</option>
                        <option value="en|ur">Urdu</option>
                        <option value="en|uz">Uzbek</option>
                        <option value="en|vi">Vietnamese</option>
                        <option value="en|cy">Welsh</option>
                        <option value="en|xh">Xhosa</option>
                        <option value="en|yi">Yiddish</option>
                        <option value="en|yo">Yoruba</option>
                        <option value="en|zu">Zulu</option>
                    </select>
                    <div id="google_translate_element2"></div>
                    <!-- Gtranslate -->
                    <style>div.skiptranslate,#google_translate_element2{display:none!important;}body{top:0!important;}</style>
                    
                    <script>function googleTranslateElementInit2() {new google.translate.TranslateElement({pageLanguage: 'en',autoDisplay: false}, 'google_translate_element2');}if(!window.gt_translate_script){window.gt_translate_script=document.createElement('script');gt_translate_script.src='https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit2';document.body.appendChild(gt_translate_script);}</script>
                    
                    <script>
                    function GTranslateGetCurrentLang() {var keyValue = document['cookie'].match('(^|;) ?googtrans=([^;]*)(;|$)');return keyValue ? keyValue[2].split('/')[2] : null;}
                    function GTranslateFireEvent(element,event){try{if(document.createEventObject){var evt=document.createEventObject();element.fireEvent('on'+event,evt)}else{var evt=document.createEvent('HTMLEvents');evt.initEvent(event,true,true);element.dispatchEvent(evt)}}catch(e){}}
                    function doGTranslate(lang_pair){if(lang_pair.value)lang_pair=lang_pair.value;if(lang_pair=='')return;var lang=lang_pair.split('|')[1];if(GTranslateGetCurrentLang() == null && lang == lang_pair.split('|')[0])return;if(typeof ga=='function'){ga('send', 'event', 'GTranslate', lang, location.hostname+location.pathname+location.search);}var teCombo;var sel=document.getElementsByTagName('select');for(var i=0;i<sel.length;i++)if(sel[i].className.indexOf('goog-te-combo')!=-1){teCombo=sel[i];break;}if(document.getElementById('google_translate_element2')==null||document.getElementById('google_translate_element2').innerHTML.length==0||teCombo.length==0||teCombo.innerHTML.length==0){setTimeout(function(){doGTranslate(lang_pair)},500)}else{teCombo.value=lang;GTranslateFireEvent(teCombo,'change');GTranslateFireEvent(teCombo,'change')}}
                    </script>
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

    <!-- Login Container -->
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fas fa-lock"></i>
                </div>
                <h2 class="glow-text">Secure Login</h2>
                <p class="">Access your CapitalChainHub investment dashboard</p>
            </div>

            <!-- Alert Messages -->
            <div class="alert-message" id="alertMessage"></div>

            <!-- Login Form -->
            <form id="loginForm">
                <div class="mb-3">
                    <label for="email" class="form-label">Email or Username</label>
                    <input type="text" class="form-control" id="email" placeholder="Enter your email or username" required>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" placeholder="Enter your password" required>
                       
                    </div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberMe">
                    <label class="form-check-label" for="rememberMe">Remember me</label>
                    <a href="forgot-password" class="float-end">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-login" id="loginBtn">
                    <i class="fas fa-sign-in-alt me-2"></i>Login to Dashboard
                </button>
            </form>

            <!-- 2FA Verification Container -->
            <div id="twoFactorContainer">
                <h4 class="text-center mb-3">Two-Factor Authentication</h4>
                <p class="text-center mb-4">Enter the 6-digit verification code sent to your email</p>
                
                <div class="verification-inputs">
                    <input type="text" class="verification-input" maxlength="1" data-index="0" oninput="moveToNext(this, 1)">
                    <input type="text" class="verification-input" maxlength="1" data-index="1" oninput="moveToNext(this, 2)">
                    <input type="text" class="verification-input" maxlength="1" data-index="2" oninput="moveToNext(this, 3)">
                    <input type="text" class="verification-input" maxlength="1" data-index="3" oninput="moveToNext(this, 4)">
                    <input type="text" class="verification-input" maxlength="1" data-index="4" oninput="moveToNext(this, 5)">
                    <input type="text" class="verification-input" maxlength="1" data-index="5" oninput="moveToNext(this, 6)">
                </div>
                
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-glow" id="verify2FABtn">
                        <i class="fas fa-check me-2"></i> Verify & Login
                    </button>
                    <button type="button" class="btn btn-outline-glow mt-2" id="backToLoginBtn">
                        <i class="fas fa-arrow-left me-2"></i> Back to Login
                    </button>
                </div>
                
                <div class="text-center mt-3">
                    <small>Didn't receive the code? <a href="#" id="resend2FALink">Resend Code</a></small>
                </div>
            </div>
            
            <div class="security-notice">
                <h6><i class="fas fa-shield-alt"></i> Secure Login</h6>
                <small class="">Your login is protected with encryption and optional 2FA.</small>
            </div>
            
            <div class="login-footer">
                <p class="mb-2">Don't have an account? <a href="register">Create one now</a></p>
                <p class="mb-0">By logging in, you agree to our <a href="terms">Terms of Service</a> and <a href="privacy">Privacy Policy</a>.</p>
            </div>
        </div>
    </div>

    <style>
		.whatsapp-icon {
			position: fixed;
			bottom: 20px;
			left: 20px;
			width: 50px;
			height: 50px;
			background-image: url('https://cdn4.iconfinder.com/data/icons/social-messaging-ui-color-shapes-2-free/128/social-whatsapp-circle-512.png');
			background-size: contain;
			cursor: pointer;
            z-index: 999;
		}
	</style>
	
	<a href="https://wa.me/+14706973151" target="_blank" rel="noopener noreferrer">
		<div class="whatsapp-icon"></div>
	</a>

    <!-- Smartsupp Live Chat script -->
<script type="text/javascript">
var _smartsupp = _smartsupp || {};
_smartsupp.key = '46e9bba9035ea81b164289632774222cffc4486c';
window.smartsupp||(function(d) {
  var s,c,o=smartsupp=function(){ o._.push(arguments)};o._=[];
  s=d.getElementsByTagName('script')[0];c=d.createElement('script');
  c.type='text/javascript';c.charset='utf-8';c.async=true;
  c.src='https://www.smartsuppchat.com/loader.js?';s.parentNode.insertBefore(c,s);
})(document);
</script>
<noscript> Powered by <a href=“https://www.smartsupp.com” target=“_blank”>Smartsupp</a></noscript>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Global variables
        let currentUserEmail = '';
        let twoFAToken = '';
        
        // Initialize when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
     
            
            // Login form submission
            document.getElementById('loginForm').addEventListener('submit', function(e) {
                e.preventDefault();
                loginUser();
            });
            
            // 2FA verification
            document.getElementById('verify2FABtn').addEventListener('click', verify2FACode);
            
            // Back to login button
            document.getElementById('backToLoginBtn').addEventListener('click', function() {
                document.getElementById('loginForm').style.display = 'block';
                document.getElementById('twoFactorContainer').style.display = 'none';
            });
            
            // Resend 2FA code
            document.getElementById('resend2FALink').addEventListener('click', function(e) {
                e.preventDefault();
                resend2FACode();
            });
            
            // Initialize verification inputs
            initializeVerificationInputs();
            
            // Check URL for verification success message
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('verified')) {
                showAlert('Email verified successfully! You can now log in.', 'success');
            }
            
            // Check for session timeout or logout
            if (urlParams.has('logout')) {
                showAlert('You have been logged out successfully.', 'info');
            }
            
            if (urlParams.has('session_expired')) {
                showAlert('Your session has expired. Please log in again.', 'warning');
            }
        });
        
        function loginUser() {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const rememberMe = document.getElementById('rememberMe').checked;
            
            // Basic validation
            if (!email || !password) {
                showAlert('Please enter both email/username and password.', 'danger');
                return;
            }
            
            // Show loading state
            const loginBtn = document.getElementById('loginBtn');
            const originalText = loginBtn.innerHTML;
            loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Authenticating...';
            loginBtn.disabled = true;
            
            // Send AJAX request
            $.ajax({
                url: 'controller/login_controller.php',
                type: 'POST',
                data: {
                    action: 'login',
                    email: email,
                    password: password,
                    remember_me: rememberMe ? 1 : 0
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (response.requires_2fa) {
                            // Show 2FA verification
                            currentUserEmail = email;
                            twoFAToken = response.token;
                            showAlert('Please check your email for the 2FA code.', 'info');
                            document.getElementById('loginForm').style.display = 'none';
                            document.getElementById('twoFactorContainer').style.display = 'block';
                            loginBtn.innerHTML = originalText;
                            loginBtn.disabled = false;
                        } else {
                            // Direct login successful
                            showAlert(response.message, 'success');
                            setTimeout(() => {
                                window.location.href = 'dashboard';
                            }, 1000);
                        }
                    } else {
                        showAlert(response.message, 'danger');
                        loginBtn.innerHTML = originalText;
                        loginBtn.disabled = false;
                    }
                },
                error: function() {
                    showAlert('An error occurred. Please try again.', 'danger');
                    loginBtn.innerHTML = originalText;
                    loginBtn.disabled = false;
                }
            });
        }
        
        function verify2FACode() {
            const inputs = document.querySelectorAll('.verification-input');
            let code = '';
            
            inputs.forEach(input => {
                code += input.value;
            });
            
            if (code.length !== 6) {
                showAlert('Please enter the complete 6-digit code.', 'danger');
                return;
            }
            
            // Show loading state
            const verifyBtn = document.getElementById('verify2FABtn');
            const originalText = verifyBtn.innerHTML;
            verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';
            verifyBtn.disabled = true;
            
            // Send AJAX request to verify 2FA
            $.ajax({
                url: 'controller/login_controller.php',
                type: 'POST',
                data: {
                    action: 'verify_2fa',
                    email: currentUserEmail,
                    code: code,
                    token: twoFAToken
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success');
                        setTimeout(() => {
                            window.location.href = 'dashboard';
                        }, 1000);
                    } else {
                        showAlert(response.message, 'danger');
                        verifyBtn.innerHTML = originalText;
                        verifyBtn.disabled = false;
                    }
                },
                error: function() {
                    showAlert('An error occurred. Please try again.', 'danger');
                    verifyBtn.innerHTML = originalText;
                    verifyBtn.disabled = false;
                }
            });
        }
        
        function resend2FACode() {
            // Show loading
            const resendLink = document.getElementById('resend2FALink');
            const originalText = resendLink.textContent;
            resendLink.textContent = 'Sending...';
            resendLink.style.pointerEvents = 'none';
            
            // Send AJAX request to resend 2FA
            $.ajax({
                url: 'controller/login_controller.php',
                type: 'POST',
                data: {
                    action: 'resend_2fa',
                    email: currentUserEmail
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success');
                    } else {
                        showAlert(response.message, 'danger');
                    }
                    resendLink.textContent = originalText;
                    resendLink.style.pointerEvents = 'auto';
                },
                error: function() {
                    showAlert('An error occurred. Please try again.', 'danger');
                    resendLink.textContent = originalText;
                    resendLink.style.pointerEvents = 'auto';
                }
            });
        }
        
        function moveToNext(input, nextIndex) {
            // Only allow numbers
            input.value = input.value.replace(/[^0-9]/g, '');
            
            if (input.value.length === 1 && nextIndex <= 6) {
                if (nextIndex < 6) {
                    const nextInput = document.querySelector(`.verification-input[data-index="${nextIndex}"]`);
                    if (nextInput) nextInput.focus();
                }
            }
        }
        
        function initializeVerificationInputs() {
            const inputs = document.querySelectorAll('.verification-input');
            inputs.forEach((input, index) => {
                input.addEventListener('keydown', function(e) {
                    // Allow backspace
                    if (e.key === 'Backspace') {
                        if (this.value === '' && index > 0) {
                            const prevInput = document.querySelector(`.verification-input[data-index="${index - 1}"]`);
                            if (prevInput) prevInput.focus();
                        }
                    }
                    
                    // Allow arrow keys
                    if (e.key === 'ArrowLeft' && index > 0) {
                        const prevInput = document.querySelector(`.verification-input[data-index="${index - 1}"]`);
                        if (prevInput) prevInput.focus();
                    }
                    
                    if (e.key === 'ArrowRight' && index < 5) {
                        const nextInput = document.querySelector(`.verification-input[data-index="${index + 1}"]`);
                        if (nextInput) nextInput.focus();
                    }
                });
            });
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