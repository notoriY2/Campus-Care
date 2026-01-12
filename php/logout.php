<?php
session_start(); // Start the session

// Check if staff_id or student_id is set and destroy their sessions
if (isset($_SESSION['staff_id']) || isset($_SESSION['student_id'])) {
    // Unset all session variables
    session_unset();
    
    // Destroy the session
    session_destroy();

    // Optionally, clear the session cookie if needed
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Redirect to the login page
    header("Location: ../index.php");
    exit();
} else {
    // If no staff_id or student_id exists, just redirect to login
    header("Location: ../index.php");
    exit();
}
?>