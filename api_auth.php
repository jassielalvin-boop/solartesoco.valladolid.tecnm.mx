<?php
// ============================================
// API DE AUTENTICACIÓN - VERSIÓN SIMPLIFICADA
// ============================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// CONFIGURACIÓN DE CONEXIÓN
// ============================================

$host = 'sql112.infinityfree.com';
$user = 'if0_42815929';
$password = 'RPuX3DxBNu8Ui2D';
$database = 'if0_42815929_solartesoco';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die(json_encode([
        'success' => false, 
        'error' => 'Error de conexión: ' . $conn->connect_error
    ]));
}

$conn->set_charset("utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// ============================================
// FUNCIONES
// ============================================

function response($success, $data = null, $message = '') {
    $response = ['success' => $success];
    if ($data !== null) $response['data'] = $data;
    if ($message) $response['message'] = $message;
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// ============================================
// LOGIN
// ============================================

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        response(false, null, 'Datos inválidos');
    }
    
    if (empty($data['usuario']) || empty($data['password'])) {
        response(false, null, 'Usuario y contraseña son obligatorios');
    }
    
    $usuario = $conn->real_escape_string(trim($data['usuario']));
    
    $query = "SELECT * FROM usuarios WHERE nombre_usuario = '$usuario' OR email = '$usuario'";
    $result = $conn->query($query);
    
    if (!$result || $result->num_rows === 0) {
        response(false, null, 'Usuario o contraseña incorrectos');
    }
    
    $user = $result->fetch_assoc();
    
    // VERIFICAR CONTRASEÑA - Muestra el error si falla
    if (!password_verify($data['password'], $user['password'])) {
        response(false, null, 'Usuario o contraseña incorrectos');
    }
    
    if (!$user['activo']) {
        response(false, null, 'Usuario desactivado');
    }
    
    $_SESSION['usuario_id'] = $user['id'];
    $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
    $_SESSION['nombre_completo'] = $user['nombre_completo'];
    $_SESSION['rol'] = $user['rol'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['autenticado'] = true;
    
    response(true, [
        'id' => $user['id'],
        'nombre_usuario' => $user['nombre_usuario'],
        'nombre_completo' => $user['nombre_completo'],
        'rol' => $user['rol'],
        'email' => $user['email']
    ], 'Bienvenido');
}

// ============================================
// REGISTRO
// ============================================

if ($method === 'POST' && $action === 'registro') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        response(false, null, 'Datos inválidos');
    }
    
    if (empty($data['nombre_usuario']) || empty($data['email']) || empty($data['password'])) {
        response(false, null, 'Nombre de usuario, email y contraseña son obligatorios');
    }
    
    if (empty($data['nombre']) || empty($data['apellidos'])) {
        response(false, null, 'Nombre y apellidos son obligatorios');
    }
    
    $nombre_usuario = $conn->real_escape_string(trim($data['nombre_usuario']));
    $email = $conn->real_escape_string(strtolower(trim($data['email'])));
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $nombre_completo = isset($data['nombre_completo']) ? $conn->real_escape_string(trim($data['nombre_completo'])) : '';
    $rol = 'productor';
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        response(false, null, 'Email no válido');
    }
    
    $check = $conn->query("SELECT id FROM usuarios WHERE nombre_usuario = '$nombre_usuario' OR email = '$email'");
    if ($check && $check->num_rows > 0) {
        response(false, null, 'Nombre de usuario o email ya registrado');
    }
    
    $conn->begin_transaction();
    
    try {
        $query = "INSERT INTO usuarios (nombre_usuario, email, password, nombre_completo, rol) 
                  VALUES ('$nombre_usuario', '$email', '$password', '$nombre_completo', '$rol')";
        
        if (!$conn->query($query)) {
            throw new Exception('Error al crear usuario: ' . $conn->error);
        }
        
        $usuario_id = $conn->insert_id;
        
        $nombre = $conn->real_escape_string(trim($data['nombre']));
        $apellidos = $conn->real_escape_string(trim($data['apellidos']));
        $telefono = isset($data['telefono']) ? $conn->real_escape_string(trim($data['telefono'])) : '';
        $direccion = isset($data['direccion']) ? $conn->real_escape_string(trim($data['direccion'])) : '';
        $curp = isset($data['curp']) ? $conn->real_escape_string(strtoupper(trim($data['curp']))) : '';
        $tipo_productor = isset($data['tipo_productor']) ? $conn->real_escape_string($data['tipo_productor']) : 'familiar';
        $antiguedad = isset($data['antiguedad']) && $data['antiguedad'] !== '' && $data['antiguedad'] !== null ? (int)$data['antiguedad'] : 'NULL';
        $observaciones = isset($data['observaciones']) ? $conn->real_escape_string(trim($data['observaciones'])) : '';
        
        $query2 = "INSERT INTO productores (usuario_id, nombre, apellidos, telefono, email, direccion, curp, tipo_productor, antiguedad, observaciones, verificado) 
                   VALUES ($usuario_id, '$nombre', '$apellidos', '$telefono', '$email', '$direccion', '$curp', '$tipo_productor', $antiguedad, '$observaciones', 0)";
        
        if (!$conn->query($query2)) {
            throw new Exception('Error al crear productor: ' . $conn->error);
        }
        
        $conn->commit();
        response(true, [
            'usuario_id' => $usuario_id,
            'nombre_usuario' => $nombre_usuario,
            'rol' => $rol
        ], 'Registro exitoso. Ahora puedes iniciar sesión.');
        
    } catch (Exception $e) {
        $conn->rollback();
        response(false, null, $e->getMessage());
    }
}

// ============================================
// VERIFICAR SESIÓN
// ============================================

if ($method === 'GET' && $action === 'verificar') {
    if (isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true) {
        response(true, [
            'id' => $_SESSION['usuario_id'],
            'nombre_usuario' => $_SESSION['nombre_usuario'],
            'nombre_completo' => $_SESSION['nombre_completo'],
            'rol' => $_SESSION['rol'],
            'email' => $_SESSION['email']
        ], 'Sesión activa');
    } else {
        response(false, null, 'Sesión no activa');
    }
}

// ============================================
// LOGOUT
// ============================================

if ($method === 'POST' && $action === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    response(true, null, 'Sesión cerrada');
}

// Si no coincide
response(false, null, 'Endpoint no encontrado');

$conn->close();
?>