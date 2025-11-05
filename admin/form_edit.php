<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$form = q("SELECT * FROM forms WHERE id=?", [$id])->fetch();
if(!$form){ die('Form tidak ditemukan'); }
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$id])->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $open_at = $_POST['open_at'] ? date('Y-m-d H:i:s', strtotime($_POST['open_at'])) : null;
  $close_at = $_POST['close_at'] ? date('Y-m-d H:i:s', strtotime($_POST['close_at'])) : null;
  $theme_color = trim($_POST['theme_color'] ?? ''); if ($theme_color==='') $theme_color=null;
$max_responses = isset($_POST['max_responses']) && $_POST['max_responses']!=='' ? (int)$_POST['max_responses'] : null;
$theme_preset = trim($_POST['theme_preset'] ?? 'custom');
$timezone_str = trim($_POST['timezone_str'] ?? 'Asia/Jakarta');
  check_csrf();
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $slug = trim($_POST['slug'] ?? '');
  if(!$title || !$slug){ die('Judul dan slug wajib.'); }
  q("UPDATE forms SET title=?, description=?, slug=?, open_at=?, close_at=?, theme_color=?, max_responses=?, theme_preset=?, timezone_str=? WHERE id=?", [$title,$description,$slug,$open_at,$close_at,$theme_color,$max_responses,$theme_preset,$timezone_str,$id]);

  // Update fields basic (label, required, position) — simple inline editor
  foreach($fields as $f){
    $fid = $f['id'];
    $label = trim($_POST['label_'.$fid] ?? $f['label']);
    $required = isset($_POST['req_'.$fid]) ? 1 : 0;
    q("UPDATE form_fields SET label=?, required=? WHERE id=?", [$label,$required,$fid]);
  }
  header("Location: /admin/dashboard.php"); exit;
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Edit Form</title></head><body>
<div class="container">
  <a href="/admin/dashboard.php" class="small">← Kembali</a>
  <div class="card">
    <h2>Edit Form</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <label>Judul</label>
      <input type="text" name="title" value="<?=htmlspecialchars($form['title'])?>" required>
      <label>Deskripsi</label>
      <textarea name="description" rows="3"><?=htmlspecialchars($form['description'])?></textarea>
      <label>Slug</label>
      <input type="text" name="slug" value="<?=htmlspecialchars($form['slug'])?>" required pattern="[a-z0-9-]+">
<?php $presets = ['custom'=>null,'emerald'=>'#10B981','indigo'=>'#6366F1','amber'=>'#F59E0B','rose'=>'#F43F5E']; ?>
<div class="field-row">
  <div>
    <label>Waktu Buka</label>
    <?php $open_v = $form['open_at'] ? date("Y-m-d\TH:i", strtotime($form['open_at'])) : ""; ?>
    <input type="datetime-local" name="open_at" value="<?=$open_v?>">
  </div>
  <div>
    <label>Waktu Tutup</label>
    <?php $close_v = $form['close_at'] ? date("Y-m-d\TH:i", strtotime($form['close_at'])) : ""; ?>
    <input type="datetime-local" name="close_at" value="<?=$close_v?>">
  </div>
  <div>
    <label>Tema warna (hex)</label>
    <input type="text" name="theme_color" value="<?=htmlspecialchars($form['theme_color'] ?? '')?>">
  </div>
  <div>
    <label>Kuota Respon</label>
    <input type="number" name="max_responses" min="1" value="<?= htmlspecialchars($form['max_responses'] ?? '') ?>">
  </div>
  <div>
    <label>Tema preset</label>
    <?php $cur = $form['theme_preset'] ?? 'custom'; ?>
    <select name="theme_preset" id="theme_preset" onchange="applyPreset()">
      <?php foreach($presets as $k=>$v): ?>
      <option value="<?=$k?>" <?=$cur==$k?'selected':''?>><?=ucfirst($k)?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label>Preview Tema</label>
    <div id="theme_preview" style="height:42px;border-radius:10px;border:1px solid #e5e7eb;"></div>
  </div>
  <div>
    <label>Zona waktu (IANA)</label>
    <input type="text" name="timezone_str" value="<?= htmlspecialchars($form['timezone_str'] ?? 'Asia/Jakarta') ?>">
  </div>
</div>
<script>
function applyPreset(){
  var preset=document.getElementById("theme_preset").value;
  var color=document.querySelector("input[name=theme_color]").value;
  var map={emerald:"#10B981",indigo:"#6366F1",amber:"#F59E0B",rose:"#F43F5E"};
  if(preset!=="custom"){ color=map[preset]; document.querySelector("input[name=theme_color]").value=color; }
  document.getElementById("theme_preview").style.background=color||"#2563eb";
}
document.addEventListener("DOMContentLoaded",applyPreset);
</script>

      <hr class="sep">
      <h3>Field</h3>
      <?php foreach($fields as $fld): ?>
        <div class="card">
          <div class="small">Tipe: <strong><?=htmlspecialchars($fld['field_type'])?></strong> • Pattern: <code><?=htmlspecialchars($fld['pattern']??'')?></code> • Num[min,max]: <code><?=htmlspecialchars(($fld['min_value']!==null?$fld['min_value']:'-').','.( $fld['max_value']!==null?$fld['max_value']:'-'))?></code> • Len[min,max]: <code><?=htmlspecialchars(($fld['min_length']!==null?$fld['min_length']:'-').','.( $fld['max_length']!==null?$fld['max_length']:'-'))?></code> • Unique/email: <strong><?= $fld['unique_per_email']?'Ya':'Tidak' ?></strong></div>
          <label>Label</label>
          <input type="text" name="label_<?=$fld['id']?>" value="<?=htmlspecialchars($fld['label'])?>">
          <label><input type="checkbox" name="req_<?=$fld['id']?>" <?=$fld['required']?'checked':''?>> Required</label>
        </div>
      <?php endforeach; ?>
      <div style="margin-top:12px"><button class="btn" type="submit">Simpan</button></div>
    </form>
  </div>
</div>
</body></html>
