<?php
require_once 'config.php';

$usuario = $_POST['usuario'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($usuario) || empty($password)) {
    header('Location: login.php?error=1');
    exit();
}

// ============================================
// SUPERUSUARIO HARDCODEADO
// ============================================
if ($usuario === 'superusuario' && $password === 'super123') {
    $_SESSION['usuario_id'] = 9999;
    $_SESSION['nombre_usuario'] = 'superusuario';
    $_SESSION['nombre_completo'] = 'SuperUsuario Master';
    $_SESSION['rol'] = 'super';
    $_SESSION['es_super'] = true;
    $_SESSION['autenticado'] = true;
    header('Location: index.php');
    exit();
}

// ============================================
// ADMIN HARDCODEADO
// ============================================
if ($usuario === 'admin' && $password === 'admin123') {
    $_SESSION['usuario_id'] = 999;
    $_SESSION['nombre_usuario'] = 'admin';
    $_SESSION['nombre_completo'] = 'Administrador Solar';
    $_SESSION['rol'] = 'admin';
    $_SESSION['es_super'] = false;
    $_SESSION['autenticado'] = true;
    header('Location: index.php');
    exit();
}

// ============================================
// USUARIOS DE LA BASE DE DATOS (PRODUCTORES)
// ============================================
$stmt = $conn->prepare("SELECT id, nombre_usuario, password, nombre_completo, rol, es_super FROM usuarios WHERE nombre_usuario = ? OR email = ?");
$stmt->bind_param("ss", $usuario, $usuario);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: login.php?error=1');
    exit();
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    header('Location: login.php?error=1');
    exit();
}

$_SESSION['usuario_id'] = $user['id'];
$_SESSION['nombre_usuario'] = $user['nombre_usuario'];
$_SESSION['nombre_completo'] = $user['nombre_completo'];
$_SESSION['rol'] = $user['rol'];
$_SESSION['es_super'] = (bool)$user['es_super'];
$_SESSION['autenticado'] = true;

header('Location: index.php');
exit();
?>