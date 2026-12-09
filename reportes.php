<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

// LÓGICA DE ROLES CORREGIDA
$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
// $esAdmin da acceso a los módulos normales de gestión
$esAdmin = in_array($rolUsuario, ['admin', 'super', 'superadmin']); 
// $esSuper da acceso EXCLUSIVO a la gestión de usuarios y la etiqueta roja
$esSuper = in_array($rolUsuario, ['super', 'superadmin']); 

$usuario_id = $_SESSION['usuario_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌱 Solar Tesoco - Reportes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- LIBRERÍAS PARA GENERAR PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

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
        .btn-logout:hover { background: rgba(255,0,0,0.4); }
        .container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { color: #1a472a; font-size: 1.8rem; }
        .page-header .subtitle { color: #7f8c8d; font-size: 0.9rem; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 5px; cursor: pointer; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; transform: translateY(-2px); }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; transform: translateY(-2px); }
        .card { background: white; border-radius: 12px; padding: 1.2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 1.5rem; }
        .card-title { font-size: 1rem; font-weight: 600; color: #1a472a; margin-bottom: 1rem; }
        .card-title i { margin-right: 0.5rem; }
        .text-center { text-align: center; }
        .text-muted { color: #999; }
        .badge { padding: 0.15rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; display: inline-block; }
        .badge-success { background: #c8e6c9; color: #2e7d32; }
        .badge-info { background: #bbdefb; color: #0d47a1; }
        .badge-warning { background: #fff3e0; color: #e65100; }
        .badge-danger { background: #ffcdd2; color: #c62828; }
        .flex { display: flex; }
        .gap-1 { gap: 0.5rem; }
        .flex-wrap { flex-wrap: wrap; }
        .flex-between { justify-content: space-between; }
        .flex-center { align-items: center; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #f8f9fa; padding: 0.5rem 0.8rem; text-align: left; font-weight: 600; border-bottom: 2px solid #eee; font-size: 0.75rem; text-transform: uppercase; color: #2c3e50; }
        td { padding: 0.4rem 0.8rem; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        .table-responsive { overflow-x: auto; }
        .reporte-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .reporte-card { background: #f8f9fa; border-radius: 8px; padding: 1rem; text-align: center; border: 1px solid #e0e0e0; }
        .reporte-card .numero { font-size: 2rem; font-weight: bold; color: #1a472a; }
        .reporte-card .label { font-size: 0.8rem; color: #666; }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 0.5rem; padding: 0.8rem 1rem; }
            .nav-links { justify-content: center; }
            .nav-links a { padding: 0.2rem 0.5rem; font-size: 0.7rem; }
            .container { padding: 0 0.8rem; margin: 1rem auto; }
            .page-header h2 { font-size: 1.3rem; }
            .reporte-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            
            <?php if ($esAdmin): ?>
                <li><a href="productores.php">🧑‍🌾 Productores</a></li>
                <li><a href="reportes.php" class="active">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
                
                <?php if ($esSuper): ?>
                    <!-- SOLO EL SUPERUSUARIO VE ESTO -->
                    <li><a href="usuarios.php" style="background-color: #d32f2f; color: white; border-radius: 5px; margin-left: 10px;">👥 Usuarios (Súper)</a></li>
                <?php endif; ?>

            <?php else: ?>
                <li><a href="solares.php">🌿 Solares</a></li>
                <li><a href="cultivos.php">🌱 Cultivos</a></li>
                <li><a href="produccion.php">📊 Producción</a></li>
                <li><a href="suelos.php">🧪 Suelos</a></li>
                <li><a href="reportes.php" class="active">📋 Reportes</a></li>
                <li><a href="alertas.php">🔔 Alertas</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['nombre_completo'] ?? 'Usuario'; ?></span>
            
            <?php if ($esSuper): ?>
                <!-- ETIQUETA ROJA SOLO PARA EL SÚPER -->
                <span style="background: #d32f2f; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">⭐ SÚPER</span>
            <?php elseif ($esAdmin): ?>
                <!-- ETIQUETA NARANJA PARA EL ADMIN NORMAL -->
                <span style="background: #ff9800; color: #1a472a; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; font-weight: bold;">ADMIN</span>
            <?php else: ?>
                <!-- ETIQUETA GRIS PARA EL PRODUCTOR -->
                <span style="background: rgba(255,255,255,0.15); padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px;"><?php echo $rolUsuario; ?></span>
            <?php endif; ?>
            
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <div>
                <h2>📋 Reportes</h2>
                <p class="subtitle">
                    <?php if ($esAdmin): ?>
                        Reporte general de <strong>TODOS</strong> los productores
                    <?php else: ?>
                        Reporte de <strong>TUS</strong> datos de productividad
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- FILTROS Y BOTONES -->
        <div class="card">
            <div class="card-title"><i class="fas fa-filter"></i> Opciones de Reporte</div>
            <div class="flex gap-1 flex-wrap">
                <button class="btn btn-primary" onclick="generarPDF()"><i class="fas fa-file-pdf"></i> Descargar PDF</button>
                <button class="btn btn-success" onclick="exportarExcel()"><i class="fas fa-file-excel"></i> Exportar a Excel</button>
            </div>
        </div>

        <!-- RESUMEN -->
        <div class="card" id="resumenCard">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Resumen</div>
            <div class="reporte-grid" id="reporteResumen">
                <div class="reporte-card">
                    <div class="numero" id="rTotal">0</div>
                    <div class="label"><?php echo $esAdmin ? 'Total Productores' : 'Tus Producciones'; ?></div>
                </div>
                <div class="reporte-card">
                    <div class="numero" id="rActivos">0</div>
                    <div class="label"><?php echo $esAdmin ? 'Activos' : 'Cultivos Usados'; ?></div>
                </div>
                <div class="reporte-card">
                    <div class="numero" id="rVerificados">0</div>
                    <div class="label"><?php echo $esAdmin ? 'Verificados' : 'Cosechado (kg)'; ?></div>
                </div>
                <div class="reporte-card">
                    <div class="numero" id="rNoVerificados">0</div>
                    <div class="label"><?php echo $esAdmin ? 'No Verificados' : 'Rendimiento Promedio'; ?></div>
                </div>
            </div>
        </div>

        <!-- TABLA -->
        <div class="card">
            <div class="flex flex-between flex-center flex-wrap">
                <div class="card-title"><i class="fas fa-list"></i> Listado de Datos</div>
                <span id="totalRegistros" class="text-muted" style="font-size:0.85rem;">0 registros</span>
            </div>
            <div class="table-responsive">
                <table id="tablaReporte">
                    <thead>
                        <tr>
                            <?php if ($esAdmin): ?>
                                <th>#</th><th>Código Productor</th><th>Email</th><th>Tipo</th><th>Verificado</th><th>Estado</th>
                            <?php else: ?>
                                <th>#</th><th>Solar</th><th>Cultivo</th><th>Cosechado</th><th>Rendimiento</th><th>Método</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="reporteBody">
                        <tr><td colspan="6" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const esAdmin = <?php echo $esAdmin ? 'true' : 'false'; ?>;
        const usuario_id = <?php echo $usuario_id; ?>;
        let datosGlobales = []; 

        async function cargarDatos() {
            try {
                if (esAdmin) {
                    const response = await fetch(`api_productores.php?action=list&limit=1000`);
                    const data = await response.json();
                    
                    if (data.success) {
                        datosGlobales = data.data || [];
                        actualizarResumenAdmin(datosGlobales);
                        renderTablaAdmin(datosGlobales);
                    }
                } else {
                    const response = await fetch(`api_produccion.php?action=mis_datos&usuario_id=${usuario_id}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        datosGlobales = data.data || [];
                        actualizarResumenProductor(datosGlobales);
                        renderTablaProductor(datosGlobales);
                    }
                }
            } catch (error) {
                document.getElementById('reporteBody').innerHTML = `<tr><td colspan="6" class="text-center" style="color:red;">Error de conexión</td></tr>`;
            }
        }

        function actualizarResumenAdmin(datos) {
            document.getElementById('totalRegistros').textContent = `${datos.length} registros`;
            document.getElementById('rTotal').textContent = datos.length;
            document.getElementById('rActivos').textContent = datos.filter(p => p.activo).length;
            document.getElementById('rVerificados').textContent = datos.filter(p => p.verificado).length;
            document.getElementById('rNoVerificados').textContent = datos.length - datos.filter(p => p.verificado).length;
        }

        function renderTablaAdmin(datos) {
            const tbody = document.getElementById('reporteBody');
            if (datos.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted">No hay productores</td></tr>`;
                return;
            }
            tbody.innerHTML = datos.map((p, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td><strong>${p.codigo || '-'}</strong></td>
                    <td>${p.email || '-'}</td>
                    <td><span class="badge badge-info">${p.tipo_productor}</span></td>
                    <td><span class="badge ${p.verificado ? 'badge-success' : 'badge-warning'}">${p.verificado ? '✅' : '🔓'}</span></td>
                    <td><span class="badge ${p.activo ? 'badge-success' : 'badge-danger'}">${p.activo ? 'Activo' : 'Inactivo'}</span></td>
                </tr>
            `).join('');
        }

        function actualizarResumenProductor(datos) {
            document.getElementById('totalRegistros').textContent = `${datos.length} registros`;
            const total = datos.length;
            const cultivos = [...new Set(datos.map(p => p.cultivo_id))].length;
            const totalCosechado = datos.reduce((sum, p) => sum + parseFloat(p.cantidad_cosechada || 0), 0);
            
            document.getElementById('rTotal').textContent = total;
            document.getElementById('rActivos').textContent = cultivos;
            document.getElementById('rVerificados').textContent = totalCosechado.toFixed(2);
            document.getElementById('rNoVerificados').textContent = total > 0 ? (totalCosechado / total).toFixed(2) : 0;
        }

        function renderTablaProductor(datos) {
            const tbody = document.getElementById('reporteBody');
            if (datos.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted">No tienes producciones</td></tr>`;
                return;
            }
            tbody.innerHTML = datos.map((p, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td>${p.solar_nombre || '-'}</td>
                    <td>${p.cultivo_nombre || '-'}</td>
                    <td>${p.cantidad_cosechada || '-'} ${p.unidad_medida || 'kg'}</td>
                    <td><strong>${p.rendimiento ? Math.round(p.rendimiento) + '%' : '-'}</strong></td>
                    <td><span class="badge badge-info">${p.metodo_cultivo || '-'}</span></td>
                </tr>
            `).join('');
        }

        function generarPDF() {
            if (datosGlobales.length === 0) {
                alert("No hay datos para generar el PDF");
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            doc.setFontSize(18);
            doc.setTextColor(26, 71, 42);
            doc.text("Reporte de Solar Tesoco", 14, 20);
            
            doc.setFontSize(10);
            doc.setTextColor(100);
            doc.text("Fecha: " + new Date().toLocaleDateString(), 14, 28);
            doc.text(esAdmin ? "Vista: Administrador (Todos los productores)" : "Vista: Productor", 14, 34);

            let head = [];
            let body = [];

            if (esAdmin) {
                head = [['#', 'Código', 'Email', 'Tipo', 'Verificado', 'Estado']];
                body = datosGlobales.map((p, i) => [
                    i + 1, p.codigo || '-', p.email || '-', p.tipo_productor, p.verificado ? 'Sí' : 'No', p.activo ? 'Activo' : 'Inactivo'
                ]);
            } else {
                head = [['#', 'Solar', 'Cultivo', 'Cosechado', 'Rendimiento', 'Método']];
                body = datosGlobales.map((p, i) => [
                    i + 1, p.solar_nombre || '-', p.cultivo_nombre || '-', `${p.cantidad_cosechada || 0} ${p.unidad_medida || 'kg'}`, p.rendimiento ? Math.round(p.rendimiento) + '%' : '-', p.metodo_cultivo || '-'
                ]);
            }

            doc.autoTable({
                head: head,
                body: body,
                startY: 40,
                theme: 'grid',
                headStyles: { fillColor: [76, 175, 80] }
            });

            doc.save('Reporte_Solar_Tesoco.pdf');
        }

        function exportarExcel() {
            if (datosGlobales.length === 0) {
                alert("No hay datos para exportar");
                return;
            }

            let csv = '';
            if (esAdmin) {
                csv = 'Codigo,Email,Tipo,Verificado,Estado\n';
                datosGlobales.forEach(p => {
                    csv += `"${p.codigo || ''}","${p.email || ''}","${p.tipo_productor}",${p.verificado ? 'Sí' : 'No'},${p.activo ? 'Activo' : 'Inactivo'}\n`;
                });
            } else {
                csv = 'Solar,Cultivo,Cosechado,Rendimiento,Metodo\n';
                datosGlobales.forEach(p => {
                    csv += `"${p.solar_nombre || ''}","${p.cultivo_nombre || ''}","${p.cantidad_cosechada || 0} ${p.unidad_medida || 'kg'}","${p.rendimiento || 0}%","${p.metodo_cultivo || ''}"\n`;
                });
            }

            const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.setAttribute('download', `Reporte_Solar_Tesoco_${new Date().toISOString().split('T')[0]}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        document.addEventListener("DOMContentLoaded", cargarDatos);
    </script>
</body>
</html>