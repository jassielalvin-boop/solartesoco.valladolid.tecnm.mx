<?php
// ============================================
// REGISTRAR - Página de registro de productores (ANONIMIZADO)
// ============================================

require_once 'config.php';

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true) {
    header('Location: index.php');
    exit();
}

$error = '';
$mensaje_exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibir datos del formulario
    $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $tipo_productor = $_POST['tipo_productor'] ?? 'familiar';

    // Validaciones
    if (empty($codigo) || empty($email) || empty($password)) {
        $error = 'El código, email y contraseña son obligatorios';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar que el código o email no existan
        $check = $conn->prepare("SELECT id FROM usuarios WHERE nombre_usuario = ? OR email = ?");
        $check->bind_param("ss", $codigo, $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = 'Este código o email ya está registrado';
        }
    }

    if (empty($error)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Usamos el código como nombre completo para evitar dejar el campo vacío en la tabla usuarios
        $nombre_completo = "Productor " . $codigo; 

        $conn->begin_transaction();

        try {
            // 1. Insertar usuario (Rol: productor)
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre_usuario, email, password, nombre_completo, rol) VALUES (?, ?, ?, ?, 'productor')");
            $stmt->bind_param("ssss", $codigo, $email, $password_hash, $nombre_completo);
            $stmt->execute();
            $usuario_id = $conn->insert_id;

            // 2. Insertar productor (SOLO con código, email y tipo)
            // NOTA: Asegúrate de haber ejecutado la instrucción SQL para agregar la columna 'codigo' y quitar nombre/apellidos
            $stmt2 = $conn->prepare("INSERT INTO productores (usuario_id, codigo, email, tipo_productor) VALUES (?, ?, ?, ?)");
            $stmt2->bind_param("isss", $usuario_id, $codigo, $email, $tipo_productor);
            $stmt2->execute();

            $conn->commit();

            // Redirigir al login con mensaje de éxito
            header('Location: login.php?registro=ok');
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error al guardar en la base de datos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Registro Anónimo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a472a, #2d5a3d);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        .registro-container {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            max-width: 450px; /* Un poco más angosto porque hay menos campos */
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .logo { text-align: center; font-size: 2.5rem; font-weight: bold; color: #1a472a; }
        .logo span { color: #4CAF50; }
        .subtitle { text-align: center; color: #7f8c8d; margin: 0.5rem 0 2rem; font-size: 0.95rem; }
        .info-box {
            background: #e3f2fd; color: #0d47a1; 
            padding: 0.8rem; border-radius: 8px; 
            font-size: 0.85rem; margin-bottom: 1.5rem;
            border-left: 4px solid #2196F3;
        }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.3rem; font-weight: 600; color: #333; font-size: 0.9rem; }
        .form-group label .required { color: #e53935; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: 0.3s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4CAF50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); }
        .btn {
            width: 100%;
            padding: 0.9rem;
            background: linear-gradient(135deg, #4CAF50, #388E3C);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(76,175,80,0.4); }
        .error-msg {
            background: #ffcdd2; color: #c62828;
            padding: 0.8rem; border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            text-align: center;
        }
        .footer { text-align: center; margin-top: 1.5rem; color: #999; font-size: 0.8rem; }
        .link { color: #4CAF50; text-decoration: none; font-weight: 600; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="registro-container">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <p class="subtitle">Registro de Productor</p>

        <div class="info-box">
            <i class="fas fa-shield-alt"></i> <strong>Privacidad garantizada:</strong> Para proteger sus datos personales, utilice el código asignado a su solar (Ej: VAL-TES-GCP-01).
        </div>

        <?php if ($error): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Código del Solar / Productor <span class="required">*</span></label>
                <input type="text" name="codigo" required placeholder="Ej: VAL-TES-GCP-01" style="text-transform: uppercase;">
            </div>
            
            <div class="form-group">
                <label>Correo Electrónico <span class="required">*</span></label>
                <input type="email" name="email" required placeholder="Ej: correo@ejemplo.com">
            </div>
            
            <div class="form-group">
                <label>Contraseña <span class="required">*</span></label>
                <input type="password" name="password" required placeholder="Mínimo 6 caracteres" minlength="6">
            </div>
            
            <div class="form-group">
                <label>Tipo de Productor</label>
                <select name="tipo_productor">
                    <option value="familiar">Familiar</option>
                    <option value="comunitario">Comunitario</option>
                    <option value="particular">Particular</option>
                </select>
            </div>
            
            <button type="submit" class="btn"><i class="fas fa-user-shield"></i> Registrarse</button>
        </form>

        <div style="text-align:center;margin-top:1.5rem;font-size:0.85rem;color:#666;">
            ¿Ya tienes cuenta? <a href="login.php" class="link">Inicia sesión aquí</a>
        </div>

        <div class="footer">
            <p>© 2026 Solar Tesoco - Datos Protegidos</p>
        </div>
    </div>
</body>
</html>