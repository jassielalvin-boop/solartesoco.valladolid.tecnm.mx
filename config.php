<?php
// ============================================
// CONEXIÓN A BASE DE DATOS
// ============================================

$host = 'sql112.infinityfree.com';
$user = 'if0_42815929';
$password = 'RPuX3DxBNu8Ui2D';
$database = 'if0_42815929_solartesoco';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>