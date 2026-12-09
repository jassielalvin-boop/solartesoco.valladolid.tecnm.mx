<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

// VALIDACIÓN ROBUSTA DE ROLES (Igual que en alertas y dashboard)
$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
$esAdmin = (strpos($rolUsuario, 'admin') !== false || strpos($rolUsuario, 'super') !== false);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Solares</title>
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
        .filters select { padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; font-size: 0.9rem; outline: none; min-width: 120px; }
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
        .badge-warning { background: #fff3e0; color: #e65100; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 1rem; padding: 0.8rem; border-top: 1px solid #eee; }
        .pagination button { padding: 0.3rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; background: white; cursor: pointer; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 12px; max-width: 600px; width: 95%; max-height: 90vh; overflow-y: auto; padding: 1.5rem; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
        .modal-header h3 { color: #1a472a; font-size: 1.3rem; }
        .close-modal { font-size: 1.8rem; cursor: pointer; color: #999; }
        .form-group { margin-bottom: 0.8rem; }
        .form-group label { display: block; margin-bottom: 0.2rem; font-weight: 600; color: #333; font-size: 0.85rem; }
        .form-group label .required { color: #e53935; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.5rem 0.8rem; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9rem; font-family: inherit; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4CAF50; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
        .form-actions { display: flex; justify-content: flex-end; gap: 0.8rem; margin-top: 1rem; padding-top: 0.8rem; border-top: 1px solid #f0f0f0; }
        .img-preview { width: 60px; height: 60px; border-radius: 8px; object-fit: cover; cursor: pointer; border: 2px solid #e0e0e0; }
        .img-placeholder { width: 60px; height: 60px; border-radius: 8px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 1.5rem; }
        .upload-area { border: 2px dashed #ccc; border-radius: 10px; padding: 1.5rem; text-align: center; cursor: pointer; background: #fafafa; }
        .upload-area:hover { border-color: #4CAF50; background: #f0f9f0; }
        .upload-area i { font-size: 2.5rem; color: #4CAF50; }
        .modal-imagen { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 2000; justify-content: center; align-items: center; }
        .modal-imagen.active { display: flex; }
        .modal-imagen img { max-width: 90%; max-height: 90%; border-radius: 10px; }
        .modal-imagen .cerrar { position: absolute; top: 20px; right: 30px; font-size: 3rem; color: white; cursor: pointer; }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; }
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header h2 { font-size: 1.3rem; }
            .filters { flex-direction: column; }
            .filters .search-box { width: 100%; }
            .filters select { width: 100%; }
            .form-row { grid-template-columns: 1fr; }
            table { font-size: 0.75rem; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR CORREGIDO -->
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            
            <?php if ($esAdmin): ?>
                <li><a href="productores.php">🧑‍🌾 Productores</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
                <li><a href="usuarios.php" style="background-color: #d32f2f; color: white; border-radius: 5px; margin-left: 10px;">👥 Usuarios (Súper)</a></li>
            <?php else: ?>
                <li><a href="solares.php" class="active">🌿 Solares</a></li>
                <li><a href="cultivos.php">🌱 Cultivos</a></li>
                <li><a href="produccion.php">📊 Producción</a></li>
                <li><a href="suelos.php">🧪 Suelos</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            <?php if ($esAdmin): ?>
                <span style="background: #d32f2f; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">⭐ SÚPER</span>
            <?php else: ?>
                <span style="background: rgba(255,255,255,0.15); padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px;"><?php echo $_SESSION['rol'] ?? 'productor'; ?></span>
            <?php endif; ?>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>🌿 Mis Solares</h2>
                <p class="subtitle">
                    <?php if ($esAdmin): ?>
                        Todos los solares registrados (Datos Anonimizados)
                    <?php else: ?>
                        Administra tus solares y sube fotos
                    <?php endif; ?>
                </p>
            </div>
            <button class="btn btn-success" onclick="abrirModal()"><i class="fas fa-plus"></i> Nuevo Solar</button>
        </div>

        <div class="filters">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Buscar por código o ubicación..." onkeyup="cargarSolares()">
            </div>
            <select id="estadoFilter" onchange="cargarSolares()">
                <option value="">Todos los estados</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
                <option value="en recuperacion">En recuperación</option>
            </select>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Código / Nombre del Solar</th>
                            <th>Ubicación</th>
                            <th>Tamaño (m²)</th>
                            <th>Tipo Terreno</th>
                            <th>Estado</th>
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

    <!-- MODAL SOLAR -->
    <div class="modal" id="modalSolar">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">➕ Nuevo Solar</h3>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form id="solarForm" onsubmit="guardarSolar(event)">
                <input type="hidden" id="editId">
                
                <div class="form-group">
                    <label>Código / Nombre del Solar <span class="required">*</span></label>
                    <input type="text" id="nombre" required placeholder="Ej: VAL-TES-GCP-01" style="text-transform: uppercase;">
                </div>
                <div class="form-group">
                    <label>Ubicación <span class="required">*</span></label>
                    <input type="text" id="ubicacion" required placeholder="Ej: Tesoco, Valladolid">
                </div>
                
                <!-- SELECT DE PRODUCTORES (ANONIMIZADO) -->
                <div class="form-group" id="productorSelectGroup" style="display:none;">
                    <label>Asignar a Productor (Código) <span class="required">*</span></label>
                    <select id="productor_id">
                        <option value="">Selecciona el código del productor</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Latitud</label>
                        <input type="text" id="latitud" placeholder="Ej: 20.723775">
                    </div>
                    <div class="form-group">
                        <label>Longitud</label>
                        <input type="text" id="longitud" placeholder="Ej: -88.153693">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tamaño (m²)</label>
                        <input type="number" id="tamanio" step="0.01" placeholder="Ej: 1200">
                    </div>
                    <div class="form-group">
                        <label>Tipo de Terreno</label>
                        <select id="tipo_terreno">
                            <option value="plano">Plano</option>
                            <option value="ondulado">Ondulado</option>
                            <option value="con pendiente">Con pendiente</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select id="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                        <option value="en recuperacion">En recuperación</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Observaciones</label>
                    <textarea id="observaciones" rows="2" placeholder="Notas..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL IMAGEN -->
    <div class="modal" id="modalImagen">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📷 Subir Foto</h3>
                <span class="close-modal" onclick="cerrarModalImagen()">&times;</span>
            </div>
            <form id="imagenForm" onsubmit="subirImagen(event)">
                <input type="hidden" id="editIdImagen">
                <div class="upload-area" onclick="document.getElementById('imagenInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p><strong>Haz clic para seleccionar</strong></p>
                    <p style="font-size:0.8rem;color:#999;">JPG, PNG, GIF (máx 5MB)</p>
                </div>
                <input type="file" id="imagenInput" name="imagen" accept="image/*" style="display:none;" onchange="previewImagen(event)">
                <div id="previewContainer" style="text-align:center;margin-top:1rem;display:none;">
                    <img id="previewImg" style="max-width:100%;max-height:250px;border-radius:8px;">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalImagen()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-upload"></i> Subir</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-imagen" id="modalVerImagen" onclick="cerrarVerImagen()">
        <span class="cerrar">&times;</span>
        <img id="imagenGrande" src="">
    </div>

    <script>
        const esAdmin = <?php echo $esAdmin ? 'true' : 'false'; ?>;
        let paginaActual = 1;
        const LIMITE = 10;

        // CARGAR EL SELECT CON EL CÓDIGO EN VEZ DEL NOMBRE
        async function cargarProductoresSelect() {
            if (!esAdmin) return;
            try {
                const response = await fetch('api_solares.php?action=productores');
                const data = await response.json();
                if (data.success) {
                    const select = document.getElementById('productor_id');
                    select.innerHTML = '<option value="">Selecciona el código del productor</option>';
                    data.data.forEach(p => {
                        // AQUI CAMBIAMOS p.nombre por p.codigo
                        select.innerHTML += `<option value="${p.id}">${p.codigo}</option>`;
                    });
                }
            } catch (e) { console.error(e); }
        }

        function obtenerFiltros() {
            return {
                search: document.getElementById('searchInput').value,
                estado: document.getElementById('estadoFilter').value
            };
        }

        async function cargarSolares() {
            try {
                const params = { ...obtenerFiltros(), page: paginaActual, limit: LIMITE };
                const query = new URLSearchParams({ action: 'list', ...params });
                const response = await fetch(`api_solares.php?${query}`);
                const data = await response.json();

                if (data.success) {
                    renderTabla(data.data);
                    renderPaginacion(data.pagination);
                }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="8" class="text-center text-muted">Error</td></tr>`;
            }
        }

        function renderTabla(solares) {
            const tbody = document.getElementById('tableBody');
            if (!solares || solares.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center text-muted">No hay solares registrados</td></tr>`;
                return;
            }

            tbody.innerHTML = solares.map(s => {
                const estadoBadge = s.estado === 'activo' ? 'badge-success' : s.estado === 'inactivo' ? 'badge-danger' : 'badge-warning';
                const imagen = s.imagen 
                    ? `<img src="${s.imagen}" class="img-preview" onclick="verImagen('${s.imagen}')">`
                    : `<div class="img-placeholder"><i class="fas fa-image"></i></div>`;
                
                const nombreEsc = (s.nombre || '').replace(/'/g, "\\'");

                return `
                <tr>
                    <td>#${s.id}</td>
                    <td>${imagen}</td>
                    <td><strong>${s.nombre}</strong></td>
                    <td>${s.ubicacion}</td>
                    <td>${s.tamanio || '-'}</td>
                    <td>${s.tipo_terreno}</td>
                    <td><span class="badge ${estadoBadge}">${s.estado}</span></td>
                    <td>
                        <div class="flex gap-1">
                            <button class="btn btn-primary btn-sm" onclick="editarSolar(${s.id})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-warning btn-sm" onclick="cambiarImagen(${s.id}, '${nombreEsc}')"><i class="fas fa-camera"></i></button>
                            ${esAdmin ? `<button class="btn btn-danger btn-sm" onclick="eliminarSolar(${s.id})"><i class="fas fa-trash"></i></button>` : ''}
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
            cargarSolares();
        }

        function abrirModal() {
            document.getElementById('modalTitle').textContent = '➕ Nuevo Solar';
            document.getElementById('solarForm').reset();
            document.getElementById('editId').value = '';
            if (esAdmin) {
                document.getElementById('productorSelectGroup').style.display = 'block';
            }
            document.getElementById('modalSolar').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalSolar').classList.remove('active');
        }

        async function editarSolar(id) {
            try {
                const response = await fetch(`api_solares.php?id=${id}`);
                const data = await response.json();
                if (data.success) {
                    const s = data.data;
                    document.getElementById('modalTitle').textContent = '✏️ Editar Solar';
                    document.getElementById('editId').value = s.id;
                    document.getElementById('nombre').value = s.nombre;
                    document.getElementById('ubicacion').value = s.ubicacion;
                    document.getElementById('latitud').value = s.latitud || '';
                    document.getElementById('longitud').value = s.longitud || '';
                    document.getElementById('tamanio').value = s.tamanio || '';
                    document.getElementById('tipo_terreno').value = s.tipo_terreno;
                    document.getElementById('estado').value = s.estado;
                    document.getElementById('observaciones').value = s.observaciones || '';
                    
                    if (esAdmin) {
                        document.getElementById('productorSelectGroup').style.display = 'block';
                        document.getElementById('productor_id').value = s.productor_id;
                    }
                    
                    document.getElementById('modalSolar').classList.add('active');
                }
            } catch (error) { alert('Error al cargar'); }
        }

        async function guardarSolar(event) {
            event.preventDefault();
            const id = document.getElementById('editId').value;
            const data = {
                nombre: document.getElementById('nombre').value.trim(),
                ubicacion: document.getElementById('ubicacion').value.trim(),
                latitud: document.getElementById('latitud').value || null,
                longitud: document.getElementById('longitud').value || null,
                tamanio: document.getElementById('tamanio').value || null,
                tipo_terreno: document.getElementById('tipo_terreno').value,
                estado: document.getElementById('estado').value,
                observaciones: document.getElementById('observaciones').value.trim()
            };
            
            if (esAdmin) {
                data.productor_id = parseInt(document.getElementById('productor_id').value);
                if (!data.productor_id) { alert('Selecciona un productor'); return; }
            }

            try {
                const url = id ? `api_solares.php?id=${id}` : 'api_solares.php';
                const method = id ? 'PUT' : 'POST';
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (result.success) {
                    alert(result.message || 'OK');
                    cerrarModal();
                    cargarSolares();
                } else {
                    alert(result.message || 'Error');
                }
            } catch (error) { alert('Error: ' + error.message); }
        }

        async function eliminarSolar(id) {
            if (!esAdmin) { alert('Solo el admin puede eliminar'); return; }
            if (confirm('¿Eliminar este solar?')) {
                try {
                    const response = await fetch(`api_solares.php?id=${id}`, { method: 'DELETE' });
                    const result = await response.json();
                    if (result.success) { alert(result.message); cargarSolares(); }
                } catch (error) { alert('Error'); }
            }
        }

        function cambiarImagen(id, nombre) {
            document.getElementById('editIdImagen').value = id;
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
                reader.onload = e => {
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
            if (!archivo) { alert('Selecciona una imagen'); return; }
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('imagen', archivo);
            
            try {
                const response = await fetch('api_solares.php?action=subir_imagen', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    alert('Imagen subida');
                    cerrarModalImagen();
                    cargarSolares();
                } else {
                    alert(result.message);
                }
            } catch (error) { alert('Error'); }
        }

        function verImagen(ruta) {
            document.getElementById('imagenGrande').src = ruta;
            document.getElementById('modalVerImagen').classList.add('active');
        }

        function cerrarVerImagen() {
            document.getElementById('modalVerImagen').classList.remove('active');
        }

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                cerrarModal();
                cerrarModalImagen();
                cerrarVerImagen();
            }
        });

        if (esAdmin) cargarProductoresSelect();
        cargarSolares();
    </script>
</body>
</html>