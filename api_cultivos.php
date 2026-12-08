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
// LISTAR CULTIVOS (FILTRADO POR PRODUCTOR)
// ============================================

if ($method === 'GET' && $action === 'list') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

    $offset = ($page - 1) * $limit;
    $where = [];

    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        if ($productor_id) {
            $where[] = "productor_id = $productor_id";
        } else {
            response(true, [], '', ['total' => 0, 'page' => 1, 'totalPages' => 1, 'limit' => $limit]);
        }
    }

    if ($search) {
        $searchEscaped = $conn->real_escape_string($search);
        $where[] = "nombre LIKE '%$searchEscaped%'";
    }
    if ($tipo) {
        $tipoEscaped = $conn->real_escape_string($tipo);
        $where[] = "tipo = '$tipoEscaped'";
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = $conn->query("SELECT COUNT(*) as total FROM cultivos $whereClause")->fetch_assoc()['total'] ?? 0;

    $query = "SELECT * FROM cultivos $whereClause ORDER BY nombre LIMIT $limit OFFSET $offset";
    $result = $conn->query($query);

    $cultivos = [];
    while ($row = $result->fetch_assoc()) $cultivos[] = $row;

    response(true, $cultivos, '', [
        'total' => (int)$total,
        'page' => $page,
        'totalPages' => ceil($total / $limit),
        'limit' => $limit
    ]);
}

// ============================================
// CREAR CULTIVO
// ============================================

if ($method === 'POST' && $action !== 'subir_imagen') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['nombre'])) response(false, null, 'El nombre es obligatorio');

    if (esAdmin()) {
        $productor_id = isset($data['productor_id']) && $data['productor_id'] !== '' ? (int)$data['productor_id'] : 'NULL';
    } else {
        $prodId = getProductorId($conn, getUsuarioId());
        if (!$prodId) response(false, null, 'No tienes productor asociado');
        $productor_id = $prodId;
    }

    $nombre = $conn->real_escape_string(trim($data['nombre']));
    $tipo = isset($data['tipo']) ? $conn->real_escape_string($data['tipo']) : 'otros';
    $ciclo = isset($data['ciclo']) ? $conn->real_escape_string($data['ciclo']) : 'mediano';
    $dias_cosecha = isset($data['dias_cosecha']) && $data['dias_cosecha'] !== '' && $data['dias_cosecha'] !== null ? (int)$data['dias_cosecha'] : 'NULL';
    $descripcion = isset($data['descripcion']) ? $conn->real_escape_string(trim($data['descripcion'])) : '';

    $query = "INSERT INTO cultivos (productor_id, nombre, tipo, ciclo, dias_cosecha, descripcion) 
              VALUES ($productor_id, '$nombre', '$tipo', '$ciclo', $dias_cosecha, '$descripcion')";

    if ($conn->query($query)) {
        $id = $conn->insert_id;
        $result = $conn->query("SELECT * FROM cultivos WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Cultivo creado');
    }
    response(false, null, 'Error: ' . $conn->error);
}

// ============================================
// SUBIR IMAGEN
// ============================================

if ($method === 'POST' && $action === 'subir_imagen') {
    if (!isset($_FILES['imagen'])) response(false, null, 'No se recibió imagen');
    
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if (!$id) response(false, null, 'ID no especificado');
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM cultivos WHERE id = $id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $archivo = $_FILES['imagen'];
    if ($archivo['error'] !== UPLOAD_ERR_OK) response(false, null, 'Error');
    
    $tipos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($archivo['type'], $tipos)) response(false, null, 'Formato no permitido');
    if ($archivo['size'] > 5 * 1024 * 1024) response(false, null, 'Máximo 5MB');
    
    $carpeta = 'uploads/cultivos/';
    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);
    
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nuevoNombre = 'cultivo_' . $id . '_' . time() . '.' . $extension;
    $rutaDestino = $carpeta . $nuevoNombre;
    
    $result = $conn->query("SELECT imagen FROM cultivos WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['imagen']) && file_exists($row['imagen'])) unlink($row['imagen']);
    }
    
    if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
        $stmt = $conn->prepare("UPDATE cultivos SET imagen = ? WHERE id = ?");
        $stmt->bind_param("si", $rutaDestino, $id);
        if ($stmt->execute()) response(true, ['imagen' => $rutaDestino], 'Imagen subida');
    }
    response(false, null, 'Error al subir');
}

// ============================================
// OBTENER UN CULTIVO
// ============================================

if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM cultivos WHERE id = $id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $result = $conn->query("SELECT * FROM cultivos WHERE id = $id");
    if ($result && $result->num_rows > 0) response(true, $result->fetch_assoc());
    response(false, null, 'No encontrado');
}

// ============================================
// ACTUALIZAR CULTIVO
// ============================================

if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM cultivos WHERE id = $id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) response(false, null, 'Datos inválidos');

    $sets = [];
    foreach ($data as $key => $value) {
        if ($key === 'id' || $key === 'productor_id') continue;
        if ($key === 'dias_cosecha') {
            $sets[] = "dias_cosecha = " . ($value !== '' && $value !== null ? (int)$value : 'NULL');
            continue;
        }
        if ($key === 'imagen') {
            $sets[] = "imagen = '" . $conn->real_escape_string(trim($value)) . "'";
            continue;
        }
        if (in_array($key, ['nombre', 'tipo', 'ciclo', 'descripcion'])) {
            $sets[] = "$key = '" . $conn->real_escape_string(trim($value)) . "'";
        }
    }

    if (empty($sets)) response(false, null, 'Sin datos');

    if ($conn->query("UPDATE cultivos SET " . implode(', ', $sets) . " WHERE id = $id")) {
        $result = $conn->query("SELECT * FROM cultivos WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Cultivo actualizado');
    }
    response(false, null, 'Error');
}

// ============================================
// ELIMINAR CULTIVO
// ============================================

if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM cultivos WHERE id = $id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $result = $conn->query("SELECT imagen FROM cultivos WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['imagen']) && file_exists($row['imagen'])) unlink($row['imagen']);
    }
    
    if ($conn->query("DELETE FROM cultivos WHERE id = $id")) response(true, null, 'Cultivo eliminado');
    response(false, null, 'Error');
}

response(false, null, 'Acción no válida');
$conn->close();
?>