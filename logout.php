
<?php
session_start();

// Clear all session data
$_SESSION = [];

// Destroy the login session
session_destroy();

// Return the user to the login page
header("Location: login.php");
exit;
