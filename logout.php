<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth->logout();

// Redirect to home page
header('Location: index.php');
exit();
?>