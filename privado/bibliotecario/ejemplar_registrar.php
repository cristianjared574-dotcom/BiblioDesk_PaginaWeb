<?php
session_start();

// Candado de seguridad: sesión activa y rol BIBLIOTECARIO
if (!isset($_SESSION['admin_id']) || ($_SESSION['rol'] ?? '') !== 'BIBLIOTECARIO') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

function ej_texto($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function ej_post(string $campo): string
{
    return isset($_POST[$campo]) && is_string($_POST[$campo]) ? trim($_POST[$campo]) : '';
}

function ej_extraer_numero(string $codigo, int $fallback = 1): int
{
    if (preg_match('/-(\d+)$/', $codigo, $m)) {
        return (int)$m[1];
    }
    return $fallback;
}

$nombre = (string)($_SESSION['admin_nombre'] ?? 'Usuario');
$rol = strtoupper((string)($_SESSION['rol'] ?? 'BIBLIOTECARIO'));

$idEjemplar = 0;
if (isset($_GET['id'])) {
    $idValidado = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idValidado === false) {
        http_response_code(400);
        exit('El identificador del ejemplar no es válido.');
    }
    $idEjemplar = (int)$idValidado;
}

$esEdicion = ($idEjemplar > 0);
$idLibro = '';
$localizacion = '';
$estadoFisico = '';
$observaciones = '';
$cantidad = '1';
$error = '';
$ej = null;
$numEjemplarActual = 1;

if ($esEdicion) {
    $stmt = mysqli_prepare($conexion, 'SELECT * FROM EJEMPLAR WHERE ID_EJEMPLAR = ? LIMIT 1');
    if (!$stmt) {
        http_response_code(500);
        exit('No se pudo consultar el ejemplar.');
    }
    mysqli_stmt_bind_param($stmt, 'i', $idEjemplar);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $ej = $res ? mysqli_fetch_assoc($res) : null;
    if ($res) {
        mysqli_free_result($res);
    }
    mysqli_stmt_close($stmt);

    if (!$ej) {
        http_response_code(404);
        exit('El ejemplar solicitado no existe.');
    }

    $idLibro = (string)$ej['ID_LIBRO'];
    $localizacion = (string)($ej['LOCALIZACION'] ?? '');
    $estadoFisico = strtoupper((string)($ej['ESTADO_FISICO'] ?? ''));
    $observaciones = (string)($ej['OBSERVACIONES'] ?? '');
    $numEjemplarActual = ej_extraer_numero((string)($ej['CODIGO_EJEMPLAR'] ?? ''), 1);
}

