<?php
session_start();

// Destroy session
session_unset();
session_destroy();

// Clear remember me cookies
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
}
if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time() - 3600, '/', '', true, true);
}

// Redirect to login page
header('Location: ../login?logout=1');
exit();
?>