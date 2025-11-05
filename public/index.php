<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php'; // only for session + csrf

$slug = trim($_GET['f'] ?? '');
if (!$slug) { http_response_code(404); die('Form tidak ditemukan'); }
$form = q("SELECT * FROM forms WHERE slug=?", [$slug])->fetch();
if(!$form){ http_response_code(404); die('Form tidak ditemukan'); }
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$form['id']])->fetchAll();
$tz = new DateTimeZone($form['timezone_str'] ?: 'Asia/Jakarta');
$nowObj = new DateTime('now', $tz);
$now = $nowObj->format('Y-m-d H:i:s');
$is_open = true;
if ($form['open_at']) { $o = DateTime::createFromFormat('Y-m-d H:i:s', $form['open_at'], $tz); if($o && $nowObj < $o) $is_open=false; }
if ($form['close_at']) { $c = DateTime::createFromFormat('Y-m-d H:i:s', $form['close_at'], $tz); if($c && $nowObj > $c) $is_open=false; }
$cnt = q("SELECT COUNT(*) c FROM responses WHERE form_id=?", [$form['id']])->fetch();
if ($form['max_responses'] && (int)$cnt['c'] >= (int)$form['max_responses']) $is_open=false;

$_SESSION['captcha_a'] = $_SESSION['captcha_a'] ?? rand(1,9);
$_SESSION['captcha_b'] = $_SESSION['captcha_b'] ?? rand(1,9);


