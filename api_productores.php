<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

session_start();

// Bloqueo de seguridad: Si no hay sesión, no muestra datos
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401); // Código de No Autorizado
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión para realizar esta acción']);
    exit(); // Detiene la ejecución
}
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
// LISTAR PRODUCTORES
// ============================================

if ($method === 'GET' && $action === 'list') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : '';

    $offset = ($page - 1) * $limit;
    $where = [];

    if ($search) {
        $searchEscaped = $conn->real_escape_string($search);
        $where[] = "(nombre LIKE '%$searchEscaped%' OR apellidos LIKE '%$searchEscaped%' OR email LIKE '%$searchEscaped%')";
    }
    if ($tipo) {
        $where[] = "tipo_productor = '$tipo'";
    }
    if ($estado === 'activo') {
        $where[] = "activo = 1";
    } else if ($estado === 'inactivo') {
        $where[] = "activo = 0";
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = $conn->query("SELECT COUNT(*) as total FROM productores $whereClause")->fetch_assoc()['total'] ?? 0;

    $query = "SELECT * FROM productores $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $result = $conn->query($query);

    $productores = [];
    while ($row = $result->fetch_assoc()) {
        $productores[] = $row;
    }

    response(true, $productores, '', [
        'total' => (int)$total,
        'page' => $page,
        'totalPages' => ceil($total / $limit),
        'limit' => $limit
    ]);
}

// ============================================
// CREAR PRODUCTOR
// ============================================

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['nombre']) || empty($data['apellidos'])) {
        response(false, null, 'Nombre y apellidos son obligatorios');
    }

    $nombre = $conn->real_escape_string(trim($data['nombre']));
    $apellidos = $conn->real_escape_string(trim($data['apellidos']));
    $telefono = isset($data['telefono']) ? $conn->real_escape_string(trim($data['telefono'])) : '';
    $email = isset($data['email']) ? $conn->real_escape_string(trim($data['email'])) : '';
    $direccion = isset($data['direccion']) ? $conn->real_escape_string(trim($data['direccion'])) : '';
    $tipo = isset($data['tipo']) ? $conn->real_escape_string($data['tipo']) : 'familiar';
    $verificado = isset($data['verificado']) ? (int)$data['verificado'] : 0;

    $query = "INSERT INTO productores (nombre, apellidos, telefono, email, direccion, tipo_productor, verificado) 
              VALUES ('$nombre', '$apellidos', '$telefono', '$email', '$direccion', '$tipo', $verificado)";

    if ($conn->query($query)) {
        $id = $conn->insert_id;
        $result = $conn->query("SELECT * FROM productores WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Productor creado');
    } else {
        response(false, null, 'Error al crear: ' . $conn->error);
    }
}

// ============================================
// ACTUALIZAR PRODUCTOR
// ============================================

if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);

    $sets = [];
    foreach ($data as $key => $value) {
        if ($key === 'id') continue;
        $cleanValue = $conn->real_escape_string(trim($value));
        $sets[] = "$key = '$cleanValue'";
    }

    if (empty($sets)) {
        response(false, null, 'No hay datos para actualizar');
    }

    $query = "UPDATE productores SET " . implode(', ', $sets) . " WHERE id = $id";
    if ($conn->query($query)) {
        $result = $conn->query("SELECT * FROM productores WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Productor actualizado');
    } else {
        response(false, null, 'Error al actualizar: ' . $conn->error);
    }
}

// ============================================
// ELIMINAR PRODUCTOR
// ============================================

if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "DELETE FROM productores WHERE id = $id";
    if ($conn->query($query)) {
        response(true, null, 'Productor eliminado');
    } else {
        response(false, null, 'Error al eliminar: ' . $conn->error);
    }
}

// ============================================
// OBTENER UN PRODUCTOR
// ============================================

if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM productores WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        response(true, $result->fetch_assoc());
    } else {
        response(false, null, 'Productor no encontrado');
    }
}

response(false, null, 'Acción no válida');
$conn->close();
?>