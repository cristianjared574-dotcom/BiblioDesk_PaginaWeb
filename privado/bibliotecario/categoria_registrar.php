<?php
require __DIR__ . '/_acceso.php';

$pagina = 'categorias.php';
$titulo = 'Gestión de categorías';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';

$idCategoria = bd_id($_GET, 'id');
$esEdicion = ($idCategoria > 0);

$claveCategoria = '';
$nombreCategoria = '';
$descripcionCategoria = '';
$estado = 'ACTIVO';
$errores = [];

// 1. Si es una edición, cargar la categoría actual
if ($esEdicion) {
    $sqlConsulta = "SELECT CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO FROM CATEGORIA WHERE ID_CATEGORIA = ? LIMIT 1";
    $stmtConsulta = mysqli_prepare($conexion, $sqlConsulta);
    if ($stmtConsulta) {
        mysqli_stmt_bind_param($stmtConsulta, "i", $idCategoria);
        mysqli_stmt_execute($stmtConsulta);
        $resConsulta = mysqli_stmt_get_result($stmtConsulta);
        $fila = $resConsulta ? mysqli_fetch_assoc($resConsulta) : null;
        if ($resConsulta) {
            mysqli_free_result($resConsulta);
        }
        mysqli_stmt_close($stmtConsulta);

        if ($fila) {
            $claveCategoria = (string)($fila['CLAVE_CATEGORIA'] ?? '');
            $nombreCategoria = (string)($fila['NOMBRE_CATEGORIA'] ?? '');
            $descripcionCategoria = (string)($fila['DESCRIPCION'] ?? '');
            $estado = (string)($fila['ESTADO'] ?? 'ACTIVO');
        } else {
            header('Location: categorias.php');
            exit;
        }
    }
}

