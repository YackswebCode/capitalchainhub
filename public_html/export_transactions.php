<?php
require_once 'includes/auth_check.php';
requireAuth();

$user = getUserInfo();

// Get filter parameters
$type = $_GET['type'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$format = $_GET['format'] ?? 'csv';

// Get transactions from database
require_once 'config/database.php';
$conn = getConnection();

// Build query (same as transactions.php)
$query = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$user['id']];
$param_types = "i";

// Add type filter
if ($type != 'all') {
    $query .= " AND type = ?";
    $params[] = $type;
    $param_types .= "s";
}

// Add status filter
if ($status != 'all') {
    $query .= " AND status = ?";
    $params[] = $status;
    $param_types .= "s";
}

// Add date range filter
if ($date_from) {
    $query .= " AND DATE(created_at) >= ?";
    $params[] = $date_from;
    $param_types .= "s";
}

if ($date_to) {
    $query .= " AND DATE(created_at) <= ?";
    $params[] = $date_to;
    $param_types .= "s";
}

// Add search filter
if ($search) {
    $query .= " AND (reference_id LIKE ? OR description LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= "ss";
}

// Add ordering
$query .= " ORDER BY created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);

if ($params) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$transactions = [];

while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

$stmt->close();
$conn->close();

if ($format == 'csv') {
    // Export as CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=transactions_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Add headers
    fputcsv($output, ['ID', 'Date', 'Type', 'Description', 'Amount', 'Balance After', 'Status', 'Reference ID']);
    
    // Add data
    foreach ($transactions as $transaction) {
        $row = [
            $transaction['id'],
            date('Y-m-d H:i:s', strtotime($transaction['created_at'])),
            ucfirst($transaction['type']),
            $transaction['description'],
            $transaction['amount'],
            $transaction['balance_after'],
            ucfirst($transaction['status']),
            $transaction['reference_id']
        ];
        fputcsv($output, $row);
    }
    
    fclose($output);
} elseif ($format == 'pdf') {
    // Export as PDF (simple HTML version, for real PDF use a library like TCPDF)
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename=transactions_' . date('Y-m-d') . '.html');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Transactions Report - <?php echo date('Y-m-d'); ?></title>
        <style>
            body { font-family: Arial, sans-serif; }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { color: #333; }
            .info { margin-bottom: 20px; }
            .info p { margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .positive { color: green; }
            .negative { color: red; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Transactions Report</h1>
            <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
        
        <div class="info">
            <p><strong>User ID:</strong> <?php echo $user['id']; ?></p>
            <p><strong>User Name:</strong> <?php echo htmlspecialchars($user['username'] ?? $user['email']); ?></p>
            <p><strong>Total Transactions:</strong> <?php echo count($transactions); ?></p>
            <?php if ($type != 'all'): ?><p><strong>Type Filter:</strong> <?php echo $type; ?></p><?php endif; ?>
            <?php if ($status != 'all'): ?><p><strong>Status Filter:</strong> <?php echo $status; ?></p><?php endif; ?>
            <?php if ($date_from || $date_to): ?><p><strong>Date Range:</strong> <?php echo $date_from; ?> to <?php echo $date_to; ?></p><?php endif; ?>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Balance After</th>
                    <th>Status</th>
                    <th>Reference</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?php echo $transaction['id']; ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>
                        <td><?php echo ucfirst($transaction['type']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                        <td class="<?php echo in_array($transaction['type'], ['withdrawal', 'investment']) ? 'negative' : 'positive'; ?>">
                            <?php echo in_array($transaction['type'], ['deposit', 'profit', 'bonus']) ? '+' : '-'; ?>
                            $<?php echo number_format($transaction['amount'], 2); ?>
                        </td>
                        <td>$<?php echo number_format($transaction['balance_after'], 2); ?></td>
                        <td><?php echo ucfirst($transaction['status']); ?></td>
                        <td><?php echo $transaction['reference_id']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>This report was generated by CapitalChainHub transaction system.</p>
            <p>For any questions, please contact support.</p>
        </div>
    </body>
    </html>
    <?php
} else {
    die('Invalid format specified');
}
?>