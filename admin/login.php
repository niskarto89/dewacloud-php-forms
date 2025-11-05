<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $email = trim($_POST['email'] ?? '');
  $pass = $_POST['password'] ?? '';
  $user = q("SELECT * FROM users WHERE email=?", [$email])->fetch();
  if ($user && password_verify($pass, $user['password_hash'])) {
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_email'] = $user['email'];
    header('Location: /admin/dashboard.php'); exit;
  } else {
    $error = "Email atau password salah.";
  }
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Admin Login</title></head><body>
<div class="container">
  <div class="card" style="max-width:480px;margin:40px auto;">
    <h2>Admin Login</h2>
    <?php if (!empty($error)): ?><p class="small" style="color:#b91c1c;"><?=htmlspecialchars($error)?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <label>Email</label>
      <input type="email" name="email" required placeholder="admin@example.com">
      <label>Password</label>
      <input type="password" name="password" required>
      <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
        <button class="btn" type="submit">Masuk</button>
        <a class="btn secondary" href="/">Ke Halaman Publik</a>
      </div>
      <p class="small">Default: admin@example.com / admin123 — ganti segera.</p>
    </form>
  </div>
</div>
</body></html>
