<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

$esAdmin = isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
$esSuper = isset($_SESSION['es_super']) && $_SESSION['es_super'] == true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Producción</title>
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
        .user-info { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .user-info .badge-role { background: rgba(255,255,255,0.15); padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.7rem; text-transform: uppercase; }
        .user-info .badge-role.admin { background: #ff9800; color: #1a472a; }
        .user-info .badge-role.super { background: #e53935; color: white; }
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
        .btn-warning { background: #ff9800; color: white; }
        .btn-info { background: #9c27b0; color: white; }
        .btn-info:hover { background: #7b1fa2; }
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
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-warning { background: #fff3e0; color: #e65100; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .badge-consumo { background: #bbdefb; color: #0d47a1; }
        .badge-venta { background: #c8e6c9; color: #2e7d32; }
        .badge-merma { background: #ffcdd2; color: #c62828; }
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
        .modal-content { background: white; border-radius: 12px; max-width: 700px; width: 95%; max-height: 90vh; overflow-y: auto; padding: 1.5rem; animation: slideIn 0.3s; }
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
        .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.8rem; }
        .form-actions { display: flex; justify-content: flex-end; gap: 0.8rem; margin-top: 1rem; padding-top: 0.8rem; border-top: 1px solid #f0f0f0; }
        .seccion-titulo { background: #e8f5e9; padding: 0.5rem 0.8rem; border-radius: 5px; margin: 0.8rem 0; font-weight: 600; color: #2e7d32; font-size: 0.9rem; }
        .resumen-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .resumen-card { background: white; padding: 1rem; border-radius: 10px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .resumen-card .num { font-size: 1.8rem; font-weight: bold; color: #1a472a; }
        .resumen-card .lbl { font-size: 0.75rem; color: #7f8c8d; margin-top: 0.2rem; }
        .resumen-card.consumo { border-left: 4px solid #2196F3; }
        .resumen-card.venta { border-left: 4px solid #4CAF50; }
        .resumen-card.merma { border-left: 4px solid #e53935; }
        .resumen-card.ingreso { border-left: 4px solid #ff9800; }
        .img-preview { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; cursor: pointer; border: 2px solid #e0e0e0; transition: 0.3s; }
        .img-preview:hover { border-color: #4CAF50; transform: scale(1.05); }
        .img-placeholder { width: 50px; height: 50px; border-radius: 8px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 1.3rem; }
        .upload-area { border: 2px dashed #ccc; border-radius: 10px; padding: 1.5rem; text-align: center; cursor: pointer; transition: 0.3s; background: #fafafa; }
        .upload-area:hover { border-color: #4CAF50; background: #f0f9f0; }
        .upload-area i { font-size: 2.5rem; color: #4CAF50; margin-bottom: 0.5rem; }
        .modal-imagen { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 2000; justify-content: center; align-items: center; }
        .modal-imagen.active { display: flex; }
        .modal-imagen img { max-width: 90%; max-height: 90%; border-radius: 10px; }
        .modal-imagen .cerrar { position: absolute; top: 20px; right: 30px; font-size: 3rem; color: white; cursor: pointer; }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; margin: 1rem auto; }
            .page-header h2 { font-size: 1.3rem; }
            .filters { flex-direction: column; padding: 0.8rem; }
            .filters select { width: 100%; min-width: auto; }
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
            table { font-size: 0.7rem; }
            th, td { padding: 0.3rem 0.5rem; }
        }
    </style>
</head>
<body>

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
                <li><a href="cultivos.php">🌱 Cultivos</a></li>
                <li><a href="produccion.php" class="active">📊 Producción</a></li>
                <li><a href="suelos.php">🧪 Suelos</a></li>
                <li><a href="reportes.php">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            <span class="badge-role <?php echo $esSuper ? 'super' : ($esAdmin ? 'admin' : ''); ?>">
                <?php echo $esSuper ? '⭐ SuperUsuario' : ($_SESSION['rol'] ?? 'productor'); ?>
            </span>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>📊 Registro de Producción</h2>
                <p class="subtitle">Registra la producción: consumo, venta y merma</p>
            </div>
            <button class="btn btn-success" onclick="abrirModal()"><i class="fas fa-plus"></i> Nuevo Registro</button>
        </div>

        <!-- RESUMEN POR SOLAR -->
        <div class="resumen-grid" id="resumenGrid">
            <div class="resumen-card">
                <div class="num" id="rTotalProd">0</div>
                <div class="lbl">Producciones</div>
            </div>
            <div class="resumen-card consumo">
                <div class="num" id="rConsumo">0</div>
                <div class="lbl">Consumo Propio (kg)</div>
            </div>
            <div class="resumen-card venta">
                <div class="num" id="rVenta">0</div>
                <div class="lbl">Para Venta (kg)</div>
            </div>
            <div class="resumen-card merma">
                <div class="num" id="rMerma">0</div>
                <div class="lbl">Merma (kg)</div>
            </div>
            <div class="resumen-card ingreso">
                <div class="num" id="rIngreso">$0</div>
                <div class="lbl">Ingresos Totales</div>
            </div>
        </div>

        <div class="filters">
            <select id="solarFilter" onchange="cargarProduccion()">
                <option value="">Todos los solares</option>
            </select>
            <button class="btn btn-info" onclick="verResumenSolar()"><i class="fas fa-chart-line"></i> Ver Rendimiento por Solar</button>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Solar</th>
                            <th>Cultivo</th>
                            <th>Cosecha</th>
                            <th>Consumo</th>
                            <th>Venta</th>
                            <th>Merma</th>
                            <th>Rend. Prod.</th>
                            <th>Ingresos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="11" class="text-center text-muted">Cargando...</td></tr>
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

    <!-- MODAL PRODUCCION -->
    <div class="modal" id="modalProduccion">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">➕ Nuevo Registro</h3>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form id="produccionForm" onsubmit="guardarProduccion(event)">
                <input type="hidden" id="editId">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Solar <span class="required">*</span></label>
                        <select id="solar_id" required>
                            <option value="">Selecciona un solar</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cultivo <span class="required">*</span></label>
                        <select id="cultivo_id" required>
                            <option value="">Selecciona un cultivo</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha Siembra</label>
                        <input type="date" id="fecha_siembra">
                    </div>
                    <div class="form-group">
                        <label>Fecha Cosecha</label>
                        <input type="date" id="fecha_cosecha">
                    </div>
                </div>
                
                <div class="seccion-titulo">🌾 Producción Total (en kg)</div>
                
                <div class="form-row-3">
                    <div class="form-group">
                        <label>Cantidad Sembrada</label>
                        <input type="number" id="cantidad_sembrada" step="0.01" placeholder="Ej: 10">
                    </div>
                    <div class="form-group">
                        <label>Cantidad Cosechada <span class="required">*</span></label>
                        <input type="number" id="cantidad_cosechada" step="0.01" placeholder="Ej: 180" required>
                    </div>
                    <div class="form-group">
                        <label>Unidad de Medida</label>
                        <select id="unidad_medida">
                            <option value="kg">Kg</option>
                            <option value="lb">Lb</option>
                            <option value="unidades">Unidades</option>
                            <option value="manojos">Manojos</option>
                            <option value="litros">Litros</option>
                        </select>
                    </div>
                </div>
                
                <div class="seccion-titulo">📦 Distribución de la Producción (en kg)</div>
                
                <div class="form-row-3">
                    <div class="form-group">
                        <label>🏠 Consumo Propio</label>
                        <input type="number" id="cantidad_consumo" step="0.01" placeholder="Ej: 30">
                    </div>
                    <div class="form-group">
                        <label>💰 Para Venta</label>
                        <input type="number" id="cantidad_venta" step="0.01" placeholder="Ej: 120">
                    </div>
                    <div class="form-group">
                        <label>⚠️ Merma (pérdida)</label>
                        <input type="number" id="cantidad_merma" step="0.01" placeholder="Ej: 30">
                    </div>
                </div>
                
                <div class="seccion-titulo">💰 Ingresos por Venta</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Precio por Kg ($)</label>
                        <input type="number" id="precio_venta" step="0.01" placeholder="Ej: 15.50">
                    </div>
                    <div class="form-group">
                        <label>Ingreso Total ($) - Calculado</label>
                        <input type="text" id="ingreso_total_display" readonly style="background:#f5f5f5;font-weight:bold;color:#2e7d32;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Método de Cultivo</label>
                    <select id="metodo_cultivo">
                        <option value="tradicional">Tradicional</option>
                        <option value="agroecologico">Agroecológico</option>
                        <option value="mixto">Mixto</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Observaciones</label>
                    <textarea id="observaciones" rows="2" placeholder="Notas adicionales..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL RESUMEN SOLAR -->
    <div class="modal" id="modalResumenSolar">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📈 Rendimiento del Solar</h3>
                <span class="close-modal" onclick="cerrarModalResumen()">&times;</span>
            </div>
            <div id="resumenSolarContenido">
                <!-- Contenido dinámico -->
            </div>
        </div>
    </div>

    <!-- MODAL SUBIR IMAGEN -->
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
                    <p style="font-size:0.8rem;color:#999;">JPG, PNG, GIF o WEBP (máx 5MB)</p>
                </div>
                <input type="file" id="imagenInput" name="imagen" accept="image/*" style="display:none;" onchange="previewImagen(event)">
                <div id="previewContainer" style="text-align:center;margin-top:1rem;display:none;">
                    <img id="previewImg" src="" style="max-width:100%;max-height:250px;border-radius:8px;">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalImagen()">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-upload"></i> Subir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VER IMAGEN -->
    <div class="modal-imagen" id="modalVerImagen" onclick="cerrarVerImagen()">
        <span class="cerrar">&times;</span>
        <img id="imagenGrande" src="">
    </div>

    <script>
        const esAdmin = <?php echo $esAdmin ? 'true' : 'false'; ?>;
        const esSuper = <?php echo $esSuper ? 'true' : 'false'; ?>;
        
        let paginaActual = 1;
        const LIMITE = 10;

        async function cargarSelects() {
            try {
                const solaresResp = await fetch('api_produccion.php?action=solares');
                const solaresData = await solaresResp.json();
                if (solaresData.success) {
                    const solarSelect = document.getElementById('solar_id');
                    solarSelect.innerHTML = '<option value="">Selecciona un solar</option>';
                    solaresData.data.forEach(s => {
                        solarSelect.innerHTML += `<option value="${s.id}">${s.nombre}</option>`;
                    });
                    const filterSelect = document.getElementById('solarFilter');
                    filterSelect.innerHTML = '<option value="">Todos los solares</option>';
                    solaresData.data.forEach(s => {
                        filterSelect.innerHTML += `<option value="${s.id}">${s.nombre}</option>`;
                    });
                }

                const cultivosResp = await fetch('api_produccion.php?action=cultivos');
                const cultivosData = await cultivosResp.json();
                if (cultivosData.success) {
                    const cultivoSelect = document.getElementById('cultivo_id');
                    cultivoSelect.innerHTML = '<option value="">Selecciona un cultivo</option>';
                    cultivosData.data.forEach(c => {
                        cultivoSelect.innerHTML += `<option value="${c.id}">${c.nombre}</option>`;
                    });
                }
            } catch (e) { console.error(e); }
        }

        async function cargarProduccion() {
            try {
                const solar_id = document.getElementById('solarFilter').value;
                const params = { action: 'list', page: paginaActual, limit: LIMITE };
                if (solar_id) params.solar_id = solar_id;
                const query = new URLSearchParams(params);
                const response = await fetch(`api_produccion.php?${query}`);
                const data = await response.json();

                if (data.success) {
                    renderTabla(data.data);
                    renderPaginacion(data.pagination);
                    calcularResumen(data.data);
                }
            } catch (error) {
                document.getElementById('tableBody').innerHTML = `<tr><td colspan="11" class="text-center text-muted">Error: ${error.message}</td></tr>`;
            }
        }

        function calcularResumen(producciones) {
            let consumo = 0, venta = 0, merma = 0, ingreso = 0;
            producciones.forEach(p => {
                consumo += parseFloat(p.cantidad_consumo || 0);
                venta += parseFloat(p.cantidad_venta || 0);
                merma += parseFloat(p.cantidad_merma || 0);
                ingreso += parseFloat(p.ingreso_total || 0);
            });
            document.getElementById('rTotalProd').textContent = producciones.length;
            document.getElementById('rConsumo').textContent = consumo.toFixed(2);
            document.getElementById('rVenta').textContent = venta.toFixed(2);
            document.getElementById('rMerma').textContent = merma.toFixed(2);
            document.getElementById('rIngreso').textContent = '$' + ingreso.toFixed(2);
        }

        function renderTabla(producciones) {
            const tbody = document.getElementById('tableBody');
            if (!producciones || producciones.length === 0) {
                tbody.innerHTML = `<tr><td colspan="11" class="text-center text-muted">No hay registros</td></tr>`;
                return;
            }

            tbody.innerHTML = producciones.map(p => {
                const imagen = p.imagen 
                    ? `<img src="${p.imagen}" class="img-preview" onclick="verImagen('${p.imagen}')">`
                    : `<div class="img-placeholder"><i class="fas fa-image"></i></div>`;
                
                const descripcion = `${p.solar_nombre || ''} - ${p.cultivo_nombre || ''}`.replace(/'/g, "\\'");

                return `
                <tr>
                    <td>#${p.id}</td>
                    <td>${imagen}</td>
                    <td>${p.solar_nombre || '-'}</td>
                    <td>${p.cultivo_nombre || '-'}</td>
                    <td>${p.cantidad_cosechada || '-'} kg</td>
                    <td><span class="badge badge-consumo">${p.cantidad_consumo || 0} kg</span></td>
                    <td><span class="badge badge-venta">${p.cantidad_venta || 0} kg</span></td>
                    <td><span class="badge badge-merma">${p.cantidad_merma || 0} kg</span></td>
                    <td><strong>${p.rendimiento_productivo || 0}%</strong></td>
                    <td>$${p.ingreso_total || 0}</td>
                    <td>
                        <div class="flex gap-1">
                            <button class="btn btn-primary btn-sm" onclick="editarProduccion(${p.id})" title="Editar"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-warning btn-sm" onclick="cambiarImagen(${p.id}, '${descripcion}')" title="Foto"><i class="fas fa-camera"></i></button>
                            ${esSuper || esAdmin ? `<button class="btn btn-danger btn-sm" onclick="eliminarProduccion(${p.id})" title="Eliminar"><i class="fas fa-trash"></i></button>` : ''}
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
            cargarProduccion();
        }

        function abrirModal() {
            document.getElementById('modalTitle').textContent = '➕ Nuevo Registro';
            document.getElementById('produccionForm').reset();
            document.getElementById('editId').value = '';
            document.getElementById('ingreso_total_display').value = '';
            document.getElementById('modalProduccion').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalProduccion').classList.remove('active');
        }

        async function editarProduccion(id) {
            try {
                const response = await fetch(`api_produccion.php?id=${id}`);
                const data = await response.json();
                if (data.success) {
                    const p = data.data;
                    document.getElementById('modalTitle').textContent = '✏️ Editar Registro';
                    document.getElementById('editId').value = p.id;
                    document.getElementById('solar_id').value = p.solar_id;
                    document.getElementById('cultivo_id').value = p.cultivo_id;
                    document.getElementById('fecha_siembra').value = p.fecha_siembra || '';
                    document.getElementById('fecha_cosecha').value = p.fecha_cosecha || '';
                    document.getElementById('cantidad_sembrada').value = p.cantidad_sembrada || '';
                    document.getElementById('cantidad_cosechada').value = p.cantidad_cosechada || '';
                    document.getElementById('cantidad_consumo').value = p.cantidad_consumo || '';
                    document.getElementById('cantidad_venta').value = p.cantidad_venta || '';
                    document.getElementById('cantidad_merma').value = p.cantidad_merma || '';
                    document.getElementById('precio_venta').value = p.precio_venta || '';
                    document.getElementById('unidad_medida').value = p.unidad_medida || 'kg';
                    document.getElementById('metodo_cultivo').value = p.metodo_cultivo || 'tradicional';
                    document.getElementById('observaciones').value = p.observaciones || '';
                    calcularIngreso();
                    document.getElementById('modalProduccion').classList.add('active');
                }
            } catch (error) { alert('Error al cargar'); }
        }

        function calcularIngreso() {
            const venta = parseFloat(document.getElementById('cantidad_venta').value) || 0;
            const precio = parseFloat(document.getElementById('precio_venta').value) || 0;
            const total = venta * precio;
            document.getElementById('ingreso_total_display').value = '$' + total.toFixed(2);
        }

        // Escuchar cambios
        document.getElementById('cantidad_venta').addEventListener('input', calcularIngreso);
        document.getElementById('precio_venta').addEventListener('input', calcularIngreso);

        async function guardarProduccion(event) {
            event.preventDefault();
            const id = document.getElementById('editId').value;
            const data = {
                solar_id: parseInt(document.getElementById('solar_id').value),
                cultivo_id: parseInt(document.getElementById('cultivo_id').value),
                fecha_siembra: document.getElementById('fecha_siembra').value || null,
                fecha_cosecha: document.getElementById('fecha_cosecha').value || null,
                cantidad_sembrada: document.getElementById('cantidad_sembrada').value || null,
                cantidad_cosechada: document.getElementById('cantidad_cosechada').value || null,
                cantidad_consumo: document.getElementById('cantidad_consumo').value || 0,
                cantidad_venta: document.getElementById('cantidad_venta').value || 0,
                cantidad_merma: document.getElementById('cantidad_merma').value || 0,
                precio_venta: document.getElementById('precio_venta').value || 0,
                unidad_medida: document.getElementById('unidad_medida').value,
                metodo_cultivo: document.getElementById('metodo_cultivo').value,
                observaciones: document.getElementById('observaciones').value.trim()
            };

            try {
                const url = id ? `api_produccion.php?id=${id}` : 'api_produccion.php';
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
                    cargarProduccion();
                } else {
                    alert(result.message || 'Error al guardar');
                }
            } catch (error) { alert('Error: ' + error.message); }
        }

        async function eliminarProduccion(id) {
            if (!esAdmin && !esSuper) {
                alert('Solo el administrador puede eliminar');
                return;
            }
            if (confirm('¿Eliminar este registro?')) {
                try {
                    const response = await fetch(`api_produccion.php?id=${id}`, { method: 'DELETE' });
                    const result = await response.json();
                    if (result.success) {
                        alert(result.message);
                        cargarProduccion();
                    }
                } catch (error) { alert('Error'); }
            }
        }

        // VER RESUMEN POR SOLAR
        async function verResumenSolar() {
            const solar_id = document.getElementById('solarFilter').value;
            if (!solar_id) {
                alert('Selecciona un solar para ver su rendimiento');
                return;
            }
            try {
                const response = await fetch(`api_produccion.php?action=resumen_solar&solar_id=${solar_id}`);
                const data = await response.json();
                if (data.success) {
                    const r = data.data;
                    document.getElementById('resumenSolarContenido').innerHTML = `
                        <h3 style="margin-bottom:1rem;color:#1a472a;">🌿 ${r.solar.nombre}</h3>
                        <div class="resumen-grid">
                            <div class="resumen-card">
                                <div class="num">${r.total_registros}</div>
                                <div class="lbl">Registros</div>
                            </div>
                            <div class="resumen-card">
                                <div class="num">${r.total_produccion.toFixed(2)} kg</div>
                                <div class="lbl">Producción Total</div>
                            </div>
                            <div class="resumen-card consumo">
                                <div class="num">${r.total_consumo.toFixed(2)} kg</div>
                                <div class="lbl">Consumo (${r.pct_consumo}%)</div>
                            </div>
                            <div class="resumen-card venta">
                                <div class="num">${r.total_venta.toFixed(2)} kg</div>
                                <div class="lbl">Venta (${r.pct_venta}%)</div>
                            </div>
                            <div class="resumen-card merma">
                                <div class="num">${r.total_merma.toFixed(2)} kg</div>
                                <div class="lbl">Merma (${r.pct_merma}%)</div>
                            </div>
                            <div class="resumen-card ingreso">
                                <div class="num">$${r.total_ingresos.toFixed(2)}</div>
                                <div class="lbl">Ingresos Totales</div>
                            </div>
                        </div>
                        <div style="background:#e8f5e9;padding:1rem;border-radius:10px;margin-top:1rem;text-align:center;">
                            <strong>🌾 Rendimiento Productivo:</strong> 
                            <span style="font-size:1.5rem;color:#2e7d32;font-weight:bold;">${r.rendimiento_productivo}%</span>
                            <p style="font-size:0.8rem;color:#666;margin-top:0.3rem;">(Cosecha / Producción Total) × 100</p>
                        </div>
                    `;
                    document.getElementById('modalResumenSolar').classList.add('active');
                }
            } catch (error) { alert('Error'); }
        }

        function cerrarModalResumen() {
            document.getElementById('modalResumenSolar').classList.remove('active');
        }

        // IMÁGENES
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
                const response = await fetch('api_produccion.php?action=subir_imagen', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    alert('Imagen subida');
                    cerrarModalImagen();
                    cargarProduccion();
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
                cerrarModalResumen();
            }
        });

        cargarSelects();
        cargarProduccion();
    </script>
</body>
</html>