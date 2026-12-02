<?php
require __DIR__ . '/_acceso.php';

$pagina = 'autores.php';
$titulo = 'Gestión de autores';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';

$idAutor = bd_id($_GET, 'id');
$esEdicion = ($idAutor > 0);

$claveAutor = '';
$nombreCompleto = '';
$nacionalidad = '';
$estado = 'ACTIVO';
$errores = [];

if ($esEdicion) {
    $sqlConsulta = "SELECT CLAVE_AUTOR, NOMBRE_COMPLETO, NACIONALIDAD, ESTADO FROM AUTOR WHERE ID_AUTOR = ? LIMIT 1";
    $stmtConsulta = mysqli_prepare($conexion, $sqlConsulta);
    if ($stmtConsulta) {
        mysqli_stmt_bind_param($stmtConsulta, "i", $idAutor);
        mysqli_stmt_execute($stmtConsulta);
        $resConsulta = mysqli_stmt_get_result($stmtConsulta);
        $fila = $resConsulta ? mysqli_fetch_assoc($resConsulta) : null;
        if ($resConsulta) {
            mysqli_free_result($resConsulta);
        }
        mysqli_stmt_close($stmtConsulta);

        if ($fila) {
            $claveAutor = (string)($fila['CLAVE_AUTOR'] ?? '');
            $nombreCompleto = (string)($fila['NOMBRE_COMPLETO'] ?? '');
            $nacionalidad = (string)($fila['NACIONALIDAD'] ?? '');
            $estado = (string)($fila['ESTADO'] ?? 'ACTIVO');
        } else {
            header('Location: autores.php');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();

    $nombreCompleto = bd_texto($_POST, 'nombre_completo');
    $nacionalidad = bd_texto($_POST, 'nacionalidad');
    $estado = strtoupper(bd_texto($_POST, 'estado'));

    if ($nombreCompleto === '') {
        $errores[] = 'El campo Nombre completo es obligatorio.';
    } elseif (bd_longitud($nombreCompleto) > 180) {
        $errores[] = 'El nombre completo no puede exceder los 180 caracteres.';
    }

    if (bd_longitud($nacionalidad) > 80) {
        $errores[] = 'La nacionalidad no puede exceder los 80 caracteres.';
    }

    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $errores[] = 'Debes seleccionar un Estado válido.';
    }

    try {
        if (empty($errores)) {
            if ($esEdicion) {
                $sqlDup = "SELECT ID_AUTOR FROM AUTOR WHERE NOMBRE_COMPLETO = ? AND ID_AUTOR <> ? LIMIT 1";
                $stmtDup = mysqli_prepare($conexion, $sqlDup);
                if ($stmtDup) {
                    mysqli_stmt_bind_param($stmtDup, "si", $nombreCompleto, $idAutor);
                }
            } else {
                $sqlDup = "SELECT ID_AUTOR FROM AUTOR WHERE NOMBRE_COMPLETO = ? LIMIT 1";
                $stmtDup = mysqli_prepare($conexion, $sqlDup);
                if ($stmtDup) {
                    mysqli_stmt_bind_param($stmtDup, "s", $nombreCompleto);
                }
            }

            if (!empty($stmtDup)) {
                mysqli_stmt_execute($stmtDup);
                $resDup = mysqli_stmt_get_result($stmtDup);
                if ($resDup && mysqli_fetch_assoc($resDup)) {
                    $errores[] = 'Ya existe un autor registrado con ese nombre completo.';
                }
                if ($resDup) {
                    mysqli_free_result($resDup);
                }
                mysqli_stmt_close($stmtDup);
            }
        }

        // 4. Insertar o actualizar registro
        if (empty($errores)) {
            $nacionalidadParam = ($nacionalidad !== '') ? $nacionalidad : null;

            if ($esEdicion) {
                $sqlGuardar = "UPDATE AUTOR SET NOMBRE_COMPLETO = ?, NACIONALIDAD = ?, ESTADO = ? WHERE ID_AUTOR = ?";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param($stmtGuardar, "sssi", $nombreCompleto, $nacionalidadParam, $estado, $idAutor);
                    if (mysqli_stmt_execute($stmtGuardar)) {
                        mysqli_stmt_close($stmtGuardar);
                        header('Location: autores.php?mensaje=actualizado');
                        exit;
                    }
                    $errores[] = 'No se pudo actualizar el autor: ' . mysqli_error($conexion);
                    mysqli_stmt_close($stmtGuardar);
                }
            } else {
                // Generar clave automática AUT001, AUT002...
                $siguienteNum = 1;
                $resMax = mysqli_query($conexion, "SELECT MAX(ID_AUTOR) AS ultimo_id FROM AUTOR");
                if ($resMax) {
                    $filaMax = mysqli_fetch_assoc($resMax);
                    if ($filaMax && $filaMax['ultimo_id'] !== null) {
                        $siguienteNum = (int)$filaMax['ultimo_id'] + 1;
                    }
                    mysqli_free_result($resMax);
                }

                $claveGenerada = 'AUT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                $stmtClave = mysqli_prepare($conexion, "SELECT ID_AUTOR FROM AUTOR WHERE CLAVE_AUTOR = ? LIMIT 1");
                if ($stmtClave) {
                    while (true) {
                        mysqli_stmt_bind_param($stmtClave, "s", $claveGenerada);
                        mysqli_stmt_execute($stmtClave);
                        $resClave = mysqli_stmt_get_result($stmtClave);
                        $existeClave = ($resClave && mysqli_fetch_assoc($resClave));
                        if ($resClave) {
                            mysqli_free_result($resClave);
                        }
                        if (!$existeClave) {
                            break;
                        }
                        $siguienteNum++;
                        $claveGenerada = 'AUT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                    }
                    mysqli_stmt_close($stmtClave);
                }

                $sqlGuardar = "INSERT INTO AUTOR (CLAVE_AUTOR, NOMBRE_COMPLETO, NACIONALIDAD, ESTADO) VALUES (?, ?, ?, ?)";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param($stmtGuardar, "ssss", $claveGenerada, $nombreCompleto, $nacionalidadParam, $estado);
                    if (mysqli_stmt_execute($stmtGuardar)) {
                        mysqli_stmt_close($stmtGuardar);
                        header('Location: autores.php?mensaje=registrado');
                        exit;
                    }
                    $errores[] = 'No se pudo registrar el autor: ' . mysqli_error($conexion);
                    mysqli_stmt_close($stmtGuardar);
                }
            }
        }
    } catch (mysqli_sql_exception $excepcion) {
        $errores[] = $excepcion->getCode() === 1062
            ? 'El registro o la clave ya existen. Revisa los datos e inténtalo de nuevo.'
            : bd_error($excepcion);
    }
}
require __DIR__ . '/_encabezado.php';
?>
<section class="tarjeta-tabla" aria-labelledby="tituloRegistro">
    <h2 id="tituloRegistro" class="h4 titulo-serif mb-1"><?= $esEdicion ? 'Editar autor' : 'Registro' ?></h2>
    <p class="text-muted small mb-4">Los campos con * son obligatorios.</p>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger small" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errores as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="autor_registrar.php<?= $esEdicion ? '?id=' . (int)$idAutor : '' ?>" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="nombre_completo" class="form-label small fw-bold">Nombre completo *</label>
                <input type="text" name="nombre_completo" id="nombre_completo" class="form-control"
                       maxlength="180" autocomplete="off"
                       value="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label for="nacionalidad" class="form-label small fw-bold">Nacionalidad</label>
                <input type="text" name="nacionalidad" id="nacionalidad" class="form-control"
                       maxlength="80" autocomplete="off"
                       value="<?= htmlspecialchars($nacionalidad, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="col-12 col-md-6">
                <label for="estado" class="form-label small fw-bold">Estado *</label>
                <select name="estado" id="estado" class="form-select" required>
                    <option value="ACTIVO" <?= $estado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                    <option value="INACTIVO" <?= $estado === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>

            <?php if ($esEdicion && $claveAutor !== ''): ?>
                <div class="col-12 col-md-6">
                    <label for="clave-asignada" class="form-label small fw-bold">Clave asignada</label>
                    <input type="text" id="clave-asignada" class="form-control"
                           value="<?= htmlspecialchars($claveAutor, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-guinda fw-semibold px-4">Guardar</button>
            <a href="autores.php" class="btn btn-crema fw-semibold px-4">Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
