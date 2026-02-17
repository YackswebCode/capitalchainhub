<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - CapitalChainHub Investment Platform</title>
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

        /* About specific styles */
        .mission-card {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(119, 0, 255, 0.1));
            border-radius: 16px;
            padding: 40px;
            border: 1px solid rgba(119, 0, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .mission-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 80%, rgba(119, 0, 255, 0.1) 0%, transparent 70%);
            z-index: -1;
        }

        .value-card {
            text-align: center;
            padding: 30px;
            height: 100%;
            transition: all 0.3s ease;
        }

        .value-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 30px;
            transition: all 0.3s ease;
        }

        .value-card:hover .value-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 0 25px var(--primary-color);
        }

        /* Team member cards */
        .team-card {
            text-align: center;
            padding: 25px;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .team-img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 20px;
            border: 3px solid var(--primary-color);
            padding: 5px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            position: relative;
        }

        .team-img img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .team-social {
            position: absolute;
            bottom: -50px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 10px;
            transition: bottom 0.3s ease;
        }

        .team-card:hover .team-social {
            bottom: 20px;
        }

        .team-social a {
            width: 36px;
            height: 36px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .team-social a:hover {
            background: var(--secondary-color);
            transform: translateY(-3px);
        }

        /* Timeline */
        .timeline {
            position: relative;
            padding: 30px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
            transform: translateX(-50%);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 50px;
            width: 50%;
            padding: 0 40px;
        }

        .timeline-item:nth-child(odd) {
            left: 0;
        }

        .timeline-item:nth-child(even) {
            left: 50%;
        }

        .timeline-dot {
            position: absolute;
            top: 20px;
            width: 20px;
            height: 20px;
            background: var(--primary-color);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--primary-color);
        }

        .timeline-item:nth-child(odd) .timeline-dot {
            right: -10px;
        }

        .timeline-item:nth-child(even) .timeline-dot {
            left: -10px;
        }

        /* Stats counter */
        .stat-number {
            font-size: 3rem;
            font-weight: 900;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-family: 'Orbitron', sans-serif;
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
            
            .crypto-card, .mission-card {
                padding: 20px;
            }
            
            .timeline::before {
                left: 30px;
            }
            
            .timeline-item {
                width: 100%;
                left: 0 !important;
                padding-left: 70px;
                padding-right: 0;
            }
            
            .timeline-item:nth-child(odd) .timeline-dot,
            .timeline-item:nth-child(even) .timeline-dot {
                left: 20px;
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
                    <h1 class="hero-title mb-4">Revolutionizing <span class="glow-text">Investment</span> Since 2018</h1>
                    <p class="lead mb-4">CapitalChainHub is a pioneer in blockchain-powered investment solutions, bridging traditional finance with the future of decentralized assets.</p>
                    <div class="row mt-5">
                        <div class="col-md-3 col-6 mb-4">
                            <div class="stat-number">5+</div>
                            <small>Years Experience</small>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="stat-number">$150M+</div>
                            <small>Assets Under Management</small>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="stat-number">15K+</div>
                            <small>Active Investors</small>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="stat-number">98%</div>
                            <small>Client Satisfaction</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Story -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center mb-5">
                <div class="col-lg-6">
                    <h2 class="glow-text-secondary mb-4">Our <span class="glow-text">Story</span></h2>
                    <p class="mb-4">Founded in 2018 by a team of fintech veterans and blockchain experts, CapitalChainHub began with a simple mission: to democratize access to high-yield investment opportunities.</p>
                    <p class="mb-4">We recognized that traditional investment platforms were excluding everyday investors from lucrative opportunities in both crypto and real estate markets.</p>
                    <p>By leveraging blockchain technology and fractional ownership models, we've created a platform where anyone can invest in assets previously reserved for institutional investors.</p>
                </div>
                <div class="col-lg-6">
                    <div class="crypto-card">
                        <div class="row">
                            <div class="col-6">
                                <img src="https://images.unsplash.com/photo-1635070041078-e363dbe005cb?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Blockchain Technology" 
                                     class="img-fluid rounded mb-3">
                            </div>
                            <div class="col-6">
                                <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Real Estate Investment" 
                                     class="img-fluid rounded mb-3">
                            </div>
                            <div class="col-6">
                                <img src="https://images.unsplash.com/photo-1621761191319-c6fb62004040?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Team Collaboration" 
                                     class="img-fluid rounded">
                            </div>
                            <div class="col-6">
                                <img src="https://images.unsplash.com/photo-1551434678-e076c223a692?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                     alt="Investment Analytics" 
                                     class="img-fluid rounded">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mission Statement -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="mission-card text-center">
                        <h3 class="glow-text mb-4">Our Mission</h3>
                        <h4 class="mb-4">To democratize wealth creation through accessible, transparent, and high-yield investment opportunities powered by blockchain technology.</h4>
                        <p class="lead">We believe everyone deserves access to investment opportunities that generate real wealth, not just the privileged few.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Values -->
    <section class="py-5" style="background-color: rgba(5, 8, 17, 0.7);">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text mb-3">Our Core Values</h2>
                    <p class="lead">The principles that guide every decision we make</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4 class="mb-3">Security First</h4>
                        <p  >We employ military-grade encryption, multi-signature wallets, and regular security audits to protect our investors' assets.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h4 class="mb-3">Transparency</h4>
                        <p  >Every investment is backed by real assets. We provide full visibility into project details, fees, and expected returns.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4 class="mb-3">Trust</h4>
                        <p  >Built on blockchain's immutable ledger, we ensure every transaction is verifiable and every promise is kept.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h4 class="mb-3">Innovation</h4>
                        <p  >We continuously explore new blockchain applications and investment models to maximize returns for our clients.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="mb-3">Community</h4>
                        <p  >We foster a global community of investors who share knowledge, strategies, and success stories.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card value-card">
                        <div class="value-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="mb-3">Performance</h4>
                        <p  >We relentlessly pursue the best risk-adjusted returns through rigorous analysis and diversified portfolios.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Timeline -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text-secondary mb-3">Our Journey</h2>
                    <p class="lead">Milestones in our growth and development</p>
                </div>
            </div>
            
            <div class="timeline">
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2018</h4>
                        <h5>Company Foundation</h5>
                        <p>CapitalChainHub was founded in Delaware, USA by a team of 5 real estate investors and finance experts with a vision to democratize investing.</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2019</h4>
                        <h5>Platform Launch</h5>
                        <p>Launched our first real estate investment platform with 3 yield plans. Reached 1,000 active investors within first 6 months.</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2020</h4>
                        <h5>Real Estate Integration</h5>
                        <p>Expanded into Crypto trading, allowing fractional ownership of premium assets across the globe.</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2021</h4>
                        <h5>$50M AUM Milestone</h5>
                        <p>Crossed $50 million in assets under management. Expanded team to 25 professionals across 3 continents.</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2022</h4>
                        <h5>Mobile App Launch</h5>
                        <p>Released iOS and Android apps with advanced portfolio tracking and real-time notifications.</p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="crypto-card">
                        <div class="timeline-dot"></div>
                        <h4 class="text-primary">2023</h4>
                        <h5>Global Expansion</h5>
                        <p>Opened offices in London and Singapore. Launched multi-currency support and expanded to 50+ countries.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Leadership Team -->
    <section class="py-5" style="background-color: rgba(5, 8, 17, 0.7);">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text mb-3">Leadership Team</h2>
                    <p class="lead">Meet the visionaries driving CapitalChainHub forward</p>
                </div>
            </div>
            
            <div class="row g-4">


                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/chrome-capture-2026-01-16.png" alt="CEO">
                        </div>
                        <h5>Anthony Lookman</h5>
                        <p class="text-primary mb-2">CEO & Founder</p>
                        <p class="text-muted small">Former Goldman Sachs manager with 12+ years in real estate and blockchain.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/chrome-capture-2026-01-16 (1).png" alt="CEO">
                        </div>
                        <h5>Jessica Harris</h5>
                        <p class="text-primary mb-2">Managing Director</p>
                        <p class="text-muted small">Former marketing director at Popeyes.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>








                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/team1.jpg" alt="CEO">
                        </div>
                        <h5>Leseka Shongoane</h5>
                        <p class="text-primary mb-2">Co-Founder</p>
                        <p class="text-muted small">Former Goldman Sachs VP with 15+ years in fintech and blockchain.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/team2.jpg" alt="CTO">
                        </div>
                        <h5>Carmen Morales</h5>
                        <p class="text-primary mb-2">Chief Technology Officer</p>
                        <p class="text-muted small">Blockchain architect with PhD in Computer Science from Stanford.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/chrome-capture-2026-01-16 (2).png" alt="CEO">
                        </div>
                        <h5>Moses Simon</h5>
                        <p class="text-primary mb-2">Projects Supervisor</p>
                        <p class="text-muted small">Expert personnel in real estate management and forext trading with 10+ years of experience.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/team3.jpg" alt="CFO">
                        </div>
                        <h5>Sandra Kate</h5>
                        <p class="text-primary mb-2">Chief Financial Officer</p>
                        <p class="text-muted small">Former hedge fund manager specializing in alternative assets.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="crypto-card team-card">
                        <div class="team-img">
                            <img src="assets/images/team4.jpg" alt="COO">
                        </div>
                        <h5>Annelie Nokuthula</h5>
                        <p class="text-primary mb-2">Chief Operations Officer</p>
                        <p class="text-muted small">Real estate development expert with 20+ global projects completed.</p>
                        <div class="team-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-github"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Technology & Security -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="glow-text-secondary mb-4">Technology & <span class="glow-text">Security</span></h2>
                    <p class="mb-4">Our platform is built on cutting-edge blockchain technology with enterprise-grade security measures.</p>
                    
                    <div class="row mb-4">
                        <div class="col-6">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon" style="background: var(--accent-color);">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">256-bit SSL</h5>
                                    <small>Bank-level encryption</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">Cold Storage</h5>
                                    <small>98% assets offline</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon" style="background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">Multi-Sig</h5>
                                    <small>3-of-5 signature wallets</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon">
                                    <i class="fas fa-sync"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">24/7 Monitoring</h5>
                                    <small>Real-time threat detection</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="crypto-card">
                        <h4 class="mb-4"><i class="fab fa-ethereum me-2"></i>Blockchain Infrastructure</h4>
                        <p class="mb-4">We utilize Ethereum, Polygon, and Binance Smart Chain for smart contract execution, ensuring transparency and immutability.</p>
                        
                        <div class="mb-4">
                            <h6>Smart Contract Audits</h6>
                            <div class="progress-crypto">
                                <div class="progress-bar-crypto" style="width: 100%"></div>
                            </div>
                            <small  >100% audited by CertiK & Hacken</small>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Uptime Reliability</h6>
                            <div class="progress-crypto">
                                <div class="progress-bar-crypto" style="width: 99.9%"></div>
                            </div>
                            <small  >99.9% uptime over 5 years</small>
                        </div>
                        
                        <div>
                            <h6>Transaction Speed</h6>
                            <div class="progress-crypto">
                                <div class="progress-bar-crypto" style="width: 95%"></div>
                            </div>
                            <small  >95% of transactions complete in < 2min</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-5" style="background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(119, 0, 255, 0.1));">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text mb-4">Join the Investment Revolution</h2>
                    <p class="lead mb-5">Become part of a growing community of 15,000+ investors who trust CapitalChainHub with their financial future.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="register" class="btn btn-glow px-5">Start Investing Now</a>
                        <a href="contact" class="btn btn-outline-light px-5">Schedule a Call</a>
                    </div>
                    <p class="text-muted mt-4"><i class="fas fa-shield-alt me-2"></i>Your security is our top priority. All investments are protected.</p>
                </div>
            </div>
        </div>
    </section>

 
    <?php include('includes/footer.php') ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Animated number counters
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stats on scroll
            const animateOnScroll = function() {
                const elements = document.querySelectorAll('.crypto-card, .value-card, .team-card');
                
                elements.forEach(element => {
                    const elementPosition = element.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.2;
                    
                    if (elementPosition < screenPosition) {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }
                });
                
                // Animate timeline items
                const timelineItems = document.querySelectorAll('.timeline-item');
                timelineItems.forEach(item => {
                    const itemPosition = item.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.3;
                    
                    if (itemPosition < screenPosition) {
                        item.style.opacity = '1';
                        item.style.transform = 'translateX(0)';
                    }
                });
            };
            
            // Set initial state for animation
            document.querySelectorAll('.crypto-card, .value-card, .team-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            });
            
            // Set initial state for timeline animation
            document.querySelectorAll('.timeline-item').forEach(el => {
                el.style.opacity = '0';
                if (window.innerWidth > 768) {
                    if (el.classList.contains('timeline-item:nth-child(odd)') || !el.classList.contains('timeline-item:nth-child(even)')) {
                        el.style.transform = 'translateX(-50px)';
                    } else {
                        el.style.transform = 'translateX(50px)';
                    }
                } else {
                    el.style.transform = 'translateX(-50px)';
                }
                el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
            });
            
            window.addEventListener('scroll', animateOnScroll);
            animateOnScroll(); // Initial check
            
            // Team card hover effects
            const teamCards = document.querySelectorAll('.team-card');
            teamCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    const img = this.querySelector('.team-img');
                    img.style.transform = 'scale(1.05)';
                    img.style.boxShadow = '0 0 20px var(--primary-color)';
                });
                
                card.addEventListener('mouseleave', function() {
                    const img = this.querySelector('.team-img');
                    img.style.transform = 'scale(1)';
                    img.style.boxShadow = 'none';
                });
            });
            
            // Value counter animation
            const statNumbers = document.querySelectorAll('.stat-number');
            let animated = false;
            
            function animateNumbers() {
                if (animated) return;
                
                const heroSection = document.querySelector('.hero-section');
                const heroPosition = heroSection.getBoundingClientRect().top;
                const screenPosition = window.innerHeight / 2;
                
                if (heroPosition < screenPosition) {
                    animated = true;
                    
                    statNumbers.forEach((number, index) => {
                        const target = parseInt(number.textContent);
                        const increment = target / 50;
                        let current = 0;
                        
                        const timer = setInterval(() => {
                            current += increment;
                            if (current >= target) {
                                current = target;
                                clearInterval(timer);
                            }
                            number.textContent = Math.floor(current) + (number.textContent.includes('+') ? '+' : '');
                        }, 30);
                    });
                }
            }
            
            window.addEventListener('scroll', animateNumbers);
            animateNumbers(); // Initial check
        });
    </script>
</body>
</html>