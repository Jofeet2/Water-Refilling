<?php
// api/config/db.php

// 1. Get credentials from Vercel Environment Variables
$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$dbname = getenv('DB_NAME');
$user = getenv('DB_USER');
$password = getenv('DB_PASS');

// 2. Build the connection string
$dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

try {
    // 3. Connect using PDO
    $pdo = new PDO($dsn, $user, $password);
    
    // 4. Set options for easier debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // 5. If it fails, stop and show error
    die("Database Connection Failed: " . $e->getMessage());
}
?>