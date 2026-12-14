<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/db.php';
$password = getenv('NOVA_ADMIN_PASSWORD');
if (!$password || strlen($password)<12) { exit("Set NOVA_ADMIN_PASSWORD (12+ characters).\n"); }
$q=$db->prepare("INSERT INTO users(name,email,pass,role) VALUES('Admin','admin@afisha.kz',?,'admin') ON DUPLICATE KEY UPDATE pass=VALUES(pass),role='admin'");
$q->execute([password_hash($password,PASSWORD_DEFAULT)]);
echo "Admin ready.\n";
