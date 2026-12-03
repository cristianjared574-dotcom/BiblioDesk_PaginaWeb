<?php
require __DIR__ . '/_acceso.php';

$pagina = 'editoriales.php';
$titulo = 'Gestión de editoriales';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$error = '';
$idEditorial = bd_id($_GET, 'id');
$paisPredeterminado = 'México';
$paises = ['México'];

$editorial = ['NOMBRE_EDITORIAL' => '', 'PAIS' => $paisPredeterminado];
if (isset($_GET['id'])) {
    $str = "SELECT NOMBRE_EDITORIAL, PAIS FROM EDITORIAL WHERE ID_EDITORIAL = ?";
    $editorial = $idEditorial ? bd_fila($conexion, $str, 'i', $idEditorial) : null;
    if (!$editorial) {
        http_response_code(404);
        $error = 'La editorial no existe.';
    } else {
        $editorial['PAIS'] = trim((string) $editorial['PAIS']) ?: $paisPredeterminado;
        // Conserva el país de un registro anterior aunque el catálogo use otro nombre.
        if (!in_array($editorial['PAIS'], $paises, true)) {
            $paises[] = $editorial['PAIS'];
        }
    }
}

if ($editorial && $_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $nombreEditorial = trim(preg_replace('/\s+/u', ' ', bd_texto($_POST, 'nombre')) ?? '');
    $pais = bd_texto($_POST, 'pais');
    $editorial['NOMBRE_EDITORIAL'] = $nombreEditorial;
    if ($nombreEditorial === '' || bd_longitud($nombreEditorial) > 150 || !in_array($pais, $paises, true)) {
        $error = 'Escribe el nombre de la editorial y elige un país del catálogo.';
    } else {
        $editorial['PAIS'] = $pais;
        $bloqueo = false;
        try {
            // Serializa la validación y el guardado de editoriales en este módulo.
            $claveBloqueo = "SHA2(CONCAT(DATABASE(), ':bibliodesk:editoriales'), 256)";
            $bloqueo = (int) bd_fila($conexion, "SELECT GET_LOCK($claveBloqueo, 5) AS BLOQUEO")['BLOQUEO'] === 1;
            if (!$bloqueo) {
                throw new DomainException('El registro de editoriales está ocupado. Inténtalo de nuevo.');
            }

            $str = "SELECT ID_EDITORIAL FROM EDITORIAL
                    WHERE REGEXP_REPLACE(TRIM(NOMBRE_EDITORIAL), '[[:space:]]+', ' ') = ?
                    AND COALESCE(NULLIF(TRIM(PAIS), ''), ?) = ?
                    AND ID_EDITORIAL <> ?
                    LIMIT 1";
            if (bd_fila($conexion, $str, 'sssi', $nombreEditorial, $paisPredeterminado, $pais, $idEditorial)) {
                throw new DomainException('Ya existe una editorial con ese nombre y país.');
            }

            if ($idEditorial) {
                $str = "UPDATE EDITORIAL SET NOMBRE_EDITORIAL = ?, PAIS = ? WHERE ID_EDITORIAL = ?";
                bd_consulta($conexion, $str, 'ssi', $nombreEditorial, $pais, $idEditorial);
            } else {
                $str = "INSERT INTO EDITORIAL (NOMBRE_EDITORIAL, PAIS) VALUES (?, ?)";
                bd_consulta($conexion, $str, 'ss', $nombreEditorial, $pais);
            }
        } catch (DomainException | mysqli_sql_exception $excepcion) {
            $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : bd_error($excepcion);
        } finally {
            if ($bloqueo) {
                bd_consulta($conexion, "SELECT RELEASE_LOCK($claveBloqueo)");
            }
        }

        if ($error === '') {
            $mensaje = $idEditorial ? 'La editorial se actualizó correctamente.' : 'La editorial se registró correctamente.';
            bd_aviso($mensaje, 'editoriales.php');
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
                    <label class="form-label" for="pais">País *</label>
                    <select class="form-select" id="pais" name="pais" required>
                        <?php foreach ($paises as $pais): ?>
                            <option value="<?= bd_e($pais) ?>" <?= $editorial['PAIS'] === $pais ? 'selected' : '' ?>><?= bd_e($pais) ?></option>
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
