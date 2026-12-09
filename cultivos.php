<?php
// ============================================
// VERIFICAR SESIÓN
// ============================================
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

$esAdmin = isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Cultivos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }
        .navbar {
            background: linear-gradient(135deg, #1a472a, #2d5a3d);
            color: white;
            padding: 0.8rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .logo { font-size: 1.6rem; font-weight: bold; }
        .logo span { color: #8bc34a; }
        .nav-links {
            display: flex;
            gap: 0.3rem;
            list-style: none;
            flex-wrap: wrap;
        }
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.4rem 0.8rem;
            border-radius: 5px;
            transition: 0.3s;
            font-size: 0.8rem;
        }
        .nav-links a:hover { background: rgba(76, 175, 80, 0.4); }
        .nav-links a.active { background: #4CAF50; }
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            flex-wrap: wrap;
        }
        .user-info .badge-role {
            background: rgba(255,255,255,0.15);
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            text-transform: uppercase;
        }
        .user-info .badge-role.admin { background: #ff9800; color: #1a472a; }
        .btn-logout {
            background: rgba(255,0,0,0.2);
            color: white;
            border: none;
            padding: 0.4rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
            font-size: 0.8rem;
            text-decoration: none;
        }
        .btn-logout:hover { background: rgba(255,0,0,0.4); }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; transform: translateY(-2px); }
        .btn-danger { background: #e53935; color: white; }
        .btn-danger:hover { background: #c62828; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; transform: translateY(-2px); }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-warning:hover { background: #e68900; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        .filters {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
            background: white;
            padding: 0.8rem 1.2rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            align-items: center;
        }
        .filters .search-box {
            flex: 1;
            min-width: 180px;
            display: flex;
            align-items: center;
            background: #f5f7fa;
            border-radius: 5px;
            padding: 0 0.8rem;
        }
        .filters .search-box i { color: #95a5a6; }
        .filters .search-box input {
            border: none;
            background: transparent;
            padding: 0.5rem 0.8rem;
            width: 100%;
            font-size: 0.9rem;
            outline: none;
        }
        .filters select {
            padding: 0.5rem 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            font-size: 0.9rem;
            cursor: pointer;
            outline: none;
            min-width: 120px;
        }
        .filters select:focus { border-color: #4CAF50; }
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th {
            background: #f8f9fa;
            padding: 0.6rem 0.8rem;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #eee;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #2c3e50;
        }
        td { padding: 0.5rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        .badge {
            padding: 0.15rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem;
            border-top: 1px solid #eee;
        }
        .pagination button {
            padding: 0.3rem 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            cursor: pointer;
            transition: 0.3s;
        }
        .pagination button:hover:not(:disabled) { background: #f5f5f5; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .pagination span { font-size: 0.9rem; color: #555; }
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s;
        }
        .modal.active { display: flex; }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 600px;
            width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 1.5rem;
            animation: slideIn 0.3s;
        }
        @keyframes slideIn {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        .modal-header h3 { color: #1a472a; font-size: 1.3rem; }
        .close-modal {
            font-size: 1.8rem;
            cursor: pointer;
            color: #999;
            transition: 0.3s;
            line-height: 1;
        }
        .close-modal:hover { color: #333; transform: rotate(90deg); }
        .form-group { margin-bottom: 0.8rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.2rem;
            font-weight: 600;
            color: #333;
            font-size: 0.85rem;
        }
        .form-group label .required { color: #e53935; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.5rem 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: 0.3s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #4CAF50;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.8rem;
            margin-top: 1rem;
            padding-top: 0.8rem;
            border-top: 1px solid #f0f0f0;
        }
        /* ===== IMÁGENES ===== */
        .img-preview {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid #e0e0e0;
            transition: 0.3s;
        }
        .img-preview:hover {
            border-color: #4CAF50;
            transform: scale(1.05);
        }
        .img-placeholder {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 1.5rem;
        }
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
            background: #fafafa;
        }
        .upload-area:hover {
            border-color: #4CAF50;
            background: #f0f9f0;
        }
        .upload-area i {
            font-size: 2.5rem;
            color: #4CAF50;
            margin-bottom: 0.5rem;
        }
        .upload-area p {
            color: #666;
            font-size: 0.9rem;
        }
        .modal-imagen {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        .modal-imagen.active { display: flex; }
        .modal-imagen img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 10px;
        }
        .modal-imagen .cerrar {
            position: absolute;
            top: 20px;
            right: 30px;
            font-size: 3rem;
            color: white;
            cursor: pointer;
            transition: 0.3s;
        }
        .modal-imagen .cerrar:hover { color: #ff9800; transform: rotate(90deg); }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; margin: 1rem auto; }
            .page-header h2 { font-size: 1.3rem; }
            .filters { flex-direction: column; padding: 0.8rem; }
            .filters .search-box { width: 100%; }
            .filters select { width: 100%; min-width: auto; }
            .form-row { grid-template-columns: 1fr; }
            table { font-size: 0.75rem; }
            th, td { padding: 0.3rem 0.5rem; }
        }
    </style>
</head>
<body>

    <!-- ============================================
    NAVBAR - Según el rol
    ============================================ -->
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            
            <?php if ($esAdmin): ?>
                <li><a href="productores.php">🧑‍🌾 Productores</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php else: ?>
                <li><a href="solares.php">🌿 Solares</a></li>
                <li><a href="cultivos.php" class="active">🌱 Cultivos</a></li>
                <li><a href="produccion.php">📊 Producción</a></li>
                <li><a href="suelos.php">🧪 Suelos</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span id="userNombre">👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            <span class="badge-role <?php echo $esAdmin ? 'admin' : ''; ?>"><?php echo $_SESSION['rol'] ?? 'productor'; ?></span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <!-- CONTENIDO -->
    <div class="container">
        <div class="page-header">
            <div>
                <h2>🌱 Gestión de Cultivos</h2>
                <p class="subtitle">
                    <?php if ($esAdmin): ?>
                        Revisa los cultivos y sus fotos
                    <?php else: ?>
                        Administra tus cultivos y sube fotos
                    <?php endif; ?>
                </p>
            </div>
            <button class="btn btn-success" onclick="abrirModal()"><i class="fas fa-plus"></i> Nuevo Cultivo</button>
        </div>

        <!-- FILTROS -->
        <div class="filters">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Buscar..." onkeyup="cargarCultivos()">
            </div>
            <select id="tipoFilter" onchange="cargarCultivos()">
                <option value="">Todos los tipos</option>
                <option value="hortaliza">Hortaliza</option>
                <option value="frutal">Frutal</option>
                <option value="grano">Grano</option>
                <option value="tubérculo">Tubérculo</option>
                <option value="medicinal">Medicinal</option>
                <option value="ornamental">Ornamental</option>
                <option value="otros">Otros</option>
            </select>
        </div>

        <!-- TABLA -->
        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Ciclo</th>
                            <th>Días a Cosecha</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="8" class="text-center text-muted">Cargando...</td></tr>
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

    <!-- MODAL CULTIVO -->
    <div class="modal" id="modalCultivo">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">➕ Nuevo Cultivo</h3>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form id="cultivoForm" onsubmit="guardarCultivo(event)">
                <input type="hidden" id="editId">
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" id="nombre" required placeholder="Ej: Maíz">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo</label>
                        <select id="tipo">
                            <option value="hortaliza">Hortaliza</option>
                            <option value="frutal">Frutal</option>
                            <option value="grano">Grano</option>
                            <option value="tubérculo">Tubérculo</option>
                            <option value="medicinal">Medicinal</option>
                            <option value="ornamental">Ornamental</option>
                            <option value="otros">Otros</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ciclo</label>
                        <select id="ciclo">
                            <option value="corto">Corto</option>
                            <option value="mediano">Mediano</option>
                            <option value="largo">Largo</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Días a Cosecha</label>
                    <input type="number" id="dias_cosecha" placeholder="Ej: 120">
                </div>
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea id="descripcion" rows="2" placeholder="Descripción del cultivo..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SUBIR IMAGEN -->
    <div class="modal" id="modalImagen">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📷 Subir Foto del Cultivo</h3>
                <span class="close-modal" onclick="cerrarModalImagen()">&times;</span>
            </div>
            <form id="imagenForm" onsubmit="subirImagen(event)">
                <input type="hidden" id="editIdImagen">
                <div class="form-group">
                    <label>Cultivo</label>
                    <input type="text" id="nombreCultivoImagen" readonly style="background:#f5f5f5;">
                </div>
                <div class="upload-area" onclick="document.getElementById('imagenInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p><strong>Haz clic para seleccionar una imagen</strong></p>
                    <p style="font-size:0.8rem;color:#999;">JPG, PNG, GIF o WEBP (máximo 5MB)</p>
                </div>
                <input type="file" id="imagenInput" name="imagen" accept="image/*" style="display:none;" onchange="previewImagen(event)">
                <div id="previewContainer" style="text-align:center;margin-top:1rem;display:none;">
                    <img id="previewImg" src="" alt="Preview" style="max-width:100%;max-height:250px;border-radius:8px;">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalImagen()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-upload"></i> Subir Imagen</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VER IMAGEN -->
    <div class="modal-imagen" id="modalVerImagen" onclick="cerrarVerImagen()">
        <span class="cerrar">&times;</span>
        <img id="imagenGrande" src="" alt="Imagen">
    </div>

    <script>
        let paginaActual = 1;
        const LIMITE = 10;

        function obtenerFiltros() {
            return {
                search: document.getElementById('searchInput').value,
                tipo: document.getElementById('tipoFilter').value
            };
        }

        async function cargarCultivos() {
            try {
                const params = { ...obtenerFiltros(), page: paginaActual, limit: LIMITE };
                const query = new URLSearchParams({ action: 'list', ...params });
                const response = await fetch(`api_cultivos.php?${query}`);
                const data = await response.json();

                if (data.success) {
                    renderTabla(data.data);
                    renderPaginacion(data.pagination);
                } else {
                    throw new Error(data.message || 'Error al cargar');
                }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="8" class="text-center text-muted">Error: ${error.message}</td></tr>`;
            }
        }

        function renderTabla(cultivos) {
            const tbody = document.getElementById('tableBody');
            if (!cultivos || cultivos.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center text-muted">No hay cultivos</td></tr>`;
                return;
            }

            tbody.innerHTML = cultivos.map(c => {
                const imagen = c.imagen 
                    ? `<img src="${c.imagen}" class="img-preview" onclick="verImagen('${c.imagen}')" title="Ver imagen">`
                    : `<div class="img-placeholder"><i class="fas fa-image"></i></div>`;
                
                const nombreEscapado = (c.nombre || '').replace(/'/g, "\\'");

                return `
                <tr>
                    <td>#${c.id}</td>
                    <td>${imagen}</td>
                    <td><strong>${c.nombre}</strong></td>
                    <td><span class="badge badge-info">${c.tipo}</span></td>
                    <td>${c.ciclo}</td>
                    <td>${c.dias_cosecha || '-'}</td>
                    <td>${c.descripcion || '-'}</td>
                    <td>
                        <div class="flex gap-1">
                            <button class="btn btn-primary btn-sm" onclick="editarCultivo(${c.id})" title="Editar"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-warning btn-sm" onclick="cambiarImagen(${c.id}, '${nombreEscapado}')" title="Subir/Cambiar foto"><i class="fas fa-camera"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="eliminarCultivo(${c.id})" title="Eliminar"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `}).join('');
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
            cargarCultivos();
        }

        // ============================================
        // CRUD
        // ============================================

        function abrirModal() {
            document.getElementById('modalTitle').textContent = '➕ Nuevo Cultivo';
            document.getElementById('cultivoForm').reset();
            document.getElementById('editId').value = '';
            document.getElementById('modalCultivo').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalCultivo').classList.remove('active');
        }

        async function editarCultivo(id) {
            try {
                const response = await fetch(`api_cultivos.php?id=${id}`);
                const data = await response.json();
                if (data.success) {
                    const c = data.data;
                    document.getElementById('modalTitle').textContent = '✏️ Editar Cultivo';
                    document.getElementById('editId').value = c.id;
                    document.getElementById('nombre').value = c.nombre;
                    document.getElementById('tipo').value = c.tipo;
                    document.getElementById('ciclo').value = c.ciclo;
                    document.getElementById('dias_cosecha').value = c.dias_cosecha || '';
                    document.getElementById('descripcion').value = c.descripcion || '';
                    document.getElementById('modalCultivo').classList.add('active');
                }
            } catch (error) {
                alert('Error al cargar el cultivo');
            }
        }

        async function guardarCultivo(event) {
            event.preventDefault();

            const id = document.getElementById('editId').value;
            const data = {
                nombre: document.getElementById('nombre').value.trim(),
                tipo: document.getElementById('tipo').value,
                ciclo: document.getElementById('ciclo').value,
                dias_cosecha: document.getElementById('dias_cosecha').value || null,
                descripcion: document.getElementById('descripcion').value.trim()
            };

            try {
                const url = id ? `api_cultivos.php?id=${id}` : 'api_cultivos.php';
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
                    cargarCultivos();
                } else {
                    alert(result.message || 'Error al guardar');
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        async function eliminarCultivo(id) {
            if (confirm('¿Eliminar este cultivo? La imagen también se eliminará.')) {
                try {
                    const response = await fetch(`api_cultivos.php?id=${id}`, { method: 'DELETE' });
                    const result = await response.json();
                    if (result.success) {
                        alert(result.message);
                        cargarCultivos();
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                }
            }
        }

        // ============================================
        // IMÁGENES
        // ============================================

        function cambiarImagen(id, nombre) {
            document.getElementById('editIdImagen').value = id;
            document.getElementById('nombreCultivoImagen').value = nombre;
            document.getElementById('imagenInput').value = '';
            document.getElementById('previewContainer').style.display = 'none';
            document.getElementById('modalImagen').classList.add('active');
        }

        function cerrarModalImagen() {
            document.getElementById('modalImagen').classList.remove('active');
        }

        function previewImagen(event) {
            const archivo = event.target.files[0];
            if (archivo) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('previewContainer').style.display = 'block';
                };
                reader.readAsDataURL(archivo);
            }
        }

        async function subirImagen(event) {
            event.preventDefault();
            
            const id = document.getElementById('editIdImagen').value;
            const archivo = document.getElementById('imagenInput').files[0];
            
            if (!archivo) {
                alert('Selecciona una imagen');
                return;
            }
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('imagen', archivo);
            
            try {
                const response = await fetch('api_cultivos.php?action=subir_imagen', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message || 'Imagen subida exitosamente');
                    cerrarModalImagen();
                    cargarCultivos();
                } else {
                    alert(result.message || 'Error al subir la imagen');
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function verImagen(ruta) {
            document.getElementById('imagenGrande').src = ruta;
            document.getElementById('modalVerImagen').classList.add('active');
        }

        function cerrarVerImagen() {
            document.getElementById('modalVerImagen').classList.remove('active');
        }

        // ============================================
        // INICIALIZAR
        // ============================================

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                cerrarModal();
                cerrarModalImagen();
                cerrarVerImagen();
            }
        });

        document.getElementById('modalCultivo').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalCultivo')) cerrarModal();
        });

        document.getElementById('modalImagen').addEventListener('click', (e) => {
            if (e.target === document.getElementById('modalImagen')) cerrarModalImagen();
        });

        cargarCultivos();
    </script>
</body>
</html>