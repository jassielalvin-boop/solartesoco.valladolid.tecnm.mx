<?php
// api_solares.php - API para Solares (Anonimizada)
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$usuario_id = $_SESSION['usuario_id'] ?? 0;
$esAdmin = (isset($_SESSION['rol']) && (strpos(strtolower($_SESSION['rol']), 'admin') !== false || strpos(strtolower($_SESSION['rol']), 'super') !== false));

// ============================================
// OBTENER LISTA DE SOLARES
// ============================================
if ($method === 'GET' && ($action === 'list' || $action === '')) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $search = isset($_GET['search']) ? '%' . $conn->real_escape_string($_GET['search']) . '%' : '';
    $estado = isset($_GET['estado']) ? $conn->real_escape_string($_GET['estado']) : '';

    $offset = ($page - 1) * $limit;
    $where = [];

    // Si no es admin, solo ve sus propios solares
    if (!$esAdmin) {
        $where[] = "s.productor_id = (SELECT id FROM productores WHERE usuario_id = $usuario_id LIMIT 1)";
    }

    if ($search) {
        $where[] = "(s.nombre LIKE '$search' OR s.ubicacion LIKE '$search')";
    }
    if ($estado) {
        $where[] = "s.estado = '$estado'";
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $countQuery = "SELECT COUNT(*) as total FROM solares s $whereClause";
    $countResult = $conn->query($countQuery);
    $total = $countResult->fetch_assoc()['total'];

    // AQUI YA NO BUSCAMOS p.nombre, AHORA BUSCAMOS p.codigo
    $query = "SELECT s.*, p.codigo as productor_codigo 
              FROM solares s 
              LEFT JOIN productores p ON s.productor_id = p.id 
              $whereClause 
              ORDER BY s.id DESC LIMIT $limit OFFSET $offset";
    
    $result = $conn->query($query);

    $solares = [];
    while ($row = $result->fetch_assoc()) {
        $solares[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $solares,
        'pagination' => [
            'total' => (int)$total,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'limit' => $limit
        ]
    ]);
    exit();
}

// ============================================
// OBTENER UN SOLAR POR ID
// ============================================
if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "SELECT * FROM solares WHERE id = $id";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Solar no encontrado']);
    }
    exit();
}

// ============================================
// OBTENER PRODUCTORES PARA EL SELECT (SOLO ADMIN)
// ============================================
if ($method === 'GET' && $action === 'productores') {
    if (!$esAdmin) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }
    // AQUI CAMBIAMOS nombre y apellidos POR codigo
    $query = "SELECT id, codigo FROM productores WHERE activo = 1 ORDER BY codigo ASC";
    $result = $conn->query($query);
    
    $productores = [];
    while ($row = $result->fetch_assoc()) {
        $productores[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $productores]);
    exit();
}

// ============================================
// CREAR SOLAR
// ============================================
if ($method === 'POST' && !isset($_GET['action'])) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $nombre = $conn->real_escape_string($data['nombre']);
    $ubicacion = $conn->real_escape_string($data['ubicacion']);
    $latitud = !empty($data['latitud']) ? (float)$data['latitud'] : 'NULL';
    $longitud = !empty($data['longitud']) ? (float)$data['longitud'] : 'NULL';
    $tamanio = !empty($data['tamanio']) ? (float)$data['tamanio'] : 'NULL';
    $tipo_terreno = $conn->real_escape_string($data['tipo_terreno']);
    $estado = $conn->real_escape_string($data['estado']);
    $observaciones = $conn->real_escape_string($data['observaciones'] ?? '');
    
    // Asignar productor
    if ($esAdmin && isset($data['productor_id'])) {
        $productor_id = (int)$data['productor_id'];
    } else {
        // Si es productor, buscar su propio ID
        $resP = $conn->query("SELECT id FROM productores WHERE usuario_id = $usuario_id LIMIT 1");
        $prod = $resP->fetch_assoc();
        $productor_id = $prod ? $prod['id'] : 'NULL';
    }

    $query = "INSERT INTO solares (nombre, ubicacion, latitud, longitud, tamanio, tipo_terreno, estado, observaciones, productor_id) 
              VALUES ('$nombre', '$ubicacion', $latitud, $longitud, $tamanio, '$tipo_terreno', '$estado', '$observaciones', $productor_id)";

    if ($conn->query($query)) {
        echo json_encode(['success' => true, 'message' => 'Solar creado exitosamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    exit();
}

// ============================================
// ACTUALIZAR SOLAR
// ============================================
if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $sets = [];
    foreach ($data as $key => $value) {
        if ($key === 'id' || $key === 'productor_id') continue;
        if (in_array($key, ['latitud', 'longitud', 'tamanio'])) {
            $sets[] = "$key = " . (!empty($value) ? (float)$value : 'NULL');
        } else {
            $val = $conn->real_escape_string($value);
            $sets[] = "$key = '$val'";
        }
    }
    
    if ($esAdmin && isset($data['productor_id'])) {
        $sets[] = "productor_id = " . (int)$data['productor_id'];
    }

    $query = "UPDATE solares SET " . implode(', ', $sets) . " WHERE id = $id";
    
    if ($conn->query($query)) {
        echo json_encode(['success' => true, 'message' => 'Solar actualizado']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    exit();
}

// ============================================
// ELIMINAR SOLAR
// ============================================
if ($method === 'DELETE' && isset($_GET['id'])) {
    if (!$esAdmin) {
        echo json_encode(['success' => false, 'message' => 'Solo el admin puede eliminar']);
        exit();
    }
    $id = (int)$_GET['id'];
    
    if ($conn->query("DELETE FROM solares WHERE id = $id")) {
        echo json_encode(['success' => true, 'message' => 'Solar eliminado']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
    }
    exit();
}

// ============================================
// SUBIR IMAGEN
// ============================================
if ($method === 'POST' && $action === 'subir_imagen') {
    $id = (int)$_POST['id'];
    
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Error al subir archivo']);
        exit();
    }
    
    $carpeta_destino = 'uploads/solares/';
    if (!is_dir($carpeta_destino)) {
        mkdir($carpeta_destino, 0777, true);
    }
    
    $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
    $nombre_archivo = 'solar_' . $id . '_' . time() . '.' . $extension;
    $ruta_completa = $carpeta_destino . $nombre_archivo;
    
    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_completa)) {
        $conn->query("UPDATE solares SET imagen = '$ruta_completa' WHERE id = $id");
        echo json_encode(['success' => true, 'message' => 'Imagen subida correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo guardar la imagen']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Endpoint no válido']);
?>