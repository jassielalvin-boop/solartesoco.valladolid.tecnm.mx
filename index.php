<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

$esSuper = isset($_SESSION['rol']) && $_SESSION['rol'] === 'super';
$esAdmin = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['admin', 'super']);
$esProductor = isset($_SESSION['rol']) && $_SESSION['rol'] === 'productor';

$usuario_id = $_SESSION['usuario_id'] ?? 0;
$nombre_completo = $_SESSION['nombre_completo'] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; min-height: 100vh; }
        .navbar { background: linear-gradient(135deg, #1a472a, #2d5a3d); color: white; padding: 0.8rem 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        .logo { font-size: 1.6rem; font-weight: bold; }
        .logo span { color: #8bc34a; }
        .nav-links { display: flex; gap: 0.3rem; list-style: none; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 5px; transition: 0.3s; font-size: 0.8rem; }
        .nav-links a:hover { background: rgba(76, 175, 80, 0.4); }
        .nav-links a.active { background: #4CAF50; }
        .nav-links a.super-link { background: #e53935; }
        .nav-links a.super-link:hover { background: #c62828; }
        .user-info { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .user-info .badge-role { background: rgba(255,255,255,0.15); padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.7rem; text-transform: uppercase; }
        .user-info .badge-role.admin { background: #ff9800; color: #1a472a; }
        .user-info .badge-role.super { background: #e53935; color: white; }
        .btn-logout { background: rgba(255,0,0,0.2); color: white; border: none; padding: 0.4rem 1rem; border-radius: 5px; cursor: pointer; font-size: 0.8rem; text-decoration: none; }
        .btn-logout:hover { background: rgba(255,0,0,0.4); }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; padding: 1.2rem; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; }
        .stat-card .number { font-size: 2.2rem; font-weight: bold; color: #1a472a; }
        .stat-card .label { color: #7f8c8d; font-size: 0.8rem; margin-top: 0.2rem; }
        .stat-card .icon { font-size: 1.8rem; margin-bottom: 0.3rem; }
        .card { background: white; border-radius: 12px; padding: 1.2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 1.5rem; }
        .card-title { font-size: 1rem; font-weight: 600; color: #1a472a; margin-bottom: 1rem; }
        .card-title i { margin-right: 0.5rem; }
        .grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; }
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-warning { background: #fff3e0; color: #e65100; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-verified { background: #c8e6c9; color: #1b5e20; }
        .badge-unverified { background: #ffcdd2; color: #b71c1c; }
        .alerta-item { padding: 0.6rem 0.8rem; border-radius: 8px; margin-bottom: 0.5rem; border-left: 4px solid #2196F3; background: #f5f5f5; }
        .alerta-item.success { border-left-color: #4CAF50; background: #e8f5e9; }
        .alerta-item.info { border-left-color: #2196F3; background: #e3f2fd; }
        .alerta-item.warning { border-left-color: #ff9800; background: #fff3e0; }
        .alerta-item.danger { border-left-color: #e53935; background: #ffebee; }
        .alerta-item .titulo { font-weight: 600; font-size: 0.9rem; }
        .alerta-item .mensaje { font-size: 0.8rem; color: #666; }
        .alerta-item .fecha { font-size: 0.7rem; color: #999; }
        .text-muted { color: #999; }
        .text-center { text-align: center; }
        .flex { display: flex; }
        .flex-between { justify-content: space-between; }
        .flex-center { align-items: center; }
        .flex-wrap { flex-wrap: wrap; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.5rem 0.8rem; text-align: left; font-weight: 600; border-bottom: 2px solid #eee; font-size: 0.75rem; text-transform: uppercase; }
        td { padding: 0.4rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        .table-responsive { overflow-x: auto; }
        .info-box { padding: 0.5rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem; }
        .info-box.admin { background: #e8f5e9; border: 1px solid #a5d6a7; color: #2e7d32; }
        .info-box.super { background: #ffebee; border: 1px solid #ef9a9a; color: #b71c1c; }
        .info-box.productor { background: #e3f2fd; border: 1px solid #90caf9; color: #0d47a1; }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; }
            .grid-2 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 0.5rem; }
            .stat-card { padding: 0.8rem; }
            .stat-card .number { font-size: 1.5rem; }
            .page-header h2 { font-size: 1.3rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php" class="active">📊 Dashboard</a></li>
            
            <?php if ($esAdmin): ?>
                <li><a href="productores.php">🧑‍🌾 Productores</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php else: ?>
                <li><a href="solares.php">🌿 Solares</a></li>
                <li><a href="cultivos.php">🌱 Cultivos</a></li>
                <li><a href="produccion.php">📊 Producción</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php endif; ?>
            
            <?php if ($esSuper): ?>
                <li><a href="usuarios.php" class="super-link">🛡️ Usuarios (Súper)</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $nombre_completo; ?></span>
            <span class="badge-role <?php echo $esSuper ? 'super' : ($esAdmin ? 'admin' : ''); ?>">
                <?php 
                if ($esSuper) echo '⭐ Súper';
                elseif ($esAdmin) echo 'Admin';
                else echo 'Productor';
                ?>
            </span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>📊 Dashboard</h2>
                <p class="subtitle">
                    <?php if ($esSuper): ?>
                        Panel de control del <strong>SuperUsuario</strong> - Acceso total
                    <?php elseif ($esAdmin): ?>
                        Resumen general de <strong>TODOS</strong> los productores de Tesoco
                    <?php else: ?>
                        Resumen de <strong>TUS</strong> solares y producción
                    <?php endif; ?>
                </p>
            </div>
            <div id="fechaActual" style="color:#7f8c8d; font-size:0.9rem;"></div>
        </div>

        <!-- MENSAJE SEGÚN ROL -->
        <?php if ($esSuper): ?>
            <div class="info-box super">
                <i class="fas fa-shield-alt"></i> Has iniciado sesión como <strong>SuperUsuario</strong> - Tienes acceso a la gestión de cuentas de usuario
            </div>
        <?php elseif ($esAdmin): ?>
            <div class="info-box admin">
                <i class="fas fa-user-shield"></i> Has iniciado sesión como <strong>Administrador</strong> - Viendo el resumen de <strong>TODOS los productores</strong>
            </div>
        <?php else: ?>
            <div class="info-box productor">
                <i class="fas fa-user"></i> Has iniciado sesión como <strong>Productor</strong> - Viendo el resumen de <strong>TUS solares</strong>
            </div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats-grid">
            <?php if ($esAdmin): ?>
                <div class="stat-card">
                    <div class="icon">👥</div>
                    <div class="number" id="totalProductores">0</div>
                    <div class="label">Total Productores</div>
                </div>
                <div class="stat-card">
                    <div class="icon">✅</div>
                    <div class="number" id="productoresVerificados">0</div>
                    <div class="label">Verificados</div>
                </div>
                <div class="stat-card">
                    <div class="icon">🌿</div>
                    <div class="number" id="totalSolares">0</div>
                    <div class="label">Solares Registrados</div>
                </div>
                <div class="stat-card">
                    <div class="icon">📋</div>
                    <div class="number" id="totalAlertas">0</div>
                    <div class="label">Alertas Pendientes</div>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <div class="icon">🌿</div>
                    <div class="number" id="misSolares">0</div>
                    <div class="label">Mis Solares</div>
                </div>
                <div class="stat-card">
                    <div class="icon">🌱</div>
                    <div class="number" id="misCultivos">0</div>
                    <div class="label">Mis Cultivos</div>
                </div>
                <div class="stat-card">
                    <div class="icon">📊</div>
                    <div class="number" id="misProducciones">0</div>
                    <div class="label">Mis Producciones</div>
                </div>
                <div class="stat-card">
                    <div class="icon">⚖️</div>
                    <div class="number" id="miRendimiento">0%</div>
                    <div class="label">Rendimiento Prom.</div>
                </div>
            <?php endif; ?>
        </div>

        <!-- GRID -->
        <div class="grid-2">
            <?php if ($esAdmin): ?>
                <div class="card">
                    <div class="card-title"><i class="fas fa-user-plus"></i> Últimos Productores</div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>#</th><th>Nombre</th><th>Tipo</th><th>Verificado</th></tr></thead>
                            <tbody id="tablaRecientes"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-title"><i class="fas fa-bell"></i> Alertas Recientes</div>
                    <div id="alertasRecientes"></div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-title"><i class="fas fa-seedling"></i> Mis Últimas Producciones</div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>#</th><th>Solar</th><th>Cultivo</th><th>Cosechado</th></tr></thead>
                            <tbody id="tablaMisProducciones"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-title"><i class="fas fa-bell"></i> Mis Alertas</div>
                    <div id="alertasRecientes"></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const esAdmin = <?php echo $esAdmin ? 'true' : 'false'; ?>;
        const usuarioId = <?php echo $usuario_id; ?>;

        document.getElementById('fechaActual').textContent = new Date().toLocaleDateString('es-MX', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
        });

                async function cargarDashboardAdmin() {
            try {
                const response = await fetch('api_dashboard.php?action=resumen&nocache=' + new Date().getTime());
                const result = await response.json();
                
                // Verificamos que la respuesta sea exitosa
                if (result.success && result.data) {
                    // ¡AQUÍ ESTÁ EL TRUCO! Accedemos a result.data
                    const d = result.data;
                    document.getElementById('totalProductores').textContent = d.total_productores || 0;
                    document.getElementById('productoresVerificados').textContent = d.verificados || 0;
                    document.getElementById('totalSolares').textContent = d.total_solares || 0;
                    document.getElementById('totalAlertas').textContent = d.total_alertas || 0;
                } else {
                    console.error("Error en los datos del admin:", result);
                }
            } catch (e) {
                console.error("Error al conectar con la API del admin:", e);
            }
        }

        async function cargarRecientesAdmin() {
            try {
                const response = await fetch('api_productores.php?action=list&limit=5');
                const data = await response.json();
                const tbody = document.getElementById('tablaRecientes');
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.map((p, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td><strong>${p.nombre} ${p.apellidos}</strong></td>
                            <td><span class="badge badge-info">${p.tipo_productor}</span></td>
                            <td><span class="badge ${p.verificado ? 'badge-verified' : 'badge-unverified'}">${p.verificado ? '✅' : '🔓'}</span></td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay productores</td></tr>';
                }
            } catch (e) { console.error(e); }
        }

                async function cargarDashboardProductor() {
            try {
                const url = 'api_dashboard.php?action=mis_datos&usuario_id=' + usuarioId + '&nocache=' + new Date().getTime();
                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success && result.data) {
                    const d = result.data;
                    document.getElementById('misSolares').textContent = d.mis_solares;
                    document.getElementById('misCultivos').textContent = d.mis_cultivos;
                    document.getElementById('misProducciones').textContent = d.mis_producciones;
                    document.getElementById('miRendimiento').textContent = Math.round(d.mi_rendimiento) + '%';
                }
            } catch (e) { console.error(e); }
        }

        async function cargarMisProducciones() {
            try {
                const response = await fetch(`api_produccion.php?action=mis_datos&nocache=` + new Date().getTime());
                const data = await response.json();
                const tbody = document.getElementById('tablaMisProducciones');
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.slice(0, 5).map((p, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td><strong>${p.solar_nombre || '-'}</strong></td>
                            <td>${p.cultivo_nombre || '-'}</td>
                            <td>${p.cantidad_cosechada || '-'} ${p.unidad_medida || 'kg'}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No tienes producciones</td></tr>';
                }
            } catch (e) { console.error(e); }
        }

        async function cargarAlertasRecientes() {
            try {
                const response = await fetch('api_alertas.php?action=list&limit=3');
                const data = await response.json();
                const container = document.getElementById('alertasRecientes');
                if (data.success && data.data.length > 0) {
                    container.innerHTML = data.data.map(a => `
                        <div class="alerta-item ${a.tipo}">
                            <div class="flex flex-between">
                                <span class="titulo">${a.titulo}</span>
                                <span class="fecha">${new Date(a.created_at).toLocaleDateString()}</span>
                            </div>
                            <div class="mensaje">${a.mensaje}</div>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = '<div class="text-muted" style="padding:0.5rem;">No hay alertas</div>';
                }
            } catch (e) { console.error(e); }
        }

        // Ejecutar al cargar la página
        document.addEventListener("DOMContentLoaded", () => {
            if (esAdmin) {
                cargarDashboardAdmin();
                cargarRecientesAdmin();
            } else {
                cargarDashboardProductor();
                cargarMisProducciones();
                
                // ¡AQUÍ ESTÁ LA MAGIA! Se actualiza automáticamente cada 5 segundos
                setInterval(cargarDashboardProductor, 5000);
                setInterval(cargarMisProducciones, 5000);
            }
            cargarAlertasRecientes();
        });
    </script>
</body>
</html>