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
// LISTAR PRODUCCIONES (FILTRADO)
// ============================================

if ($method === 'GET' && $action === 'list') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $solar_id = isset($_GET['solar_id']) ? (int)$_GET['solar_id'] : 0;

    $offset = ($page - 1) * $limit;
    $where = [];

    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        if ($productor_id) {
            $where[] = "p.solar_id IN (SELECT id FROM solares WHERE productor_id = $productor_id)";
        } else {
            response(true, [], '', ['total' => 0, 'page' => 1, 'totalPages' => 1, 'limit' => $limit]);
        }
    }

    if ($solar_id) $where[] = "p.solar_id = $solar_id";

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = $conn->query("SELECT COUNT(*) as total FROM produccion p $whereClause")->fetch_assoc()['total'] ?? 0;

    $query = "SELECT p.*, s.nombre as solar_nombre, c.nombre as cultivo_nombre 
              FROM produccion p
              LEFT JOIN solares s ON p.solar_id = s.id
              LEFT JOIN cultivos c ON p.cultivo_id = c.id
              $whereClause
              ORDER BY p.created_at DESC
              LIMIT $limit OFFSET $offset";
    $result = $conn->query($query);

    $producciones = [];
    while ($row = $result->fetch_assoc()) {
        $cosechada = (float)($row['cantidad_cosechada'] ?? 0);
        $consumo = (float)($row['cantidad_consumo'] ?? 0);
        $venta = (float)($row['cantidad_venta'] ?? 0);
        $merma = (float)($row['cantidad_merma'] ?? 0);
        $produccion_total = $consumo + $venta + $merma;
        
        $row['produccion_total'] = $produccion_total;
        $row['rendimiento_productivo'] = $produccion_total > 0 ? round(($cosechada / $produccion_total) * 100, 2) : 0;
        $row['ingreso_total'] = (float)($row['ingreso_total'] ?? 0);
        $row['pct_consumo'] = $produccion_total > 0 ? round(($consumo / $produccion_total) * 100, 2) : 0;
        $row['pct_venta'] = $produccion_total > 0 ? round(($venta / $produccion_total) * 100, 2) : 0;
        $row['pct_merma'] = $produccion_total > 0 ? round(($merma / $produccion_total) * 100, 2) : 0;
        
        $producciones[] = $row;
    }

    response(true, $producciones, '', [
        'total' => (int)$total,
        'page' => $page,
        'totalPages' => ceil($total / $limit),
        'limit' => $limit
    ]);
}

// ============================================
// CREAR PRODUCCIÓN
// ============================================

