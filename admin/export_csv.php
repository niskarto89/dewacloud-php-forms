<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
$form_id = (int)($_GET['id'] ?? 0);
$form = q("SELECT * FROM forms WHERE id=?", [$form_id])->fetch();
if(!$form){ die('Form tidak ditemukan'); }
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$form_id])->fetchAll();
$responses = q("SELECT * FROM responses WHERE form_id=? ORDER BY submitted_at DESC", [$form_id])->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_' . preg_replace('/[^a-z0-9_-]/i','_', $form['slug']) . '.csv"');

$out = fopen('php://output', 'w');
$header = array_merge(['submitted_at'], array_map(fn($f)=>$f['label'], $fields), ['ip']);
fputcsv($out, $header);

foreach($responses as $r){
  $ans = q("SELECT * FROM response_details WHERE response_id=?", [$r['id']])->fetchAll();
  $map = [];
  foreach($ans as $a){ $map[$a['field_id']] = $a['answer']; }
  $row = [$r['submitted_at']];
  foreach($fields as $fld){
    $row[] = $map[$fld['id']] ?? '';
  }
  $row[] = $r['user_ip'];
  fputcsv($out, $row);
}
fclose($out);
exit;
