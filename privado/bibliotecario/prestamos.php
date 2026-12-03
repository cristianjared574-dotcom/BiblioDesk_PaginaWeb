<?php
require __DIR__ . '/_acceso.php';

$accion = bd_texto($_GET, 'accion');
if ($accion === 'nuevo') {
    header('Location: prestamo_registrar.php');
    exit;
}
if ($accion === 'entrega') {
    header('Location: solicitudes.php?estado=recoger');
    exit;
}

$estado = bd_texto($_GET, 'estado');
if ($accion === 'devolucion' && !in_array($estado, ['curso', 'atrasados'], true)) {
    $estado = 'pendientes';
}
$query = http_build_query([
    'vista' => 'prestamos',
    'estado' => $estado === '' ? 'curso' : $estado,
    'buscar' => bd_texto($_GET, 'buscar'),
]);
header('Location: solicitudes.php?' . $query);
exit;
