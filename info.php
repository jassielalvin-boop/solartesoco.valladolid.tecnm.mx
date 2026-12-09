<?php
// Archivo: info.php
echo "<div style='font-family: Arial; text-align: center; margin-top: 50px;'>";
echo "<h2>La versión de PHP en este servidor es:</h2>";
echo "<h1 style='color: #4CAF50; font-size: 4rem;'>" . phpversion() . "</h1>";
echo "</div>";

// Esto te mostrará todos los detalles técnicos (por si necesitas ver extensiones)
// phpinfo(); 
?>