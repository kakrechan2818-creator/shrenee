<?php
// Application logic.
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
$_SESSION = array();

// Application logic.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Application logic.
session_destroy();

// Application logic.
    header("Location: login.php?message=" . urlencode("You have logged out successfully."));
exit();
?>
