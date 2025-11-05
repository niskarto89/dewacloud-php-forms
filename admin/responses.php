<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
$form_id = (int)($_GET['id'] ?? 0);
$form = q("SELECT * FROM forms WHERE id=?", [$form_id])->fetch();
if(!$form){ die('Form tidak ditemukan'); }
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$form_id])->fetchAll();
$responses = q("SELECT * FROM responses WHERE form_id=? ORDER BY submitted_at DESC", [$form_id])->fetchAll();
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Respon — <?=htmlspecialchars($form['title'])?></title></head><body>
<div class="container">
  <a href="/admin/dashboard.php" class="small">← Kembali</a>
  <div class="card">
    <h2>Respon: <?=htmlspecialchars($form['title'])?></h2>
    <div style="display:flex;gap:8px;margin:8px 0">
      <a class="btn" href="/admin/export_csv.php?id=<?=$form_id?>">Export CSV</a> <a class="btn secondary" href="/admin/export_xlsx.php?id=<?=$form_id?>">Export XLSX</a>
      <a class="btn secondary" href="/public/index.php?f=<?=urlencode($form['slug'])?>" target="_blank">Buka Link Publik</a>
    </div>
    <table class="table">
      <thead>
        <tr>
          <th>Waktu</th>
          <?php foreach($fields as $fld): ?>
            <th><?=htmlspecialchars($fld['label'])?></th>
          <?php endforeach; ?>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($responses as $r): 
          $ans = q("SELECT * FROM response_details WHERE response_id=?", [$r['id']])->fetchAll();
          $map = [];
          foreach($ans as $a){ $map[$a['field_id']] = $a['answer']; }
        ?>
        <tr>
          <td><?=$r['submitted_at']?></td>
          <?php foreach($fields as $fld): ?>
            <td><?= htmlspecialchars($map[$fld['id']] ?? '') ?></td>
          <?php endforeach; ?>
          <td><?= htmlspecialchars($r['user_ip']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
