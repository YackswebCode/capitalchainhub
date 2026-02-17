<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - CapitalChainHub Investment Platform</title>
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
            line-height: 1.7;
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

        /* Terms specific cards */
        .terms-section-card {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.05), rgba(119, 0, 255, 0.05));
            border-radius: 16px;
            padding: 40px;
            border: 1px solid rgba(119, 0, 255, 0.3);
            position: relative;
            overflow: hidden;
            margin-bottom: 40px;
        }

        .terms-clause {
            padding: 20px;
            background: rgba(15, 21, 37, 0.7);
            border-radius: 12px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-color);
        }

        .clause-number {
            display: inline-block;
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            text-align: center;
            line-height: 36px;
            margin-right: 15px;
            font-weight: bold;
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

        .nav-link.active {
            color: var(--primary-color) !important;
        }

        .nav-link.active::after {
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

        /* Terms navigation */
        .terms-nav {
            position: sticky;
            top: 100px;
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 30px;
        }

        .terms-nav-list {
            list-style: none;
            padding-left: 0;
        }

        .terms-nav-list li {
            margin-bottom: 15px;
        }

        .terms-nav-list a {
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s ease;
            display: block;
            padding: 8px 15px;
            border-radius: 8px;
            border-left: 3px solid transparent;
        }

        .terms-nav-list a:hover,
        .terms-nav-list a.active {
            background: rgba(0, 212, 255, 0.1);
            border-left-color: var(--primary-color);
            color: var(--primary-color);
        }

        /* Warning/Important boxes */
        .warning-box {
            background: rgba(255, 68, 68, 0.1);
            border: 1px solid rgba(255, 68, 68, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }

        .important-box {
            background: rgba(255, 204, 0, 0.1);
            border: 1px solid rgba(255, 204, 0, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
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
            
            .crypto-card, .terms-section-card {
                padding: 20px;
            }
            
            .terms-nav {
                position: static;
                margin-bottom: 30px;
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
                    <h1 class="hero-title mb-4">Terms & <span class="glow-text">Conditions</span></h1>
                    <p class="lead mb-4">Please read these terms carefully before using CapitalChainHub Investment Platform</p>
                    <div class="d-flex justify-content-center align-items-center">
                        <div class="me-4">
                            <i class="fas fa-file-contract fa-3x text-primary"></i>
                        </div>
                        <div class="text-start">
                            <p class="mb-0"><i class="fas fa-check-circle text-success me-2"></i>Last Updated: December 1, 2023</p>
                            <p class="mb-0"><i class="fas fa-sync-alt text-warning me-2"></i>Version 3.2 - Effective Immediately</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Terms Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Navigation Sidebar -->
                <div class="col-lg-3 d-none d-lg-block">
                    <div class="terms-nav">
                        <h5 class="mb-4">Quick Navigation</h5>
                        <ul class="terms-nav-list">
                            <li><a href="#acceptance" class="active">1. Acceptance of Terms</a></li>
                            <li><a href="#services">2. Services Description</a></li>
                            <li><a href="#eligibility">3. Eligibility & Registration</a></li>
                            <li><a href="#investments">4. Investment Terms</a></li>
                            <li><a href="#fees">5. Fees & Charges</a></li>
                            <li><a href="#risks">6. Risk Disclosure</a></li>
                            <li><a href="#prohibited">7. Prohibited Activities</a></li>
                            <li><a href="#liability">8. Liability & Indemnity</a></li>
                            <li><a href="#termination">9. Termination</a></li>
                            <li><a href="#governing">10. Governing Law</a></li>
                            <li><a href="#changes">11. Changes to Terms</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="col-lg-9">
                    <div class="terms-section-card">
                        <div class="warning-box">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Important Notice</h5>
                            <p class="mb-0">By accessing and using CapitalChainHub Platform, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions. If you do not agree with any part of these terms, you must not use our services.</p>
                        </div>

                        <h2 id="acceptance" class="glow-text mb-4">1. Acceptance of Terms</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">1.1</span>
                                <div>
                                    <h5>Agreement to Terms</h5>
                                    <p>These Terms and Conditions constitute a legally binding agreement between you ("User", "Investor") and CapitalChainHub Ltd ("Company", "we", "us", "our") governing your access to and use of the CapitalChainHub investment platform, website, mobile applications, and related services.</p>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">1.2</span>
                                <div>
                                    <h5>Modification Rights</h5>
                                    <p>We reserve the right to modify, amend, or change these Terms at any time. Continued use of our services after changes constitutes acceptance of the new Terms. We will notify users of material changes via email or platform notifications.</p>
                                </div>
                            </div>
                        </div>

                        <h2 id="services" class="glow-text mb-4 mt-5">2. Services Description</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">2.1</span>
                                <div>
                                    <h5>Platform Services</h5>
                                    <p>CapitalChainHub provides an online investment platform that enables users to invest in:</p>
                                    <ul>
                                        <li>Cryptocurrency-based investment plans with varying returns</li>
                                        <li>Tokenized real estate assets through fractional ownership</li>
                                        <li>Staking and yield farming opportunities</li>
                                        <li>Portfolio management and investment tracking tools</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">2.2</span>
                                <div>
                                    <h5>Service Limitations</h5>
                                    <p>CapitalChainHub is not a bank, financial advisor, or regulated exchange. We do not provide financial, legal, or tax advice. All investment decisions are made at your own risk and discretion.</p>
                                </div>
                            </div>
                        </div>

                        <h2 id="eligibility" class="glow-text mb-4 mt-5">3. Eligibility & Registration</h2>
                        <div class="terms-clause">
                            <div class="important-box">
                                <h6><i class="fas fa-user-check me-2"></i>KYC/AML Compliance</h6>
                                <p class="mb-0">All users must complete identity verification (KYC) before making investments. We comply with international Anti-Money Laundering regulations.</p>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">3.1</span>
                                <div>
                                    <h5>Minimum Requirements</h5>
                                    <p>To use CapitalChainHub services, you must:</p>
                                    <ul>
                                        <li>Be at least 18 years old (21 in some jurisdictions)</li>
                                        <li>Have legal capacity to enter binding contracts</li>
                                        <li>Reside in a country where our services are legally permitted</li>
                                        <li>Not be on any sanctions or restricted persons lists</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">3.2</span>
                                <div>
                                    <h5>Account Security</h5>
                                    <p>You are responsible for maintaining the confidentiality of your login credentials, enabling two-factor authentication, and immediately reporting any unauthorized access to your account.</p>
                                </div>
                            </div>
                        </div>

                        <h2 id="investments" class="glow-text mb-4 mt-5">4. Investment Terms</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">4.1</span>
                                <div>
                                    <h5>Investment Plans</h5>
                                    <p>CapitalChainHub offers various investment plans with different minimum investments, and projected returns. Returns are duly credited to profit wallet according to investment plan conditions.</p>
                                    
                                    <!--<div class="row mt-3">
                                        <div class="col-md-6">
                                            <div class="crypto-card text-center h-100">
                                                <h6>Basic Plan</h6>
                                                <div class="stat-number">5-8%</div>
                                                <small>Monthly Returns</small>
                                                <p class="small mt-2">30-90 day lock-up period</p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="crypto-card text-center h-100">
                                                <h6>Premium Plan</h6>
                                                <div class="stat-number">10-15%</div>
                                                <small>Monthly Returns</small>
                                                <p class="small mt-2">6-12 month commitment</p>
                                            </div>
                                        </div>
                                    </div>-->
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">4.2</span>
                                <div>
                                    <h5>Withdrawal Terms</h5>
                                    <p>Withdrawals are processed within a few hours on business days, subject to:</p>
                                    <ul>
                                        <li>Completion of required holding periods</li>
                                        <li>Verification of withdrawal request</li>
                                        <li>Deduction of applicable fees</li>
                                        <li>Anti-fraud review procedures</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <h2 id="fees" class="glow-text mb-4 mt-5">5. Fees & Charges</h2>
                        <p class="mb-0">Fees and charges are subject to payment processors like your bank, crypto channel, e.t.c. as CapitalChainHub does not apply any acharges.</p>
                        <!--<div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">5.1</span>
                                <div>
                                    <h5>Applicable Fees</h5>
                                    <p>CapitalChainHub charges the following fees:</p>
                                    
                                    <div class="table-responsive mt-3">
                                        <table class="table table-dark table-borderless">
                                            <thead>
                                                <tr>
                                                    <th>Fee Type</th>
                                                    <th>Percentage</th>
                                                    <th>Minimum</th>
                                                    <th>Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Deposit Fee</td>
                                                    <td>0%</td>
                                                    <td>$10</td>
                                                    <td>No fee for deposits</td>
                                                </tr>
                                                <tr>
                                                    <td>Withdrawal Fee</td>
                                                    <td>2.5%</td>
                                                    <td>$25</td>
                                                    <td>Network fees may apply</td>
                                                </tr>
                                                <tr>
                                                    <td>Management Fee</td>
                                                    <td>1% monthly</td>
                                                    <td>N/A</td>
                                                    <td>Deducted from returns</td>
                                                </tr>
                                                <tr>
                                                    <td>Inactivity Fee</td>
                                                    <td>$10/month</td>
                                                    <td>$10</td>
                                                    <td>After 6 months inactive</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>-->

                        <h2 id="risks" class="glow-text mb-4 mt-5">6. Risk Disclosure</h2>
                        <div class="terms-clause">
                            <div class="warning-box">
                                <h5><i class="fas fa-radiation me-2"></i>High-Risk Investment Warning</h5>
                                <p class="mb-0">Cryptocurrency and real estate investments carry significant risk. You could lose all or a substantial portion of your investment. Past performance does not guarantee future results.</p>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">6.1</span>
                                <div>
                                    <h5>Investment Risks</h5>
                                    <p>By investing through CapitalChainHub, you acknowledge and accept the following risks:</p>
                                    <ul>
                                        <li><strong>Market Risk:</strong> Investment values fluctuate based on market conditions</li>
                                        <li><strong>Liquidity Risk:</strong> Investments may not be immediately convertible to cash</li>
                                        <li><strong>Technology Risk:</strong> Platform outages, hacking, or smart contract failures</li>
                                        <li><strong>Regulatory Risk:</strong> Changes in laws affecting cryptocurrency or real estate</li>
                                        <li><strong>Project Risk:</strong> Underlying projects may fail or underperform</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <h2 id="prohibited" class="glow-text mb-4 mt-5">7. Prohibited Activities</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">7.1</span>
                                <div>
                                    <h5>Restricted Conduct</h5>
                                    <p>Users are strictly prohibited from:</p>
                                    <ul>
                                        <li>Using the platform for money laundering or illegal activities</li>
                                        <li>Attempting to hack, disrupt, or compromise platform security</li>
                                        <li>Creating multiple accounts to circumvent limits</li>
                                        <li>Providing false information during registration or verification</li>
                                        <li>Engaging in market manipulation or fraudulent activities</li>
                                        <li>Violating intellectual property rights</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <h2 id="liability" class="glow-text mb-4 mt-5">8. Liability & Indemnity</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">8.1</span>
                                <div>
                                    <h5>Limitation of Liability</h5>
                                    <p>To the maximum extent permitted by law, CapitalChainHub shall not be liable for:</p>
                                    <ul>
                                        <li>Any investment losses or missed profits</li>
                                        <li>Indirect, incidental, or consequential damages</li>
                                        <li>Losses due to market fluctuations or force majeure events</li>
                                        <li>Unauthorized access to user accounts due to user negligence</li>
                                        <li>Third-party services or platform integrations</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">8.2</span>
                                <div>
                                    <h5>Indemnification</h5>
                                    <p>You agree to indemnify and hold harmless CapitalChainHub, its directors, employees, and affiliates from any claims, damages, or losses arising from your use of the platform, violation of these Terms, or infringement of any rights.</p>
                                </div>
                            </div>
                        </div>

                        <h2 id="termination" class="glow-text mb-4 mt-5">9. Termination</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">9.1</span>
                                <div>
                                    <h5>Termination Rights</h5>
                                    <p>Either party may terminate this agreement at any time. CapitalChainHub reserves the right to suspend or terminate accounts for:</p>
                                    <ul>
                                        <li>Violation of these Terms and Conditions</li>
                                        <li>Suspected fraudulent or illegal activity</li>
                                        <li>Failure to complete required verification</li>
                                        <li>Extended account inactivity</li>
                                        <li>Requests from law enforcement or regulatory authorities</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <h2 id="governing" class="glow-text mb-4 mt-5">10. Governing Law</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">10.1</span>
                                <div>
                                    <h5>Jurisdiction</h5>
                                    <p>These Terms shall be governed by and construed in accordance with the laws of South Africa. Any disputes shall be subject to the exclusive jurisdiction of the courts of Johannesburg, South Africa.</p>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">10.2</span>
                                <div>
                                    <h5>Dispute Resolution</h5>
                                    <p>Before initiating legal proceedings, parties agree to attempt to resolve disputes through mediation. All disputes must be filed within one year of the cause of action arising.</p>
                                </div>
                            </div>
                        </div>

                        <h2 id="changes" class="glow-text mb-4 mt-5">11. Changes to Terms</h2>
                        <div class="terms-clause">
                            <div class="d-flex align-items-start mb-3">
                                <span class="clause-number">11.1</span>
                                <div>
                                    <h5>Modification Procedure</h5>
                                    <p>We may update these Terms periodically. Material changes will be communicated via email at least 30 days before taking effect. Your continued use of the platform after changes constitutes acceptance.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Acceptance Section -->
                        <div class="crypto-card text-center mt-5">
                            <h4 class="mb-4">Acceptance of Terms</h4>
                            <p>By registering for an account or using CapitalChainHub services, you acknowledge that you have read, understood, and agree to be bound by these Terms and Conditions.</p>
                            <div class="d-flex justify-content-center mt-4">
                                <a href="register" class="btn btn-glow me-3">
                                    <i class="fas fa-check-circle me-2"></i>I Accept & Continue
                                </a>
                                <a href="contact" class="btn btn-outline-light">
                                    <i class="fas fa-question-circle me-2"></i>Ask Questions
                                </a>
                            </div>
                            <p class="text-muted mt-3 small">If you do not agree to these terms, please do not use our services.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    
       <!-- Footer -->
    <?php include('includes/footer.php') ?>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scrolling for navigation links
            document.querySelectorAll('.terms-nav-list a').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    
                    if(targetElement) {
                        // Update active state
                        document.querySelectorAll('.terms-nav-list a').forEach(link => {
                            link.classList.remove('active');
                        });
                        this.classList.add('active');
                        
                        // Scroll to section
                        window.scrollTo({
                            top: targetElement.offsetTop - 100,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Update active nav link on scroll
            const sections = document.querySelectorAll('h2[id]');
            const navLinks = document.querySelectorAll('.terms-nav-list a');
            
            window.addEventListener('scroll', () => {
                let current = '';
                
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    
                    if(window.scrollY >= (sectionTop - 150)) {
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
            
            // Mobile navigation toggle
            const mobileNavToggle = document.createElement('button');
            mobileNavToggle.className = 'btn btn-glow d-lg-none mb-4 w-100';
            mobileNavToggle.innerHTML = '<i class="fas fa-bars me-2"></i> Jump to Section';
            
            const termsNav = document.querySelector('.terms-nav');
            if(termsNav) {
                termsNav.parentElement.insertBefore(mobileNavToggle, termsNav);
                
                mobileNavToggle.addEventListener('click', function() {
                    termsNav.classList.toggle('d-none');
                    this.innerHTML = termsNav.classList.contains('d-none') 
                        ? '<i class="fas fa-bars me-2"></i> Show Navigation'
                        : '<i class="fas fa-times me-2"></i> Hide Navigation';
                });
                
                // Hide nav on mobile by default
                termsNav.classList.add('d-none');
            }
            
            // Animate cards on scroll
            const animateOnScroll = function() {
                const elements = document.querySelectorAll('.crypto-card, .terms-clause, .terms-section-card');
                
                elements.forEach(element => {
                    const elementPosition = element.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.2;
                    
                    if(elementPosition < screenPosition) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
            };
            
            // Set initial state for animation
            document.querySelectorAll('.crypto-card, .terms-clause, .terms-section-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            });
            
            window.addEventListener('scroll', animateOnScroll);
            animateOnScroll(); // Initial check
            
            // Highlight important sections
            const warningBoxes = document.querySelectorAll('.warning-box');
            warningBoxes.forEach(box => {
                box.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                    this.style.boxShadow = '0 0 20px rgba(255, 68, 68, 0.3)';
                });
                
                box.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                    this.style.boxShadow = 'none';
                });
            });
        });
    </script>
</body>
</html>