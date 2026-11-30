<?php
require __DIR__ . '/_acceso.php';

$pagina = 'editoriales.php';
$titulo = 'Gestión de editoriales';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$estados = ['ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo'];
$error = '';
$idEditorial = bd_id($_GET, 'id');
$editorial = ['NOMBRE_EDITORIAL' => '', 'PAIS' => '', 'ESTADO' => 'ACTIVO'];
if (isset($_GET['id'])) {
    $str = "SELECT NOMBRE_EDITORIAL, PAIS, ESTADO FROM EDITORIAL WHERE ID_EDITORIAL = ?";
    $editorial = $idEditorial ? bd_fila($conexion, $str, 'i', $idEditorial) : null;
    if (!$editorial) {
        http_response_code(404);
        $error = 'La editorial no existe.';
    }
}

if ($editorial && $_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $nombreEditorial = bd_texto($_POST, 'nombre');
    $pais = bd_texto($_POST, 'pais');
    $estado = bd_texto($_POST, 'estado');
    $editorial = ['NOMBRE_EDITORIAL' => $nombreEditorial, 'PAIS' => $pais, 'ESTADO' => $estado];
    if ($nombreEditorial === '' || bd_longitud($nombreEditorial) > 150 || bd_longitud($pais) > 80 || !isset($estados[$estado])) {
        $error = 'Revisa el nombre de la editorial, el país y el estado.';
    } else {
        $pais = $pais === '' ? null : $pais;
        try {
            if ($idEditorial) {
                $str = "UPDATE EDITORIAL SET NOMBRE_EDITORIAL = ?, PAIS = ?, ESTADO = ? WHERE ID_EDITORIAL = ?";
                bd_consulta($conexion, $str, 'sssi', $nombreEditorial, $pais, $estado, $idEditorial);
                bd_aviso('La editorial se actualizó correctamente.', 'editoriales.php');
            }
            $str = "INSERT INTO EDITORIAL (NOMBRE_EDITORIAL, PAIS, ESTADO) VALUES (?, ?, ?)";
            bd_consulta($conexion, $str, 'sss', $nombreEditorial, $pais, $estado);
            bd_aviso('La editorial se registró correctamente.', 'editoriales.php');
        } catch (mysqli_sql_exception $excepcion) {
            $error = bd_error($excepcion);
        }
    }
}
require __DIR__ . '/_encabezado.php';
?>
<?php if ($editorial): ?>
    <section class="tarjeta-tabla">
        <h2 class="h3 titulo-serif"><?= $idEditorial ? 'Editar editorial' : 'Registro' ?></h2>
        <p class="text-muted">Los campos con * son obligatorios.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nombre">Editorial *</label>
                    <input class="form-control" id="nombre" name="nombre" maxlength="150" required value="<?= bd_e($editorial['NOMBRE_EDITORIAL']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pais">País</label>
                    <input class="form-control" id="pais" name="pais" maxlength="80" value="<?= bd_e($editorial['PAIS']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="estado">Estado *</label>
                    <select class="form-select" id="estado" name="estado" required>
                        <?php foreach ($estados as $valor => $etiqueta): ?>
                            <option value="<?= bd_e($valor) ?>" <?= $editorial['ESTADO'] === $valor ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-guinda px-4">Guardar</button>
                <a href="editoriales.php" class="btn btn-crema px-4">Cancelar</a>
            </div>
        </form>
    </section>
<?php else: ?>
    <a href="editoriales.php" class="btn btn-crema">Volver al listado</a>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
