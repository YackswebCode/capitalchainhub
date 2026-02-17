 <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">
                <i class="fas fa-cube me-2"></i>Admin Dashboard
            </div>
            <small class="text-muted">CapitalChainHub Administration</small>
        </div>
        
        <div class="sidebar-menu">
            <!-- Dashboard -->
            <a href="dashboard" class="menu-item active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            
            <!-- Users Section -->
            <a href="#usersCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-users"></i> Users Management
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="usersCollapse">
                <a href="users" class="submenu-item">All Users</a>
                <a href="wallets" class="submenu-item">User Wallets</a>
              
            </div>
            
            <!-- Investments Section -->
            <a href="#investmentsCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-chart-line"></i> Investments
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="investmentsCollapse">
                <a href="investment_plans" class="submenu-item">Investment Plans</a>
                <a href="investments" class="submenu-item">User Investments</a>
                <a href="transactions" class="submenu-item">Transactions</a>
            </div>
            
            <!-- Cards Section -->
            <a href="#cardsCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-credit-card"></i> Cards Management
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="cardsCollapse">
                <a href="cards" class="submenu-item">Issued Cards</a>
                <a href="card_applications" class="submenu-item">Applications</a>    
                <a href="card_transactions" class="submenu-item">Card Transactions</a>
            </div>
            
            <!-- Loans Section -->
            <a href="#loansCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-hand-holding-usd"></i> Loans Management
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>

            <div class="submenu collapse" id="loansCollapse">
                <a href="loans" class="submenu-item">Loans</a>
            </div>
            
            <!-- Deposits & Withdrawals -->
            <a href="#depositsCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-money-bill-transfer"></i> Deposits & Withdrawals
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="depositsCollapse">
                <a href="deposits" class="submenu-item">Deposits</a>
                <a href="withdrawals" class="submenu-item">Withdrawals</a>
            </div>
            
                        <!-- Deposits & Withdrawals -->
            <a href="#depositsCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-money-bill-transfer"></i> Currency Configuration
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="depositsCollapse">

                 <a href="exchange_rates" class="submenu-item">Exchange Rate</a>
                 <a href="bank_details" class="submenu-item">Bank Details Connection</a>
                 <a href="wallet_address" class="submenu-item">Wallet Address Connection</a>
                 
            </div>
            
            <!-- Referrals Section -->
            <a href="#referralsCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-user-friends"></i> Referrals
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="referralsCollapse">
                <a href="referrals.php" class="submenu-item">Referrals</a>
            </div>
            
            <!-- Support Section -->
            <a href="#supportCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-headset"></i> Support
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="supportCollapse">
                <a href="support_contacts" class="submenu-item">Contact Info</a>
            </div>
         
            <!-- Admin Management -->
            <a href="#adminCollapse" class="menu-item" data-bs-toggle="collapse" aria-expanded="false">
                <i class="fas fa-user-shield"></i> Admin Management
                <i class="fas fa-chevron-down ms-auto"></i>
            </a>
            <div class="submenu collapse" id="adminCollapse">
                <a href="admin_users" class="submenu-item">Admin Users</a>
         
            </div>
            
        

            <br><br><br>
            <!-- Logout -->
            <span class="menu-item text-danger mt-4"></span>

        </div>
    </div>