<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true) {
    header('Location: login.php');
    exit();
}

$rolUsuario = strtolower(trim($_SESSION['rol'] ?? 'invitado'));
$esSuper = (strpos($rolUsuario, 'super') !== false || (isset($_SESSION['es_super']) && $_SESSION['es_super'] == 1));

if (!$esSuper) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>🌱 Solar Tesoco - Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        .navbar { background: linear-gradient(135deg, #1a472a, #2d5a3d); color: white; padding: 0.8rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.6rem; font-weight: bold; }
        .logo span { color: #8bc34a; }
        .nav-links { display: flex; gap: 1rem; list-style: none; }
        .nav-links a { color: white; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 5px; font-size: 0.9rem;}
        .nav-links a.active { background: #4CAF50; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1.5rem; }
        .card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem; }
        th { background: #f8f9fa; padding: 0.8rem; text-align: left; border-bottom: 2px solid #eee; text-transform: uppercase; font-size: 0.75rem; color: #555; }
        td { padding: 0.8rem; border-bottom: 1px solid #eee; }
        .badge { padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; background: #e3f2fd; color: #0d47a1; }
        .badge-super { background: #ffcdd2; color: #c62828; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-danger { background: #e53935; color: white; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 2rem; border-radius: 10px; width: 400px; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.3rem; font-size: 0.9rem;}
        .form-group input, .form-group select { width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🌱 Solar <span>Tesoco</span></div>
        <ul class="nav-links">
            <li><a href="index.php">📊 Dashboard</a></li>
            <li><a href="productores.php">🧑‍🌾 Productores</a></li>
            <li><a href="reportes.php">📋 Reportes</a></li>
            <li><a href="alertas.php">🔔 Alertas</a></li>
            <li><a href="usuarios.php" class="active" style="background:#d32f2f;">👥 Usuarios</a></li>
        </ul>
        <div>👤 <?php echo $_SESSION['nombre_completo']; ?> | <a href="logout.php" style="color:white;">Salir</a></div>
    </nav>

    <div class="container">
        <div class="card">
            <h2 style="color:#1a472a;">Gestión de Cuentas</h2>
            <p style="color:#7f8c8d; margin-bottom:1rem;">Aquí puedes cambiar el rol de los usuarios a Productor, Administrador o Superusuario.</p>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Código / Usuario</th><th>Nombre</th><th>Email</th><th>Rol Actual</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaUsuarios"></tbody>
            </table>
        </div>
    </div>

    <!-- MODAL EDITAR -->
    <div class="modal" id="modalEditar">
        <div class="modal-content">
            <h3 style="margin-bottom:1rem; color:#1a472a;">Editar Usuario</h3>
            <form onsubmit="guardarCambios(event)">
                <input type="hidden" id="edit_id">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" id="edit_nombre" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="edit_email" required>
                </div>
                <div class="form-group">
                    <label>Rol del Usuario</label>
                    <select id="edit_rol" required>
                        <option value="productor">Productor</option>
                        <option value="admin">Administrador</option>
                        <option value="super">Superusuario</option>
                    </select>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:1.5rem;">
                    <button type="button" onclick="cerrarModal()" style="background:#ccc; border:none; padding:0.6rem 1rem; border-radius:5px; cursor:pointer;">Cancelar</button>
                    <button type="submit" class="btn" style="background:#4CAF50; color:white;">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let listaUsuarios = [];

        async function cargarUsuarios() {
            const res = await fetch('api_usuarios.php?action=list');
            const data = await res.json();
            if (data.success) {
                listaUsuarios = data.data;
                document.getElementById('tablaUsuarios').innerHTML = listaUsuarios.map(u => {
                    let rolBadge = u.es_super == 1 ? '<span class="badge badge-super">SÚPER</span>' : `<span class="badge">${u.rol.toUpperCase()}</span>`;
                    return `
                        <tr>
                            <td>#${u.id}</td>
                            <td><strong>${u.nombre_usuario}</strong></td>
                            <td>${u.nombre_completo}</td>
                            <td>${u.email}</td>
                            <td>${rolBadge}</td>
                            <td>
                                <button class="btn btn-warning" onclick="abrirModal(${u.id})"><i class="fas fa-edit"></i> Editar</button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        }

        function abrirModal(id) {
            const user = listaUsuarios.find(u => u.id == id);
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_nombre').value = user.nombre_completo;
            document.getElementById('edit_email').value = user.email;
            // Detectar si es super
            document.getElementById('edit_rol').value = user.es_super == 1 ? 'super' : user.rol;
            document.getElementById('modalEditar').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalEditar').classList.remove('active');
        }

        async function guardarCambios(e) {
            e.preventDefault();
            const id = document.getElementById('edit_id').value;
            const rolSeleccionado = document.getElementById('edit_rol').value;
            
            // Si es superusuario, el rol en la BD es 'admin' o 'super' y es_super es 1
            let rolBD = rolSeleccionado === 'super' ? 'admin' : rolSeleccionado;
            let esSuperBD = rolSeleccionado === 'super' ? 1 : 0;

            const data = {
                nombre_completo: document.getElementById('edit_nombre').value,
                email: document.getElementById('edit_email').value,
                rol: rolBD,
                es_super: esSuperBD
            };

            const res = await fetch(`api_usuarios.php?id=${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();
            
            if (result.success) {
                alert('Usuario actualizado correctamente');
                cerrarModal();
                cargarUsuarios();
            } else {
                alert('Error: ' + result.message);
            }
        }

        cargarUsuarios();
    </script>
</body>
</html>