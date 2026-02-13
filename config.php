<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "enslp_db";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // I-dagdag mo ito:
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    die("CRITICAL ERROR: Connection failed. " . $e->getMessage());
}
?>