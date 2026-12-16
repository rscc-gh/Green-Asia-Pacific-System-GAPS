<?php
session_start();

// Clear all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to visitor home page
header("Location: /RWDD2507/public/index.php");
exit;
