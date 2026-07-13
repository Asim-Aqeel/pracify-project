<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'pracify');

// Site Configuration
define('SITE_NAME', 'Pracify');
define('SITE_URL', 'http://localhost/pracifyyy');
define('SITE_EMAIL', 'info@pracify.pk');

// Path Configuration
define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/');
define('CERTIFICATE_PATH', UPLOAD_PATH . 'certificates/');
define('PROFILE_PIC_PATH', UPLOAD_PATH . 'profile-pictures/');
define('COURSE_THUMB_PATH', UPLOAD_PATH . 'course-thumbnails/');

// Payment Configuration
define('CURRENCY', 'PKR');
define('INSTRUCTOR_COMMISSION', 80); // 80%
define('REFERRAL_BONUS', 500); // PKR
define('MIN_WITHDRAWAL', 1000); // PKR

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Karachi');

// Create directories if they don't exist
$directories = [UPLOAD_PATH, CERTIFICATE_PATH, PROFILE_PIC_PATH, COURSE_THUMB_PATH];
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
?>