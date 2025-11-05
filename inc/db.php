<?php
// inc/db.php
require_once __DIR__ . '/config.php';
function db() {
  static $pdo;
  if (!$pdo) {
    $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  }
  return $pdo;
}
function q($sql, $params=[]){ $stmt=db()->prepare($sql); $stmt->execute($params); return $stmt; }
function now(){ return date('Y-m-d H:i:s'); }
?>
