<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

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
// LISTAR ALERTAS
// ============================================

if ($method === 'GET' && $action === 'list') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $leido = isset($_GET['leido']) ? $_GET['leido'] : '';

    $offset = ($page - 1) * $limit;
    $where = [];

    if ($leido !== '') {
        $where[] = "leido = " . ($leido === 'true' ? 1 : 0);
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = $conn->query("SELECT COUNT(*) as total FROM alertas $whereClause")->fetch_assoc()['total'] ?? 0;

    $query = "SELECT * FROM alertas $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $result = $conn->query($query);

    $alertas = [];
    while ($row = $result->fetch_assoc()) {
        $alertas[] = $row;
    }

    response(true, $alertas, '', [
        'total' => (int)$total,
        'page' => $page,
        'totalPages' => ceil($total / $limit),
        'limit' => $limit
    ]);
}

// ============================================
// CREAR ALERTA
// ============================================

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['titulo']) || empty($data['mensaje'])) {
        response(false, null, 'Título y mensaje son obligatorios');
    }

    $titulo = $conn->real_escape_string(trim($data['titulo']));
    $mensaje = $conn->real_escape_string(trim($data['mensaje']));
    $tipo = isset($data['tipo']) ? $conn->real_escape_string($data['tipo']) : 'info';
    $usuario_id = isset($data['usuario_id']) ? (int)$data['usuario_id'] : 'NULL';
    $solar_id = isset($data['solar_id']) ? (int)$data['solar_id'] : 'NULL';

    $query = "INSERT INTO alertas (titulo, mensaje, tipo, usuario_id, solar_id) 
              VALUES ('$titulo', '$mensaje', '$tipo', $usuario_id, $solar_id)";

    if ($conn->query($query)) {
        $id = $conn->insert_id;
        $result = $conn->query("SELECT * FROM alertas WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Alerta creada');
    } else {
        response(false, null, 'Error al crear: ' . $conn->error);
    }
}

// ============================================
// MARCAR COMO LEÍDO
// ============================================

if ($method === 'PATCH' && isset($_GET['id']) && isset($_GET['leer'])) {
    $id = (int)$_GET['id'];
    $leer = (int)$_GET['leer'];

    $query = "UPDATE alertas SET leido = $leer WHERE id = $id";
    if ($conn->query($query)) {
        response(true, null, $leer ? 'Alerta marcada como leída' : 'Alerta marcada como no leída');
    } else {
        response(false, null, 'Error al actualizar');
    }
}

// ============================================
// ELIMINAR ALERTA
// ============================================

if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "DELETE FROM alertas WHERE id = $id";
    if ($conn->query($query)) {
        response(true, null, 'Alerta eliminada');
    } else {
        response(false, null, 'Error al eliminar: ' . $conn->error);
    }
}

response(false, null, 'Acción no válida');
$conn->close();
?>