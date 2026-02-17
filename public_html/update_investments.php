<?php
require_once 'config/database.php';

$conn = getConnection();

// 1. Activate pending investments that have reached their start date
$activate_query = "
    UPDATE investments 
    SET status = 'active'
    WHERE status = 'pending' 
    AND start_date <= CURDATE()
";
$conn->query($activate_query);
$activated = $conn->affected_rows;
echo "[" . date('Y-m-d H:i:s') . "] Activated $activated pending investments.\n";

// 2. Update days_completed and status for active investments
$update_query = "
    UPDATE investments 
    SET days_completed = LEAST(duration_days, DATEDIFF(CURDATE(), start_date)),
        status = CASE 
            WHEN DATEDIFF(CURDATE(), start_date) >= duration_days THEN 'completed'
            ELSE 'active'
        END
    WHERE status = 'active' 
    AND start_date <= CURDATE()
";
if ($conn->query($update_query)) {
    $updated = $conn->affected_rows;
    echo "Updated $updated active investments.\n";
} else {
    echo "Error updating investments: " . $conn->error . "\n";
}

$conn->close();
?>