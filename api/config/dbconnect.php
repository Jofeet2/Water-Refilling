<?php
// Database configuration for Supabase (PostgreSQL)

// ---- Use your CONNECTION POOLER details here ----
$host = 'aws-1-ap-south-1.pooler.supabase.com';
$port = '6543'; // Supabase's transaction pooler usually listens on 6543
$db   = 'postgres';
$user = 'postgres.lwzfbuxvirsepnwhktkk'; // ⚠️ Note the new username!
$pass = 'Joferson69_'; // <-- PASTE YOUR PASSWORD HERE

// Create the connection string (DSN)
$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";

$options = [
     PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
     PDO::ATTR_EMULATE_PREPARES => false,
];

try {
     // Create the PDO connection object (no persistence to avoid stale sockets)
     $conn = new PDO($dsn, $user, $pass, $options);

     // Legacy code expects $con as the connection handle too
     $con = $conn;

} catch (\PDOException $e) {
     // Stop the script and show the error
     die("Connection failed: " . $e->getMessage());
}
?>