if (empty($_SESSION['ejemplares_csrf'])) {
    $_SESSION['ejemplares_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idLibro = $esEdicion ? (string)$ej['ID_LIBRO'] : ej_post('id_libro');
    $localizacion = ej_post('LOCALIZACION');
    $estadoFisico = strtoupper(ej_post('estado_fisico'));
    $observaciones = ej_post('observaciones');
    $cantidad = $esEdicion ? '1' : ej_post('cantidad');

    $libroInt = filter_var($idLibro, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cantidadInt = filter_var($cantidad, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    $csrfPost = ej_post('csrf');

    if (!hash_equals((string)$_SESSION['ejemplares_csrf'], $csrfPost)) {
        $error = 'El formulario venció o ya fue enviado. Revisa los datos e inténtalo nuevamente.';
    } elseif ($libroInt === false) {
        $error = 'Selecciona un libro.';
    } elseif (!$esEdicion && $cantidadInt === false) {
        $error = 'Indica cuántos ejemplares se van a agregar (de 1 a 100).';
    } elseif ($localizacion === '' || mb_strlen($localizacion, 'UTF-8') > 100) {
        $error = 'Escribe una ubicación de hasta 100 caracteres.';
    } elseif (!in_array($estadoFisico, ['BUENO', 'REGULAR', 'DAÑADO'], true)) {
        $error = 'Selecciona un estado físico válido.';
    } elseif (mb_strlen($observaciones, 'UTF-8') > 500) {
        $error = 'Las observaciones deben tener como máximo 500 caracteres.';
    }

    if ($error === '') {
        $libroIdVal = (int)$libroInt;
        $cantVal = (int)$cantidadInt;
        $transaccion = false;

        try {
            mysqli_begin_transaction($conexion);
            $transaccion = true;

            // Bloquear fila del libro para evitar numeración duplicada simultánea
            $stmtLib = mysqli_prepare($conexion, 'SELECT ID_LIBRO FROM LIBRO WHERE ID_LIBRO = ? FOR UPDATE');
            if (!$stmtLib) {
                throw new RuntimeException('No se pudo validar el libro.');
            }
            mysqli_stmt_bind_param($stmtLib, 'i', $libroIdVal);
            mysqli_stmt_execute($stmtLib);
            $resLib = mysqli_stmt_get_result($stmtLib);
            $libroExiste = $resLib ? mysqli_fetch_assoc($resLib) : null;
            if ($resLib) {
                mysqli_free_result($resLib);
            }
            mysqli_stmt_close($stmtLib);

            if (!$libroExiste) {
                throw new RuntimeException('El libro seleccionado no existe.');
            }

            if ($esEdicion) {
                $stmtAct = mysqli_prepare($conexion, 'SELECT ID_LIBRO, DISPONIBILIDAD FROM EJEMPLAR WHERE ID_EJEMPLAR = ? FOR UPDATE');
                if (!$stmtAct) {
                    throw new RuntimeException('No se pudo bloquear el ejemplar.');
                }
                mysqli_stmt_bind_param($stmtAct, 'i', $idEjemplar);
                mysqli_stmt_execute($stmtAct);
                $resAct = mysqli_stmt_get_result($stmtAct);
                $actual = $resAct ? mysqli_fetch_assoc($resAct) : null;
                if ($resAct) {
                    mysqli_free_result($resAct);
                }
                mysqli_stmt_close($stmtAct);

                if (!$actual || (int)$actual['ID_LIBRO'] !== $libroIdVal) {
                    throw new RuntimeException('El ejemplar cambió. Recarga la página.');
                }

                $disponibilidad = (string)($actual['DISPONIBILIDAD'] ?? 'Disponible');
                if ($estadoFisico === 'DAÑADO' && strcasecmp($disponibilidad, 'Disponible') === 0) {
                    $disponibilidad = 'Mantenimiento';
                }

                $stmtUpd = mysqli_prepare(
                    $conexion,
                    'UPDATE EJEMPLAR SET LOCALIZACION = ?, ESTADO_FISICO = ?, OBSERVACIONES = ?, DISPONIBILIDAD = ? WHERE ID_EJEMPLAR = ?'
                );
                if (!$stmtUpd) {
                    throw new RuntimeException('No se pudo preparar la actualización del ejemplar.');
                }
                mysqli_stmt_bind_param($stmtUpd, 'ssssi', $localizacion, $estadoFisico, $observaciones, $disponibilidad, $idEjemplar);
                mysqli_stmt_execute($stmtUpd);
                mysqli_stmt_close($stmtUpd);

                $mensaje = 'Cambios guardados en el Ejemplar ' . $numEjemplarActual . ' (' . (string)$ej['CODIGO_EJEMPLAR'] . ').';
            } else {
                // Obtener el número más alto actual de ese libro (Ejemplar 1, Ejemplar 2...)
                $stmtPrev = mysqli_prepare($conexion, 'SELECT CODIGO_EJEMPLAR FROM EJEMPLAR WHERE ID_LIBRO = ?');
                if (!$stmtPrev) {
                    throw new RuntimeException('No se pudieron consultar los ejemplares del libro.');
                }
                mysqli_stmt_bind_param($stmtPrev, 'i', $libroIdVal);
                mysqli_stmt_execute($stmtPrev);
                $resPrev = mysqli_stmt_get_result($stmtPrev);

                $ultimoNumero = 0;
                $totalActual = 0;
                if ($resPrev) {
                    while ($filaPrev = mysqli_fetch_assoc($resPrev)) {
                        $totalActual++;
                        $numFila = ej_extraer_numero((string)($filaPrev['CODIGO_EJEMPLAR'] ?? ''), $totalActual);
                        if ($numFila > $ultimoNumero) {
                            $ultimoNumero = $numFila;
                        }
                    }
                    mysqli_free_result($resPrev);
                }
                mysqli_stmt_close($stmtPrev);

                $ultimoNumero = max($ultimoNumero, $totalActual);
                $primero = $ultimoNumero + 1;
                $disponibilidad = ($estadoFisico === 'DAÑADO') ? 'Mantenimiento' : 'Disponible';

                $stmtIns = mysqli_prepare(
                    $conexion,
                    'INSERT INTO EJEMPLAR (CODIGO_EJEMPLAR, ID_LIBRO, LOCALIZACION, ESTADO_FISICO, DISPONIBILIDAD, OBSERVACIONES) VALUES (?, ?, ?, ?, ?, ?)'
                );
                if (!$stmtIns) {
                    throw new RuntimeException('No se pudo preparar el registro de ejemplares.');
                }

                $codigo = '';
                mysqli_stmt_bind_param($stmtIns, 'sissss', $codigo, $libroIdVal, $localizacion, $estadoFisico, $disponibilidad, $observaciones);

                $numero = $ultimoNumero;
                for ($i = 1; $i <= $cantVal; $i++) {
                    $numero++;
                    $codigo = 'EJE' . $libroIdVal . '-' . $numero;
                    if (strlen($codigo) > 20) {
                        throw new RuntimeException('El código generado supera la longitud permitida.');
                    }
                    mysqli_stmt_execute($stmtIns);
                }
                mysqli_stmt_close($stmtIns);

                $mensaje = ($cantVal === 1)
                    ? 'Se registró el Ejemplar ' . $primero . ' (' . $codigo . ').'
                    : 'Se registraron ' . $cantVal . ' ejemplares: del Ejemplar ' . $primero . ' al Ejemplar ' . $numero . '.';
            }

            mysqli_commit($conexion);
            $transaccion = false;

            $_SESSION['ejemplares_mensaje'] = $mensaje;
            $_SESSION['ejemplares_csrf'] = bin2hex(random_bytes(32));

            header('Location: ejemplares.php');
            exit;
        } catch (Throwable $e) {
            if ($transaccion) {
                mysqli_rollback($conexion);
            }
            error_log('Registro de ejemplares: ' . $e->getMessage());
            $error = 'No se guardaron los cambios: ' . $e->getMessage();
        }
    }
}

// Consultar libros con su total y último número de ejemplar
$libros = [];
$sqlLibros = 'SELECT L.ID_LIBRO, L.TITULO, E.CODIGO_EJEMPLAR
              FROM LIBRO L
              LEFT JOIN EJEMPLAR E ON E.ID_LIBRO = L.ID_LIBRO
              ORDER BY L.TITULO ASC, E.ID_EJEMPLAR ASC';
$resLibros = mysqli_query($conexion, $sqlLibros);
if ($resLibros) {
    $mapaLibros = [];
    while ($fila = mysqli_fetch_assoc($resLibros)) {
        $idL = (int)$fila['ID_LIBRO'];
        if (!isset($mapaLibros[$idL])) {
            $mapaLibros[$idL] = [
                'ID_LIBRO' => $idL,
                'TITULO'   => (string)$fila['TITULO'],
                'TOTAL'    => 0,
                'ULTIMO'   => 0,
            ];
        }
        if ($fila['CODIGO_EJEMPLAR'] !== null) {
            $mapaLibros[$idL]['TOTAL']++;
            $num = ej_extraer_numero((string)$fila['CODIGO_EJEMPLAR'], $mapaLibros[$idL]['TOTAL']);
            if ($num > $mapaLibros[$idL]['ULTIMO']) {
                $mapaLibros[$idL]['ULTIMO'] = $num;
            }
        }
    }
    mysqli_free_result($resLibros);
    $libros = array_values($mapaLibros);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de ejemplares - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            background-color: #fcfaf5;
            color: #2c241e;
            margin: 0;
            width: 100%;
            min-height: 100vh;
        }
        .layout-panel {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Barra lateral izquierda */
        .sidebar-bd {
            width: 230px;
            min-width: 230px;
            background-color: #3b2316;
            color: #f5efe6;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
        }
        .sidebar-subtitulo {
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            color: #d7b26d;
            font-weight: 700;
            margin: 1.25rem 0 0.6rem 0.5rem;
        }
        .sidebar-link {
            display: block;
            color: #f5efe6;
            text-decoration: none;
            padding: 0.55rem 0.75rem;
            border-radius: 7px;
            font-size: 0.88rem;
            margin-bottom: 0.2rem;
        }
        .sidebar-link:hover,
        .sidebar-link:focus {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.activo {
            background-color: #691b14;
            color: #ffffff;
            font-weight: 600;
        }
        .btn-cerrar-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.45rem 0.9rem;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 1.25rem;
            width: fit-content;
        }
        .btn-cerrar-bd:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }

        /* Contenedor derecho a pantalla completa */
        .contenido-derecho {
            flex: 1;
            width: 100%;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .font-serif-bd { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .topbar-bd { background-color: #f3ead3; border-bottom: 1px solid #e5dcc8; color: #3b2316; }
        .bg-crema-bd { background-color: #f3ead3; color: #2c241e; }
        .bg-crema-bd:hover { background-color: #e7d8b5; color: #2c241e; }
        .btn-guinda-bd { background-color: #691b14; color: #fff; }
        .btn-guinda-bd:hover { background-color: #51130e; color: #fff; }
        .form-control, .form-select { background-color: #fcfaf5; border-color: #e6decb; }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                width: 100%;
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="layout-panel">
    <!-- Menú lateral -->
    <aside class="sidebar-bd">
        <a href="../../publico/index.php" class="text-decoration-none text-white d-block px-2">
            <div class="fw-bold fs-4 titulo-serif text-white">BiblioDesk</div>
            <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #e8dccb;">UN ESPACIO PARA DESCUBRIR</div>
        </a>

        <div class="sidebar-subtitulo"><?= ej_texto($rol) ?></div>

        <nav aria-label="Navegación de bibliotecario">
            <a href="inicio.php" class="sidebar-link">Inicio</a>
            <a href="registros_libros.php" class="sidebar-link">Gestión de libros</a>
            <a href="ejemplares.php" class="sidebar-link activo">Gestión de ejemplares</a>
            <a href="lectores.php" class="sidebar-link">Gestión de lectores</a>
            <a href="categorias.php" class="sidebar-link">Categorías</a>
            <a href="autores.php" class="sidebar-link">Autores</a>
            <a href="editoriales.php" class="sidebar-link">Editoriales</a>
            <a href="solicitudes.php" class="sidebar-link">Solicitudes</a>
            <a href="prestamos.php" class="sidebar-link">Préstamos y devoluciones</a>
            <a href="reportes.php" class="sidebar-link">Reportes</a>
            <a href="perfil.php" class="sidebar-link">Mi perfil</a>
        </nav>

        <a href="../logout.php" class="btn-cerrar-bd">Cerrar sesión</a>
    </aside>

    <div class="contenido-derecho">
        <header class="topbar-bd sticky-top w-100 px-4 py-2 d-flex align-items-center">
            <span class="small fw-semibold">Gestión de ejemplares</span>
            <span class="small ms-auto text-nowrap"><?= ej_texto($nombre) ?> &middot; <?= ej_texto(strtolower($rol)) ?></span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">BiblioDesk &middot; Biblioteca</div>
            <h1 class="font-serif-bd mt-1 mb-1">Gestión de ejemplares</h1>
            <p class="text-muted mb-4">Cada copia física tiene su propia ubicación y condición.</p>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <h2 class="h4 font-serif-bd mb-1"><?= $esEdicion ? 'Editar Ejemplar ' . $numEjemplarActual : 'Registro' ?></h2>
                <p class="text-muted small mb-4">Los campos con * son obligatorios.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small" role="alert"><?= ej_texto($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="ejemplar_registrar.php<?= $esEdicion ? '?id=' . (int)$idEjemplar : '' ?>" id="form-ejemplares">
                    <input type="hidden" name="csrf" value="<?= ej_texto($_SESSION['ejemplares_csrf']) ?>">
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="id_libro" value="<?= (int)$ej['ID_LIBRO'] ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="id_libro" class="form-label small fw-bold">Libro *</label>
                            <select name="id_libro" id="id_libro" class="form-select" required <?= $esEdicion ? 'disabled' : '' ?>>
                                <option value="">Selecciona una opción</option>
                                <?php foreach ($libros as $lib): ?>
                                    <option value="<?= (int)$lib['ID_LIBRO'] ?>"
                                            data-total="<?= (int)$lib['TOTAL'] ?>"
                                            data-ultimo="<?= (int)$lib['ULTIMO'] ?>"
                                            <?= $idLibro === (string)$lib['ID_LIBRO'] ? 'selected' : '' ?>>
                                        <?= ej_texto($lib['TITULO']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="LOCALIZACION" class="form-label small fw-bold">Ubicación *</label>
                            <input type="text" name="LOCALIZACION" id="LOCALIZACION" class="form-control" maxlength="100" value="<?= ej_texto($localizacion) ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="estado_fisico" class="form-label small fw-bold">Estado físico *</label>
                            <select name="estado_fisico" id="estado_fisico" class="form-select" required>
                                <option value="">Selecciona una opción</option>
                                <option value="BUENO" <?= $estadoFisico === 'BUENO' ? 'selected' : '' ?>>Bueno</option>
                                <option value="REGULAR" <?= $estadoFisico === 'REGULAR' ? 'selected' : '' ?>>Regular</option>
                                <option value="DAÑADO" <?= $estadoFisico === 'DAÑADO' ? 'selected' : '' ?>>Dañado</option>
                            </select>
                        </div>

                        <?php if (!$esEdicion): ?>
                            <div class="col-12 col-md-6">
                                <label for="cantidad" class="form-label small fw-bold">Cantidad de ejemplares *</label>
                                <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" max="100" step="1" value="<?= ej_texto($cantidad) ?>" required>
                                <div class="form-text small" id="preview-ejemplares">Selecciona un libro para ver la numeración (Ejemplar 1, Ejemplar 2...).</div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label for="observaciones" class="form-label small fw-bold">Observaciones</label>
                            <textarea name="observaciones" id="observaciones" class="form-control" rows="3" maxlength="500" placeholder="Escribe aquí"><?= ej_texto($observaciones) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" id="guardar-ejemplares" class="btn btn-guinda-bd fw-semibold px-4">Guardar</button>
                        <a href="ejemplares.php" class="btn bg-crema-bd fw-semibold px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectorLibro = document.getElementById('id_libro');
    const cantidadInput = document.getElementById('cantidad');
    const preview = document.getElementById('preview-ejemplares');
    const formulario = document.getElementById('form-ejemplares');
    const botonGuardar = document.getElementById('guardar-ejemplares');

    function actualizarPreview() {
        if (!selectorLibro || !cantidadInput || !preview) return;
        const opcion = selectorLibro.options[selectorLibro.selectedIndex];
        if (!opcion || !opcion.value) {
            preview.textContent = 'Selecciona un libro para ver la numeración (Ejemplar 1, Ejemplar 2...).';
            return;
        }
        const ultimo = Number(opcion.dataset.ultimo || 0);
        const cant = Number(cantidadInput.value);
        if (!Number.isInteger(cant) || cant < 1 || cant > 100) {
            preview.textContent = 'Indica una cantidad entera entre 1 y 100.';
            return;
        }
        const lista = [];
        const limite = Math.min(cant, 5);
        for (let i = 1; i <= limite; i++) {
            lista.push('Ejemplar ' + (ultimo + i));
        }
        const textoLista = cant > 5
            ? lista.join(', ') + ' ... Ejemplar ' + (ultimo + cant)
            : lista.join(', ');
        preview.textContent = 'Se registrará: ' + textoLista + '.';
    }

    if (selectorLibro) selectorLibro.addEventListener('change', actualizarPreview);
    if (cantidadInput) cantidadInput.addEventListener('input', actualizarPreview);
    actualizarPreview();

    if (formulario && botonGuardar) {
        formulario.addEventListener('submit', function () {
            botonGuardar.disabled = true;
            botonGuardar.textContent = 'Guardando…';
        });
    }

    window.addEventListener('pageshow', function () {
        if (botonGuardar) {
            botonGuardar.disabled = false;
            botonGuardar.textContent = 'Guardar';
        }
    });
});
</script>
</body>
</html>