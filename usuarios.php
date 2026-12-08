<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

$esSuper = isset($_SESSION['es_super']) && $_SESSION['es_super'] == true;
$esAdmin = isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';

if (!$esSuper) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🛡️ SuperUsuario - Solar Tesoco</title>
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
        .nav-links a.active { background: #e53935; }
        .user-info { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .badge-role { background: #e53935; padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.7rem; text-transform: uppercase; color: white; }
        .btn-logout { background: rgba(255,0,0,0.2); color: white; border: none; padding: 0.4rem 1rem; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 0.8rem; }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .alert-danger { background: #ffcdd2; color: #c62828; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border-left: 4px solid #e53935; }
        
        .table-container { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.6rem 0.8rem; text-align: left; font-weight: 600; border-bottom: 2px solid #eee; font-size: 0.75rem; text-transform: uppercase; color: #2c3e50; }
        td { padding: 0.5rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-super { background: #e53935; color: white; }
        
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 5px; cursor: pointer; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-danger { background: #e53935; color: white; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span> - Súper</div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            <li><a href="productores.php">🧑‍🌾 Productores</a></li>
            <li><a href="reportes.php">📋 Reportes</a></li>
            <li><a href="alertas.php">🔔 Alertas</a></li>
            <li><a href="usuarios.php" class="active">🛡️ Usuarios (Súper)</a></li>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'SuperUsuario'; ?></span>
            <span class="badge-role">⭐ SuperUsuario</span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>🛡️ Gestión de Cuentas</h2>
                <p class="subtitle">Zona restringida - Solo el SuperUsuario puede eliminar o desactivar usuarios</p>
            </div>
        </div>

        <div class="alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <strong>Cuidado:</strong> Al eliminar un usuario, también se eliminarán todos sus solares, cultivos y producciones asociadas. Esta acción no se puede deshacer.
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre Completo</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="7" class="text-center text-muted">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const miId = <?php echo $_SESSION['usuario_id'] ?? 0; ?>;

        async function cargarUsuarios() {
            try {
                const response = await fetch('api_usuarios.php?action=list');
                const data = await response.json();

                const tbody = document.getElementById('tableBody');
                if (data.success) {
                    if (data.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No hay usuarios</td></tr>`;
                        return;
                    }

                    tbody.innerHTML = data.data.map(u => {
                        const esSuper = u.es_super == 1;
                        const esMismo = u.id == miId;
                        
                        const rolBadge = esSuper 
                            ? `<span class="badge badge-super">⭐ Súper</span>` 
                            : `<span class="badge badge-info">${u.rol}</span>`;
                        
                        const estadoBadge = u.activo == 1 
                            ? `<span class="badge badge-success">✅ Activo</span>` 
                            : `<span class="badge badge-danger">⛔ Inactivo</span>`;

                        const btnEliminar = (!esMismo && !esSuper) 
                            ? `<button class="btn btn-danger btn-sm" onclick="eliminarUsuario(${u.id}, '${u.nombre_usuario}')"><i class="fas fa-trash"></i></button>`
                            : `<button class="btn btn-danger btn-sm" disabled title="No permitido"><i class="fas fa-lock"></i></button>`;

                        const btnToggle = (!esMismo && !esSuper)
                            ? (u.activo == 1 
                                ? `<button class="btn btn-warning btn-sm" onclick="toggleActivo(${u.id}, 0)"><i class="fas fa-user-slash"></i></button>`
                                : `<button class="btn btn-success btn-sm" onclick="toggleActivo(${u.id}, 1)"><i class="fas fa-user-check"></i></button>`)
                            : '';

                        return `
                        <tr>
                            <td>#${u.id}</td>
                            <td><strong>${u.nombre_usuario}</strong></td>
                            <td>${u.nombre_completo || '-'}</td>
                            <td>${u.email || '-'}</td>
                            <td>${rolBadge}</td>
                            <td>${estadoBadge}</td>
                            <td>
                                <div class="flex gap-1">
                                    ${btnToggle}
                                    ${btnEliminar}
                                </div>
                            </td>
                        </tr>
                        `;
                    }).join('');
                }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="7" class="text-center text-muted">Error al cargar</td></tr>`;
            }
        }

        async function eliminarUsuario(id, nombre) {
            if (confirm(`⚠️ ¿Estás seguro de eliminar al usuario "${nombre}"?\n\nSe borrarán TODOS sus datos asociados.`)) {
                try {
                    const response = await fetch(`api_usuarios.php?id=${id}`, { method: 'DELETE' });
                    const result = await response.json();
                    if (result.success) {
                        alert(result.message);
                        cargarUsuarios();
                    } else {
                        alert(result.message || 'Error');
                    }
                } catch (error) { alert('Error de conexión'); }
            }
        }

        async function toggleActivo(id, activo) {
            try {
                const response = await fetch(`api_usuarios.php?id=${id}&activo=${activo}`, { method: 'PATCH' });
                const result = await response.json();
                if (result.success) {
                    cargarUsuarios();
                } else {
                    alert(result.message || 'Error');
                }
            } catch (error) { alert('Error de conexión'); }
        }

        cargarUsuarios();
    </script>
</body>
</html>