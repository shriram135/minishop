<?php
$host = 'localhost';
$db   = 'mini_shop';
$user = 'root';
$pass = ''; // default for XAMPP
$charset = 'utf8mb4';

$conn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $conn = new PDO($conn, $user, $pass, $options); // ✅ $conn is now the PDO object
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>