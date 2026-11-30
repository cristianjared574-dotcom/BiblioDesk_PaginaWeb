<?php
session_start();

if (empty($_SESSION['admin_id']) || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'ADMINISTRADOR') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombreUsuario = (string)($_SESSION['admin_nombre'] ?? 'Administrador');
$rolEtiqueta = strtolower((string)($_SESSION['rol'] ?? 'administrador'));
$paginaActual = 'categorias';

$idCategoria = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = ($idCategoria > 0);

$valores = [
    'CLAVE_CATEGORIA'  => '',
    'NOMBRE_CATEGORIA' => '',
    'DESCRIPCION'      => '',
    'ESTADO'           => 'ACTIVO',
];

$errores = [];

function generarSiguienteClaveCategoria(mysqli $conexion): string
{
    $siguienteNumero = 1;
    $res = mysqli_query($conexion, "SELECT COALESCE(MAX(ID_CATEGORIA), 0) + 1 AS SIG FROM CATEGORIA");
    if ($res) {
        $fila = mysqli_fetch_assoc($res);
        if ($fila && isset($fila['SIG'])) {
            $siguienteNumero = (int)$fila['SIG'];
        }
        mysqli_free_result($res);
    }
    return 'CAT26' . str_pad((string)$siguienteNumero, 4, '0', STR_PAD_LEFT);
}

