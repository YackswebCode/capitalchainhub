<?php
// Check if directory exists and is writable
$uploadDir = '../uploads/receipts/';
if (!is_dir($uploadDir)) {
    echo json_encode(['success' => false, 'message' => 'Upload directory does not exist']);
    return;
}
if (!is_writable($uploadDir)) {
    echo json_encode(['success' => false, 'message' => 'Upload directory is not writable']);
    return;
}

$uploadPath = $uploadDir . $filename;

// Check for upload errors
if ($_FILES['receipt']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
        UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
    ];
    $errorCode = $_FILES['receipt']['error'];
    $errorMessage = $errorMessages[$errorCode] ?? 'Unknown upload error';
    echo json_encode(['success' => false, 'message' => 'Upload error: ' . $errorMessage]);
    return;
}

if (!move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
    return;
}