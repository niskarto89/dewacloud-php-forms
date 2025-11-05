<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();

$forms = q("SELECT f.*, (SELECT COUNT(*) FROM responses r WHERE r.form_id=f.id) as total_responses FROM forms f ORDER BY f.created_at DESC")->fetchAll();
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Dashboard</title></head><body>
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;margin:12px 0">
    <h2>Dashboard</h2>
    <div>
      <a class="btn" href="/admin/form_new.php">Buat Form</a>
      <a class="btn secondary" href="/admin/logout.php">Logout</a>
    </div>
  </div>
  <div class="card">
    <table class="table">
      <thead><tr><th>Judul</th><th>Status</th><th>Slug</th><th>Respon</th><th>Kuota</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach($forms as $f): ?>
          <?php $now=date('Y-m-d H:i:s'); $open=true; if($f['open_at'] && $now<$f['open_at']) $open=false; if($f['close_at'] && $now>$f['close_at']) $open=false; ?>
          <tr>
            <td><?=htmlspecialchars($f['title'])?></td>
            <td><span class="badge" style="background:<?= $open?'#DCFCE7':'#FEE2E2' ?>;color:<?= $open?'#14532D':'#7F1D1D' ?>;"><?= $open?'Aktif':'Nonaktif' ?></span></td>
            <td><code><?=htmlspecialchars($f['slug'])?></code><br><span class="small">Link publik: /public/index.php?f=<?=urlencode($f['slug'])?></span><br><span class="small">TZ: <?= htmlspecialchars($f['timezone_str'] ?: 'Asia/Jakarta') ?></span></td>
            <td><span class="badge"><?= (int)$f['total_responses'] ?></span> <?php if($f['notified_quota']): ?><span class="small" style="color:#065f46">(quota notified)</span><?php endif; ?></td>
            <td><?php if($f['max_responses']): ?><span class="small"><?= (int)$f['total_responses'] ?> / <?= (int)$f['max_responses'] ?></span><?php else: ?><span class="small">-</span><?php endif; ?></td>
            <td>
              <a class="btn small" href="/admin/responses.php?id=<?=$f['id']?>">Lihat Respon</a>
              <a class="btn small secondary" href="/admin/form_edit.php?id=<?=$f['id']?>">Edit</a> <a class="btn small" href="/admin/form_duplicate.php?id=<?=$f['id']?>">Duplicate</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