if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $stmtCarga = mysqli_prepare(
            $conexion,
            "SELECT ID_CATEGORIA, CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO
             FROM CATEGORIA
             WHERE ID_CATEGORIA = ? LIMIT 1"
        );
        if ($stmtCarga) {
            mysqli_stmt_bind_param($stmtCarga, "i", $idCategoria);
            mysqli_stmt_execute($stmtCarga);
            $resCarga = mysqli_stmt_get_result($stmtCarga);
            $catActual = $resCarga ? mysqli_fetch_assoc($resCarga) : null;
            if ($resCarga) {
                mysqli_free_result($resCarga);
            }
            mysqli_stmt_close($stmtCarga);

            if ($catActual) {
                foreach ($valores as $campo => $defecto) {
                    if (isset($catActual[$campo]) && $catActual[$campo] !== null) {
                        $valores[$campo] = (string)$catActual[$campo];
                    }
                }
                $valores['ESTADO'] = strtoupper(trim($valores['ESTADO'])) === 'BAJA' ? 'BAJA' : 'ACTIVO';
            } else {
                header('Location: categorias.php');
                exit;
            }
        }
    } catch (mysqli_sql_exception $e) {
        $errores[] = 'Error al consultar la categoría: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = isset($_POST['id_categoria']) && ctype_digit((string)$_POST['id_categoria']) ? (int)$_POST['id_categoria'] : 0;
    if ($idPost > 0) {
        $idCategoria = $idPost;
        $esEdicion = true;
    }

    $valores['NOMBRE_CATEGORIA'] = trim((string)($_POST['nombre_categoria'] ?? ''));
    $valores['DESCRIPCION']      = trim((string)($_POST['descripcion'] ?? ''));
    $estadoRecibido              = strtoupper(trim((string)($_POST['estado'] ?? 'ACTIVO')));

    if ($valores['NOMBRE_CATEGORIA'] === '') {
        $errores[] = 'El campo Nombre de categoría es obligatorio.';
    }

    if ($estadoRecibido === 'ACTIVO' || $estadoRecibido === 'BAJA') {
        $valores['ESTADO'] = $estadoRecibido;
    } else {
        $errores[] = 'Selecciona un Estado válido (ACTIVO o BAJA).';
    }

    if (empty($errores)) {
        $descParam = ($valores['DESCRIPCION'] !== '') ? $valores['DESCRIPCION'] : null;

        if ($esEdicion) {
            $sql = "UPDATE CATEGORIA
                    SET NOMBRE_CATEGORIA = ?, DESCRIPCION = ?, ESTADO = ?
                    WHERE ID_CATEGORIA = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sssi",
                    $valores['NOMBRE_CATEGORIA'],
                    $descParam,
                    $valores['ESTADO'],
                    $idCategoria
                );
                try {
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: categorias.php?msg=actualizada');
                        exit;
                    } else {
                        $errores[] = 'No se pudo actualizar la categoría: ' . mysqli_stmt_error($stmt);
                    }
                } catch (mysqli_sql_exception $e) {
                    $errores[] = 'Error al actualizar en BD: ' . $e->getMessage();
                }
                mysqli_stmt_close($stmt);
            } else {
                $errores[] = 'Error al preparar la actualización: ' . mysqli_error($conexion);
            }
        } else {
            $claveGenerada = generarSiguienteClaveCategoria($conexion);
            $sql = "INSERT INTO CATEGORIA (CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO)
                    VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conexion, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $claveGenerada,
                    $valores['NOMBRE_CATEGORIA'],
                    $descParam,
                    $valores['ESTADO']
                );
                try {
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: categorias.php?msg=registrada');
                        exit;
                    } else {
                        $errores[] = 'No se pudo registrar la categoría: ' . mysqli_stmt_error($stmt);
                    }
                } catch (mysqli_sql_exception $e) {
                    $errores[] = 'Error al registrar en BD: ' . $e->getMessage();
                }
                mysqli_stmt_close($stmt);
            } else {
                $errores[] = 'Error al preparar el registro: ' . mysqli_error($conexion);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esEdicion ? 'Editar registro' : 'Registro' ?> - Gestión de categorías - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            background-color: #fcfaf5;
            color: #2c241e;
            margin: 0;
            width: 100%;
            min-height: 100vh;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .layout-panel {
            display: flex;
            align-items: flex-start;
            width: 100%;
            min-height: 100vh;
        }

        /* Barra lateral izquierda (fija y unificada) */
        .sidebar-bd {
            position: sticky;
            top: 0;
            width: 240px;
            min-width: 240px;
            height: 100vh;
            flex-shrink: 0;
            background-color: #3b2316;
            color: #f5efe6;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
        }
        .sidebar-label {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            color: #d8b467;
            margin: 1rem 0.75rem 0.5rem;
            text-transform: uppercase;
        }
        .sidebar-link {
            display: block;
            padding: 0.6rem 0.85rem;
            border-radius: 6px;
            color: #f5efe6;
            text-decoration: none;
            font-size: 0.92rem;
            margin-bottom: 0.2rem;
        }
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #7c1d18;
            color: #ffffff;
            font-weight: 500;
        }
        .btn-logout {
            background-color: #efe4c8;
            color: #2c241e;
            border: none;
            width: 100%;
            padding: 0.6rem;
            border-radius: 6px;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        .btn-logout:hover {
            background-color: #e3d4b0;
            color: #2c241e;
        }

        /* Área principal */
        .main-bd {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar-bd {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: #f3e8cf;
            padding: 0.7rem 2.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.86rem;
            color: #5c4938;
        }
        .content-bd {
            padding: 2rem 2.5rem;
            max-width: 1160px;
        }
        .eyebrow-bd {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #a45a36;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.25rem;
            color: #2c241e;
            margin: 0 0 0.35rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.6rem;
        }
        .form-card-bd {
            background-color: #fcfaf5;
            border: 1px solid #efe7d6;
            border-radius: 12px;
            padding: 2rem 2.25rem;
        }
        .form-card-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.75rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
        }
        .form-card-note {
            font-size: 0.85rem;
            color: #6b5c4e;
            margin-bottom: 1.5rem;
        }
        .label-bd {
            font-size: 0.86rem;
            font-weight: 600;
            color: #2c241e;
            margin-bottom: 0.4rem;
            display: block;
        }
        .input-bd, .select-bd {
            background-color: #fcfaf5;
            border: 1px solid #e7decb;
            border-radius: 8px;
            padding: 0.65rem 0.9rem;
            font-size: 0.92rem;
            color: #2c241e;
            width: 100%;
        }
        .input-bd::placeholder {
            color: #9c9186;
        }
        .input-bd:focus, .select-bd:focus {
            outline: none;
            border-color: #8c4a27;
            background-color: #ffffff;
        }
        .btn-guardar-bd {
            background-color: #721712;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 0.55rem 1.25rem;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .btn-guardar-bd:hover {
            background-color: #56100c;
            color: #ffffff;
        }
        .btn-cancelar-bd {
            background-color: #f3e8cf;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.55rem 1.25rem;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cancelar-bd:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        @media (max-width: 767.98px) {
            .layout-panel { flex-direction: column; }
            .sidebar-bd {
                position: static;
                width: 100%;
                min-width: 100%;
                height: auto;
            }
            .content-bd { padding: 1.5rem 1rem; }
            .form-card-bd { padding: 1.35rem 1.1rem; }
        }
    </style>
</head>
<body>
<div class="layout-panel">
    <aside class="sidebar-bd">
        <div>
            <div class="px-2 mb-2">
                <div style="font-family: Georgia, serif; font-size: 1.35rem;">BiblioDesk</div>
                <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #d8b467;">UN ESPACIO PARA DESCUBRIR</div>
            </div>
            <div class="sidebar-label">Administrador</div>
            <nav>
                <a href="inicio.php" class="sidebar-link <?= $paginaActual === 'inicio' ? 'active' : '' ?>">Inicio</a>
                <a href="cuentas_personal.php" class="sidebar-link <?= $paginaActual === 'cuentas_personal' ? 'active' : '' ?>">Cuentas del personal</a>
                <a href="roles_permisos.php" class="sidebar-link <?= $paginaActual === 'roles_permisos' ? 'active' : '' ?>">Roles y permisos</a>
                <a href="categorias.php" class="sidebar-link <?= $paginaActual === 'categorias' ? 'active' : '' ?>">Gestión de categorías</a>
                <a href="catalogo_supervision.php" class="sidebar-link <?= $paginaActual === 'catalogo_supervision' ? 'active' : '' ?>">Catálogo · supervisión</a>
                <a href="ejemplares_supervision.php" class="sidebar-link <?= $paginaActual === 'ejemplares_supervision' ? 'active' : '' ?>">Ejemplares · supervisión</a>
                <a href="reportes.php" class="sidebar-link <?= $paginaActual === 'reportes' ? 'active' : '' ?>">Reportes</a>
                <a href="politicas_contenido.php" class="sidebar-link <?= $paginaActual === 'politicas_contenido' ? 'active' : '' ?>">Políticas y contenido</a>
                <a href="mensajes_contacto.php" class="sidebar-link <?= $paginaActual === 'mensajes_contacto' ? 'active' : '' ?>">Mensajes de contacto</a>
                <a href="mi_perfil.php" class="sidebar-link <?= $paginaActual === 'mi_perfil' ? 'active' : '' ?>">Mi perfil</a>
            </nav>
        </div>
        <div class="mt-4">
            <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
        </div>
    </aside>

    <div class="main-bd">
        <header class="topbar-bd">
            <span>Gestión de categorías</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Gestión de categorías</h1>
            <p class="subtitle-bd">Consulta y organiza los registros de la biblioteca.</p>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger py-2 mb-4">
                    <ul class="mb-0">
                        <?php foreach ($errores as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <section class="form-card-bd">
                <h2 class="form-card-title"><?= $esEdicion ? 'Editar registro' : 'Registro' ?></h2>
                <p class="form-card-note">Los campos con * son obligatorios.</p>

                <form method="POST" action="registro_categoria.php<?= $esEdicion ? '?id=' . $idCategoria : '' ?>">
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="id_categoria" value="<?= $idCategoria ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nombre_categoria" class="label-bd">Nombre de categoría *</label>
                        <input
                            type="text"
                            id="nombre_categoria"
                            name="nombre_categoria"
                            class="input-bd"
                            value="<?= htmlspecialchars($valores['NOMBRE_CATEGORIA'], ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="label-bd">Descripción</label>
                        <input
                            type="text"
                            id="descripcion"
                            name="descripcion"
                            class="input-bd"
                            placeholder="Escribe aquí"
                            value="<?= htmlspecialchars($valores['DESCRIPCION'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="estado" class="label-bd">Estado *</label>
                        <select id="estado" name="estado" class="select-bd" required>
                            <option value="ACTIVO" <?= $valores['ESTADO'] === 'ACTIVO' ? 'selected' : '' ?>>ACTIVO</option>
                            <option value="BAJA" <?= $valores['ESTADO'] === 'BAJA' ? 'selected' : '' ?>>BAJA</option>
                        </select>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-1">
                        <button type="submit" class="btn-guardar-bd">Guardar</button>
                        <a href="categorias.php" class="btn-cancelar-bd">Cancelar</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>