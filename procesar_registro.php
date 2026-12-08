<?php
// ============================================
// PROCESAR REGISTRO - Guarda nuevo productor en MySQL
// ============================================

require_once 'config.php';

// Recibir datos del formulario
$nombre_usuario = $_POST['nombre_usuario'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$nombre = $_POST['nombre'] ?? '';
$apellidos = $_POST['apellidos'] ?? '';
$telefono = $_POST['telefono'] ?? '';
$direccion = $_POST['direccion'] ?? '';
$tipo_productor = $_POST['tipo_productor'] ?? 'familiar';

// ============================================
// VALIDACIONES
// ============================================

// Validar campos obligatorios
if (empty($nombre_usuario) || empty($email) || empty($password) || empty($nombre) || empty($apellidos)) {
    header('Location: registrar.php?error=1');
    exit();
}

// Validar email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: registrar.php?error=email');
    exit();
}

// Validar longitud de contraseña
if (strlen($password) < 6) {
    header('Location: registrar.php?error=password');
    exit();
}

// ============================================
// VERIFICAR QUE EL USUARIO NO EXISTA
// ============================================

$check = $conn->prepare("SELECT id FROM usuarios WHERE nombre_usuario = ? OR email = ?");
$check->bind_param("ss", $nombre_usuario, $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    header('Location: registrar.php?error=existe');
    exit();
}

// ============================================
// GUARDAR EN LA BASE DE DATOS
// ============================================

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

    // 3. Crear alerta de bienvenida
    $stmt3 = $conn->prepare("INSERT INTO alertas (titulo, mensaje, tipo, usuario_id) VALUES ('Bienvenido al sistema', ?, 'success', ?)");
    $mensaje_alerta = "Te has registrado exitosamente en Solar Tesoco. Tu usuario es: $nombre_usuario";
    $stmt3->bind_param("si", $mensaje_alerta, $usuario_id);
    $stmt3->execute();

    $conn->commit();

    // Redirigir al login con mensaje de éxito
    header('Location: login.php?registro=ok');
    exit();

} catch (Exception $e) {
    $conn->rollback();
    header('Location: registrar.php?error=bd');
    exit();
}
?>