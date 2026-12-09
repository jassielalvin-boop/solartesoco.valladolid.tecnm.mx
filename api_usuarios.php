<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit();
}

// 1. OBTENER LISTA DE USUARIOS
if ($method === 'GET' && ($action === 'list' || $action === '')) {
    $query = "SELECT id, nombre_usuario, nombre_completo, email, rol, es_super, activo FROM usuarios ORDER BY id DESC";
    $result = $conn->query($query);
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $usuarios]);
    exit();
}

// 2. OBTENER UN USUARIO POR ID
if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT id, nombre_usuario, nombre_completo, email, rol, es_super, activo FROM usuarios WHERE id = $id");
    if ($result->num_rows > 0) {
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
    }
    exit();
}

// 3. EDITAR USUARIO (Nombre, Email y ROL)
if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $nombre = $conn->real_escape_string($data['nombre_completo'] ?? '');
    $email = $conn->real_escape_string($data['email'] ?? '');
    $rol = $conn->real_escape_string($data['rol'] ?? 'productor');
    $es_super = (int)($data['es_super'] ?? 0);

    $query = "UPDATE usuarios SET nombre_completo = '$nombre', email = '$email', rol = '$rol', es_super = $es_super WHERE id = $id";
    
    if ($conn->query($query)) {
        echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    exit();
}

// 4. ELIMINAR USUARIO
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($conn->query("DELETE FROM usuarios WHERE id = $id")) {
        echo json_encode(['success' => true, 'message' => 'Usuario eliminado']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    exit();
}
?>