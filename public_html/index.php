<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CapitalChainHub - Investment Platform</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="manifest" href="manifest.json">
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
            background-color: rgba(10, 14, 23, 0.95);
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

        /* Hero section with background image */
        .hero-section {
            padding: 100px 0;
            position: relative;
            overflow: hidden;
            min-height: 90vh;
            display: flex;
            align-items: center;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: linear-gradient(rgba(10 14 23 / 45%), rgba(10 14 23 / 20%)),
                              url('assets/images/hero.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            z-index: -2;
            filter: brightness(0.7);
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
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        /* Animation for floating elements */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .float-animation {
            animation: float 5s ease-in-out infinite;
        }

        /* Crypto stats */
        .crypto-stat {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

    /*    .crypto-stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 20px;
            box-shadow: 0 0 15px rgba(0, 212, 255, 0.5);
        }
*/
        /* Wallet display */
        .wallet-display {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(119, 0, 255, 0.1));
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.3);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .wallet-display::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 212, 255, 0.05) 0%, transparent 70%);
            z-index: -1;
        }

        /* Investment plans */
        .plan-card {
            border-radius: 16px;
            padding: 25px;
            height: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .plan-card.crypto {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 20, 40, 0.8));
            border: 1px solid rgba(0, 212, 255, 0.3);
        }

        .plan-card.real-estate {
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.1), rgba(20, 0, 40, 0.8));
            border: 1px solid rgba(119, 0, 255, 0.3);
        }

        .plan-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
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
            
            .crypto-card, .wallet-display, .plan-card {
                padding: 20px;
            }
            
            .hero-section {
                min-height: 80vh;
                padding: 80px 0;
                background-attachment: scroll;
            }
            
            .hero-section::before {
                background-attachment: scroll;
            }
        }

        /* Dashboard specific */
        .dashboard-container {
            padding: 30px 0;
        }

        .sidebar {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            height: fit-content;
        }

        .sidebar-item {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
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

        /* Portfolio chart */
        .portfolio-chart {
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chart-legend {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            margin: 0 15px;
        }

        .legend-color {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            margin-right: 8px;
        }

        .legend-color.crypto {
            background-color: var(--primary-color);
        }

        .legend-color.real-estate {
            background-color: var(--secondary-color);
        }

        /* Loading animation */
        .loading-dots {
            display: inline-block;
        }

        .loading-dots span {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--primary-color);
            margin: 0 3px;
            animation: pulse 1.5s infinite ease-in-out;
        }

        .loading-dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .loading-dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(0.8); opacity: 0.5; }
            50% { transform: scale(1.2); opacity: 1; }
        }

        /* Progress bar */
        .progress-crypto {
            height: 10px;
            border-radius: 5px;
            background-color: rgba(0, 212, 255, 0.2);
            margin: 15px 0;
            overflow: hidden;
        }

        .progress-bar-crypto {
            height: 100%;
            border-radius: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            position: relative;
            overflow: hidden;
        }

        .progress-bar-crypto::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* New styles for estate video and gallery sections */
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 16px;
            border: 1px solid rgba(119, 0, 255, 0.3);
            background: linear-gradient(135deg, rgba(119, 0, 255, 0.05), rgba(20, 0, 40, 0.8));
        }

        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 16px;
        }

        .estate-gallery {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            height: 280px;
            margin-bottom: 20px;
        }

        .estate-gallery img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .estate-gallery:hover img {
            transform: scale(1.05);
        }

        .estate-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(10, 14, 23, 0.9));
            padding: 20px;
            color: white;
        }

        .estate-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--secondary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .estate-stat {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .estate-stat i {
            width: 24px;
            color: var(--primary-color);
        }

        /* Ensure content is above background */
        .hero-section .container {
            position: relative;
            z-index: 2;
        }
        
        .hero-section .crypto-card {
            background-color: rgba(15, 21, 37, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 212, 255, 0.3);
        }
        
        .hero-section .lead,
        .hero-section .text-muted,
        .hero-section .btn-outline-light,
        .hero-section .crypto-stat div {
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .hero-section .btn-outline-light {
            background-color: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .hero-section .btn-outline-light:hover {
            background-color: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
        }

                /* Responsive PDF Viewer */
        .pdf-viewer {
            height: 350px;
            position: relative;
        }

        .pdf-viewer iframe {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
}

.pdf-viewer iframe[src=""] + .pdf-fallback,
.pdf-viewer iframe:not([src]) + .pdf-fallback {
    display: flex !important;
}


        
        @media (max-width: 768px) {
            .pdf-viewer {
                height: 250px;
            }
            
            .pdf-header h5 {
                font-size: 1rem;
            }
            
            .pdf-info small {
                font-size: 0.75rem;
            }
            
            .pdf-actions .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
            }
            
            .certificate-container {
                margin-bottom: 1.5rem;
            }
            
            .estate-stat {
                margin-bottom: 1rem;
            }
            
            .estate-stat i {
                font-size: 1.25rem;
            }
            
            .estate-stat h6 {
                font-size: 0.9rem;
            }
            
            .estate-stat small {
                font-size: 0.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .pdf-viewer {
                height: 200px;
            }
            
            .pdf-header {
                padding: 0.75rem;
            }
            
            .pdf-controls {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .pdf-actions {
                margin-top: 0.5rem;
                width: 100%;
                justify-content: space-between;
            }
            
            .pdf-control-btn {
                flex: 1;
                margin: 0 0.25rem;
            }
            
            .video-container-responsive {
                margin-bottom: 1rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .crypto-card h4 {
                font-size: 1.25rem;
            }
            
            .crypto-card p {
                font-size: 0.9rem;
            }
        }
        
       /* Portrait 9:16 Video Container */
            .video-container-responsive {
                position: relative;
                width: 100%;
                border-radius: 16px;
                overflow: hidden;
                border: 1px solid rgba(119, 0, 255, 0.3);
                background: #000;
            }

            /* Video behavior */
            .video-container-responsive video {
                inset: 0;
                width: 100%;
                height: 250px;
                object-fit: contain; /* SHOW FULL VIDEO */
            }

        /* Ensure estate stats stack properly on mobile */
        @media (max-width: 768px) {
            .estate-stat {
                flex-direction: row;
                align-items: center;
            }
            
            .estate-stat i {
                min-width: 30px;
            }
        }
        
        /* PDF fallback styling */
        .pdf-fallback {
            display: none;
        }
        
        /* If iframe fails to load, show fallback */
        .pdf-viewer iframe[src=""] + .pdf-fallback,
        .pdf-viewer iframe:not([src]) + .pdf-fallback {
            display: flex !important;
        }

        /* PDF Viewer Base */
.pdf-viewer {
    position: relative;
    width: 100%;
    height: 500px; /* desktop */
}

/* Tablet */
@media (max-width: 768px) {
    .pdf-viewer {
        height: 600px;
    }
}

/* Mobile */
@media (max-width: 576px) {
    .pdf-viewer {
        height: 75vh; /* SHOW PDF PROPERLY */
        min-height: 500px;
    }
}




/* Container for alignment and spacing */
.table-container {
    margin: 40px auto;
    max-width: 900px;
    font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    color: #ffffff;
}

/* Base Table Styling */
table {
    width: 100%;
    border-collapse: separate; /* Required for rounded corners */
    border-spacing: 0;
    background-color: rgba(255, 255, 255, 0.05); /* Subtle glass effect */
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

/* Header Styling */
thead {
    background-color: #007bff; /* Vibrant Blue */
    color: #ffffff;
}

th {
    padding: 15px 15px;
    text-align: left;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 1px;
}

/* Body Cell Styling */
td {
    padding: 15px 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    line-height: 1.5;
    vertical-align: middle;
}

/* Remove border from the last row */
tr:last-child td {
    border-bottom: none;
}

/* Alternating Row Color (Zebra Stripes) */
tbody tr:nth-child(even) {
    background-color: rgba(255, 255, 255, 0.03);
}

/* Hover Effect */
tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.15);
    transition: background-color 0.3s ease;
}

/* Highlighting the first column (Metrics) */
td:first-child {
    font-weight: bold;
    color: #4da3ff; /* Lighter blue for emphasis */
}

/* Specific styling for the Target Benchmark (Last column) */
td:last-child {
    font-family: 'Courier New', Courier, monospace; /* Monospaced for data feel */
    font-weight: bold;
}







#notification-container {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none; /* Allows users to click "through" the area */
    z-index: 9999;
  }

  .live-toast {
    position: absolute;
    background: rgba(255, 255, 255, 0.95);
    border-left: 4px solid #4CAF50;
    padding: 12px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    font-family: sans-serif;
    font-size: 14px;
    color: #333;
    transition: opacity 0.5s ease;
    min-width: 200px;
    pointer-events: auto; /* Makes the toast itself interactive if needed */
  }

  .type-withdrew { border-left-color: #f44336; }
  .type-invested { border-left-color: #2196F3; }
  .type-BoughtProperty { border-left-color: #1ed806ff; }
  .type-deposited { border-left-color: #4CAF50; }

    </style>
</head>
<body>


<div id="notification-container"></div>

<!-- The modal and its overlay -->
    <div id="pwa-modal-overlay" class="modal-overlay">
        <div class="modal-content">
            <h2 class="text-2xl font-bold mb-4">Add to Homescreen</h2>
            <p class="text-gray-600 mb-6">
                For the best experience, add CapitalChainHub to your homescreen.
                It works just like a regular app!
            </p>
            <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                <button id="add-to-home-screen-btn" class="w-full px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 transition-colors">
                    Add to Homescreen
                </button>
                <button id="cancel-btn" class="w-full px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
            </div>
        </div>
    </div>

<script>
        // Global variable to store the deferred prompt event
        let deferredPrompt;

        // 2. Register the service worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('service-worker.js').then(registration => {
                    console.log('Service Worker registered with scope:', registration.scope);
                }).catch(err => {
                    console.log('Service Worker registration failed:', err);
                });
            });
        }

        // Check if the browser supports PWA installation
        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevent the default browser prompt from showing
            e.preventDefault();
            // Stash the event so we can trigger it later
            deferredPrompt = e;
            
            // Check if the user has been prompted in the last 24 hours
            const lastPromptTimestamp = localStorage.getItem('lastPwaPrompt');
            const oneDayInMs = 24 * 60 * 60 * 1000;
            
            // Only show the modal if the user hasn't seen it in the last 24 hours and the browser supports installation
            if (deferredPrompt && (!lastPromptTimestamp || (Date.now() - lastPromptTimestamp) > oneDayInMs)) {
                // Show the modal after a small delay to not be intrusive
                setTimeout(() => {
                    const modalOverlay = document.getElementById('pwa-modal-overlay');
                    modalOverlay.classList.add('active');
                }, 1000); // 1-second delay
            }
        });

        // Event listener for the "Add to Homescreen" button
        document.getElementById('add-to-home-screen-btn').addEventListener('click', async () => {
            const modalOverlay = document.getElementById('pwa-modal-overlay');
            modalOverlay.classList.remove('active');

            // Show the deferred prompt if it's available
            if (deferredPrompt) {
                deferredPrompt.prompt();
                
                // Wait for the user to respond to the prompt
                const { outcome } = await deferredPrompt.userChoice;

                // Log the user's choice
                console.log(`User response to the install prompt: ${outcome}`);

                // If the user accepted, the app is now installed and the prompt won't fire again.
                // We'll still save the timestamp for consistency.
                localStorage.setItem('lastPwaPrompt', Date.now());

                // Reset the deferred prompt variable
                deferredPrompt = null;
            }
        });

        // Event listener for the "Cancel" button
        document.getElementById('cancel-btn').addEventListener('click', () => {
            const modalOverlay = document.getElementById('pwa-modal-overlay');
            modalOverlay.classList.remove('active');

            // Save the current timestamp to localStorage
            localStorage.setItem('lastPwaPrompt', Date.now());
        });
    </script>

