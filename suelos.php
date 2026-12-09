<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}
require_once 'config.php';

$usuario_id = $_SESSION['usuario_id'] ?? 0;
$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
$esAdmin = (strpos($rolUsuario, 'admin') !== false || strpos($rolUsuario, 'super') !== false);

// LÓGICA PARA GUARDAR LOS DATOS DEL FORMULARIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = $conn->real_escape_string($_POST['codigo_solar']);
    $planta = (int)$_POST['numero_planta'];
    $humedad = (float)$_POST['humedad'];
    $temp = (float)$_POST['temperatura'];
    $ph = (float)$_POST['ph'];
    $cond = (float)$_POST['conductividad'];
    $n = (float)$_POST['nitrogeno'];
    $p = (float)$_POST['fosforo'];
    $k = (float)$_POST['potasio'];
    $fert = (float)$_POST['fertilidad'];
    $obs = $conn->real_escape_string($_POST['observaciones']);

    $sql = "INSERT INTO parametros_suelo (codigo_solar, numero_planta, humedad, temperatura, ph, conductividad, nitrogeno, fosforo, potasio, fertilidad, observaciones) 
            VALUES ('$codigo', $planta, $humedad, $temp, $ph, $cond, $n, $p, $k, $fert, '$obs')";
    
    if ($conn->query($sql)) {
        echo "<script>alert('Análisis de suelo guardado correctamente'); window.location.href='suelos.php';</script>";
    } else {
        echo "<script>alert('Error al guardar: " . $conn->error . "');</script>";
    }
}

