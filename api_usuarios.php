<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';
require_once 'api_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

function response($success, $data = null, $message = '', $pagination = null) {
    $response = ['success' => $success];
    if ($data !== null) $response['data'] = $data;
    if ($message) $response['message'] = $message;
    if ($pagination) $response['pagination'] = $pagination;
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// ============================================
// PROTECCIÓN: SOLO EL SUPERUSUARIO ENTRA AQUÍ
// ============================================
if (!esSuper()) {
    response(false, null, 'Acceso denegado. Solo el SuperUsuario puede gestionar cuentas.');
}

// ============================================
// LISTAR USUARIOS
// ============================================
if ($method === 'GET' && $action === 'list') {
    $query = "SELECT id, nombre_usuario, email, nombre_completo, rol, es_super, activo, created_at 
              FROM usuarios ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    response(true, $usuarios);
}

// ============================================
// ELIMINAR USUARIO (SOLO SUPER)
// ============================================
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // No permitir que el super se elimine a sí mismo
    if ($id == getUsuarioId()) {
        response(false, null, 'No puedes eliminar tu propia cuenta');
    }
    
    // Eliminar el productor asociado primero (si existe)
    $check = $conn->query("SELECT id FROM productores WHERE usuario_id = $id");
    if ($check && $check->num_rows > 0) {
        $conn->query("DELETE FROM productores WHERE usuario_id = $id");
    }
    
    if ($conn->query("DELETE FROM usuarios WHERE id = $id")) {
        response(true, null, 'Usuario y sus datos eliminados correctamente');
    } else {
        response(false, null, 'Error al eliminar usuario: ' . $conn->error);
    }
}

// ============================================
// ACTIVAR / DESACTIVAR USUARIO
// ============================================
if ($method === 'PATCH' && isset($_GET['id']) && isset($_GET['activo'])) {
    $id = (int)$_GET['id'];
    $activo = (int)$_GET['activo'];
    
    if ($id == getUsuarioId()) {
        response(false, null, 'No puedes desactivar tu propia cuenta');
    }
    
    if ($conn->query("UPDATE usuarios SET activo = $activo WHERE id = $id")) {
        response(true, null, $activo ? 'Usuario activado' : 'Usuario desactivado');
    } else {
        response(false, null, 'Error al actualizar');
    }
}

// ============================================
// ACTUALIZAR CONTRASEÑA O CORREO (Opcional)
// ============================================
if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) response(false, null, 'Datos inválidos');
    
    $sets = [];
    if (!empty($data['email'])) {
        $email = $conn->real_escape_string($data['email']);
        $sets[] = "email = '$email'";
    }
    if (!empty($data['password'])) {
        $pass = password_hash($data['password'], PASSWORD_DEFAULT);
        $sets[] = "password = '$pass'";
    }
    
    if (empty($sets)) response(false, null, 'Nada que actualizar');
    
    $query = "UPDATE usuarios SET " . implode(', ', $sets) . " WHERE id = $id";
    if ($conn->query($query)) {
        response(true, null, 'Usuario actualizado');
    } else {
        response(false, null, 'Error: ' . $conn->error);
    }
}

response(false, null, 'Acción no válida');
$conn->close();
?>