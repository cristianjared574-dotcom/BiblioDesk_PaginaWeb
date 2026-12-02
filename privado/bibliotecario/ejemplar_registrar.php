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

$nombre = $_SESSION['admin_nombre'] ?? 'Usuario';
$rol = strtolower($_SESSION['rol'] ?? 'bibliotecario');

$idEjemplar = (isset($_GET['id']) && ctype_digit($_GET['id'])) ? (int)$_GET['id'] : 0;
$esEdicion = ($idEjemplar > 0);

// Cargar libros para el combobox.
$libros = [];
$resLibros = mysqli_query($conexion, "SELECT ID_LIBRO, TITULO FROM LIBRO ORDER BY TITULO ASC");
if ($resLibros) {
    $libros = mysqli_fetch_all($resLibros, MYSQLI_ASSOC);
    mysqli_free_result($resLibros);
}

$idLibro = '';
$LOCALIZACION = '';
$estadoFisico = '';
$observaciones = '';
$error = '';

if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = mysqli_prepare($conexion, "SELECT * FROM EJEMPLAR WHERE ID_EJEMPLAR = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $idEjemplar);
        mysqli_stmt_execute($stmt);
        $resEj = mysqli_stmt_get_result($stmt);
        $ej = $resEj ? mysqli_fetch_assoc($resEj) : null;
        mysqli_stmt_close($stmt);

        if ($ej) {
            $idLibro = (string)($ej['ID_LIBRO'] ?? '');
            $LOCALIZACION = (string)($ej['LOCALIZACION'] ?? '');
            $estadoFisico = (string)($ej['ESTADO_FISICO'] ?? '');
            $observaciones = (string)($ej['OBSERVACIONES'] ?? '');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idLibro = trim((string)($_POST['id_libro'] ?? ''));
    $LOCALIZACION = trim((string)($_POST['LOCALIZACION'] ?? ''));
    $estadoFisico = trim((string)($_POST['estado_fisico'] ?? ''));
    $observaciones = trim((string)($_POST['observaciones'] ?? ''));

    // 1. Validar campos obligatorios.
    if ($idLibro === '' || !ctype_digit($idLibro) || (int)$idLibro <= 0 || $LOCALIZACION === '' || $estadoFisico === '') {
        $error = 'Por favor completa los campos obligatorios (*).';
    }

    // 2. Guardar o actualizar en la base de datos.
    if ($error === '') {
        $libroInt = (int)$idLibro;

        try {
            if ($esEdicion) {
                $sql = "UPDATE EJEMPLAR
                        SET ID_LIBRO = ?, LOCALIZACION = ?, ESTADO_FISICO = ?, OBSERVACIONES = ?
                        WHERE ID_EJEMPLAR = ?";
                $stmt = mysqli_prepare($conexion, $sql);
                if (!$stmt) {
                    throw new RuntimeException('No se pudo preparar la actualización del ejemplar.');
                }
                mysqli_stmt_bind_param($stmt, "isssi", $libroInt, $LOCALIZACION, $estadoFisico, $observaciones, $idEjemplar);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new RuntimeException('No se pudo ejecutar la actualización: ' . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                header('Location: ejemplares.php?mensaje=actualizado');
                exit;
            } else {
                $codigo = 'EJE' . str_pad((string)(time() % 10000), 4, '0', STR_PAD_LEFT);
                $disponibilidad = 'Disponible';
                $sql = "INSERT INTO EJEMPLAR (CODIGO_EJEMPLAR, ID_LIBRO, LOCALIZACION, ESTADO_FISICO, DISPONIBILIDAD, OBSERVACIONES)
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conexion, $sql);
                if (!$stmt) {
                    throw new RuntimeException('No se pudo preparar el registro del ejemplar.');
                }
                mysqli_stmt_bind_param($stmt, "sissss", $codigo, $libroInt, $LOCALIZACION, $estadoFisico, $disponibilidad, $observaciones);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new RuntimeException('No se pudo guardar el ejemplar: ' . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                header('Location: ejemplares.php?mensaje=registrado');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Error al guardar en la base de datos: ' . $e->getMessage();
        }
    }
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

        <div class="sidebar-subtitulo">BIBLIOTECARIO</div>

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
            <span class="small ms-auto text-nowrap"><?= htmlspecialchars($nombre) ?> &middot; <?= htmlspecialchars($rol) ?></span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">BiblioDesk &middot; Biblioteca</div>
            <h1 class="font-serif-bd mt-1 mb-1">Gestión de ejemplares</h1>
            <p class="text-muted mb-4">Cada copia física tiene su propia ubicación y condición.</p>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <h2 class="h4 font-serif-bd mb-1">Registro</h2>
                <p class="text-muted small mb-4">Los campos con * son obligatorios.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="id_libro" class="form-label small fw-bold">Libro *</label>
                            <select name="id_libro" id="id_libro" class="form-select" required>
                                <option value="">Selecciona una opción</option>
                                <?php foreach ($libros as $lib): ?>
                                    <option value="<?= (int)$lib['ID_LIBRO'] ?>" <?= $idLibro === (string)$lib['ID_LIBRO'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lib['TITULO']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="LOCALIZACION" class="form-label small fw-bold">Ubicación *</label>
                            <input type="text" name="LOCALIZACION" id="LOCALIZACION" class="form-control" value="<?= htmlspecialchars($LOCALIZACION) ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="estado_fisico" class="form-label small fw-bold">Estado físico *</label>
                            <select name="estado_fisico" id="estado_fisico" class="form-select" required>
                                <option value="">Selecciona una opción</option>
                                <option value="Bueno" <?= $estadoFisico === 'Bueno' ? 'selected' : '' ?>>Bueno</option>
                                <option value="Regular" <?= $estadoFisico === 'Regular' ? 'selected' : '' ?>>Regular</option>
                                <option value="Dañado" <?= $estadoFisico === 'Dañado' ? 'selected' : '' ?>>Dañado</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="observaciones" class="form-label small fw-bold">Observaciones</label>
                            <input type="text" name="observaciones" id="observaciones" class="form-control" placeholder="Escribe aquí" value="<?= htmlspecialchars($observaciones) ?>">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-guinda-bd fw-semibold px-4">Guardar</button>
                        <a href="ejemplares.php" class="btn bg-crema-bd fw-semibold px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>