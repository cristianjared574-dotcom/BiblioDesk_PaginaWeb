<?php
require __DIR__ . '/_acceso.php';

$accion = $_GET['accion'] ?? '';
if ($accion === 'nuevo') {
    header('Location: prestamo_registrar.php');
    exit;
}
if ($accion === 'entrega') {
    header('Location: solicitudes.php?estado=recoger');
    exit;
}
require __DIR__ . '/_datos_prestamos.php';

$pagina = 'prestamos.php';
$titulo = 'Préstamos y devoluciones';
$descripcion = 'Entrega, seguimiento y devolución de ejemplares.';
$rutaAccion = 'prestamo_registrar.php';
$textoAccion = '+ Registrar préstamo';
$rutaDetalle = 'prestamo_detalle.php';
$filtros = ['curso' => 'En curso', 'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos', 'todos' => 'Todos'];
$buscar = bd_texto($_GET, 'buscar');
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : 'curso';
if ($accion === 'devolucion' && !isset($_GET['estado'])) {
    $estado = 'todos';
}

$str = $strPrestamos . $condicionesEstado[$estado];
$tipos = '';
$parametros = [];
if ($buscar !== '') {
    $str .= " AND (p.FOLIO_PRESTAMO LIKE ? OR u.MATRICULA_USUARIO LIKE ? OR l.TITULO LIKE ?)";
    $patron = '%' . $buscar . '%';
    $tipos = 'sss';
    $parametros = [$patron, $patron, $patron];
}
if ($accion === 'devolucion') {
    $str .= " AND p.FECHA_DEVOLUCION_REAL IS NULL";
}
$str .= " ORDER BY p.FECHA_INICIO DESC, p.ID_PRESTAMO DESC";
$resultado = bd_consulta($conexion, $str, $tipos, ...$parametros);
require __DIR__ . '/_encabezado.php';
require __DIR__ . '/_filtros_circulacion.php';
require __DIR__ . '/_listado_circulacion.php';
require __DIR__ . '/_pie.php';
