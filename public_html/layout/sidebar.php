<?php 
    // Check if user exists and get level
    $ret_stmt = $conn->prepare("SELECT level FROM users WHERE id = ?");
    $ret_stmt->bind_param("i", $user['id']);
    $ret_stmt->execute();
    $ret_result = $ret_stmt->get_result();
    $user_data = $ret_result->fetch_assoc();

    // Check KYC status
    $kyc_stmt = $conn->prepare("SELECT kyc_status FROM user_kyc WHERE user_id = ?");
    $kyc_stmt->bind_param("i", $user['id']);
    $kyc_stmt->execute();
    $kyc_result = $kyc_stmt->get_result();
    $kyc_data = $kyc_result->fetch_assoc();
    
    // Set KYC status for display
    $kyc_status = $kyc_data ? $kyc_data['kyc_status'] : 'not_submitted';
    
    // Determine KYC badge text and color
    $kyc_badge_text = '';
    $kyc_badge_class = '';
    
    switch($kyc_status) {
        case 'approved':
            $kyc_badge_text = 'Verified';
            $kyc_badge_class = 'text-success';
            break;
        case 'pending':
            $kyc_badge_text = 'Pending Verification';
            $kyc_badge_class = 'text-warning';
            break;
        case 'rejected':
            $kyc_badge_text = 'Verification Rejected';
            $kyc_badge_class = 'text-danger';
            break;
        case 'requires_update':
            $kyc_badge_text = 'Update Required';
            $kyc_badge_class = 'text-warning';
            break;
        case 'not_submitted':
        default:
            $kyc_badge_text = 'Not Verified';
            $kyc_badge_class = 'text-secondary';
            break;
    }
?>


             <!-- Sidebar -->
<div class="col-lg-3 sidebar-col" id="sidebarCol">
    <div class="sidebar">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div>
                <h6 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h6>
                <?php if($kyc_status != 'not_submitted'): ?>
                    <small class="<?php echo $kyc_badge_class; ?>">
                        <i class="fas fa-circle"></i><?php echo $kyc_badge_text; ?>
                    </small> /
                <?php endif; ?>
                <small class="text-danger">
                    Level: <?php echo htmlspecialchars($user_data['level']); ?>
                </small>
            </div>
        </div>
        
        <!-- Rest of your sidebar menu items remain the same -->
        <a href="dashboard" class="sidebar-item">
            <div class="sidebar-icon">
                <i class="fas fa-tachometer-alt"></i>
            </div>
            <span>Dashboard</span>
        </a>
        
                        <a href="wallet" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <span>Wallet</span>
                        </a>
                        
                        <a href="investments" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <span>Investments</span>
                        </a>

                        <a href="buyproperties.php" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-house"></i>
                            </div>
                            <span>Buy Properties</span>
                        </a>
                        
                        <a href="transactions" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <span>Transactions</span>
                        </a>
                        
                        <a href="referrals" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <span>Referrals</span>
                        </a>
                        
                        <a href="loans" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-hand-holding-usd"></i>
                            </div>
                            <span>Loans</span>
                        </a>
                        
                        <a href="cards" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <span>Cards</span>
                        </a>
                        
                        <a href="support" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-headset"></i>
                            </div>
                            <span>Support</span>
                        </a>
                        
                        <a href="settings" class="sidebar-item">
                            <div class="sidebar-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <span>Settings</span>
                        </a>
                    </div>
                        <!-- WhatsApp Floating Icon -->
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
    <noscript> Powered by <a href="https://www.smartsupp.com" target="_blank">Smartsupp</a></noscript>
</div>