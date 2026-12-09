<?php
// generar_hash.php - BORRA ESTE ARCHIVO DESPUÉS DE USARLO
$password_plana = "super123"; // <-- Escribe aquí tu contraseña
$hash = password_hash($password_plana, PASSWORD_DEFAULT);
echo "Tu contraseña encriptada es: <br><b>" . $hash . "</b>";
?>