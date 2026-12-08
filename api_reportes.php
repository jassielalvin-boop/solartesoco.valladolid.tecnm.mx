<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

function response($success, $data = null, $message = '') {
    $response = ['success' => $success];
    if ($data !== null) $response['data'] = $data;
    if ($message) $response['message'] = $message;
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// ============================================
// REPORTE DE PRODUCTIVIDAD POR SOLAR
// ============================================

if ($action === 'productividad_solar') {
    $solar_id = isset($_GET['solar_id']) ? (int)$_GET['solar_id'] : 0;
    
    if (!$solar_id) {
        response(false, null, 'Se requiere un solar');
    }
    
    // Datos del solar
    $solar = $conn->query("SELECT * FROM solares WHERE id = $solar_id")->fetch_assoc();
    if (!$solar) {
        response(false, null, 'Solar no encontrado');
    }
    
    // Producciones del solar
    $producciones = $conn->query("
        SELECT p.*, c.nombre as cultivo_nombre 
        FROM produccion p 
        LEFT JOIN cultivos c ON p.cultivo_id = c.id 
        WHERE p.solar_id = $solar_id 
        ORDER BY p.created_at DESC
    ");
    
    $data = [];
    $total_cosechado = 0;
    $total_sembrado = 0;
    $registros = [];
    
    while ($row = $producciones->fetch_assoc()) {
        $registros[] = $row;
        $total_cosechado += $row['cantidad_cosechada'] ?? 0;
        $total_sembrado += $row['cantidad_sembrada'] ?? 0;
    }
    
    $data['solar'] = $solar;
    $data['total_producciones'] = count($registros);
    $data['total_cosechado'] = $total_cosechado;
    $data['total_sembrado'] = $total_sembrado;
    $data['rendimiento_promedio'] = count($registros) > 0 ? ($total_cosechado / count($registros)) : 0;
    $data['registros'] = $registros;
    
    response(true, $data);
}

// ============================================
// REPORTE DE PRODUCTIVIDAD POR CULTIVO
// ============================================

if ($action === 'productividad_cultivo') {
    $cultivo_id = isset($_GET['cultivo_id']) ? (int)$_GET['cultivo_id'] : 0;
    
    if (!$cultivo_id) {
        response(false, null, 'Se requiere un cultivo');
    }
    
    // Datos del cultivo
    $cultivo = $conn->query("SELECT * FROM cultivos WHERE id = $cultivo_id")->fetch_assoc();
    if (!$cultivo) {
        response(false, null, 'Cultivo no encontrado');
    }
    
    // Producciones del cultivo
    $producciones = $conn->query("
        SELECT p.*, s.nombre as solar_nombre 
        FROM produccion p 
        LEFT JOIN solares s ON p.solar_id = s.id 
        WHERE p.cultivo_id = $cultivo_id 
        ORDER BY p.created_at DESC
    ");
    
    $registros = [];
    $total_cosechado = 0;
    $total_sembrado = 0;
    
    while ($row = $producciones->fetch_assoc()) {
        $registros[] = $row;
        $total_cosechado += $row['cantidad_cosechada'] ?? 0;
        $total_sembrado += $row['cantidad_sembrada'] ?? 0;
    }
    
    $data = [
        'cultivo' => $cultivo,
        'total_producciones' => count($registros),
        'total_cosechado' => $total_cosechado,
        'total_sembrado' => $total_sembrado,
        'rendimiento_promedio' => count($registros) > 0 ? ($total_cosechado / count($registros)) : 0,
        'registros' => $registros
    ];
    
    response(true, $data);
}

// ============================================
// REPORTE GENERAL
// ============================================

if ($action === 'general') {
    $total_productores = $conn->query("SELECT COUNT(*) as total FROM productores")->fetch_assoc()['total'] ?? 0;
    $total_solares = $conn->query("SELECT COUNT(*) as total FROM solares")->fetch_assoc()['total'] ?? 0;
    $total_cultivos = $conn->query("SELECT COUNT(*) as total FROM cultivos")->fetch_assoc()['total'] ?? 0;
    $total_producciones = $conn->query("SELECT COUNT(*) as total FROM produccion")->fetch_assoc()['total'] ?? 0;
    $total_cosechado = $conn->query("SELECT SUM(cantidad_cosechada) as total FROM produccion")->fetch_assoc()['total'] ?? 0;
    $total_sembrado = $conn->query("SELECT SUM(cantidad_sembrada) as total FROM produccion")->fetch_assoc()['total'] ?? 0;
    
    // Últimas 10 producciones
    $recientes = $conn->query("
        SELECT p.*, s.nombre as solar_nombre, c.nombre as cultivo_nombre 
        FROM produccion p 
        LEFT JOIN solares s ON p.solar_id = s.id 
        LEFT JOIN cultivos c ON p.cultivo_id = c.id 
        ORDER BY p.created_at DESC LIMIT 10
    ");
    
    $ultimas = [];
    while ($row = $recientes->fetch_assoc()) {
        $ultimas[] = $row;
    }
    
    response(true, [
        'total_productores' => (int)$total_productores,
        'total_solares' => (int)$total_solares,
        'total_cultivos' => (int)$total_cultivos,
        'total_producciones' => (int)$total_producciones,
        'total_cosechado' => (float)$total_cosechado,
        'total_sembrado' => (float)$total_sembrado,
        'ultimas_producciones' => $ultimas
    ]);
}

response(false, null, 'Acción no válida');
$conn->close();
?>