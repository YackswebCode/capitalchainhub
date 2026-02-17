<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// Get transaction ID
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($transaction_id <= 0) {
    echo '<div class="alert alert-danger">Invalid transaction ID</div>';
    exit();
}

// Get database connection
$conn = getConnection();

// Get transaction details with user information
$query = "SELECT t.*, 
          u.first_name, u.last_name, u.email, u.username, u.phone, 
          DATE(t.created_at) as transaction_date,
          TIME(t.created_at) as transaction_time,
          CONCAT(u.first_name, ' ', u.last_name) as full_name
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE t.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $transaction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo '<div class="alert alert-danger">Transaction not found</div>';
    exit();
}

$transaction = $result->fetch_assoc();

// Determine amount color and sign
$amount_color = '';
$amount_sign = '';
switch($transaction['type']) {
    case 'deposit':
    case 'profit':
    case 'bonus':
        $amount_color = 'text-success';
        $amount_sign = '+';
        break;
    case 'withdrawal':
    case 'investment':
        $amount_color = 'text-danger';
        $amount_sign = '-';
        break;
    default:
        $amount_color = 'text-primary';
        $amount_sign = '';
}

// Determine status badge class
$status_class = '';
switch($transaction['status']) {
    case 'completed':
        $status_class = 'badge-success';
        break;
    case 'pending':
        $status_class = 'badge-warning';
        break;
    case 'failed':
        $status_class = 'badge-danger';
        break;
    case 'rejected':
        $status_class = 'badge-secondary';
        break;
}

// Determine type badge class
$type_class = 'badge-' . $transaction['type'];
$type_icon = '';
switch($transaction['type']) {
    case 'deposit':
        $type_icon = 'fa-download';
        break;
    case 'withdrawal':
        $type_icon = 'fa-upload';
        break;
    case 'investment':
        $type_icon = 'fa-chart-line';
        break;
    case 'profit':
        $type_icon = 'fa-coins';
        break;
    case 'bonus':
        $type_icon = 'fa-gift';
        break;
    case 'transfer':
        $type_icon = 'fa-exchange-alt';
        break;
}
?>

<div class="transaction-details">
    <div class="row">
        <div class="col-md-6">
            <h6 class="text-muted mb-3">Transaction Information</h6>
            <div class="mb-3">
                <label class="form-label small text-muted">Reference ID</label>
                <div class="fw-bold reference-id"><?php echo htmlspecialchars($transaction['reference_id']); ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Transaction Type</label>
                <div>
                    <span class="badge <?php echo $type_class; ?>">
                        <i class="fas <?php echo $type_icon; ?> me-1"></i>
                        <?php echo ucfirst($transaction['type']); ?>
                    </span>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Status</label>
                <div>
                    <span class="badge <?php echo $status_class; ?>">
                        <?php echo ucfirst($transaction['status']); ?>
                    </span>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Amount</label>
                <div class="h4 <?php echo $amount_color; ?>">
                    <?php echo $amount_sign; ?>$<?php echo number_format($transaction['amount'], 2); ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Balance After Transaction</label>
                <div class="h5">$<?php echo number_format($transaction['balance_after'], 2); ?></div>
            </div>
        </div>
        
        <div class="col-md-6">
            <h6 class="text-muted mb-3">Date & Time</h6>
            <div class="mb-3">
                <label class="form-label small text-muted">Date</label>
                <div class="fw-bold"><?php echo date('F d, Y', strtotime($transaction['created_at'])); ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Time</label>
                <div class="fw-bold"><?php echo date('h:i A', strtotime($transaction['created_at'])); ?></div>
            </div>
            
            <?php if (!empty($transaction['description'])): ?>
            <h6 class="text-muted mb-3 mt-4">Description</h6>
            <div class="mb-3">
                <div class="bg-dark p-3 rounded">
                    <?php echo htmlspecialchars($transaction['description']); ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($transaction['user_id'] && !empty($transaction['full_name'])): ?>
    <hr class="my-4">
    <h6 class="text-muted mb-3">User Information</h6>
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label small text-muted">Full Name</label>
                <div class="fw-bold"><?php echo htmlspecialchars($transaction['full_name']); ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Email</label>
                <div class="fw-bold"><?php echo htmlspecialchars($transaction['email']); ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <?php if (!empty($transaction['username'])): ?>
            <div class="mb-3">
                <label class="form-label small text-muted">Username</label>
                <div class="fw-bold"><?php echo htmlspecialchars($transaction['username']); ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($transaction['phone'])): ?>
            <div class="mb-3">
                <label class="form-label small text-muted">Phone</label>
                <div class="fw-bold"><?php echo htmlspecialchars($transaction['phone']); ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <hr class="my-4">
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2"></i>
        User account associated with this transaction may have been deleted.
    </div>
    <?php endif; ?>
</div>

<?php
$stmt->close();
$conn->close();
?>