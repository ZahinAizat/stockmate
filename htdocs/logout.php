<?php
// logout.php — Logs the user out and redirects to top page

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
session_unset();         // Clear all session variables
session_destroy();       // Destroy the session itself

header('Location: top_page.php');
exit;