if ($method === 'POST' && $action !== 'subir_imagen') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || empty($data['solar_id']) || empty($data['cultivo_id'])) {
        response(false, null, 'Solar y cultivo son obligatorios');
    }

    $solar_id = (int)$data['solar_id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM solares WHERE id = $solar_id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) {
            response(false, null, 'No tienes permiso para este solar');
        }
    }

    $cultivo_id = (int)$data['cultivo_id'];
    $fecha_siembra = isset($data['fecha_siembra']) && $data['fecha_siembra'] !== '' ? "'" . $data['fecha_siembra'] . "'" : 'NULL';
    $fecha_cosecha = isset($data['fecha_cosecha']) && $data['fecha_cosecha'] !== '' ? "'" . $data['fecha_cosecha'] . "'" : 'NULL';
    $cantidad_sembrada = isset($data['cantidad_sembrada']) && $data['cantidad_sembrada'] !== '' ? (float)$data['cantidad_sembrada'] : 'NULL';
    $cantidad_cosechada = isset($data['cantidad_cosechada']) && $data['cantidad_cosechada'] !== '' ? (float)$data['cantidad_cosechada'] : 'NULL';
    $cantidad_consumo = isset($data['cantidad_consumo']) && $data['cantidad_consumo'] !== '' ? (float)$data['cantidad_consumo'] : 0;
    $cantidad_venta = isset($data['cantidad_venta']) && $data['cantidad_venta'] !== '' ? (float)$data['cantidad_venta'] : 0;
    $cantidad_merma = isset($data['cantidad_merma']) && $data['cantidad_merma'] !== '' ? (float)$data['cantidad_merma'] : 0;
    $precio_venta = isset($data['precio_venta']) && $data['precio_venta'] !== '' ? (float)$data['precio_venta'] : 0;
    
    $ingreso_total = $cantidad_venta * $precio_venta;
    $produccion_total = $cantidad_consumo + $cantidad_venta + $cantidad_merma;
    $rendimiento = $produccion_total > 0 && $cantidad_cosechada !== 'NULL' 
        ? round(($cantidad_cosechada / $produccion_total) * 100, 2) 
        : 'NULL';
    
    $unidad_medida = isset($data['unidad_medida']) ? $conn->real_escape_string($data['unidad_medida']) : 'kg';
    $metodo_cultivo = isset($data['metodo_cultivo']) ? $conn->real_escape_string($data['metodo_cultivo']) : 'tradicional';
    $observaciones = isset($data['observaciones']) ? $conn->real_escape_string(trim($data['observaciones'])) : '';

    $query = "INSERT INTO produccion (solar_id, cultivo_id, fecha_siembra, fecha_cosecha, 
              cantidad_sembrada, cantidad_cosechada, cantidad_consumo, cantidad_venta, cantidad_merma,
              precio_venta, ingreso_total, unidad_medida, rendimiento, metodo_cultivo, observaciones) 
              VALUES ($solar_id, $cultivo_id, $fecha_siembra, $fecha_cosecha, 
              $cantidad_sembrada, $cantidad_cosechada, $cantidad_consumo, $cantidad_venta, $cantidad_merma,
              $precio_venta, $ingreso_total, '$unidad_medida', $rendimiento, '$metodo_cultivo', '$observaciones')";

    if ($conn->query($query)) {
        $id = $conn->insert_id;
        $result = $conn->query("SELECT * FROM produccion WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Producción registrada');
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
        $check = $conn->query("SELECT p.id FROM produccion p 
                              INNER JOIN solares s ON p.solar_id = s.id 
                              WHERE p.id = $id AND s.productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $archivo = $_FILES['imagen'];
    if ($archivo['error'] !== UPLOAD_ERR_OK) response(false, null, 'Error al subir');
    
    $tipos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($archivo['type'], $tipos)) response(false, null, 'Formato no permitido');
    if ($archivo['size'] > 5 * 1024 * 1024) response(false, null, 'Máximo 5MB');
    
    $carpeta = 'uploads/produccion/';
    if (!file_exists($carpeta)) mkdir($carpeta, 0755, true);
    
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $nuevoNombre = 'produccion_' . $id . '_' . time() . '.' . $extension;
    $rutaDestino = $carpeta . $nuevoNombre;
    
    $result = $conn->query("SELECT imagen FROM produccion WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['imagen']) && file_exists($row['imagen'])) unlink($row['imagen']);
    }
    
    if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
        $stmt = $conn->prepare("UPDATE produccion SET imagen = ? WHERE id = ?");
        $stmt->bind_param("si", $rutaDestino, $id);
        if ($stmt->execute()) response(true, ['imagen' => $rutaDestino], 'Imagen subida');
    }
    response(false, null, 'Error');
}

// ============================================
// OBTENER UNA PRODUCCIÓN
// ============================================

if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT p.id FROM produccion p 
                              INNER JOIN solares s ON p.solar_id = s.id 
                              WHERE p.id = $id AND s.productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $result = $conn->query("SELECT * FROM produccion WHERE id = $id");
    if ($result && $result->num_rows > 0) response(true, $result->fetch_assoc());
    response(false, null, 'No encontrada');
}

// ============================================
// ACTUALIZAR PRODUCCIÓN
// ============================================

