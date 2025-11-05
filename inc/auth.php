<?php
// inc/auth.php
session_start();
function is_logged_in(){ return isset($_SESSION['admin_id']); }
function require_login(){
  if(!is_logged_in()){ header('Location: /admin/login.php'); exit; }
}
function csrf_token(){
  if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
  return $_SESSION['csrf'];
}
function check_csrf(){
  if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
    http_response_code(400); die('Invalid CSRF');
  }
}
?>
