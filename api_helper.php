<?php
function getProductorId($conn, $usuario_id) {
    if (!$usuario_id) return null;
    $stmt = $conn->prepare("SELECT id FROM productores WHERE usuario_id = ? LIMIT 1");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        return (int)$result->fetch_assoc()['id'];
    }
    return null;
}

function esSuper() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'super';
}

function esAdmin() {
    return isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['admin', 'super']);
}

function getUsuarioId() {
    return $_SESSION['usuario_id'] ?? 0;
}
?>