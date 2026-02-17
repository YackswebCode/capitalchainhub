<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id'])) {
    echo '<div class="alert alert-danger">Access denied!</div>';
    exit();
}

$conn = getConnection();
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    echo '<div class="alert alert-danger">Invalid user ID!</div>';
    exit();
}

// Get user details
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

// Get KYC details
$kyc_stmt = $conn->prepare("SELECT * FROM user_kyc WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 1");
$kyc_stmt->bind_param("i", $user_id);
$kyc_stmt->execute();
$kyc_result = $kyc_stmt->get_result();
$kyc = $kyc_result->fetch_assoc();
$kyc_stmt->close();

if (!$kyc) {
    echo '<div class="alert alert-info">No KYC submission found for this user.</div>';
    exit();
}

// Get document type display name
$document_types = [
    'passport' => 'Passport',
    'national_id' => 'National ID',
    'driver_license' => 'Driver License',
    'residence_permit' => 'Residence Permit'
];

// Get gender display name
$genders = [
    'male' => 'Male',
    'female' => 'Female',
    'other' => 'Other'
];

// Get source of funds display name
$fund_sources = [
    'employment' => 'Employment',
    'business' => 'Business',
    'investments' => 'Investments',
    'inheritance' => 'Inheritance',
    'other' => 'Other'
];
?>

