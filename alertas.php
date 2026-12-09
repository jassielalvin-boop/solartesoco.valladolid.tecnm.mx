<?php
// ============================================
// VERIFICAR SESIÓN
// ============================================
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

// LÓGICA DE ROLES CORREGIDA
$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
$esAdmin = (strpos($rolUsuario, 'admin') !== false || strpos($rolUsuario, 'super') !== false);
$esSuper = (strpos($rolUsuario, 'super') !== false);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Alertas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ... (Mismos estilos que ya tenías) ... */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; min-height: 100vh; }
        .navbar { background: linear-gradient(135deg, #1a472a, #2d5a3d); color: white; padding: 0.8rem 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        .logo { font-size: 1.6rem; font-weight: bold; }
        .logo span { color: #8bc34a; }
        .nav-links { display: flex; gap: 0.3rem; list-style: none; flex-wrap: wrap; align-items: center;}
        .nav-links a { color: white; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 5px; transition: 0.3s; font-size: 0.8rem; }
        .nav-links a:hover { background: rgba(76, 175, 80, 0.4); }
        .nav-links a.active { background: #4CAF50; }
        .user-info { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .btn-logout { background: rgba(255,0,0,0.2); color: white; border: none; padding: 0.4rem 1rem; border-radius: 5px; cursor: pointer; transition: 0.3s; font-size: 0.8rem; text-decoration: none; }
        .btn-logout:hover { background: rgba(255,0,0,0.4); }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 5px; cursor: pointer; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; transform: translateY(-2px); }
        .btn-danger { background: #e53935; color: white; }
        .btn-danger:hover { background: #c62828; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; transform: translateY(-2px); }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        .filters { display: flex; gap: 0.8rem; flex-wrap: wrap; background: white; padding: 0.8rem 1.2rem; border-radius: 10px; margin-bottom: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); align-items: center; }
        .filters select { padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; font-size: 0.9rem; cursor: pointer; outline: none; min-width: 150px; }
        .filters select:focus { border-color: #4CAF50; }
        .table-container { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.6rem 0.8rem; text-align: left; font-weight: 600; border-bottom: 2px solid #eee; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #2c3e50; }
        td { padding: 0.5rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; text-transform: capitalize;}
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-warning { background: #fff3e0; color: #e65100; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 1rem; padding: 0.8rem; border-top: 1px solid #eee; }
        .pagination button { padding: 0.3rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; cursor: pointer; transition: 0.3s; }
        .pagination button:hover:not(:disabled) { background: #f5f5f5; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .pagination span { font-size: 0.9rem; color: #555; }
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; animation: fadeIn 0.3s; }
        .modal.active { display: flex; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-content { background: white; border-radius: 12px; max-width: 600px; width: 95%; max-height: 90vh; overflow-y: auto; padding: 1.5rem; animation: slideIn 0.3s; }
        @keyframes slideIn { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
        .modal-header h3 { color: #1a472a; font-size: 1.3rem; }
        .close-modal { font-size: 1.8rem; cursor: pointer; color: #999; transition: 0.3s; line-height: 1; }
        .close-modal:hover { color: #333; transform: rotate(90deg); }
        .form-group { margin-bottom: 0.8rem; }
        .form-group label { display: block; margin-bottom: 0.2rem; font-weight: 600; color: #333; font-size: 0.85rem; }
        .form-group label .required { color: #e53935; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9rem; transition: 0.3s; font-family: inherit; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #4CAF50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
        .form-actions { display: flex; justify-content: flex-end; gap: 0.8rem; margin-top: 1rem; padding-top: 0.8rem; border-top: 1px solid #f0f0f0; }
    </style>
</head>
<body>

    <!-- ============================================
    NAVBAR CORREGIDO
    ============================================ -->
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            
            <?php if ($esAdmin): ?>
                <!-- SI ES ADMIN O SÚPER -->
                <li><a href="productores.php">🧑‍🌾 Productores</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php" class="active">🔔 Alertas</a></li>
                
                <?php if ($esSuper): ?>
                    <!-- BOTÓN EXCLUSIVO DEL SÚPER -->
                    <li><a href="usuarios.php" style="background-color: #d32f2f; color: white; border-radius: 5px; margin-left: 10px;">👥 Usuarios (Súper)</a></li>
                <?php endif; ?>

            <?php else: ?>
                <!-- SI ES PRODUCTOR -->
                <li><a href="solares.php">🌿 Solares</a></li>
                <li><a href="cultivos.php">🌱 Cultivos</a></li>
                <li><a href="produccion.php">📊 Producción</a></li>
                <li><a href="suelos.php">🧪 Suelos</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php" class="active">🔔 Alertas</a></li>
            <?php endif; ?>
        </ul>

        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            
            <!-- ETIQUETAS DE ROL CORREGIDAS -->
            <?php if ($esSuper): ?>
                <span style="background: #d32f2f; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">⭐ SÚPER</span>
            <?php elseif ($esAdmin): ?>
                <span style="background: #ff9800; color: #1a472a; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">ADMIN</span>
            <?php else: ?>
                <span style="background: rgba(255,255,255,0.15); padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px;"><?php echo $rolUsuario; ?></span>
            <?php endif; ?>
            
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <!-- CONTENIDO -->
    <div class="container">
        <div class="page-header">
            <div>
                <h2>🔔 Monitoreo y Alertas</h2>
                <p class="subtitle">
                    <?php if ($esAdmin): ?>
                        Gestiona las alertas para los productores
                    <?php else: ?>
                        Alertas enviadas por el administrador
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($esAdmin): ?>
                <button class="btn btn-success" onclick="abrirModal()"><i class="fas fa-plus"></i> Nueva Alerta</button>
            <?php endif; ?>
        </div>

        <!-- FILTROS -->
        <div class="filters">
            <select id="filtroLeido" onchange="cargarAlertas()">
                <option value="">Todas las alertas</option>
                <option value="false">No leídas</option>
                <option value="true">Leídas</option>
            </select>
            <span id="contadorNoLeidas" style="background:#e53935;color:white;padding:0.2rem 0.8rem;border-radius:20px;font-size:0.8rem;display:none;">0 no leídas</span>
        </div>

        <!-- TABLA -->
        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Mensaje</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="7" class="text-center text-muted">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <button id="prevBtn" onclick="cambiarPagina(-1)" disabled><i class="fas fa-chevron-left"></i></button>
                <span id="pageInfo">Página 1 de 1</span>
                <button id="nextBtn" onclick="cambiarPagina(1)" disabled><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>

    <!-- MODAL -->
    <?php if ($esAdmin): ?>
    <div class="modal" id="modalAlerta">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">➕ Nueva Alerta</h3>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form id="alertaForm" onsubmit="guardarAlerta(event)">
                <input type="hidden" id="editId">
                <div class="form-group">
                    <label>Título <span class="required">*</span></label>
                    <input type="text" id="titulo" required placeholder="Ej: Bajo rendimiento">
                </div>
                <div class="form-group">
                    <label>Mensaje <span class="required">*</span></label>
                    <textarea id="mensaje" required rows="3" placeholder="Describe la alerta..."></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo</label>
                        <select id="tipo">
                            <option value="info">ℹ️ Información</option>
                            <option value="success">✅ Éxito</option>
                            <option value="warning">⚠️ Advertencia</option>
                            <option value="danger">❌ Error</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Solar (opcional)</label>
                        <select id="solar_id">
                            <option value="">Ninguno</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- JAVASCRIPT -->
    <script>
        const esAdmin = <?php echo $esAdmin ? 'true' : 'false'; ?>;
        let paginaActual = 1;
        const LIMITE = 10;

        async function cargarSolaresSelect() {
            if (!esAdmin) return;
            try {
                const response = await fetch('api_produccion.php?action=solares');
                const data = await response.json();
                if (data.success) {
                    const select = document.getElementById('solar_id');
                    if (select) {
                        select.innerHTML = '<option value="">Ninguno</option>';
                        data.data.forEach(s => {
                            select.innerHTML += `<option value="${s.id}">${s.nombre}</option>`;
                        });
                    }
                }
            } catch (e) { console.error('Error', e); }
        }

        async function cargarAlertas() {
            try {
                const params = { action: 'list', page: paginaActual, limit: LIMITE };
                const leido = document.getElementById('filtroLeido').value;
                if (leido !== '') params.leido = leido;
                
                const query = new URLSearchParams(params);
                const response = await fetch(`api_alertas.php?${query}`);
                const data = await response.json();

                if (data.success) {
                    renderTabla(data.data);
                    renderPaginacion(data.pagination);
                    
                    const noLeidas = data.data.filter(a => !a.leido).length;
                    const contador = document.getElementById('contadorNoLeidas');
                    if (noLeidas > 0) {
                        contador.style.display = 'inline';
                        contador.textContent = `${noLeidas} no leídas`;
                    } else {
                        contador.style.display = 'none';
                    }
                } else { throw new Error(data.message || 'Error al cargar'); }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="7" class="text-center text-muted">Error: ${error.message}</td></tr>`;
            }
        }

        function renderTabla(alertas) {
            const tbody = document.getElementById('tableBody');
            if (!alertas || alertas.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No hay alertas</td></tr>`;
                return;
            }

            const tiposBadge = { 'info': 'badge-info', 'success': 'badge-success', 'warning': 'badge-warning', 'danger': 'badge-danger' };

            tbody.innerHTML = alertas.map(a => `
                <tr>
                    <td>#${a.id}</td>
                    <td><strong>${a.titulo}</strong></td>
                    <td>${a.mensaje}</td>
                    <td><span class="badge ${tiposBadge[a.tipo] || 'badge-info'}">${a.tipo}</span></td>
                    <td><span class="badge ${a.leido ? 'badge-success' : 'badge-warning'}">${a.leido ? '✅ Leído' : '🔔 No leído'}</span></td>
                    <td>${new Date(a.created_at).toLocaleDateString()}</td>
                    <td>
                        <div class="flex gap-1">
                            ${!a.leido ? `<button class="btn btn-primary btn-sm" onclick="marcarLeido(${a.id})" title="Marcar leído"><i class="fas fa-check"></i></button>` : ''}
                            ${esAdmin ? `<button class="btn btn-danger btn-sm" onclick="eliminarAlerta(${a.id})" title="Eliminar"><i class="fas fa-trash"></i></button>` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderPaginacion(pagination) {
            if (!pagination) return;
            document.getElementById('pageInfo').textContent = `Página ${pagination.page} de ${pagination.totalPages || 1}`;
            document.getElementById('prevBtn').disabled = pagination.page <= 1;
            document.getElementById('nextBtn').disabled = pagination.page >= pagination.totalPages;
        }

        function cambiarPagina(delta) {
            const newPage = paginaActual + delta;
            if (newPage < 1) return;
            paginaActual = newPage;
            cargarAlertas();
        }

        function abrirModal() {
            if (!esAdmin) return;
            document.getElementById('modalTitle').textContent = '➕ Nueva Alerta';
            document.getElementById('alertaForm').reset();
            document.getElementById('editId').value = '';
            document.getElementById('modalAlerta').classList.add('active');
        }

        function cerrarModal() {
            const modal = document.getElementById('modalAlerta');
            if (modal) modal.classList.remove('active');
        }

        async function guardarAlerta(event) {
            event.preventDefault();
            if (!esAdmin) return;

            const id = document.getElementById('editId').value;
            const data = {
                titulo: document.getElementById('titulo').value.trim(),
                mensaje: document.getElementById('mensaje').value.trim(),
                tipo: document.getElementById('tipo').value,
                solar_id: document.getElementById('solar_id').value || null
            };

            if (!data.titulo || !data.mensaje) { alert('Título y mensaje son obligatorios'); return; }

            try {
                const url = id ? `api_alertas.php?id=${id}` : 'api_alertas.php';
                const response = await fetch(url, {
                    method: id ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (result.success) {
                    alert(result.message || 'Operación exitosa');
                    cerrarModal();
                    cargarAlertas();
                } else { alert(result.message || 'Error al guardar'); }
            } catch (error) { alert('Error: ' + error.message); }
        }

        async function marcarLeido(id) {
            try {
                await fetch(`api_alertas.php?id=${id}&leer=1`, { method: 'PATCH' });
                cargarAlertas();
            } catch (error) { alert('Error: ' + error.message); }
        }

        async function eliminarAlerta(id) {
            if (!esAdmin) return;
            if (confirm('¿Eliminar esta alerta?')) {
                try {
                    await fetch(`api_alertas.php?id=${id}`, { method: 'DELETE' });
                    cargarAlertas();
                } catch (error) { alert('Error: ' + error.message); }
            }
        }

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModal(); });
        cargarSolaresSelect();
        cargarAlertas();
    </script>
</body>
</html>