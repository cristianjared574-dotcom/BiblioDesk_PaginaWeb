<?php
require_once __DIR__ . '/../_sesion.php';

$idEmpleado = (int) ($_SESSION['admin_id'] ?? 0);
$rol = $_SESSION['rol'] ?? '';
if ($idEmpleado < 1 || $rol !== 'BIBLIOTECARIO') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}
header('Cache-Control: no-store');

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/_consultas.php';

$str = "SELECT ID_EMPLEADO FROM EMPLEADO
        WHERE ID_EMPLEADO = ? AND ESTADO = 'ACTIVO' AND ROL = 'BIBLIOTECARIO'";
if (!bd_fila($conexion, $str, 'i', $idEmpleado)) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}
$nombre = $_SESSION['admin_nombre'] ?? 'Bibliotecario';
