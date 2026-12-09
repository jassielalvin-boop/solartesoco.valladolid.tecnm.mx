<?php
// api_productores.php - Versión Final Adaptada
session_start();
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once 'config.php';

    if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // 1. OBTENER LISTA DE PRODUCTORES
    if ($method === 'GET' && ($action === 'list' || $action === '')) {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $search = isset($_GET['search']) ? '%' . $conn->real_escape_string($_GET['search']) . '%' : '';
        $tipo = isset($_GET['tipo']) ? $conn->real_escape_string($_GET['tipo']) : '';
        $estado = isset($_GET['estado']) ? $conn->real_escape_string($_GET['estado']) : '';

        $offset = ($page - 1) * $limit;
        $where = [];

        if ($search) {
            $where[] = "(codigo LIKE '$search' OR email LIKE '$search')";
        }
        if ($tipo) {
            $where[] = "tipo_productor = '$tipo'";
        }
        if ($estado !== '') {
            $where[] = "activo = " . ($estado === 'activo' ? 1 : 0);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countQuery = "SELECT COUNT(*) as total FROM productores $whereClause";
        $total = $conn->query($countQuery)->fetch_assoc()['total'] ?? 0;

        $query = "SELECT * FROM productores $whereClause ORDER BY id DESC LIMIT $limit OFFSET $offset";
        $result = $conn->query($query);

        $productores = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $productores[] = $row;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => $productores,
            'pagination' => [
                'total' => (int)$total,
                'page' => $page,
                'totalPages' => ceil($total / max($limit, 1)),
                'limit' => $limit
            ]
        ]);
        exit();
    }

    // 2. OBTENER UN PRODUCTOR POR ID
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $result = $conn->query("SELECT * FROM productores WHERE id = $id");
        if ($result && $result->num_rows > 0) {
            echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No encontrado']);
        }
        exit();
    }

    // 3. CREAR NUEVO PRODUCTOR (Solo con las columnas que SÍ existen)
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $codigo = $conn->real_escape_string($data['codigo'] ?? '');
        $email = $conn->real_escape_string($data['email'] ?? '');
        $tipo = $conn->real_escape_string($data['tipo_productor'] ?? 'familiar');
        $verificado = (int)($data['verificado'] ?? 0);
        
        if (empty($codigo)) {
            echo json_encode(['success' => false, 'message' => 'El código es obligatorio']);
            exit();
        }

        // Insertamos SOLO las columnas que sabemos que existen en tu BD
        $query = "INSERT INTO productores (codigo, email, tipo_productor, verificado, activo) 
                  VALUES ('$codigo', '$email', '$tipo', $verificado, 1)";

        if ($conn->query($query)) {
            echo json_encode(['success' => true, 'message' => 'Productor creado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error en la BD: ' . $conn->error]);
        }
        exit();
    }

    // 4. ACTUALIZAR PRODUCTOR (Evitando tocar nombre/apellidos)
    if ($method === 'PUT' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $data = json_decode(file_get_contents('php://input'), true);
        
        $sets = [];
        foreach ($data as $key => $value) {
            if ($key === 'id' || $key === 'codigo' || $key === 'nombre' || $key === 'apellidos') continue; 
            if ($key === 'activo' || $key === 'verificado') {
                $sets[] = "$key = " . (int)$value;
            } else {
                $val = $conn->real_escape_string($value);
                $sets[] = "$key = '$val'";
            }
        }

        if (empty($sets)) {
            echo json_encode(['success' => false, 'message' => 'No hay datos para actualizar']);
            exit();
        }

        $query = "UPDATE productores SET " . implode(', ', $sets) . " WHERE id = $id";
        if ($conn->query($query)) {
            echo json_encode(['success' => true, 'message' => 'Productor actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error en la BD: ' . $conn->error]);
        }
        exit();
    }

    // 5. ELIMINAR PRODUCTOR
    if ($method === 'DELETE' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        if ($conn->query("DELETE FROM productores WHERE id = $id")) {
            echo json_encode(['success' => true, 'message' => 'Productor eliminado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error en la BD: ' . $conn->error]);
        }
        exit();
    }

} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor: ' . $e->getMessage()]);
}
?>