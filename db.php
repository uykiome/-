<?php
// XAMPP defaults for local development only. Set environment variables on a server.
$host = getenv('NOVA_DB_HOST') ?: '127.0.0.1';
$port = getenv('NOVA_DB_PORT') ?: '3306';
$name = getenv('NOVA_DB_NAME') ?: 'nova_events';
$user = getenv('NOVA_DB_USER') ?: 'root';
$pass = getenv('NOVA_DB_PASSWORD') ?: '';
try {
    $db = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->exec("SET time_zone = '+05:00'");
    $db->query('SELECT k FROM meta LIMIT 1');
} catch (PDOException $e) {
    http_response_code(503);
    if(PHP_SAPI==='cli'){fwrite(STDERR,"Database unavailable. Start MySQL in XAMPP and check database settings.\n");exit(1);}exit('Database unavailable. Start MySQL in XAMPP and import nova_events.sql only for a new database. Check db.php settings.');
}
