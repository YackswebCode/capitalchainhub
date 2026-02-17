<?php
session_start();

// Destroy session
session_unset();
session_destroy();


if (isset($_COOKIE['admin_id'])) {
    setcookie('admin_id', '', time() - 3600, '/', '', true, true);
}

// Redirect to login page
header('Location: index?logout=1');
exit();
?>