if ($method === 'PUT' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT p.id FROM produccion p 
                              INNER JOIN solares s ON p.solar_id = s.id 
                              WHERE p.id = $id AND s.productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) response(false, null, 'Datos inválidos');

    $sets = [];
    foreach ($data as $key => $value) {
        if ($key === 'id') continue;
        if ($key === 'fecha_siembra' || $key === 'fecha_cosecha') {
            $sets[] = "$key = " . ($value !== '' && $value !== null ? "'$value'" : 'NULL');
            continue;
        }
        if (in_array($key, ['cantidad_sembrada', 'cantidad_cosechada', 'cantidad_consumo', 
                            'cantidad_venta', 'cantidad_merma', 'precio_venta', 'ingreso_total'])) {
            $sets[] = "$key = " . ($value !== '' && $value !== null ? (float)$value : 'NULL');
            continue;
        }
        if ($key === 'solar_id' || $key === 'cultivo_id') {
            $sets[] = "$key = " . (int)$value;
            continue;
        }
        if ($key === 'imagen') {
            $sets[] = "imagen = '" . $conn->real_escape_string(trim($value)) . "'";
            continue;
        }
        if (in_array($key, ['unidad_medida', 'metodo_cultivo', 'observaciones'])) {
            $sets[] = "$key = '" . $conn->real_escape_string(trim($value)) . "'";
        }
    }

    // Recalcular rendimiento
    $q = $conn->query("SELECT cantidad_cosechada, cantidad_consumo, cantidad_venta, cantidad_merma, precio_venta FROM produccion WHERE id = $id");
    if ($q && $q->num_rows > 0) {
        $r = $q->fetch_assoc();
        $cosechada = (float)($r['cantidad_cosechada'] ?? 0);
        $consumo = (float)($r['cantidad_consumo'] ?? 0);
        $venta = (float)($r['cantidad_venta'] ?? 0);
        $merma = (float)($r['cantidad_merma'] ?? 0);
        $precio = (float)($r['precio_venta'] ?? 0);
        
        $produccion_total = $consumo + $venta + $merma;
        $rendimiento = $produccion_total > 0 ? round(($cosechada / $produccion_total) * 100, 2) : 'NULL';
        $ingreso = $venta * $precio;
        
        $sets[] = "rendimiento = $rendimiento";
        $sets[] = "ingreso_total = $ingreso";
    }

    if (empty($sets)) response(false, null, 'Sin datos');

    if ($conn->query("UPDATE produccion SET " . implode(', ', $sets) . " WHERE id = $id")) {
        $result = $conn->query("SELECT * FROM produccion WHERE id = $id");
        response(true, $result->fetch_assoc(), 'Producción actualizada');
    }
    response(false, null, 'Error');
}

// ============================================
// ELIMINAR PRODUCCIÓN
// ============================================

if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT p.id FROM produccion p 
                              INNER JOIN solares s ON p.solar_id = s.id 
                              WHERE p.id = $id AND s.productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $result = $conn->query("SELECT imagen FROM produccion WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['imagen']) && file_exists($row['imagen'])) unlink($row['imagen']);
    }
    
    if ($conn->query("DELETE FROM produccion WHERE id = $id")) response(true, null, 'Eliminado');
    response(false, null, 'Error');
}

// ============================================
// LISTAR SOLARES (para select)
// ============================================

if ($method === 'GET' && $action === 'solares') {
    if (esAdmin()) {
        $query = "SELECT id, nombre FROM solares WHERE estado = 'activo' ORDER BY nombre";
    } else {
        $productor_id = getProductorId($conn, getUsuarioId());
        if ($productor_id) {
            $query = "SELECT id, nombre FROM solares WHERE estado = 'activo' AND productor_id = $productor_id ORDER BY nombre";
        } else {
            response(true, []);
        }
    }
    
    $result = $conn->query($query);
    $solares = [];
    while ($row = $result->fetch_assoc()) $solares[] = $row;
    response(true, $solares);
}

// ============================================
// LISTAR CULTIVOS (para select)
// ============================================

if ($method === 'GET' && $action === 'cultivos') {
    if (esAdmin()) {
        $query = "SELECT id, nombre FROM cultivos ORDER BY nombre";
    } else {
        $productor_id = getProductorId($conn, getUsuarioId());
        if ($productor_id) {
            $query = "SELECT id, nombre FROM cultivos WHERE productor_id = $productor_id ORDER BY nombre";
        } else {
            response(true, []);
        }
    }
    
    $result = $conn->query($query);
    $cultivos = [];
    while ($row = $result->fetch_assoc()) $cultivos[] = $row;
    response(true, $cultivos);
}

// ============================================
// RESUMEN POR SOLAR
// ============================================