// ==========================================
// AQUI ESTA LA MAGIA: FILTRAR POR USUARIO
// ==========================================
if ($esAdmin) {
    // Si eres admin, ves todo
    $resultado = $conn->query("SELECT * FROM parametros_suelo ORDER BY id DESC");
} else {
    // Si eres productor, primero sacamos tu código
    $resProd = $conn->query("SELECT codigo FROM productores WHERE usuario_id = $usuario_id LIMIT 1");
    $prod = $resProd->fetch_assoc();
    $mi_codigo = $prod['codigo'] ?? 'N/A';
    
    // Y solo mostramos TUS datos
    $resultado = $conn->query("SELECT * FROM parametros_suelo WHERE codigo_solar = '$mi_codigo' ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Análisis de Suelo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; min-height: 100vh; }
        .navbar { background: linear-gradient(135deg, #1a472a, #2d5a3d); color: white; padding: 0.8rem 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        .logo { font-size: 1.6rem; font-weight: bold; }
        .logo span { color: #8bc34a; }
        .nav-links { display: flex; gap: 0.3rem; list-style: none; flex-wrap: wrap; align-items: center; }
        .nav-links a { color: white; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 5px; transition: 0.3s; font-size: 0.8rem; }
        .nav-links a:hover { background: rgba(76, 175, 80, 0.4); }
        .nav-links a.active { background: #4CAF50; }
        .user-info { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .btn-logout { background: rgba(255,0,0,0.2); color: white; border: none; padding: 0.4rem 1rem; border-radius: 5px; cursor: pointer; font-size: 0.8rem; text-decoration: none; }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 0.85rem; font-weight: 600; margin-bottom: 0.3rem; color: #333; }
        .form-group input { padding: 0.6rem; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9rem; }
        .form-group input:focus { outline: none; border-color: #4CAF50; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 0.5rem; transition: 0.3s;}
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; transform: translateY(-2px);}
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.6rem; text-align: left; border-bottom: 2px solid #eee; text-transform: uppercase; font-size: 0.75rem; color: #2c3e50;}
        td { padding: 0.6rem; border-bottom: 1px solid #eee; }
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; background: #e3f2fd; color: #0d47a1; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            <li><a href="solares.php">🌿 Solares</a></li>
            <li><a href="cultivos.php">🌱 Cultivos</a></li>
            <li><a href="produccion.php">📊 Producción</a></li>
            <li><a href="suelos.php" class="active">🧪Suelos</a></li>
            <li><a href="reportes.php">📋 Reportes</a></li>
            <li><a href="alertas.php" class="active">🔔 Alertas</a></li>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>🧪 Análisis de Suelo y Nutrientes</h2>
                <p style="color:#7f8c8d; font-size:0.9rem;">Registra los parámetros fisicoquímicos de los solares</p>
            </div>
        </div>

        <!-- FORMULARIO -->
        <div class="card">
            <h3 style="color:#1a472a; margin-bottom:1rem; border-bottom:2px solid #8bc34a; padding-bottom:0.5rem;">Registrar Nuevos Parámetros</h3>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Código del Solar *</label>
                        <!-- Si no es admin, el código se autocompleta y se bloquea -->
                        <input type="text" name="codigo_solar" required placeholder="Ej: VAL-TES-GCP-01" style="text-transform: uppercase;" value="<?php echo !$esAdmin ? $mi_codigo : ''; ?>" <?php echo !$esAdmin ? 'readonly' : ''; ?>>
                    </div>
                    <div class="form-group">
                        <label>Número de Planta *</label>
                        <input type="number" name="numero_planta" required placeholder="1, 2, 3" min="1">
                    </div>
                    <div class="form-group">
                        <label>Humedad (%)</label>
                        <input type="number" step="0.1" name="humedad" placeholder="59.7">
                    </div>
                    <div class="form-group">
                        <label>Temp (°C)</label>
                        <input type="number" step="0.1" name="temperatura" placeholder="33.2">
                    </div>
                    <div class="form-group">
                        <label>pH</label>
                        <input type="number" step="0.1" name="ph" placeholder="7.3">
                    </div>
                    <div class="form-group">
                        <label>Conductividad</label>
                        <input type="number" step="0.1" name="conductividad" placeholder="704">
                    </div>
                    <div class="form-group">
                        <label>Nitrógeno (N)</label>
                        <input type="number" step="0.1" name="nitrogeno" placeholder="108">
                    </div>
                    <div class="form-group">
                        <label>Fósforo (P)</label>
                        <input type="number" step="0.1" name="fosforo" placeholder="296">
                    </div>
                    <div class="form-group">
                        <label>Potasio (K)</label>
                        <input type="number" step="0.1" name="potasio" placeholder="291">
                    </div>
                    <div class="form-group">
                        <label>Fertilidad Total</label>
                        <input type="number" step="0.1" name="fertilidad" placeholder="598">
                    </div>
                </div>
                <div class="form-group" style="margin-top: 1rem;">
                    <label>Observaciones</label>
                    <input type="text" name="observaciones" placeholder="Ej: La planta tiene frutos, se murió, etc.">
                </div>
                <button type="submit" class="btn btn-success" style="margin-top: 1rem;"><i class="fas fa-save"></i> Guardar Análisis</button>
            </form>
        </div>

        <!-- TABLA DE DATOS -->
        <div class="card">
            <h3 style="color:#1a472a; margin-bottom:1rem; border-bottom:2px solid #8bc34a; padding-bottom:0.5rem;">Historial de Análisis Registrados</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Solar</th><th>Planta</th><th>Humedad</th><th>Temp</th><th>pH</th><th>Cond.</th><th>N</th><th>P</th><th>K</th><th>Fertilidad</th><th>Obs.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado->num_rows > 0): ?>
                            <?php while($row = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="badge"><?php echo $row['codigo_solar']; ?></span></td>
                                    <td><strong><?php echo $row['numero_planta']; ?></strong></td>
                                    <td><?php echo $row['humedad']; ?>%</td>
                                    <td><?php echo $row['temperatura']; ?>°C</td>
                                    <td><?php echo $row['ph']; ?></td>
                                    <td><?php echo $row['conductividad']; ?></td>
                                    <td><?php echo $row['nitrogeno']; ?></td>
                                    <td><?php echo $row['fosforo']; ?></td>
                                    <td><?php echo $row['potasio']; ?></td>
                                    <td><?php echo $row['fertilidad']; ?></td>
                                    <td style="color:#e53935; font-weight:600;"><?php echo $row['observaciones']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="11" style="text-align:center; color:#999;">No hay análisis registrados aún para tu usuario.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>