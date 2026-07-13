<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = $auth->getCurrentUser();

// Redirect based on user type
switch ($user['user_type']) {
    case 'admin':
        header('Location: admin/dashboard.php');
        break;
    case 'instructor':
        header('Location: instructor/dashboard.php');
        break;
    case 'organization':
        header('Location: organization/dashboard.php');
        break;
    default:
        header('Location: student/dashboard.php');
}
exit();
?>