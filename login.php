<?php
// ============================================
// LOGIN - Página de inicio de sesión
// ============================================

require_once 'config.php';

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true) {
    header('Location: index.php');
    exit();
}

// Variables para mensajes
$error = isset($_GET['error']) ? $_GET['error'] : '';
$registro = isset($_GET['registro']) ? $_GET['registro'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Iniciar Sesión</title>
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
        .login-container {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .logo { text-align: center; font-size: 2.8rem; font-weight: bold; color: #1a472a; }
        .logo span { color: #4CAF50; }
        .subtitle { text-align: center; color: #7f8c8d; margin: 0.5rem 0 2rem; font-size: 0.95rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.3rem; font-weight: 600; color: #333; font-size: 0.9rem; }
        .form-group input {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: 0.3s;
        }
        .form-group input:focus { outline: none; border-color: #4CAF50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); }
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
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(76,175,80,0.4); }
        .error-msg {
            background: #ffcdd2; color: #c62828;
            padding: 0.8rem; border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            text-align: center;
        }
        .error-msg.hidden { display: none; }
        .success-msg {
            background: #c8e6c9; color: #2e7d32;
            padding: 0.8rem; border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            text-align: center;
        }
        .success-msg.hidden { display: none; }
        .footer { text-align: center; margin-top: 1.5rem; color: #999; font-size: 0.8rem; }
        .link { color: #4CAF50; text-decoration: none; font-weight: 600; }
        .link:hover { text-decoration: underline; }
        @media (max-width: 480px) {
            .login-container { padding: 1.5rem; }
            .logo { font-size: 2rem; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <p class="subtitle">Sistema de control y distribución de productos</p>

        <!-- Mensaje de error -->
        <div id="errorMsg" class="error-msg <?php echo $error === '1' ? '' : 'hidden'; ?>">
            <i class="fas fa-exclamation-circle"></i> <span id="errorText">Usuario o contraseña incorrectos</span>
        </div>

        <!-- Mensaje de éxito (registro) -->
        <div id="successMsg" class="success-msg <?php echo $registro === 'ok' ? '' : 'hidden'; ?>">
            <i class="fas fa-check-circle"></i> <span id="successText">¡Registro exitoso! Ahora puedes iniciar sesión</span>
        </div>

        <form action="validar_login.php" method="POST">
            <div class="form-group">
                <label><i class="fas fa-user"></i>Clave de productor</label>
                <input type="text" id="usuarioInput" name="usuario" placeholder="Ingresa tu clave de productor" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Contraseña</label>
                <input type="password" name="password" placeholder="Ingresa tu contraseña" required>
            </div>
            <button type="submit" class="btn"><i class="fas fa-sign-in-alt"></i> Iniciar Sesión</button>
        </form>

        <div style="text-align:center;margin-top:1rem;font-size:0.85rem;color:#666;">
            ¿No tienes cuenta? <a href="registrar.php" class="link">Regístrate aquí</a>
        </div>

        <div class="footer">
            <p>© 2026 Solar Tesoco - Todos los derechos reservados</p>
        </div>
    </div>
</body>
</html>