<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info mb-4">
            <i class="fas fa-user me-2"></i>
            <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong> | 
            Email: <?php echo htmlspecialchars($user['email']); ?> | 
            Phone: <?php echo htmlspecialchars($user['phone']); ?>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <h6 class="mb-3">Personal Information</h6>
        <div class="mb-3">
            <label class="form-label text-muted">Document Type</label>
            <div class="form-control bg-dark"><?php echo $document_types[$kyc['document_type']] ?? 'Not specified'; ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Document Number</label>
            <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['document_number'] ?? 'Not provided'); ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Date of Birth</label>
            <div class="form-control bg-dark"><?php echo $kyc['date_of_birth'] ? date('F j, Y', strtotime($kyc['date_of_birth'])) : 'Not provided'; ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Gender</label>
            <div class="form-control bg-dark"><?php echo $genders[$kyc['gender']] ?? 'Not specified'; ?></div>
        </div>
    </div>
    
    <div class="col-md-6">
        <h6 class="mb-3">Financial Information</h6>
        <div class="mb-3">
            <label class="form-label text-muted">Occupation</label>
            <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['occupation'] ?? 'Not provided'); ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Annual Income</label>
            <div class="form-control bg-dark"><?php echo $kyc['annual_income'] ? '$' . number_format($kyc['annual_income'], 2) : 'Not provided'; ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Source of Funds</label>
            <div class="form-control bg-dark"><?php echo $fund_sources[$kyc['source_of_funds']] ?? 'Not specified'; ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted">Document Country</label>
            <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['document_country'] ?? 'Not provided'); ?></div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <h6 class="mb-3">Address Information</h6>
        <div class="mb-3">
            <label class="form-label text-muted">Address</label>
            <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['address_line1'] ?? 'Not provided'); ?></div>
            <?php if (!empty($kyc['address_line2'])): ?>
                <div class="form-control bg-dark mt-2"><?php echo htmlspecialchars($kyc['address_line2']); ?></div>
            <?php endif; ?>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">City</label>
                <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['city'] ?? 'Not provided'); ?></div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">State/Province</label>
                <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['state'] ?? 'Not provided'); ?></div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">Postal Code</label>
                <div class="form-control bg-dark"><?php echo htmlspecialchars($kyc['postal_code'] ?? 'Not provided'); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <h6 class="mb-3">Submitted Documents</h6>
        <div class="row">
            <?php if (!empty($kyc['document_front_image'])): ?>
            <div class="col-md-3 mb-3">
                <label class="form-label text-muted d-block">Document Front</label>
                <img src="../uploads/kyc/<?php echo htmlspecialchars($kyc['document_front_image']); ?>" 
                     class="kyc-image-preview" 
                     onclick="previewImage('../uploads/kyc/<?php echo htmlspecialchars($kyc['document_front_image']); ?>', 'Document Front')"
                     alt="Document Front">
            </div>
            <?php endif; ?>
            
            <?php if (!empty($kyc['document_back_image'])): ?>
            <div class="col-md-3 mb-3">
                <label class="form-label text-muted d-block">Document Back</label>
                <img src="../uploads/kyc/<?php echo htmlspecialchars($kyc['document_back_image']); ?>" 
                     class="kyc-image-preview" 
                     onclick="previewImage('../uploads/kyc/<?php echo htmlspecialchars($kyc['document_back_image']); ?>', 'Document Back')"
                     alt="Document Back">
            </div>
            <?php endif; ?>
            
            <?php if (!empty($kyc['selfie_image'])): ?>
            <div class="col-md-3 mb-3">
                <label class="form-label text-muted d-block">Selfie</label>
                <img src="../uploads/kyc/<?php echo htmlspecialchars($kyc['selfie_image']); ?>" 
                     class="kyc-image-preview" 
                     onclick="previewImage('../uploads/kyc/<?php echo htmlspecialchars($kyc['selfie_image']); ?>', 'Selfie')"
                     alt="Selfie">
            </div>
            <?php endif; ?>
            
            <?php if (!empty($kyc['proof_of_address_image'])): ?>
            <div class="col-md-3 mb-3">
                <label class="form-label text-muted d-block">Proof of Address</label>
                <img src="../uploads/kyc/<?php echo htmlspecialchars($kyc['proof_of_address_image']); ?>" 
                     class="kyc-image-preview" 
                     onclick="previewImage('../uploads/kyc/<?php echo htmlspecialchars($kyc['proof_of_address_image']); ?>', 'Proof of Address')"
                     alt="Proof of Address">
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <h6 class="mb-3">Submission Details</h6>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">Submitted At</label>
                <div class="form-control bg-dark"><?php echo $kyc['submitted_at'] ? date('F j, Y, g:i a', strtotime($kyc['submitted_at'])) : 'Not submitted'; ?></div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">Current Status</label>
                <div class="form-control bg-dark">
                    <span class="badge kyc-badge-<?php echo str_replace('_', '-', $kyc['kyc_status']); ?>">
                        <?php echo ucfirst($kyc['kyc_status']); ?>
                    </span>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label text-muted">Last Reviewed</label>
                <div class="form-control bg-dark"><?php echo $kyc['reviewed_at'] ? date('F j, Y, g:i a', strtotime($kyc['reviewed_at'])) : 'Not reviewed yet'; ?></div>
            </div>
        </div>
        
        <?php if (!empty($kyc['rejection_reason'])): ?>
        <div class="mb-3">
            <label class="form-label text-muted">Rejection/Update Reason</label>
            <div class="form-control bg-dark"><?php echo nl2br(htmlspecialchars($kyc['rejection_reason'])); ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h6 class="mb-3">Take Action</h6>
        <form method="POST" action="users.php" id="kycActionForm">
            <input type="hidden" name="kyc_id" value="<?php echo $kyc['id']; ?>">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            
            <div class="mb-3">
                <label class="form-label">Comments (Optional)</label>
                <textarea class="form-control" name="rejection_reason" rows="3" placeholder="Enter comments for approval/rejection..."></textarea>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" name="kyc_action" value="approve" class="btn btn-success flex-fill">
                    <i class="fas fa-check me-2"></i> Approve KYC
                </button>
                <button type="submit" name="kyc_action" value="reject" class="btn btn-danger flex-fill">
                    <i class="fas fa-times me-2"></i> Reject KYC
                </button>
                <button type="submit" name="kyc_action" value="request_update" class="btn btn-warning flex-fill">
                    <i class="fas fa-edit me-2"></i> Request Update
                </button>
            </div>
        </form>
    </div>
</div>