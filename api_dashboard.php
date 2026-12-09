<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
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

if ($action === 'resumen') {
    $total_productores = $conn->query("SELECT COUNT(*) as total FROM productores")->fetch_assoc()['total'] ?? 0;
    $verificados = $conn->query("SELECT COUNT(*) as total FROM productores WHERE verificado = 1")->fetch_assoc()['total'] ?? 0;
    $total_solares = $conn->query("SELECT COUNT(*) as total FROM solares")->fetch_assoc()['total'] ?? 0;
    $total_cultivos = $conn->query("SELECT COUNT(*) as total FROM cultivos")->fetch_assoc()['total'] ?? 0;
    $total_alertas = $conn->query("SELECT COUNT(*) as total FROM alertas WHERE leido = 0")->fetch_assoc()['total'] ?? 0;

    response(true, [
        'total_productores' => (int)$total_productores,
        'verificados' => (int)$verificados,
        'total_solares' => (int)$total_solares,
        'total_cultivos' => (int)$total_cultivos,
        'total_alertas' => (int)$total_alertas
    ]);
}

if ($action === 'mis_datos') {
    $usuario_id = 0;
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['usuario_id'])) $usuario_id = $_SESSION['usuario_id'];
    elseif (isset($_GET['usuario_id'])) $usuario_id = (int)$_GET['usuario_id'];
    
    if (!$usuario_id) response(false, null, 'Usuario no especificado');
    
    $prodResult = $conn->query("SELECT id FROM productores WHERE usuario_id = $usuario_id");
    if ($prodResult && $prodResult->num_rows > 0) {
        $productor_id = $prodResult->fetch_assoc()['id'];
    } else {
        response(true, ['mis_solares'=>0, 'mis_cultivos'=>0, 'mis_producciones'=>0, 'mi_rendimiento'=>0]);
    }
    
    // 1. Solares directos
    $mis_solares = $conn->query("SELECT COUNT(*) as total FROM solares WHERE productor_id = $productor_id")->fetch_assoc()['total'] ?? 0;
    
    // 2. Cultivos directos de la tabla cultivos (¡AQUÍ ESTABA EL ERROR!)
    $mis_cultivos = $conn->query("SELECT COUNT(*) as total FROM cultivos WHERE productor_id = $productor_id")->fetch_assoc()['total'] ?? 0;
    
    // 3. Producciones
    $solares_ids = [];
    $res_solares = $conn->query("SELECT id FROM solares WHERE productor_id = $productor_id");
    while ($row = $res_solares->fetch_assoc()) $solares_ids[] = $row['id'];
    
    $mis_producciones = 0;
    $mi_rendimiento = 0;
    
    if (!empty($solares_ids)) {
        $ids_str = implode(',', $solares_ids);
        $mis_producciones = $conn->query("SELECT COUNT(*) as total FROM produccion WHERE solar_id IN ($ids_str)")->fetch_assoc()['total'] ?? 0;
        $rend = $conn->query("SELECT AVG(rendimiento) as prom FROM produccion WHERE solar_id IN ($ids_str) AND rendimiento IS NOT NULL")->fetch_assoc();
        $mi_rendimiento = round($rend['prom'] ?? 0, 2);
    }
    
    response(true, [
        'mis_solares' => (int)$mis_solares,
        'mis_cultivos' => (int)$mis_cultivos,
        'mis_producciones' => (int)$mis_producciones,
        'mi_rendimiento' => (float)$mi_rendimiento
    ]);
}
$conn->close();
?>