<style>
    /* Modal overlay and content styling */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(5px);
        display: none; /* Hidden by default */
        z-index: 1000;
        justify-content: center;
        align-items: center;
        opacity: 0;
        transition: opacity 0.3s ease-in-out;
    }

    .modal-overlay.active {
        display: flex;
        opacity: 1;
    }

    .modal-content {
        background-color: #663399;
        color: #ffffff;
        padding: 1.5rem;
        border-radius: 1rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        text-align: center;
        max-width: 90%;
        width: 400px;
    }

    .modal-content button {
        background-color: #663399;
        color: #ffffff;
        border-radius: 8px;
        border: 1px solid #ffffff;
        padding: 0px 10px;
        margin: 0px 10px;
    }
</style>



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

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-bg"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="hero-title">Next-Gen <span class="glow-text">Investment</span> Platform</h1>
                    <p class="lead mb-4">CapitalChainHub combines traditional investment strategies with blockchain technology to offer secure, high-yield opportunities in crypto and real estate markets.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register" class="btn btn-glow">Start Investing Now</a>
                        <a href="investments" class="btn btn-outline-light">Explore Plans</a>
                    </div>
                    
                    <div class="row mt-5">
                        <div class="col-md-4">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0">24.5%</h4>
                                    <small>Avg. Annual ROI</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0">15K+</h4>
                                    <small>Active Investors</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="crypto-stat">
                                <div class="crypto-stat-icon">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0">100%</h4>
                                    <small>Secure Transactions</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="position-relative float-animation">
                        <div class="crypto-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="glow-text">Live Portfolio Value</h4>
                                <span class="badge bg-success">Live <span class="loading-dots"><span></span><span></span><span></span></span></span>
                            </div>
                            <h2 class="display-4 mb-3">$12,458.90</h2>
                            <div class="d-flex justify-content-between mb-3">
                                <div>
                                    <small  >Crypto Investments</small>
                                    <h5>$8,240.50</h5>
                                </div>
                                <div>
                                    <small  >Real Estate</small>
                                    <h5>$4,218.40</h5>
                                </div>
                            </div>
                            <div class="progress-crypto">
                                <div class="progress-bar-crypto" style="width: 66%"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <small>66% Crypto</small>
                                <small>34% Real Estate</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text-secondary mb-3">Advanced Investment Features</h2>
                    <p class="lead">CapitalChainHub provides a comprehensive suite of tools for modern investors</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h4 class="mb-3">Hybrid Wallet System</h4>
                        <p>View your balances in both crypto and fiat currencies. Deposit in BTC, ETH, or USDT and track value in USD, EUR, or ZAR.</p>
                        <a href="wallet" class="btn btn-sm btn-glow mt-2">Explore Wallet</a>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <h4 class="mb-3">Portfolio Analytics</h4>
                        <p>Visual breakdown of your investments with interactive charts. Monitor performance across crypto and real estate assets.</p>
                        <a href="dashboard" class="btn btn-sm btn-glow mt-2">View Dashboard</a>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4 class="mb-3">Referral Program</h4>
                        <p>Earn up to 7% commission through our multi-level referral system. Share your unique link and grow your network.</p>
                        <a href="referrals" class="btn btn-sm btn-glow mt-2">Invite Friends</a>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <h4 class="mb-3">Profit Calculator 2.0</h4>
                        <p>Simulate potential returns with our advanced calculator. Adjust investment amount, duration, and asset type to project earnings.</p>
                        <a href="investments" class="btn btn-sm btn-glow mt-2" data-bs-toggle="modal" data-bs-target="#calculatorModal">Try Calculator</a>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-home"></i>
                        </div>
                        <h4 class="mb-3">Property Deep-Dive</h4>
                        <p>Explore real estate investments with detailed project galleries, location maps, and expected completion dates.</p>
                        <a href="investments" class="btn btn-sm btn-glow mt-2">View Properties</a>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card h-100">
                        <div class="crypto-stat-icon mb-3">
                            <i class="fas fa-file-certificate"></i>
                        </div>
                        <h4 class="mb-3">Investor Certificates</h4>
                        <p>Receive verifiable digital certificates for each investment. Download PDF certificates for tax and legal purposes.</p>
                        <a href="dashboard" class="btn btn-sm btn-glow mt-2">View Certificates</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Investment Plans Preview -->
    <section class="py-5" style="background-color: rgba(5, 8, 17, 0.7);">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text mb-3">Investment Opportunities</h2>
                    <p class="lead">Diversify your portfolio across multiple asset classes and risk profiles</p>
                </div>
            </div>

            <?php
                // Get investment plans from database
