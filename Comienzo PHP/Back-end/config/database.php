<?php
// config/database.php

$host = $_ENV['DB_HOST'] ;
$dbname = $_ENV['DB_NAME'] ;
$username = $_ENV['DB_USER'] ;
$password = $_ENV['DB_PASS'] ;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Conexión fallida: ' . $e->getMessage()]);
    exit;
}