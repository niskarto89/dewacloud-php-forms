<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); die('Method Not Allowed'); }
check_csrf();
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$slug = trim($_POST['slug'] ?? '');
$fields = $_POST['fields'] ?? [];
if(!$title || !$slug){ die('Judul dan slug wajib.'); }
$admin_id = $_SESSION['admin_id'];
 $open_at = $_POST['open_at'] ? date('Y-m-d H:i:s', strtotime($_POST['open_at'])) : null;
 $close_at = $_POST['close_at'] ? date('Y-m-d H:i:s', strtotime($_POST['close_at'])) : null;
 $theme_color = trim($_POST['theme_color'] ?? ''); if ($theme_color==='') $theme_color=null;
$max_responses = isset($_POST['max_responses']) && $_POST['max_responses']!=='' ? (int)$_POST['max_responses'] : null;
$theme_preset = trim($_POST['theme_preset'] ?? 'custom');
 q("INSERT INTO forms (title,description,slug,created_by,created_at,open_at,close_at,theme_color,max_responses,theme_preset,timezone_str) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
  [$title,$description,$slug,$admin_id, date('Y-m-d H:i:s'), $open_at, $close_at, $theme_color,$max_responses,$theme_preset,$timezone_str]);
$form_id = db()->lastInsertId();
$pos=0;
foreach($fields as $f){
  $label = trim($f['label'] ?? '');
  $type = $f['field_type'] ?? 'text';
  $opts = trim($f['options'] ?? '');
  $required = isset($f['required']) && $f['required']=='1' ? 1:0;
  $options_json = null;
  if(in_array($type,['radio','checkbox']) && $opts!==''){
    $parts = array_map('trim', explode(',', $opts));
    $options_json = json_encode($parts, JSON_UNESCAPED_UNICODE);
  }
  if($label){
    q("INSERT INTO form_fields (form_id,label,field_type,options,required,position,pattern,min_value,max_value,min_length,max_length,unique_per_email) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
      [$form_id,$label,$type,$options_json,$required,$pos++,
      ($f['pattern']??null),
      ($f['min_value']!==''?$f['min_value']:null),
      ($f['max_value']!==''?$f['max_value']:null),
      ($f['min_length']!==''?$f['min_length']:null),
      ($f['max_length']!==''?$f['max_length']:null),
      (isset($f['unique_per_email']) && $f['unique_per_email']=='1'?1:0)
    ]);
  }
}
header('Location: /admin/dashboard.php'); exit;
