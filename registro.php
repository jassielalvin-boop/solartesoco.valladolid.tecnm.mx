<?php
// ============================================
// REGISTRO - Guarda nuevo productor en MySQL
// ============================================

require_once 'config.php';

$nombre_usuario = $_POST['nombre_usuario'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$nombre = $_POST['nombre'] ?? '';
$apellidos = $_POST['apellidos'] ?? '';
$telefono = $_POST['telefono'] ?? '';
$direccion = $_POST['direccion'] ?? '';
$tipo_productor = $_POST['tipo_productor'] ?? 'familiar';

// Validar campos obligatorios
if (empty($nombre_usuario) || empty($email) || empty($password) || empty($nombre) || empty($apellidos)) {
    header('Location: registrar.html?error=1');
    exit();
}

// Validar email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: registrar.html?error=email');
    exit();
}

// Validar longitud de contraseña
if (strlen($password) < 6) {
    header('Location: registrar.html?error=password');
    exit();
}

// Verificar si el usuario ya existe
$check = $conn->prepare("SELECT id FROM usuarios WHERE nombre_usuario = ? OR email = ?");
$check->bind_param("ss", $nombre_usuario, $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    header('Location: registrar.html?error=existe');
    exit();
}

// Encriptar contraseña
$password_hash = password_hash($password, PASSWORD_DEFAULT);
$nombre_completo = $nombre . ' ' . $apellidos;

$conn->begin_transaction();

try {
    // 1. Insertar usuario (SIEMPRE como productor, NUNCA admin)
    $stmt = $conn->prepare("INSERT INTO usuarios (nombre_usuario, email, password, nombre_completo, rol) VALUES (?, ?, ?, ?, 'productor')");
    $stmt->bind_param("ssss", $nombre_usuario, $email, $password_hash, $nombre_completo);
    $stmt->execute();
    $usuario_id = $conn->insert_id;

    // 2. Insertar productor
    $stmt2 = $conn->prepare("INSERT INTO productores (usuario_id, nombre, apellidos, telefono, email, direccion, tipo_productor) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt2->bind_param("issssss", $usuario_id, $nombre, $apellidos, $telefono, $email, $direccion, $tipo_productor);
    $stmt2->execute();

    $conn->commit();

    // Redirigir al login con mensaje de éxito
    header('Location: login.php?registro=ok');
    exit();

} catch (Exception $e) {
    $conn->rollback();
    header('Location: registrar.html?error=bd');
    exit();
}
?>