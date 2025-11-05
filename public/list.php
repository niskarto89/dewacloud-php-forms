<?php
require_once __DIR__ . '/../inc/db.php';
$forms = q("SELECT * FROM forms ORDER BY created_at DESC")->fetchAll();
?><!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Daftar Form Publik</title></head><body>
<div class="container">
  <div class="card">
    <h2>Daftar Form Publik</h2>
    <table class="table">
      <thead><tr><th>Judul</th><th>Status</th><th>Kuota</th><th>Deskripsi</th><th>Link</th></tr></thead>
      <tbody>
      <?php foreach($forms as $f): ?>
        <?php $now=date('Y-m-d H:i:s'); $open=true; if($f['open_at'] && $now<$f['open_at']) $open=false; if($f['close_at'] && $now>$f['close_at']) $open=false; ?>
        <tr>
          <td><span class="badge" style="background:<?= htmlspecialchars($f['theme_color']?:'#EEF2FF') ?>33;color:#111"><?=htmlspecialchars($f['title'])?></span></td>
<td><span class="badge" style="background:<?= $open?'#DCFCE7':'#FEE2E2' ?>;color:<?= $open?'#14532D':'#7F1D1D' ?>"><?= $open?'Aktif':'Nonaktif' ?></span><br><span class="small"><?= htmlspecialchars($f['open_at']?:'-') ?> → <?= htmlspecialchars($f['close_at']?:'-') ?></span></td>
          <?php $cnt = q("SELECT COUNT(*) c FROM responses WHERE form_id=?", [$f['id']])->fetch(); ?>
<td class="small"><?php if($f['max_responses']): ?><?= (int)$cnt['c'] ?> / <?= (int)$f['max_responses'] ?><?php else: ?>-<?php endif; ?></td>
<td class="small"><?=nl2br(htmlspecialchars($f['description']))?></td>
          <td><a class="btn small" href="/public/index.php?f=<?=urlencode($f['slug'])?>">Isi Form</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