if ($method === 'GET' && $action === 'resumen_solar') {
    $solar_id = isset($_GET['solar_id']) ? (int)$_GET['solar_id'] : 0;
    if (!$solar_id) response(false, null, 'Solar no especificado');
    
    if (!esAdmin()) {
        $productor_id = getProductorId($conn, getUsuarioId());
        $check = $conn->query("SELECT id FROM solares WHERE id = $solar_id AND productor_id = $productor_id");
        if (!$check || $check->num_rows === 0) response(false, null, 'Sin permiso');
    }
    
    $solar = $conn->query("SELECT * FROM solares WHERE id = $solar_id")->fetch_assoc();
    if (!$solar) response(false, null, 'No encontrado');
    
    $producciones = $conn->query("
        SELECT p.*, c.nombre as cultivo_nombre 
        FROM produccion p 
        LEFT JOIN cultivos c ON p.cultivo_id = c.id 
        WHERE p.solar_id = $solar_id
    ");
    
    $total_cosechado = 0; $total_consumo = 0; $total_venta = 0;
    $total_merma = 0; $total_produccion = 0; $total_ingresos = 0;
    $registros = [];
    
    while ($row = $producciones->fetch_assoc()) {
        $cosechada = (float)($row['cantidad_cosechada'] ?? 0);
        $consumo = (float)($row['cantidad_consumo'] ?? 0);
        $venta = (float)($row['cantidad_venta'] ?? 0);
        $merma = (float)($row['cantidad_merma'] ?? 0);
        $precio = (float)($row['precio_venta'] ?? 0);
        
        $prod_total = $consumo + $venta + $merma;
        $total_cosechado += $cosechada;
        $total_consumo += $consumo;
        $total_venta += $venta;
        $total_merma += $merma;
        $total_produccion += $prod_total;
        $total_ingresos += ($venta * $precio);
        $registros[] = $row;
    }
    
    $rendimiento_productivo = $total_produccion > 0 ? round(($total_cosechado / $total_produccion) * 100, 2) : 0;
    $pct_consumo = $total_produccion > 0 ? round(($total_consumo / $total_produccion) * 100, 2) : 0;
    $pct_venta = $total_produccion > 0 ? round(($total_venta / $total_produccion) * 100, 2) : 0;
    $pct_merma = $total_produccion > 0 ? round(($total_merma / $total_produccion) * 100, 2) : 0;
    
    response(true, [
        'solar' => $solar,
        'total_registros' => count($registros),
        'total_cosechado' => $total_cosechado,
        'total_consumo' => $total_consumo,
        'total_venta' => $total_venta,
        'total_merma' => $total_merma,
        'total_produccion' => $total_produccion,
        'total_ingresos' => $total_ingresos,
        'rendimiento_productivo' => $rendimiento_productivo,
        'pct_consumo' => $pct_consumo,
        'pct_venta' => $pct_venta,
        'pct_merma' => $pct_merma,
        'registros' => $registros
    ]);
}

// ============================================
// MIS DATOS (AQUÍ ESTABA EL ERROR, FALTABA ESTO)
// ============================================

if ($method === 'GET' && $action === 'mis_datos') {
    $usuario_id = getUsuarioId();
    
    if (!$usuario_id) {
        response(false, null, 'No autenticado');
    }
    
    $productor_id = getProductorId($conn, $usuario_id);
    if (!$productor_id) {
        response(true, [], 'No tienes productor asociado');
    }
    
    $solares = $conn->query("SELECT id FROM solares WHERE productor_id = $productor_id");
    $solarIds = [];
    while ($row = $solares->fetch_assoc()) {
        $solarIds[] = $row['id'];
    }
    
    if (empty($solarIds)) {
        response(true, [], 'No tienes solares registrados');
    }
    
    $solarIdsStr = implode(',', $solarIds);
    
    $query = "SELECT p.*, s.nombre as solar_nombre, c.nombre as cultivo_nombre 
              FROM produccion p
              LEFT JOIN solares s ON p.solar_id = s.id
              LEFT JOIN cultivos c ON p.cultivo_id = c.id
              WHERE p.solar_id IN ($solarIdsStr)
              ORDER BY p.created_at DESC";
    
    $result = $conn->query($query);
    $producciones = [];
    while ($row = $result->fetch_assoc()) {
        $producciones[] = $row;
    }
    
    response(true, $producciones);
}

response(false, null, 'Acción no válida');
$conn->close();
?>