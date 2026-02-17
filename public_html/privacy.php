<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - CapitalChainHub Investment Platform</title>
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
            --text-muted: #8a8aa3;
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

        /* Glowing text effect */
        .glow-text {
            text-shadow: 0 0 10px var(--primary-color), 0 0 20px var(--primary-color);
        }

        .glow-text-secondary {
            text-shadow: 0 0 10px var(--secondary-color), 0 0 20px var(--secondary-color);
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

        /* Card styling */
        .crypto-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            padding: 25px;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .crypto-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.05), rgba(119, 0, 255, 0.05));
            z-index: -1;
        }

        .crypto-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary-color);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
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

        /* Hero section */
        .hero-section {
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }

        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 70% 20%, rgba(0, 212, 255, 0.1) 0%, transparent 40%),
                        radial-gradient(circle at 20% 80%, rgba(119, 0, 255, 0.1) 0%, transparent 40%);
            z-index: -1;
        }

        .hero-title {
            font-size: 3.5rem;
            margin-bottom: 20px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Privacy specific styles */
        .privacy-section {
            padding: 60px 0;
        }

        .privacy-card {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.05), rgba(119, 0, 255, 0.05));
            border-radius: 16px;
            padding: 40px;
            border: 1px solid rgba(119, 0, 255, 0.3);
            position: relative;
            overflow: hidden;
            margin-bottom: 40px;
        }

        .privacy-card h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            border-bottom: 2px solid rgba(0, 212, 255, 0.3);
            padding-bottom: 10px;
        }

        .privacy-list {
            list-style-type: none;
            padding-left: 0;
        }

        .privacy-list li {
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
        }

        .privacy-list li:last-child {
            border-bottom: none;
        }

        .privacy-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .data-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .data-type-card {
            background: rgba(15, 21, 37, 0.7);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s ease;
        }

        .data-type-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
        }

        .compliance-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid var(--primary-color);
            border-radius: 20px;
            padding: 8px 16px;
            margin: 5px;
            font-size: 0.9rem;
        }

        /* Footer */
        .footer {
            background-color: var(--darker-bg);
            padding: 60px 0 30px;
            margin-top: 80px;
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .crypto-card, .privacy-card {
                padding: 20px;
            }
            
            .data-types {
                grid-template-columns: 1fr;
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

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-bg"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="hero-title mb-4">Privacy <span class="glow-text">Policy</span></h1>
                    <p class="lead mb-4">Your privacy is our priority. Learn how we protect your data and maintain transparency in all our operations.</p>
                    <p class="text-muted">Last Updated: November 15, 2023</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Introduction -->
    <section class="privacy-section">
        <div class="container">
            <div class="privacy-card">
                <h2 class="glow-text mb-4">Introduction</h2>
                <p>At CapitalChainHub, we are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our investment platform and services.</p>
                <p>We comply with international data protection regulations including GDPR, CCPA, and POPIA. By using our services, you consent to the data practices described in this policy.</p>
            </div>

            <!-- Information We Collect -->
            <div class="privacy-card">
                <h3>Information We Collect</h3>
                <p>We collect various types of information to provide and improve our services:</p>
                
                <div class="data-types">
                    <div class="data-type-card">
                        <h5><i class="fas fa-user-circle me-2"></i>Personal Information</h5>
                        <ul class="privacy-list">
                            <li>Full name and contact details</li>
                            <li>Government identification</li>
                            <li>Date of birth</li>
                            <li>Residential address</li>
                        </ul>
                    </div>
                    
                    <div class="data-type-card">
                        <h5><i class="fas fa-coins me-2"></i>Financial Information</h5>
                        <ul class="privacy-list">
                            <li>Bank account details</li>
                            <li>Transaction history</li>
                            <li>Tax identification number</li>
                            <li>Investment preferences</li>
                        </ul>
                    </div>
                    
                    <div class="data-type-card">
                        <h5><i class="fas fa-laptop me-2"></i>Technical Information</h5>
                        <ul class="privacy-list">
                            <li>IP address and location</li>
                            <li>Device information</li>
                            <li>Browser type and version</li>
                            <li>Usage patterns and analytics</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- How We Use Your Information -->
            <div class="privacy-card">
                <h3>How We Use Your Information</h3>
                <ul class="privacy-list">
                    <li>
                        <div class="privacy-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span>To verify your identity and comply with KYC/AML regulations</span>
                    </li>
                    <li>
                        <div class="privacy-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <span>To process transactions and manage your investment portfolio</span>
                    </li>
                    <li>
                        <div class="privacy-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <span>To protect against fraud, security threats, and unauthorized access</span>
                    </li>
                    <li>
                        <div class="privacy-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <span>To communicate important updates about your account and our services</span>
                    </li>
                    <li>
                        <div class="privacy-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <span>To improve our platform and develop new features based on user feedback</span>
                    </li>
                </ul>
            </div>

            <!-- Data Protection -->
            <div class="privacy-card">
                <h3>Data Protection & Security</h3>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <h5 class="text-primary"><i class="fas fa-lock me-2"></i>Security Measures</h5>
                        <p>We implement industry-standard security measures including:</p>
                        <ul>
                            <li>256-bit SSL encryption for all data transmissions</li>
                            <li>Multi-signature cryptocurrency wallets</li>
                            <li>Regular security audits and penetration testing</li>
                            <li>Two-factor authentication for all accounts</li>
                            <li>Cold storage for 98% of digital assets</li>
                        </ul>
                    </div>
                    <div class="col-md-6 mb-4">
                        <h5 class="text-primary"><i class="fas fa-user-shield me-2"></i>Your Rights</h5>
                        <p>You have the right to:</p>
                        <ul>
                            <li>Access your personal data</li>
                            <li>Rectify inaccurate information</li>
                            <li>Request data deletion (subject to legal requirements)</li>
                            <li>Object to data processing</li>
                            <li>Data portability</li>
                            <li>Withdraw consent at any time</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Third-Party Sharing -->
            <div class="privacy-card">
                <h3>Third-Party Sharing</h3>
                <p>We only share your information with trusted third parties under these circumstances:</p>
                
                <div class="row mt-4">
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card text-center h-100">
                            <div class="value-icon mb-3">
                                <i class="fas fa-building"></i>
                            </div>
                            <h5>Regulatory Compliance</h5>
                            <p>To comply with legal obligations and regulatory requirements</p>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card text-center h-100">
                            <div class="value-icon mb-3">
                                <i class="fas fa-handshake"></i>
                            </div>
                            <h5>Service Providers</h5>
                            <p>With partners who help us deliver our services (banks, auditors, etc.)</p>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card text-center h-100">
                            <div class="value-icon mb-3">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <h5>Business Transfers</h5>
                            <p>In connection with mergers, acquisitions, or asset sales</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Compliance -->
            <div class="privacy-card">
                <h3>Compliance & Certifications</h3>
                <p>CapitalChainHub adheres to international privacy standards:</p>
                
                <div class="mt-4">
                    <span class="compliance-badge">
                        <i class="fas fa-shield-check me-2"></i>GDPR Compliant
                    </span>
                    <span class="compliance-badge">
                        <i class="fas fa-gem me-2"></i>CCPA Ready
                    </span>
                    <span class="compliance-badge">
                        <i class="fas fa-globe-africa me-2"></i>POPIA Compliant
                    </span>
                    <span class="compliance-badge">
                        <i class="fas fa-lock me-2"></i>ISO 27001 Certified
                    </span>
                    <span class="compliance-badge">
                        <i class="fas fa-balance-scale me-2"></i>AML/KYC Compliant
                    </span>
                </div>
            </div>

            <!-- Data Retention -->
            <div class="privacy-card">
                <h3>Data Retention</h3>
                <p>We retain personal data only for as long as necessary to fulfill the purposes for which it was collected, including for the purposes of satisfying any legal, accounting, or reporting requirements.</p>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h5>Retention Periods:</h5>
                        <ul>
                            <li>Account data: 7 years after account closure</li>
                            <li>Transaction records: 7 years</li>
                            <li>KYC documents: 5 years after relationship ends</li>
                            <li>Communication records: 3 years</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h5>Data Deletion:</h5>
                        <p>Upon request and verification, we will delete your personal data unless retention is required by law or for legitimate business purposes.</p>
                    </div>
                </div>
            </div>

            <!-- Contact -->
            <div class="privacy-card text-center">
                <h3>Contact Our Privacy Team</h3>
                <p class="lead mb-4">For privacy-related inquiries or to exercise your data rights</p>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card">
                            <i class="fas fa-envelope fa-2x text-primary mb-3"></i>
                            <h5>Email</h5>
                            <p>info@CapitalChainHub.pro</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card">
                            <i class="fas fa-phone fa-2x text-primary mb-3"></i>
                            <p>+14706973151</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="crypto-card">
                            <i class="fas fa-map-marker-alt fa-2x text-primary mb-3"></i>
                            <h5>Address</h5>
                            <p>1007 N Orange St, Wilmington, DE 19801</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Updates -->
            <div class="crypto-card">
                <h4><i class="fas fa-sync-alt me-2"></i>Policy Updates</h4>
                <p>We may update this Privacy Policy periodically to reflect changes in our practices or legal requirements. We will notify you of any material changes through email or platform notifications.</p>
                <p class="text-muted"><i class="fas fa-clock me-2"></i>You are advised to review this Privacy Policy periodically for any changes.</p>
            </div>
        </div>
    </section>

   
       <!-- Footer -->
    <?php include('includes/footer.php') ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Animation for privacy cards
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on scroll
            const animateOnScroll = function() {
                const elements = document.querySelectorAll('.crypto-card, .privacy-card, .data-type-card');
                
                elements.forEach(element => {
                    const elementPosition = element.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.2;
                    
                    if (elementPosition < screenPosition) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
            };
            
            // Set initial state for animation
            document.querySelectorAll('.crypto-card, .privacy-card, .data-type-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            });
            
            window.addEventListener('scroll', animateOnScroll);
            animateOnScroll(); // Initial check
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if(targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if(targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 100,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Highlight current section in view
            const sections = document.querySelectorAll('.privacy-card');
            const navLinks = document.querySelectorAll('.nav-link');
            
            window.addEventListener('scroll', () => {
                let current = '';
                
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    
                    if(pageYOffset >= (sectionTop - 150)) {
                        current = section.getAttribute('id');
                    }
                });
                
                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if(link.getAttribute('href') === `#${current}`) {
                        link.classList.add('active');
                    }
                });
            });
        });
    </script>
</body>
</html>