require_once 'config/database.php';
$conn = getConnection();

// Fetch active investment plans
$stmt = $conn->prepare("SELECT * FROM investment_plans WHERE is_active = 1 ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
$investment_plans = [];
while ($row = $result->fetch_assoc()) {
    $investment_plans[] = $row;
}
$stmt->close();
            ?>
            
            <!-- All Plans Tab -->
                    <div class="tab-content active" id="all-plans-tab">
                        <?php if (empty($investment_plans)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-4x mb-3" style="color: var(--primary-color); opacity: 0.5;"></i>
                                <h4 class="mb-3">No Investment Plans Available</h4>
                                <p class="">Check back later for new investment opportunities.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($investment_plans as $plan): ?>
                                    <?php 
                                    // Determine icon and color based on investment_type
                                    $investment_type = $plan['investment_type'] ?? 'crypto';
                                    $icon_class = 'fas fa-chart-line';
                                    $badge_class = 'crypto';
                                    $plan_card_class = 'crypto';
                                    
                                    if ($investment_type == 'estate') {
                                        $icon_class = 'fas fa-building';
                                        $badge_class = 'estate';
                                        $plan_card_class = 'estate';
                                    } elseif ($investment_type == 'crypto') {
                                        $icon_class = 'fab fa-bitcoin';
                                        $badge_class = 'crypto';
                                        $plan_card_class = 'crypto';
                                    }
                                    
                                    // Calculate daily ROI
                                    $daily_roi = ($plan['roi_percentage'] / $plan['duration_days']);
                                    ?>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="plan-card <?php echo $plan_card_class; ?>">
                                            <span class="plan-badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($investment_type); ?> Investment
                                            </span>
                                            <div class="plan-icon <?php echo $plan_card_class; ?>">
                                                <i class="<?php echo $icon_class; ?>"></i>
                                            </div>
                                            <h4><?php echo htmlspecialchars($plan['name']); ?></h4>
                                            <p class=""><?php echo htmlspecialchars($plan['description'] ?? 'High yield investment plan'); ?></p>
                                            
                                            <div class="plan-details">
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Investment Type</span>
                                                    <span class="plan-detail-value">
                                                        <span class="type-badge <?php echo $investment_type; ?>">
                                                            <?php echo ucfirst($investment_type); ?>
                                                        </span>
                                                    </span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Min Investment</span>
                                                    <span class="plan-detail-value">$<?php echo number_format($plan['min_amount'], 2); ?></span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Max Investment</span>
                                                    <span class="plan-detail-value">$<?php echo number_format($plan['max_amount'], 2); ?></span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Duration</span>
                                                    <span class="plan-detail-value"><?php echo $plan['duration_days']; ?> Days</span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Daily ROI</span>
                                                    <span class="plan-detail-value text-success"><?php echo number_format($daily_roi, 3); ?>%</span>
                                                </div>
                                                <div class="plan-detail-item">
                                                    <span class="plan-detail-label">Total ROI</span>
                                                    <span class="plan-detail-value text-success"><?php echo number_format($plan['roi_percentage'], 2); ?>%</span>
                                                </div>
                                            </div>
                                            
                                            <a href="investments"><button class="btn-invest invest-now-btn btn btn-sm btn-glow mt-2" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#investModal"
                                                    data-plan-id="<?php echo $plan['id']; ?>"
                                                    data-plan-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                                    data-investment-type="<?php echo $investment_type; ?>"
                                                    data-min-amount="<?php echo $plan['min_amount']; ?>"
                                                    data-max-amount="<?php echo $plan['max_amount']; ?>"
                                                    data-duration="<?php echo $plan['duration_days']; ?>"
                                                    data-roi="<?php echo $plan['roi_percentage']; ?>"
                                                    data-daily-roi="<?php echo number_format($daily_roi, 3); ?>">
                                                <i class="fas fa-arrow-right me-2"></i>Invest Now
                                            </button></a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
        </div>
    </section>
      <!-- Real Estate Video Section -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text-secondary mb-3">Real Estate Investment Insights</h2>
                    <p class="lead">Learn how property investments can diversify and strengthen your portfolio</p>
                </div>
        
                <hr>

                <section>
                    <h3>Current Market Outlook</h3>
                    <p>The real estate landscape is shifting toward secondary markets and sustainable infrastructure. As interest rates stabilize, CapitalChainHub identifies three primary drivers for growth in the coming quarters:</p>
                    <ul>
                        <li><strong>Industrial Logistics:</strong> The rise of e-commerce continues to fuel demand for last-mile distribution centers.</li>
                        <li><strong>Residential Build-to-Rent:</strong> High mortgage rates are pushing more households toward long-term rental solutions.</li>
                        <li><strong>Adaptive Reuse:</strong> Converting underutilized office spaces into mixed-use residential hubs.</li>
                    </ul>
                </section>

                <section>
                    <h3>Key Performance Metrics</h3>
                    <p>When evaluating your next acquisition, focus on these core financial indicators:</p>
                    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Metric</th>
                <th>Importance</th>
                <th>Target Benchmark</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Cap Rate</td>
                <td>Measures the yield of a property over a one-year time horizon.</td>
                <td>5% - 8% (Market Dependent)</td>
            </tr>
            <tr>
                <td>Cash-on-Cash Return</td>
                <td>Determines the pre-tax cash income relative to the amount of cash invested.</td>
                <td>8% - 12%</td>
            </tr>
            <tr>
                <td>Debt Service Coverage Ratio (DSCR)</td>
                <td>Measures the ability to cover mortgage payments with net operating income.</td>
                <td>1.2x or higher</td>
            </tr>
        </tbody>
    </table>
</div>
                </section>

                <section>
                    <h3>Risk Mitigation Strategies</h3>
                    <p>At CapitalChainHub, we prioritize capital preservation through rigorous due diligence. Consider the following steps to protect your portfolio:</p>
                    <ol>
                        <li><strong>Geographic Diversification:</strong> Don't concentrate all assets in one zip code; spread risk across different economic regions.</li>
                        <li><strong>Fixed-Rate Financing:</strong> Protect against future interest rate volatility.</li>
                        <li><strong>Liquidity Reserves:</strong> Maintain a "rainy day" fund equivalent to 3-6 months of operating expenses.</li>
                    </ol>
                </section>

                <section>
                    <h3>Expert FAQs</h3>
                    <details>
                        <summary>Is now a good time to invest in commercial real estate?</summary>
                        <p>While some sectors face headwinds, distressed opportunities in the retail and office space provide high upside for investors with a 5-10 year horizon.</p>
                    </details>
                    <details>
                        <summary>How does CapitalChainHub analyze property value?</summary>
                        <p>We utilize a combination of the Income Approach, Sales Comparison Approach, and proprietary data analytics to ensure accurate valuations.</p>
                    </details>
                </section>

            </div>
            
            <div class="row g-4">
                <!-- Company Certificate Column (Left) -->
                <div class="col-lg-6">
                    <div class="crypto-card">
                        <h4 class="mb-4"><i class="fas fa-file-certificate me-2 text-warning"></i>Company Certification</h4>
                        <p class="mb-4">CapitalChainHub is fully licensed and regulated. View our official certification documents below.</p>
                      <!-- Certificate Display -->
<div class="certificate-container mb-4">
    <div class="pdf-viewer-container"
         style="border: 2px solid rgba(255, 204, 0, 0.3);
                border-radius: 12px;
                overflow: hidden;
                position: relative;
                background: linear-gradient(135deg, rgba(255, 204, 0, 0.05), rgba(255, 136, 0, 0.05));">

        <div class="pdf-header text-center py-3"
             style="background: linear-gradient(135deg, rgba(255, 204, 0, 0.1), rgba(255, 136, 0, 0.1));">
            <h5 class="mb-0" style="color: #ffcc00;">
                <i class="fas fa-file-pdf me-2"></i>
                CapitalChainHub OFFICIAL CERTIFICATE
            </h5>
        </div>

        <!-- PDF Controls -->
        <div class="pdf-controls d-flex flex-wrap justify-content-between align-items-center p-3"
             style="background: rgba(0, 0, 0, 0.2);
                    border-top: 1px solid rgba(255, 204, 0, 0.3);">


            <div class="pdf-actions d-flex">
                <a href="assets/pdf/CapitalChainHub_registration_certificate_usa.pdf"
                   target="_blank"
                   class="btn btn-sm btn-outline-warning pdf-control-btn"
                   title="Open in new tab">
                   OPEN CERTIFICATE
                </a>
            </div>
        </div>
    </div>
</div>

                        <!-- Additional Certifications -->
                        <div class="mt-4">
                            <h6 class="mb-3"><i class="fas fa-shield-alt me-2 text-primary"></i>Regulatory Compliance</h6>
                            <div class="row">
                                <div class="col-6 col-md-6 mb-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <small>FICA Compliant</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6 mb-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <small>AML/KYC Certified</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6 mb-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <small>POPIA Compliant</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6 mb-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                        <small>GDPR Ready</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Video Column (Right) -->
                <div class="col-lg-6">
                    <div class="crypto-card">
                        <h4 class="mb-4"><i class="fas fa-video me-2"></i>Why Real Estate Tokenization is the Future</h4>
                        <p class="mb-4">Discover how blockchain technology is revolutionizing real estate investments through tokenization, fractional ownership, and increased liquidity.</p>
                        
                        <!-- Responsive Video Container -->
                        <div class="video-container-responsive" style="position: relative; width: 100%; border-radius: 16px; overflow: hidden; border: 1px solid rgba(119, 0, 255, 0.3); background: linear-gradient(135deg, rgba(119, 0, 255, 0.05), rgba(20, 0, 40, 0.8));">
                         <!-- Responsive Video Container (9:16 Portrait) -->
                            <div class="video-container-responsive">
                                <video 
                                    controls
                                    playsinline
                                    title="Real Estate Investing For Beginners - Ultimate Guide 2024"
                                    poster="assets/images/video-poster.jpg">
                                    <source src="assets/video/Produce.mp4" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Trust Indicators -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="crypto-card text-center">
                        <h4 class="mb-4"><i class="fas fa-handshake me-2"></i>Building Trust Through Transparency</h4>
                        <div class="row">
                            <div class="col-6 col-md-3 mb-4">
                                <div class="stat-number">5+</div>
                                <small>Years in Operation</small>
                            </div>
                            <div class="col-6 col-md-3 mb-4">
                                <div class="stat-number">100%</div>
                                <small>Regulatory Compliance</small>
                            </div>
                            <div class="col-6 col-md-3 mb-4">
                                <div class="stat-number">$150M+</div>
                                <small>Assets Secured</small>
                            </div>
                            <div class="col-6 col-md-3 mb-4">
                                <div class="stat-number">0</div>
                                <small>Regulatory Violations</small>
                            </div>
                        </div>
                        <p class="text-muted mt-3"><i class="fas fa-info-circle me-2"></i>All investments are backed by verifiable assets and proper documentation.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Real Estate Gallery Section -->
    <section class="py-5" style="background-color: rgba(5, 8, 17, 0.7);">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text mb-3">Featured Real Estate Projects</h2>
                    <p class="lead">Explore our hand-picked selection of premium real estate investment opportunities</p>
                </div>
            </div>
            
            <div class="row g-4">








                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card">
                        <div class="estate-gallery">
                            <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Cape Town Luxury Apartments">
                            <div class="estate-badge">FUNDING 85%</div>
                            <div class="estate-overlay">
                                <h5>Cape Town Waterfront</h5>
                                <p class="mb-0">Luxury Apartments</p>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <h5 class="mb-2">Cape Town Luxury Apartments</h5>
                            <p  >Prime waterfront location with panoramic sea views. Expected completion Q4 2024.</p>
                            
                            <div class="row mt-3">
                                <div class="col-6">
                                    <small  >MIN INVESTMENT</small>
                                    <h6>$5,000</h6>
                                </div>
                                <div class="col-6">
                                    <small  >EXPECTED ROI</small>
                                    <h6 class="text-success">22-28%</h6>
                                </div>
                            </div>
                            
                            <div class="progress-crypto mt-3">
                                <div class="progress-bar-crypto" style="width: 85%"></div>
                            </div>
                            <small  >85% funded • $4.2M raised</small>
                            
                            <a href="buyproperties.php" class="btn btn-glow w-100 mt-3">Buy Now</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card">
                        <div class="estate-gallery">
                            <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Commercial Complex">
                            <div class="estate-badge" style="background: var(--primary-color);">FUNDING 72%</div>
                            <div class="estate-overlay">
                                <h5>Johannesburg CBD</h5>
                                <p class="mb-0">Commercial Complex</p>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <h5 class="mb-2">Johannesburg Commercial Hub</h5>
                            <p  >Mixed-use development with retail, office spaces, and luxury apartments in business district.</p>
                            
                            <div class="row mt-3">
                                <div class="col-6">
                                    <small  >MIN INVESTMENT</small>
                                    <h6>$2,500</h6>
                                </div>
                                <div class="col-6">
                                    <small  >EXPECTED ROI</small>
                                    <h6 class="text-success">18-24%</h6>
                                </div>
                            </div>
                            
                            <div class="progress-crypto mt-3">
                                <div class="progress-bar-crypto" style="width: 72%"></div>
                            </div>
                            <small  >72% funded • $8.6M raised</small>
                            
                            <a href="buyproperties.php" class="btn btn-glow w-100 mt-3">Buy Now</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4">
                    <div class="crypto-card">
                        <div class="estate-gallery">
                            <img src="https://images.unsplash.com/photo-1574362848149-11496d93a7c7?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Luxury Villas">
                            <div class="estate-badge" style="background: var(--accent-color);">FUNDING 91%</div>
                            <div class="estate-overlay">
                                <h5>Durban Coastline</h5>
                                <p class="mb-0">Luxury Beach Villas</p>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <h5 class="mb-2">Durban Luxury Beach Villas</h5>
                            <p  >Exclusive beachfront villas with private access to pristine beaches and premium amenities.</p>
                            
                            <div class="row mt-3">
                                <div class="col-6">
                                    <small  >MIN INVESTMENT</small>
                                    <h6>$10,000</h6>
                                </div>
                                <div class="col-6">
                                    <small  >EXPECTED ROI</small>
                                    <h6 class="text-success">25-30%</h6>
                                </div>
                            </div>
                            
                            <div class="progress-crypto mt-3">
                                <div class="progress-bar-crypto" style="width: 91%"></div>
                            </div>
                            <small  >91% funded • $6.3M raised</small>
                            
                            <a href="buyproperties.php" class="btn btn-glow w-100 mt-3">Buy Now</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5">
                <a href="properties.php" class="btn btn-glow px-5">View All Properties</a>
            </div>
        </div>
    </section>

    <!-- Testimonials & News -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="glow-text-secondary mb-3">Platform News & Testimonials</h2>
                    <p class="lead">Stay updated with our latest developments and success stories</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="crypto-card">
                        <h4 class="mb-4"><i class="fas fa-newspaper me-2"></i>Platform News</h4>
                        
                        <div class="mb-4">
                            <h5><span class="badge bg-success me-2">NEW</span> Cape Town Luxury Apartments Acquisition</h5>
                            <p  >CapitalChainHub has acquired a new luxury apartment complex in Cape Town waterfront. Expected completion Q4 2024.</p>
                            <small  >Posted 2 days ago</small>
                            <hr>
                        </div>
                        
                        <div class="mb-4">
                            <h5><span class="badge bg-primary me-2">UPDATE</span> ETH Staking Integration Live</h5>
                            <p  >Ethereum staking is now available for all users with 6% APY on locked ETH holdings.</p>
                            <small  >Posted 1 week ago</small>
                            <hr>
                        </div>
                        
                        <div>
                            <h5><span class="badge bg-info me-2">FEATURE</span> Multi-Currency Wallet Enhancement</h5>
                            <p  >Users can now view balances in 12 fiat currencies including USD, EUR, ZAR, GBP, and JPY.</p>
                            <small  >Posted 2 weeks ago</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="crypto-card">
                        <h4 class="mb-4"><i class="fas fa-star me-2"></i>Investor Reviews</h4>
                        
                        <div class="mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <div class="crypto-stat-icon me-3" style="width: 40px; height: 40px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Michael T.</h6>
                                    <small  >Verified Investor</small>
                                </div>
                            </div>
                            <p>"The dashboard gives me full control over my investments. The hybrid wallet system is a game-changer!"</p>
                            <div class="text-warning">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                        
                        <div>
                            <div class="d-flex align-items-center mb-2">
                                <div class="crypto-stat-icon me-3" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Sarah L.</h6>
                                    <small>Real Estate Investor</small>
                                </div>
                            </div>
                            <p>"The property deep-dive feature helped me understand exactly what I'm investing in. Very transparent platform."</p>
                            <div class="text-warning">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

       <!-- Footer -->
    <?php include('includes/footer.php') ?>

    <!-- Calculator Modal -->
    <div class="modal fade" id="calculatorModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background-color: var(--card-bg); color: var(--text-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title glow-text">Profit Calculator 2.0</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Investment Amount ($)</label>
                                <input type="range" class="form-range" min="100" max="10000" step="100" value="1000" id="investmentRange">
                                <div class="d-flex justify-content-between">
                                    <span>$100</span>
                                    <span id="investmentValue">$1,000</span>
                                    <span>$10,000</span>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Investment Type</label>
                                <select class="form-select" style="background-color: var(--dark-bg); color: var(--text-color); border-color: rgba(0,212,255,0.3);" id="investmentType">
                                    <option value="crypto">Crypto Yield (30 days, 18% ROI)</option>
                                    <option value="realestate">Real Estate (12 months, 24% ROI)</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Duration</label>
                                <select class="form-select" style="background-color: var(--dark-bg); color: var(--text-color); border-color: rgba(0,212,255,0.3);" id="duration">
                                    <option value="30">30 days</option>
                                    <option value="90">90 days</option>
                                    <option value="180">6 months</option>
                                    <option value="365" selected>12 months</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="crypto-card text-center">
                                <h5 class="mb-3">Projected Returns</h5>
                                <h2 class="display-5 glow-text" id="projectedReturn">$1,240.00</h2>
                                <p  >Total Profit</p>
                                
                                <div class="my-4">
                                    <h4 id="totalAmount">$2,240.00</h4>
                                    <small  >Total Value at Maturity</small>
                                </div>
                                
                                <div class="progress-crypto mt-4">
                                    <div class="progress-bar-crypto" style="width: 100%"></div>
                                </div>
                                <small  >100% ROI Potential</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="register" class="btn btn-glow">Start Investing</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Update calculator values
        document.addEventListener('DOMContentLoaded', function() {
            const investmentRange = document.getElementById('investmentRange');
            const investmentValue = document.getElementById('investmentValue');
            const investmentType = document.getElementById('investmentType');
            const duration = document.getElementById('duration');
            const projectedReturn = document.getElementById('projectedReturn');
            const totalAmount = document.getElementById('totalAmount');
            
            function updateCalculator() {
                const amount = parseFloat(investmentRange.value);
                const type = investmentType.value;
                const days = parseInt(duration.value);
                
                // Format currency
                investmentValue.textContent = '$' + amount.toLocaleString();
                
                // Calculate returns based on type and duration
                let roiPercentage;
                if (type === 'crypto') {
                    // Crypto: 18% annual, pro-rated for days
                    roiPercentage = 0.18 * (days / 365);
                } else {
                    // Real estate: 24% annual, pro-rated for days
                    roiPercentage = 0.24 * (days / 365);
                }
                
                const profit = amount * roiPercentage;
                const total = amount + profit;
                
                projectedReturn.textContent = '$' + profit.toFixed(2);
                totalAmount.textContent = '$' + total.toFixed(2);
            }
            
            // Add event listeners
            investmentRange.addEventListener('input', updateCalculator);
            investmentType.addEventListener('change', updateCalculator);
            duration.addEventListener('change', updateCalculator);
            
            // Initialize calculator
            updateCalculator();
            
            // Animate stats on scroll
            const animateOnScroll = function() {
                const elements = document.querySelectorAll('.crypto-card, .plan-card, .estate-gallery');
                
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
            document.querySelectorAll('.crypto-card, .plan-card, .estate-gallery').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            });
            
            window.addEventListener('scroll', animateOnScroll);
            animateOnScroll(); // Initial check
            
            // Add hover effect to estate gallery images
            const estateGalleries = document.querySelectorAll('.estate-gallery');
            estateGalleries.forEach(gallery => {
                gallery.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 15px 35px rgba(119, 0, 255, 0.3)';
                });
                
                gallery.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
        });
    </script>









    <script>
(function() {
  const names = ["Alex M.", "Sarah W.", "David K.", "Elena R.", "Smith A.", "John D."];
  const actions = [
    { label: "BoughtProperty", class: "type-BoughtProperty" },
    { label: "invested", class: "type-invested" },
    { label: "withdrew", class: "type-withdrew" },
    { label: "deposited", class: "type-deposited" }
  ];

  function createNotification() {
    const container = document.getElementById('notification-container');
    
    // Randomize Data
    const name = names[Math.floor(Math.random() * names.length)];
    const action = actions[Math.floor(Math.random() * actions.length)];
    const amount = (Math.random() * (5000 - 50) + 50).toFixed(2); // Random between $50 - $5000

    // Create Element
    const toast = document.createElement('div');
    toast.className = `live-toast ${action.class}`;
    toast.innerHTML = `<strong>${name}</strong> just ${action.label} <strong>$${amount}</strong>`;

    // Random Position (Keep away from extreme edges)
    const top = Math.floor(Math.random() * 80) + 10; 
    const left = Math.floor(Math.random() * 70) + 5;
    
    toast.style.top = `${top}%`;
    toast.style.left = `${left}%`;
    toast.style.opacity = '0';

    container.appendChild(toast);

    // Fade In
    setTimeout(() => { toast.style.opacity = '1'; }, 100);

    // Fade Out and Remove
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 500);
    }, 4000); // Visible for 4 seconds
  }

  // Launch a new notification at random intervals (every 5-10 seconds)
  function scheduleNext() {
    const delay = Math.floor(Math.random() * (10000 - 5000)) + 5000;
    setTimeout(() => {
      createNotification();
      scheduleNext();
    }, delay);
  }

  scheduleNext();
})();
</script>
</body>
</html>