// 2. Procesar formulario enviado por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();

    $nombreCategoria = bd_texto($_POST, 'nombre_categoria');
    $descripcionCategoria = bd_texto($_POST, 'descripcion');
    $estado = strtoupper(bd_texto($_POST, 'estado'));

    if ($nombreCategoria === '') {
        $errores[] = 'El campo Nombre de categoría es obligatorio.';
    } elseif (bd_longitud($nombreCategoria) > 80) {
        $errores[] = 'El nombre de categoría no puede exceder los 80 caracteres.';
    }

    if (bd_longitud($descripcionCategoria) > 250) {
        $errores[] = 'La descripción no puede exceder los 250 caracteres.';
    }

    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $errores[] = 'Debes seleccionar un Estado válido.';
    }

    // 3. Validar duplicado por nombre de categoría
    try {
        if (empty($errores)) {
            if ($esEdicion) {
                $sqlDup = "SELECT ID_CATEGORIA FROM CATEGORIA WHERE NOMBRE_CATEGORIA = ? AND ID_CATEGORIA <> ? LIMIT 1";
                $stmtDup = mysqli_prepare($conexion, $sqlDup);
                if ($stmtDup) {
                    mysqli_stmt_bind_param($stmtDup, "si", $nombreCategoria, $idCategoria);
                }
            } else {
                $sqlDup = "SELECT ID_CATEGORIA FROM CATEGORIA WHERE NOMBRE_CATEGORIA = ? LIMIT 1";
                $stmtDup = mysqli_prepare($conexion, $sqlDup);
                if ($stmtDup) {
                    mysqli_stmt_bind_param($stmtDup, "s", $nombreCategoria);
                }
            }

            if (!empty($stmtDup)) {
                mysqli_stmt_execute($stmtDup);
                $resDup = mysqli_stmt_get_result($stmtDup);
                if ($resDup && mysqli_fetch_assoc($resDup)) {
                    $errores[] = 'Ya existe una categoría registrada con ese nombre.';
                }
                if ($resDup) {
                    mysqli_free_result($resDup);
                }
                mysqli_stmt_close($stmtDup);
            }
        }

        // 4. Insertar o actualizar registro
        if (empty($errores)) {
            $descripcionCategoriaParam = ($descripcionCategoria !== '') ? $descripcionCategoria : null;

            if ($esEdicion) {
                $sqlGuardar = "UPDATE CATEGORIA SET NOMBRE_CATEGORIA = ?, DESCRIPCION = ?, ESTADO = ? WHERE ID_CATEGORIA = ?";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param($stmtGuardar, "sssi", $nombreCategoria, $descripcionCategoriaParam, $estado, $idCategoria);
                    if (mysqli_stmt_execute($stmtGuardar)) {
                        mysqli_stmt_close($stmtGuardar);
                        header('Location: categorias.php?mensaje=actualizado');
                        exit;
                    }
                    $errores[] = 'No se pudo actualizar la categoría: ' . mysqli_error($conexion);
                    mysqli_stmt_close($stmtGuardar);
                }
            } else {
                // Generar clave automática CAT001, CAT002...
                $siguienteNum = 1;
                $resMax = mysqli_query($conexion, "SELECT MAX(ID_CATEGORIA) AS ultimo_id FROM CATEGORIA");
                if ($resMax) {
                    $filaMax = mysqli_fetch_assoc($resMax);
                    if ($filaMax && $filaMax['ultimo_id'] !== null) {
                        $siguienteNum = (int)$filaMax['ultimo_id'] + 1;
                    }
                    mysqli_free_result($resMax);
                }

                $claveGenerada = 'CAT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                $stmtClave = mysqli_prepare($conexion, "SELECT ID_CATEGORIA FROM CATEGORIA WHERE CLAVE_CATEGORIA = ? LIMIT 1");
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
                        $claveGenerada = 'CAT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                    }
                    mysqli_stmt_close($stmtClave);
                }

                $sqlGuardar = "INSERT INTO CATEGORIA (CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO) VALUES (?, ?, ?, ?)";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param($stmtGuardar, "ssss", $claveGenerada, $nombreCategoria, $descripcionCategoriaParam, $estado);
                    if (mysqli_stmt_execute($stmtGuardar)) {
                        mysqli_stmt_close($stmtGuardar);
                        header('Location: categorias.php?mensaje=registrado');
                        exit;
                    }
                    $errores[] = 'No se pudo registrar la categoría: ' . mysqli_error($conexion);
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
    <h2 id="tituloRegistro" class="h4 titulo-serif mb-1"><?= $esEdicion ? 'Editar categoría' : 'Registro' ?></h2>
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

    <form method="POST" action="categoria_registrar.php<?= $esEdicion ? '?id=' . (int)$idCategoria : '' ?>" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="nombre_categoria" class="form-label small fw-bold">Nombre de categoría *</label>
                <input type="text" name="nombre_categoria" id="nombre_categoria" class="form-control"
                       maxlength="80" autocomplete="off"
                       value="<?= htmlspecialchars($nombreCategoria, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <?php if ($esEdicion && $claveCategoria !== ''): ?>
                <div class="col-12 col-md-6">
                    <label for="clave-asignada" class="form-label small fw-bold">Clave asignada</label>
                    <input type="text" id="clave-asignada" class="form-control"
                           value="<?= htmlspecialchars($claveCategoria, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label for="descripcion" class="form-label small fw-bold">Descripción</label>
                <input type="text" name="descripcion" id="descripcion" class="form-control"
                       maxlength="250" autocomplete="off" placeholder="Escribe aquí"
                       value="<?= htmlspecialchars($descripcionCategoria, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="col-12 col-md-6">
                <label for="estado" class="form-label small fw-bold">Estado *</label>
                <select name="estado" id="estado" class="form-select" required>
                    <option value="ACTIVO" <?= $estado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                    <option value="INACTIVO" <?= $estado === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-guinda fw-semibold px-4">Guardar</button>
            <a href="categorias.php" class="btn btn-crema fw-semibold px-4">Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
