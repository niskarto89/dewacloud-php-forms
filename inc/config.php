<?php
// inc/config.php
// ====== EDIT THIS ======
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('BASE_URL', ''); // optional; e.g., 'https://yourdomain.com'

// Uploads
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads');
if (!file_exists(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0775, true); }
?>

<?php
// Email pengirim notifikasi (ubah ke domain-mu)
if (!defined('ADMIN_NOTIFY_FROM')) define('ADMIN_NOTIFY_FROM', 'no-reply@yourdomain.tld');
?>
