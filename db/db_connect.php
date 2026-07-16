<?php
$host = 'localhost';
$user = 'root'; // default for XAMPP
$pass = '';     // default for XAMPP
$dbname = 'chata_brews';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>