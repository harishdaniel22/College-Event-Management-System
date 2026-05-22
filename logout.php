<?php
/**
 * College Event Management System (CEMS)
 * Authentication Session Destroyer
 */
session_start();

// Unset all session variables
$_SESSION = array();

// If it's desired to kill the session cookie as well
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect back to home search
header("Location: index.php");
exit;
?>
