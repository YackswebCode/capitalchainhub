<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CapitalChainHub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* All your CSS styles remain the same, just remove step 3 indicator */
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

        /* New Outline Button Style */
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

        /* Register Container */
        .register-container {
            padding: 40px 20px;
            min-height: calc(100vh - 100px);
        }

        .register-card {
            background-color: var(--card-bg);
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            padding: 40px;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-icon {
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

        .btn-register {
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

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 212, 255, 0.3);
        }

        .register-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .register-footer a {
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .register-footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .step-indicator::before {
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
            font-size: 14px;
            color: var(--text-color);
        }

        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        .step-content {
            display: none;
        }

        .step-content.active {
            display: block;
        }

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

        /* Navigation Buttons Container */
        .step-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-btn-left {
            flex: 1;
            text-align: left;
        }

        .nav-btn-right {
            flex: 1;
            text-align: right;
        }

        .nav-btn-full {
            width: 100%;
            text-align: center;
        }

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

        /* Responsive */
        @media (max-width: 768px) {
            .register-card {
                padding: 30px 20px;
            }
            
            .step-label {
                font-size: 12px;
            }
            
            .step-navigation {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-btn-left, .nav-btn-right {
                width: 100%;
                text-align: center;
            }
            
            .btn-glow, .btn-outline-glow {
                width: 100%;
                padding: 12px 15px;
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

    <!-- Register Container -->
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <div class="register-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2 class="glow-text">Create Account</h2>
                <p class="">Join CapitalChainHub in less than 2 minutes</p>
            </div>

            <!-- Alert Messages -->
            <div class="alert-message" id="alertMessage"></div>

            <!-- Step Indicator (Now only 2 steps) -->
            <div class="step-indicator">
                <div class="step active" id="step1-indicator">
                    <div class="step-number">1</div>
                    <div class="step-label">Personal Info</div>
                </div>
                <div class="step" id="step2-indicator">
                    <div class="step-number">2</div>
                    <div class="step-label">Account Setup</div>
                </div>
            </div>

            <form id="registerForm">
                <!-- Step 1: Personal Information -->
                <div class="step-content active" id="step1">
                    <h4 class="mb-4">Personal Information</h4>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="firstName" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="firstName" placeholder="Enter your first name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="lastName" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="lastName" placeholder="Enter your last name" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" placeholder="Enter your email address" required>
                        <div class="form-text" style="color:white;">We'll never share your email with anyone else.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" placeholder="Enter your phone number" required>
                    </div>

                 <div class="mb-3">
    <label for="currency" class="form-label">Currency</label>
    <select class="form-control" id="currency" required>
        <option value="">Select your Currency</option>

        <option value="USD">USD – United States Dollar</option>
        <option value="GBP">GBP – British Pound</option>
        <option value="MXN">MXN – Mexican Peso</option>
        <option value="ZAR">ZAR – South African Rand</option>
        <option value="BWP">BWP – Botswana Pula</option>
        <option value="ZiG">ZiG – Zimbabwe Gold</option>
        <option value="INR">INR – Indian Rupee</option>
        <option value="AUD">AUD – Australian Dollar</option>
        <option value="CNY">CNY – Chinese Yuan</option>
        <option value="ZMW">ZMW – Zambian Kwacha</option>
        <option value="CAD">CAD – Canadian Dollar</option>
        <option value="PEN">PEN – Peruvian Sol</option>
        <option value="HNL">HNL – Honduran Lempira</option>
        <option value="VED">VED – Venezuelan Digital Bolívar</option>
        <option value="PKR">PKR – Pakistani Rupee</option>
        <option value="IRR">IRR – Iranian Rial</option>
        <option value="BRL">BRL – Brazilian Real</option>
        <option value="ILS">ILS – Israeli Shekel</option>
        <option value="BDT">BDT – Bangladeshi Taka</option>
        <option value="LSL">LSL – Lesotho Loti</option>

        <option value="USDT">USDT – Tether (USDT)</option>
        <option value="USDC">USDC – USD Coin</option>
        <option value="BTC">BTC – Bitcoin</option>
    </select>
</div>


                    <div class="mb-3">
                        <label for="country" class="form-label">Country</label>
                        
                    	<select class="form-control" id="country" required>
                            <option value="" selected disabled>Select your country</option>
                                <option value="AF">Afghanistan</option>
                                    <option value="AX">Aland Islands</option>
                                        <option value="AL">Albania</option>
                                            <option value="DZ">Algeria</option>
                                                <option value="AS">American Samoa</option>
                                                    <option value="AD">Andorra</option>
                                                        <option value="AO">Angola</option>
                                                            <option value="AI">Anguilla</option>
                                                                <option value="AQ">Antarctica</option>
                                                                    <option value="AG">Antigua and Barbuda</option>
                                                                        <option value="AR">Argentina</option>
                                                                            <option value="AM">Armenia</option>
                                                                                <option value="AW">Aruba</option>
                                                                                    <option value="AU">Australia</option>
                                                                                        <option value="AT">Austria</option>
                                                                                            <option value="AZ">Azerbaijan</option>
                                                                                                <option value="BS">Bahamas</option>
                                                                                                    <option value="BH">Bahrain</option>
                                                                                                        <option value="BD">Bangladesh</option>
                                                                                                            <option value="BB">Barbados</option>
                                                                                                                <option value="BY">Belarus</option>
                                                                                                                    <option value="BE">Belgium</option>
                                                                                                                        <option value="BZ">Belize</option>
                                                                                                                            <option value="BJ">Benin</option>
                                                                                                                                <option value="BM">Bermuda</option>
                                                                                                                                    <option value="BT">Bhutan</option>
                                                                                                                                        <option value="BO">Bolivia</option>
                                                                                                                                            <option value="BQ">Bonaire, Sint Eustatius and Saba</option>
                                                                                                                                                <option value="BA">Bosnia and Herzegovina</option>
                                                                                                                                                    <option value="BW">Botswana</option>
                                                                                                                                                        <option value="BV">Bouvet Island</option>
                                                                                                                                                            <option value="BR">Brazil</option>
                                                                                                                                                                <option value="IO">British Indian Ocean Territory</option>
                                                                                                                                                                    <option value="BN">Brunei Darussalam</option>
                                                                                                                                                                        <option value="BG">Bulgaria</option>
                                                                                                                                                                            <option value="BF">Burkina Faso</option>
                                                                                                                                                                                <option value="BI">Burundi</option>
                                                                                                                                                                                    <option value="KH">Cambodia</option>
                                                                                                                                                                                        <option value="CM">Cameroon</option>
                                                                                                                                                                                            <option value="CA">Canada</option>
                                                                                                                                                                                                <option value="CV">Cape Verde</option>
                                                                                                                                                                                                    <option value="KY">Cayman Islands</option>
                                                                                                                                                                                                        <option value="CF">Central African Republic</option>
                                                                                                                                                                                                            <option value="TD">Chad</option>
                                                                                                                                                                                                                <option value="CL">Chile</option>
                                                                                                                                                                                                                    <option value="CN">China</option>
                                                                                                                                                                                                                        <option value="CX">Christmas Island</option>
                                                                                                                                                                                                                            <option value="CC">Cocos (Keeling) Islands</option>
                                                                                                                                                                                                                                <option value="CO">Colombia</option>
                                                                                                                                                                                                                                    <option value="KM">Comoros</option>
                                                                                                                                                                                                                                        <option value="CG">Congo</option>
                                                                                                                                                                                                                                            <option value="CD">Congo, Democratic Republic of the Congo</option>
                                                                                                                                                                                                                                                <option value="CK">Cook Islands</option>
                                                                                                                                                                                                                                                    <option value="CR">Costa Rica</option>
                                                                                                                                                                                                                                                        <option value="CI">Cote D'Ivoire</option>
                                                                                                                                                                                                                                                            <option value="HR">Croatia</option>
                                                                                                                                                                                                                                                                <option value="CU">Cuba</option>
                                                                                                                                                                                                                                                                    <option value="CW">Curacao</option>
                                                                                                                                                                                                                                                                        <option value="CY">Cyprus</option>
                                                                                                                                                                                                                                                                            <option value="CZ">Czech Republic</option>
                                                                                                                                                                                                                                                                                <option value="DK">Denmark</option>
                                                                                                                                                                                                                                                                                    <option value="DJ">Djibouti</option>
                                                                                                                                                                                                                                                                                        <option value="DM">Dominica</option>
                                                                                                                                                                                                                                                                                            <option value="DO">Dominican Republic</option>
                                                                                                                                                                                                                                                                                                <option value="EC">Ecuador</option>
                                                                                                                                                                                                                                                                                                    <option value="EG">Egypt</option>
                                                                                                                                                                                                                                                                                                        <option value="SV">El Salvador</option>
                                                                                                                                                                                                                                                                                                            <option value="GQ">Equatorial Guinea</option>
                                                                                                                                                                                                                                                                                                                <option value="ER">Eritrea</option>
                                                                                                                                                                                                                                                                                                                    <option value="EE">Estonia</option>
                                                                                                                                                                                                                                                                                                                        <option value="ET">Ethiopia</option>
                                                                                                                                                                                                                                                                                                                            <option value="FK">Falkland Islands (Malvinas)</option>
                                                                                                                                                                                                                                                                                                                                <option value="FO">Faroe Islands</option>
                                                                                                                                                                                                                                                                                                                                    <option value="FJ">Fiji</option>
                                                                                                                                                                                                                                                                                                                                        <option value="FI">Finland</option>
                                                                                                                                                                                                                                                                                                                                            <option value="FR">France</option>
                                                                                                                                                                                                                                                                                                                                                <option value="GF">French Guiana</option>
                                                                                                                                                                                                                                                                                                                                                    <option value="PF">French Polynesia</option>
                                                                                                                                                                                                                                                                                                                                                        <option value="TF">French Southern Territories</option>
                                                                                                                                                                                                                                                                                                                                                            <option value="GA">Gabon</option>
                                                                                                                                                                                                                                                                                                                                                                <option value="GM">Gambia</option>
                                                                                                                                                                                                                                                                                                                                                                    <option value="GE">Georgia</option>
                                                                                                                                                                                                                                                                                                                                                                        <option value="DE">Germany</option>
                                                                                                                                                                                                                                                                                                                                                                            <option value="GH">Ghana</option>
                                                                                                                                                                                                                                                                                                                                                                                <option value="GI">Gibraltar</option>
                                                                                                                                                                                                                                                                                                                                                                                    <option value="GR">Greece</option>
                                                                                                                                                                                                                                                                                                                                                                                        <option value="GL">Greenland</option>
                                                                                                                                                                                                                                                                                                                                                                                            <option value="GD">Grenada</option>
                                                                                                                                                                                                                                                                                                                                                                                                <option value="GP">Guadeloupe</option>
                                                                                                                                                                                                                                                                                                                                                                                                    <option value="GU">Guam</option>
                                                                                                                                                                                                                                                                                                                                                                                                        <option value="GT">Guatemala</option>
                                                                                                                                                                                                                                                                                                                                                                                                            <option value="GG">Guernsey</option>
                                                                                                                                                                                                                                                                                                                                                                                                                <option value="GN">Guinea</option>
                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="GW">Guinea-Bissau</option>
                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="GY">Guyana</option>
                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="HT">Haiti</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="HM">Heard Island and Mcdonald Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="VA">Holy See (Vatican City State)</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="HN">Honduras</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="HK">Hong Kong</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="HU">Hungary</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="IS">Iceland</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="IN">India</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="ID">Indonesia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="IR">Iran, Islamic Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="IQ">Iraq</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="IE">Ireland</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="IM">Isle of Man</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="IL">Israel</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="IT">Italy</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="JM">Jamaica</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="JP">Japan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="JE">Jersey</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="JO">Jordan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="KZ">Kazakhstan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="KE">Kenya</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="KI">Kiribati</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="KP">Korea, Democratic People's Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="KR">Korea, Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="XK">Kosovo</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="KW">Kuwait</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="KG">Kyrgyzstan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="LA">Lao People's Democratic Republic</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="LV">Latvia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="LB">Lebanon</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="LS">Lesotho</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="LR">Liberia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="LY">Libyan Arab Jamahiriya</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="LI">Liechtenstein</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="LT">Lithuania</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="LU">Luxembourg</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="MO">Macao</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MK">Macedonia, the Former Yugoslav Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="MG">Madagascar</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MW">Malawi</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="MY">Malaysia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MV">Maldives</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="ML">Mali</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MT">Malta</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="MH">Marshall Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MQ">Martinique</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="MR">Mauritania</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MU">Mauritius</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="YT">Mayotte</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MX">Mexico</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="FM">Micronesia, Federated States of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MD">Moldova, Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="MC">Monaco</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MN">Mongolia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="ME">Montenegro</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MS">Montserrat</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="MA">Morocco</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="MZ">Mozambique</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="MM">Myanmar</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="NA">Namibia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="NR">Nauru</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="NP">Nepal</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="NL">Netherlands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="AN">Netherlands Antilles</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="NC">New Caledonia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="NZ">New Zealand</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="NI">Nicaragua</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="NE">Niger</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="NG">Nigeria</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="NU">Niue</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="NF">Norfolk Island</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MP">Northern Mariana Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="NO">Norway</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="OM">Oman</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="PK">Pakistan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="PW">Palau</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="PS">Palestinian Territory, Occupied</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="PA">Panama</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="PG">Papua New Guinea</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="PY">Paraguay</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="PE">Peru</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="PH">Philippines</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="PN">Pitcairn</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="PL">Poland</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="PT">Portugal</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="PR">Puerto Rico</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="QA">Qatar</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="RE">Reunion</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="RO">Romania</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="RU">Russian Federation</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="RW">Rwanda</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="BL">Saint Barthelemy</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="SH">Saint Helena</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="KN">Saint Kitts and Nevis</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="LC">Saint Lucia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="MF">Saint Martin</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="PM">Saint Pierre and Miquelon</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="VC">Saint Vincent and the Grenadines</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="WS">Samoa</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="SM">San Marino</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="ST">Sao Tome and Principe</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="SA">Saudi Arabia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="SN">Senegal</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="RS">Serbia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="CS">Serbia and Montenegro</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="SC">Seychelles</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="SL">Sierra Leone</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="SG">Singapore</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="SX">Sint Maarten</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="SK">Slovakia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="SI">Slovenia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="SB">Solomon Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="SO">Somalia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="ZA">South Africa</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="GS">South Georgia and the South Sandwich Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="SS">South Sudan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="ES">Spain</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="LK">Sri Lanka</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="SD">Sudan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="SR">Suriname</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="SJ">Svalbard and Jan Mayen</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="SZ">Swaziland</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="SE">Sweden</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="CH">Switzerland</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="SY">Syrian Arab Republic</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="TW">Taiwan, Province of China</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="TJ">Tajikistan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="TZ">Tanzania, United Republic of</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="TH">Thailand</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="TL">Timor-Leste</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="TG">Togo</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="TK">Tokelau</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="TO">Tonga</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="TT">Trinidad and Tobago</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="TN">Tunisia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="TR">Turkey</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="TM">Turkmenistan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="TC">Turks and Caicos Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="TV">Tuvalu</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="UG">Uganda</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="UA">Ukraine</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="AE">United Arab Emirates</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="GB">United Kingdom</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="US">United States</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="UM">United States Minor Outlying Islands</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="UY">Uruguay</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="UZ">Uzbekistan</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="VU">Vanuatu</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="VE">Venezuela</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="VN">Vietnam</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="VG">Virgin Islands, British</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="VI">Virgin Islands, U.s.</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="WF">Wallis and Futuna</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <option value="EH">Western Sahara</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <option value="YE">Yemen</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <option value="ZM">Zambia</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            <option value="ZW">Zimbabwe</option>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            </select>
                    </div>
                    
                    <div class="step-navigation">
                        <div class="nav-btn-left">
                            <button type="button" class="btn btn-outline-glow" disabled>Previous</button>
                        </div>
                        <div class="nav-btn-right">
                            <button type="button" class="btn btn-glow" id="nextToStep2">
                                Next: Account Setup <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Account Setup -->
                <div class="step-content" id="step2">
                    <h4 class="mb-4">Account Setup</h4>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" placeholder="Choose a username" required>
                        <div class="form-text" style="color:white;">This will be your public display name.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" placeholder="Create a strong password" required>
                        
                        <div class="password-strength">
                            <div class="strength-bar">
                                <div class="strength-fill" id="passwordStrengthBar"></div>
                            </div>
                            <div class="strength-text" id="passwordStrengthText">Password strength: Very weak</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm your password" required>
                        <div class="form-text" id="passwordMatchText"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="referralCode" class="form-label">Referral Code (Optional)</label>
                        <input type="text" class="form-control" id="referralCode" placeholder="Enter referral code if you have one">
                        <div class="form-text" style="color:white;">Get 5% bonus on your first deposit with a referral code.</div>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="terms">Terms of Service</a> and <a href="privacy">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <div class="step-navigation">
                        <div class="nav-btn-left">
                            <button type="button" class="btn btn-outline-glow" id="backToStep1">
                                <i class="fas fa-arrow-left me-2"></i> Previous
                            </button>
                        </div>
                        <div class="nav-btn-right">
                            <button type="button" class="btn btn-glow" id="submitRegistrationBtn">
                                <i class="fas fa-user-plus me-2"></i> Create Account
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            
            <div class="register-footer">
                <p class="mb-2">Already have an account? <a href="login">Login here</a></p>
                <p class="mb-0">By registering, you agree to our <a href="terms">Terms of Service</a> and <a href="privacy">Privacy Policy</a>.</p>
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
let currentStep = 1;
let registrationData = {};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Button event listeners
    document.getElementById('nextToStep2').addEventListener('click', function() {
        nextStep(2);
    });
    
    document.getElementById('backToStep1').addEventListener('click', function() {
        prevStep(1);
    });
    
    document.getElementById('submitRegistrationBtn').addEventListener('click', submitRegistration);
    
    // Password strength checker
    document.getElementById('password').addEventListener('input', checkPasswordStrength);
    
    // Password match checker
    document.getElementById('confirmPassword').addEventListener('input', checkPasswordMatch);
});

function nextStep(step) {
    // Validate current step before proceeding
    if (step === 2 && !validateStep1()) return;
    
    // Hide current step
    document.getElementById(`step${currentStep}`).classList.remove('active');
    document.getElementById(`step${currentStep}-indicator`).classList.remove('active');
    
    // Show next step
    document.getElementById(`step${step}`).classList.add('active');
    document.getElementById(`step${step}-indicator`).classList.add('active');
    
    // Mark previous step as completed
    document.getElementById(`step${currentStep}-indicator`).classList.add('completed');
    
    currentStep = step;
    animateStepTransition();
}

function prevStep(step) {
    // Hide current step
    document.getElementById(`step${currentStep}`).classList.remove('active');
    document.getElementById(`step${currentStep}-indicator`).classList.remove('active');
    
    // Show previous step
    document.getElementById(`step${step}`).classList.add('active');
    document.getElementById(`step${step}-indicator`).classList.add('active');
    
    // Remove completed class from current step
    document.getElementById(`step${currentStep}-indicator`).classList.remove('completed');
    
    currentStep = step;
    animateStepTransition();
}

function validateStep1() {
    const firstName = document.getElementById('firstName').value.trim();
    const lastName = document.getElementById('lastName').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const country = document.getElementById('country').value;
    const currency = document.getElementById('currency').value;
    
    if (!firstName || !lastName || !email || !phone || !country || !currency) {
        showAlert('Please fill in all required fields in Step 1.', 'danger');
        return false;
    }
    
    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showAlert('Please enter a valid email address.', 'danger');
        return false;
    }
    
    // Store data
    registrationData = {
        firstName: firstName,
        lastName: lastName,
        email: email,
        phone: phone,
        country: country,
        currency: currency
    };
    
    return true;
}

function validateStep2() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const referralCode = document.getElementById('referralCode').value.trim();
    const terms = document.getElementById('terms').checked;
    
    if (!username || !password || !confirmPassword) {
        showAlert('Please fill in all required fields in Step 2.', 'danger');
        return false;
    }
    
    if (password !== confirmPassword) {
        showAlert('Passwords do not match.', 'danger');
        return false;
    }
    
    if (password.length < 8) {
        showAlert('Password must be at least 8 characters long.', 'danger');
        return false;
    }
    
    if (!terms) {
        showAlert('You must agree to the Terms of Service and Privacy Policy.', 'danger');
        return false;
    }
    
    // Store more data
    registrationData.username = username;
    registrationData.password = password;
    registrationData.referralCode = referralCode;
    
    return true;
}

function submitRegistration() {
    if (!validateStep2()) return;
    
    // Show loading state
    const submitBtn = document.getElementById('submitRegistrationBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
    submitBtn.disabled = true;
    
    // Send AJAX request to register
    $.ajax({
        url: 'controller/register_controller.php',
        type: 'POST',
        data: {
            action: 'register',
            data: JSON.stringify(registrationData)
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert(response.message, 'success');
                
                // Mark step 2 as completed
                document.getElementById('step2-indicator').classList.add('completed');
                
                // Redirect after 2 seconds
                setTimeout(() => {
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    } else {
                        window.location.href = 'dashboard';
                    }
                }, 2000);
            } else {
                // Show detailed error
                showAlert('Error: ' + response.message, 'danger');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        },
        error: function(xhr, status, error) {
            // Try to parse error response
            let errorMsg = 'Server error occurred';
            try {
                if (xhr.responseText) {
                    const response = JSON.parse(xhr.responseText);
                    errorMsg = response.message || errorMsg;
                }
            } catch (e) {
                errorMsg = xhr.responseText || errorMsg;
            }
            
            showAlert('Error: ' + errorMsg, 'danger');
            console.error('Registration Error Details:', xhr.responseText);
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
}

function checkPasswordStrength() {
    const password = this.value;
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
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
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

function animateStepTransition() {
    const stepContents = document.querySelectorAll('.step-content');
    stepContents.forEach(content => {
        content.style.opacity = '0';
        content.style.transform = 'translateY(20px)';
        content.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        
        if (content.classList.contains('active')) {
            setTimeout(() => {
                content.style.opacity = '1';
                content.style.transform = 'translateY(0)';
            }, 50);
        }
    });
}
    </script>
</body>
</html>