$success=false; $error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  // basic rate limit via session timestamp
  if(isset($_SESSION['last_submit']) && time() - $_SESSION['last_submit'] < 3){
    $error='Terlalu cepat, coba lagi.';
  } else {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
      $error='CSRF tidak valid.';
    } else {
      
      // Collect answers first for validation
      $answers = [];
      $email_value = null; $email_field_id = null;
      foreach($fields as $f){
        $fname = 'f_'.$f['id'];
        if ($f['field_type']==='file' && isset($_FILES[$fname]) && $_FILES[$fname]['error']===UPLOAD_ERR_OK){
          // file will be processed after validation
          $answers[$f['id']] = '__FILE__';
        } else {
          $raw = $_POST[$fname] ?? '';
          if (is_array($raw)) { $val = implode('; ', array_map('trim',$raw)); }
          else { $val = trim($raw); }
          $answers[$f['id']] = $val;
        }
        // Required check
        if ($f['required'] && ($answers[$f['id']] === '' || $answers[$f['id']] === null)){
          $error = 'Field wajib: '. $f['label']; break;
        }
        // Type-specific checks
        if (!$error){
          if ($f['field_type']==='number' && $answers[$f['id']]!==''){
            if (!is_numeric($answers[$f['id']])) { $error = 'Harus angka: '.$f['label']; break; }
            if ($f['min_value']!==null && $answers[$f['id']] < $f['min_value']) { $error = 'Terlalu kecil: '.$f['label']; break; }
            if ($f['max_value']!==null && $answers[$f['id']] > $f['max_value']) { $error = 'Terlalu besar: '.$f['label']; break; }
          }
          if (in_array($f['field_type'], ['text','textarea','email'])){
            $len = strlen($answers[$f['id']]);
            if ($f['min_length']!==null && $len < $f['min_length']) { $error = 'Terlalu pendek: '.$f['label']; break; }
            if ($f['max_length']!==null && $len > $f['max_length']) { $error = 'Terlalu panjang: '.$f['label']; break; }
            if ($f['field_type']==='email' && $answers[$f['id']]!==''){
              if (!filter_var($answers[$f['id']], FILTER_VALIDATE_EMAIL)) { $error='Email tidak valid.'; break; }
              $email_value = strtolower($answers[$f['id']]); $email_field_id = $f['id'];
            }
          }
          if ($f['pattern'] && $answers[$f['id']]!==''){
            $pat = '/'.str_replace('/', '\/', $f['pattern']).'/u';
            if (@preg_match($pat, '')!==false) {
              if (!preg_match($pat, $answers[$f['id']])) { $error = 'Format tidak sesuai: '.$f['label']; break; }
            }
          }
        }
      }
      // Captcha
      $cap = trim($_POST['captcha'] ?? '');
      $expect = (string)(($_SESSION['captcha_a'] ?? 0) + ($_SESSION['captcha_b'] ?? 0));
      if (!$error && $cap !== $expect) { $error = 'Captcha salah.'; }

      // Unique per email check
      if (!$error && $email_value && $email_field_id){
        $exist = q("SELECT rd.answer FROM responses r JOIN response_details rd ON rd.response_id=r.id WHERE r.form_id=? AND rd.field_id=? AND LOWER(rd.answer)=? LIMIT 1",
          [$form['id'], $email_field_id, $email_value])->fetch();
        // Check if any field in this form is marked unique_per_email
        $uniq = q("SELECT COUNT(*) c FROM form_fields WHERE form_id=? AND unique_per_email=1 AND field_type='email'", [$form['id']])->fetch();
        if ($uniq && (int)$uniq['c']>0 && $exist){ $error='Email ini sudah pernah mengisi form.'; }
      }
      if (!$error){
      // store response
      q("INSERT INTO responses (form_id, user_ip, submitted_at) VALUES (?,?,?)",
        [$form['id'], $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')]);
      $rid = db()->lastInsertId();
      foreach($fields as $f){
        $fname = 'f_'.$f['id'];
        $val='';
        if ($f['field_type']==='file' && isset($_FILES[$fname]) && $_FILES[$fname]['error']===UPLOAD_ERR_OK){
          $ext = pathinfo($_FILES[$fname]['name'], PATHINFO_EXTENSION);
          $base = uniqid('up_').'.'.preg_replace('/[^a-z0-9]/i','',$ext);
          $dest = UPLOAD_DIR . '/' . $base;
          move_uploaded_file($_FILES[$fname]['tmp_name'], $dest);
          $val = '/assets/uploads/' . $base;
        } else {
          $raw = $_POST[$fname] ?? '';
          if (is_array($raw)) { $val = implode('; ', array_map('trim',$raw)); }
          else { $val = trim($raw); }
        }
        q("INSERT INTO response_details (response_id, field_id, answer) VALUES (?,?,?)",
          [$rid, $f['id'], $val]);
      }
      $_SESSION['last_submit'] = time();
      $success=true; $_SESSION['captcha_a']=rand(1,9); $_SESSION['captcha_b']=rand(1,9);
// Quota notification
$cntNow = q("SELECT COUNT(*) c FROM responses WHERE form_id=?", [$form['id']])->fetch();
if ($form['max_responses'] && (int)$cntNow['c'] >= (int)$form['max_responses']){
  $formRow = q("SELECT f.*, u.email AS owner_email FROM forms f LEFT JOIN users u ON u.id=f.created_by WHERE f.id=?", [$form['id']])->fetch();
  if ($formRow && (int)$formRow['notified_quota']===0){
    $to = $formRow['owner_email'] ?: 'admin@example.com';
    $subj = '[Forms] Kuota Tercapai: ' . $formRow['title'];
    $msg = "Halo,\n\nForm Anda ('" . $formRow['title'] . "') telah mencapai kuota (".(int)$cntNow['c']."/".(int)$formRow['max_responses'].").\nLink: " . (BASE_URL?BASE_URL:'') . "/admin/responses.php?id=".$form['id']."\n\n— Sistem";
    $hdr = 'From: '.ADMIN_NOTIFY_FROM . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
    @mail($to, $subj, $msg, $hdr);
    q("UPDATE forms SET notified_quota=1 WHERE id=?", [$form['id']]);
  }
}
    }
  }
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<?php $preset_map = ['emerald'=>'#10B981','indigo'=>'#6366F1','amber'=>'#F59E0B','rose'=>'#F43F5E']; $accent = $form['theme_color'] ?: ($preset_map[$form['theme_preset']] ?? '#2563eb'); ?>
<link rel="stylesheet" href="/assets/style.css">
<style>:root{ --accent: <?= htmlspecialchars($accent) ?>; }</style>
<title><?=htmlspecialchars($form['title'])?></title></head><body>
<div class="container">
  <div class="card">
    <h2><?=htmlspecialchars($form['title'])?></h2>
    <p class="small"><?=nl2br(htmlspecialchars($form['description']))?></p>
    <?php if(!$is_open): ?>
      <p><strong>Form ini tidak aktif.</strong><br><span class="small">Masa pengisian (<?= htmlspecialchars($form['timezone_str'] ?: 'Asia/Jakarta') ?>): <?= htmlspecialchars($form['open_at'] ?: '-') ?> s/d <?= htmlspecialchars($form['close_at'] ?: '-') ?><br>
<?php if($form['max_responses']): ?>Kuota: <?= (int)$cnt['c'] ?> / <?= (int)$form['max_responses'] ?><?php endif; ?></span></p>
    <?php elseif($success): ?>
      <p><strong>Terima kasih!</strong> Jawaban Anda telah dikirim.</p>
    <?php else: ?>
      <?php if($error): ?><p class="small" style="color:#b91c1c;"><?=htmlspecialchars($error)?></p><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
        <?php foreach($fields as $f): ?>
          <label>
            <?=htmlspecialchars($f['label'])?>
            <?php if($f['required']): ?><span class="small" style="color:#b45309"> *</span><?php endif; ?>
          </label>
          <?php if($f['field_type']==='text'): ?>
            <input type="text" name="f_<?=$f['id']?>" <?= $f['required']?'required':'' ?>>
          <?php elseif($f['field_type']==='number'): ?>
            <input type="number" name="f_<?=$f['id']?>" <?= $f['required']?'required':'' ?>>
          <?php elseif($f['field_type']==='textarea'): ?>
            <textarea name="f_<?=$f['id']?>" rows="3" <?= $f['required']?'required':'' ?>></textarea>
          <?php elseif(in_array($f['field_type'], ['radio','checkbox'])): 
            $opts = $f['options'] ? json_decode($f['options'], true) : [];
            if(!is_array($opts)) $opts=[];
            foreach($opts as $opt): $name = $f['field_type']==='checkbox' ? 'f_'.$f['id'].'[]' : 'f_'.$f['id']; ?>
              <div><label><input type="<?=$f['field_type']?>" name="<?=$name?>" value="<?=htmlspecialchars($opt)?>"> <?=htmlspecialchars($opt)?></label></div>
            <?php endforeach; ?>
          <?php elseif($f['field_type']==='date'): ?>
            <input type="date" name="f_<?=$f['id']?>" <?= $f['required']?'required':'' ?>>
          <?php elseif($f['field_type']==='file'): ?>
            <input type="file" name="f_<?=$f['id']?>" <?= $f['required']?'required':'' ?>>
          <?php endif; ?>
          <hr class="sep">
        <?php endforeach; ?>
        <label>Captcha: Berapa <?= (int)($_SESSION['captcha_a']) ?> + <?= (int)($_SESSION['captcha_b']) ?> ?</label>
<input type="text" name="captcha" required>
<button class="btn" type="submit">Kirim</button>
      </form>
    <?php endif; ?>
  </div>
</div>
</body></html>
