<?php
// ============================================
// VERIFICAR SESIÓN - SOLO ADMIN Y SUPERADMIN
// ============================================
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

// LÓGICA DE ROLES CORREGIDA
$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
$esAdmin = in_array($rolUsuario, ['admin', 'super', 'superadmin']); 
$esSuper = in_array($rolUsuario, ['super', 'superadmin']); 

// Si no es admin, redirigir al dashboard
if (!$esAdmin) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Productores</title>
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
        .btn-logout { background: rgba(255,0,0,0.2); color: white; border: none; padding: 0.4rem 1rem; border-radius: 5px; cursor: pointer; transition: 0.3s; font-size: 0.8rem; text-decoration: none; }
        .btn-logout:hover { background: rgba(255,0,0,0.4); }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 5px; cursor: pointer; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-success { background: #4CAF50; color: white; }
        .btn-danger { background: #e53935; color: white; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        .filters { display: flex; gap: 0.8rem; flex-wrap: wrap; background: white; padding: 0.8rem 1.2rem; border-radius: 10px; margin-bottom: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); align-items: center; }
        .filters .search-box { flex: 1; min-width: 180px; display: flex; align-items: center; background: #f5f7fa; border-radius: 5px; padding: 0 0.8rem; }
        .filters .search-box i { color: #95a5a6; }
        .filters .search-box input { border: none; background: transparent; padding: 0.5rem 0.8rem; width: 100%; font-size: 0.9rem; outline: none; }
        .filters select { padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; font-size: 0.9rem; cursor: pointer; outline: none; min-width: 120px; }
        .table-container { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.6rem 0.8rem; text-align: left; font-weight: 600; border-bottom: 2px solid #eee; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #2c3e50; }
        td { padding: 0.5rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-verified { background: #c8e6c9; color: #1b5e20; }
        .badge-unverified { background: #ffcdd2; color: #b71c1c; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 1rem; padding: 0.8rem; border-top: 1px solid #eee; }
        .pagination button { padding: 0.3rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; cursor: pointer; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 12px; max-width: 500px; width: 95%; padding: 1.5rem; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
        .modal-header h3 { color: #1a472a; font-size: 1.3rem; }
        .close-modal { font-size: 1.8rem; cursor: pointer; color: #999; line-height: 1; }
        .form-group { margin-bottom: 0.8rem; }
        .form-group label { display: block; margin-bottom: 0.2rem; font-weight: 600; color: #333; font-size: 0.85rem; }
        .form-group label .required { color: #e53935; }
        .form-group input, .form-group select { width: 100%; padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9rem; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4CAF50; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
        .form-actions { display: flex; justify-content: flex-end; gap: 0.8rem; margin-top: 1rem; padding-top: 0.8rem; border-top: 1px solid #f0f0f0; }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            <li><a href="productores.php" class="active">🧑‍🌾 Productores</a></li>
            <li><a href="reportes.php">📋 Reportes</a></li>
            <li><a href="alertas.php">🔔 Alertas</a></li>
            
            <?php if ($esSuper): ?>
                <!-- SOLO EL SUPERUSUARIO VE EL BOTÓN DE USUARIOS -->
                <li><a href="usuarios.php" style="background-color: #d32f2f; color: white; border-radius: 5px; margin-left: 10px;">👥 Usuarios (Súper)</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            
            <?php if ($esSuper): ?>
                <span style="background: #d32f2f; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">⭐ SÚPER</span>
            <?php elseif ($esAdmin): ?>
                <span style="background: #ff9800; color: #1a472a; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">ADMIN</span>
            <?php endif; ?>
            
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <!-- CONTENIDO -->
    <div class="container">
        <div class="page-header">
            <div>
                <h2>🧑‍🌾 Gestión de Productores</h2>
                <p class="subtitle">Administra los códigos de los productores de Tesoco (Datos Anonimizados)</p>
            </div>
            <button class="btn btn-success" onclick="abrirModal()"><i class="fas fa-plus"></i> Nuevo Productor</button>
        </div>

        <!-- FILTROS -->
        <div class="filters">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Buscar por código o email..." onkeyup="cargarProductores()">
            </div>
            <select id="tipoFilter" onchange="cargarProductores()">
                <option value="">Todos los tipos</option>
                <option value="familiar">Familiar</option>
                <option value="comunitario">Comunitario</option>
                <option value="particular">Particular</option>
            </select>
            <select id="estadoFilter" onchange="cargarProductores()">
                <option value="">Todos los estados</option>
                <option value="activo">Activos</option>
                <option value="inactivo">Inactivos</option>
            </select>
        </div>

        <!-- TABLA -->
        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código del Productor</th>
                            <th>Email</th>
                            <th>Tipo</th>
                            <th>Verificado</th>
                            <th>Estado</th>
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
    <div class="modal" id="modalProductor">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">➕ Nuevo Productor</h3>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form id="productorForm" onsubmit="guardarProductor(event)">
                <input type="hidden" id="editId">
                
                <div class="form-group">
                    <label>Código del Productor <span class="required">*</span></label>
                    <input type="text" id="codigo" required placeholder="Ej: VAL-TES-GCP-01" style="text-transform: uppercase;">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="email" placeholder="Ej: correo@ejemplo.com">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo de Productor</label>
                        <select id="tipo">
                            <option value="familiar">Familiar</option>
                            <option value="comunitario">Comunitario</option>
                            <option value="particular">Particular</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Verificado</label>
                        <select id="verificado">
                            <option value="1">✅ Verificado</option>
                            <option value="0">🔓 No verificado</option>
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

    <script>
        let paginaActual = 1;
        const LIMITE = 10;

        function obtenerFiltros() {
            return {
                search: document.getElementById('searchInput').value,
                tipo: document.getElementById('tipoFilter').value,
                estado: document.getElementById('estadoFilter').value
            };
        }

        async function cargarProductores() {
            try {
                const params = { ...obtenerFiltros(), page: paginaActual, limit: LIMITE };
                const query = new URLSearchParams({ action: 'list', ...params });
                const response = await fetch(`api_productores.php?${query}`);
                const data = await response.json();

                if (data.success) {
                    renderTabla(data.data);
                    renderPaginacion(data.pagination);
                } else {
                    throw new Error(data.message || 'Error al cargar');
                }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="7" class="text-center text-muted">Error: ${error.message}</td></tr>`;
            }
        }

        function renderTabla(productores) {
            const tbody = document.getElementById('tableBody');
            if (!productores || productores.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No hay productores</td></tr>`;
                return;
            }

            tbody.innerHTML = productores.map(p => `
                <tr>
                    <td>#${p.id}</td>
                    <td><strong>${p.codigo || '-'}</strong></td>
                    <td>${p.email || '-'}</td>
                    <td><span class="badge badge-info">${p.tipo_productor}</span></td>
                    <td><span class="badge ${p.verificado ? 'badge-verified' : 'badge-unverified'}">${p.verificado ? '✅' : '🔓'}</span></td>
                    <td><span class="badge ${p.activo ? 'badge-success' : 'badge-danger'}">${p.activo ? 'Activo' : 'Inactivo'}</span></td>
                    <td>
                        <div class="flex gap-1">
                            <button class="btn btn-primary btn-sm" onclick="editarProductor(${p.id})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="eliminarProductor(${p.id})"><i class="fas fa-trash"></i></button>
                            <button class="btn btn-warning btn-sm" onclick="toggleEstado(${p.id})">
                                <i class="fas ${p.activo ? 'fa-user-slash' : 'fa-undo'}"></i>
                            </button>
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
            cargarProductores();
        }

        function abrirModal() {
            document.getElementById('modalTitle').textContent = '➕ Nuevo Productor';
            document.getElementById('productorForm').reset();
            document.getElementById('editId').value = '';
            document.getElementById('modalProductor').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalProductor').classList.remove('active');
        }

        async function editarProductor(id) {
            try {
                const response = await fetch(`api_productores.php?id=${id}`);
                const data = await response.json();
                if (data.success) {
                    const p = data.data;
                    document.getElementById('modalTitle').textContent = '✏️ Editar Productor';
                    document.getElementById('editId').value = p.id;
                    document.getElementById('codigo').value = p.codigo;
                    document.getElementById('email').value = p.email || '';
                    document.getElementById('tipo').value = p.tipo_productor;
                    document.getElementById('verificado').value = p.verificado ? 1 : 0;
                    document.getElementById('modalProductor').classList.add('active');
                }
            } catch (error) {
                alert('Error al cargar el productor');
            }
        }

        async function guardarProductor(event) {
            event.preventDefault();

            const id = document.getElementById('editId').value;
            const data = {
                codigo: document.getElementById('codigo').value.trim().toUpperCase(),
                email: document.getElementById('email').value.trim(),
                tipo_productor: document.getElementById('tipo').value,
                verificado: parseInt(document.getElementById('verificado').value)
            };

            try {
                const url = id ? `api_productores.php?id=${id}` : 'api_productores.php';
                const method = id ? 'PUT' : 'POST';
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (result.success) {
                    alert(result.message || 'Operación exitosa');
                    cerrarModal();
                    cargarProductores();
                } else {
                    alert(result.message || 'Error al guardar');
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        async function eliminarProductor(id) {
            if (confirm('¿Eliminar este productor?')) {
                try {
                    const response = await fetch(`api_productores.php?id=${id}`, { method: 'DELETE' });
                    const result = await response.json();
                    if (result.success) {
                        alert(result.message);
                        cargarProductores();
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                }
            }
        }

        async function toggleEstado(id) {
            try {
                const response = await fetch(`api_productores.php?id=${id}`);
                const data = await response.json();
                if (data.success) {
                    const nuevoEstado = data.data.activo ? 0 : 1;
                    const updateResponse = await fetch(`api_productores.php?id=${id}`, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ activo: nuevoEstado })
                    });
                    const result = await updateResponse.json();
                    if (result.success) {
                        cargarProductores();
                    }
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') cerrarModal();
        });

        document.getElementById('modalProductor').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalProductor')) cerrarModal();
        });

        cargarProductores();
    </script>
</body>
</html>