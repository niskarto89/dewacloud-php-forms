<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$src = q("SELECT * FROM forms WHERE id=?", [$id])->fetch();
if(!$src){ die('Form tidak ditemukan'); }
$new_slug = $src['slug'] . '-copy-' . substr(bin2hex(random_bytes(2)),0,4);
q("INSERT INTO forms (title, description, slug, created_by, created_at, open_at, close_at, theme_color) VALUES (?,?,?,?,?,?,?,?)",
  [$src['title'].' (Copy)', $src['description'], $new_slug, $_SESSION['admin_id'], date('Y-m-d H:i:s'), $src['open_at'], $src['close_at'], $src['theme_color']]);
$new_id = db()->lastInsertId();
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$id])->fetchAll();
foreach($fields as $f){
  q("INSERT INTO form_fields (form_id,label,field_type,options,required,position,pattern,min_value,max_value,min_length,max_length,unique_per_email) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
    [$new_id,$f['label'],$f['field_type'],$f['options'],$f['required'],$f['position'],$f['pattern'],$f['min_value'],$f['max_value'],$f['min_length'],$f['max_length'],$f['unique_per_email']]);
}
header('Location: /admin/dashboard.php'); exit;
