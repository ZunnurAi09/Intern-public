<?php
$host = 'localhost';
$db   = 'school_portal';
$user = 'root';
$pass = ''; // Your DB password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
     $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
     die("Connection failed: " . $e->getMessage());
}
?>