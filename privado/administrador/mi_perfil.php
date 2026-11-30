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
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$adminId = (int)$_SESSION['admin_id'];
$paginaActual = 'mi_perfil';

// Obtener tablas reales de la base de datos
$tablasExistentes = [];
try {
    $resTablas = mysqli_query($conexion, "SHOW TABLES");
    if ($resTablas) {
        while ($tRow = mysqli_fetch_row($resTablas)) {
            if (!empty($tRow[0])) {
                $tablasExistentes[strtolower((string)$tRow[0])] = (string)$tRow[0];
            }
        }
        mysqli_free_result($resTablas);
    }
} catch (Throwable $e) {
    $tablasExistentes = [];
}

// Buscar tabla de usuarios/cuentas que contenga el ID del usuario en sesión
$candidatasTablas = ['usuarios', 'usuario', 'personal', 'empleados', 'administradores', 'cuentas'];
$tablaUsuario = '';
$columnasTabla = [];

foreach ($candidatasTablas as $tbl) {
    $keyLower = strtolower($tbl);
    if (!isset($tablasExistentes[$keyLower])) {
        continue;
    }
    $tablaReal = $tablasExistentes[$keyLower];
    try {
        $tblEsc = mysqli_real_escape_string($conexion, $tablaReal);
        $resCols = mysqli_query($conexion, "SHOW COLUMNS FROM `{$tblEsc}`");
        if ($resCols) {
            $cols = [];
            while ($c = mysqli_fetch_assoc($resCols)) {
                $cols[strtoupper((string)$c['Field'])] = (string)$c['Field'];
            }
            mysqli_free_result($resCols);

            $idCandidato = $cols['ID_USUARIO'] ?? $cols['ID_PERSONAL'] ?? $cols['ID'] ?? null;
            if ($idCandidato !== null) {
                $sqlCheck = "SELECT 1 FROM `{$tablaReal}` WHERE `{$idCandidato}` = ? LIMIT 1";
                $stmtCheck = mysqli_prepare($conexion, $sqlCheck);
                if ($stmtCheck) {
                    mysqli_stmt_bind_param($stmtCheck, "i", $adminId);
                    mysqli_stmt_execute($stmtCheck);
                    $resCheck = mysqli_stmt_get_result($stmtCheck);
                    $encontrado = ($resCheck && mysqli_num_rows($resCheck) > 0);
                    if ($resCheck) mysqli_free_result($resCheck);
                    mysqli_stmt_close($stmtCheck);

                    if ($encontrado) {
                        $tablaUsuario = $tablaReal;
                        $columnasTabla = $cols;
                        break;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        continue;
    }
}

$colId = $columnasTabla['ID_USUARIO'] ?? $columnasTabla['ID_PERSONAL'] ?? $columnasTabla['ID'] ?? null;
$colNombre = $columnasTabla['NOMBRE'] ?? $columnasTabla['NOMBRE_COMPLETO'] ?? $columnasTabla['NOMBRES'] ?? null;
$colApellido = $columnasTabla['APELLIDOS'] ?? $columnasTabla['APELLIDO'] ?? null;
$colMatricula = $columnasTabla['MATRICULA'] ?? $columnasTabla['CODIGO'] ?? $columnasTabla['CLAVE'] ?? $columnasTabla['NO_EMPLEADO'] ?? null;
$colCorreo = $columnasTabla['CORREO'] ?? $columnasTabla['EMAIL'] ?? $columnasTabla['CORREO_ELECTRONICO'] ?? null;
$colTelefono = $columnasTabla['TELEFONO'] ?? $columnasTabla['CELULAR'] ?? $columnasTabla['TEL'] ?? null;
$colPassword = $columnasTabla['PASSWORD'] ?? $columnasTabla['CONTRASENA'] ?? $columnasTabla['CLAVE_ACCESO'] ?? $columnasTabla['PASS'] ?? null;
$colRol = $columnasTabla['ROL'] ?? $columnasTabla['TIPO_ROL'] ?? null;

$perfil = [
    'id' => $adminId,
    'nombre' => (string)($_SESSION['admin_nombre'] ?? $_SESSION['nombre'] ?? ''),
    'matricula' => (string)($_SESSION['matricula'] ?? ''),
    'correo' => (string)($_SESSION['correo'] ?? $_SESSION['email'] ?? ''),
    'telefono' => (string)($_SESSION['telefono'] ?? ''),
    'password' => '',
    'rol' => (string)($_SESSION['rol'] ?? 'administrador'),
];

$cargarPerfil = function () use ($conexion, $tablaUsuario, $colId, $colNombre, $colApellido, $colMatricula, $colCorreo, $colTelefono, $colPassword, $colRol, $adminId, &$perfil) {
    if ($tablaUsuario === '' || $colId === null) {
        return;
    }
    try {
        $campos = ["`{$colId}` AS _ID"];
        if ($colNombre !== null) $campos[] = "`{$colNombre}` AS _NOMBRE";
        if ($colApellido !== null) $campos[] = "`{$colApellido}` AS _APELLIDO";
        if ($colMatricula !== null) $campos[] = "`{$colMatricula}` AS _MATRICULA";
        if ($colCorreo !== null) $campos[] = "`{$colCorreo}` AS _CORREO";
        if ($colTelefono !== null) $campos[] = "`{$colTelefono}` AS _TELEFONO";
        if ($colPassword !== null) $campos[] = "`{$colPassword}` AS _PASSWORD";
        if ($colRol !== null) $campos[] = "`{$colRol}` AS _ROL";

        $sqlSel = "SELECT " . implode(', ', $campos) . " FROM `{$tablaUsuario}` WHERE `{$colId}` = ? LIMIT 1";
        $stmt = mysqli_prepare($conexion, $sqlSel);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $adminId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && ($row = mysqli_fetch_assoc($res))) {
                $nombreCompleto = trim((string)($row['_NOMBRE'] ?? ''));
                if ($colApellido !== null && !empty($row['_APELLIDO'])) {
                    $nombreCompleto = trim($nombreCompleto . ' ' . (string)$row['_APELLIDO']);
                }
                if ($nombreCompleto !== '') {
                    $perfil['nombre'] = $nombreCompleto;
                    $_SESSION['admin_nombre'] = $nombreCompleto;
                }
                if (isset($row['_MATRICULA'])) {
                    $perfil['matricula'] = (string)$row['_MATRICULA'];
                }
                if (isset($row['_CORREO'])) {
                    $perfil['correo'] = (string)$row['_CORREO'];
                }
                if (isset($row['_TELEFONO'])) {
                    $perfil['telefono'] = (string)$row['_TELEFONO'];
                }
                if (isset($row['_PASSWORD'])) {
                    $perfil['password'] = (string)$row['_PASSWORD'];
                }
                if (!empty($row['_ROL'])) {
                    $perfil['rol'] = (string)$row['_ROL'];
                }
            }
            if ($res) mysqli_free_result($res);
            mysqli_stmt_close($stmt);
        }
    } catch (Throwable $e) {
        // Conserva valores cargados de sesión si ocurre algún problema
    }
};

$cargarPerfil();

$avisoDatos = '';
$errorDatos = '';
$avisoPass = '';
$errorPass = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'guardar_datos') {
        $nuevoCorreo = trim((string)($_POST['correo'] ?? ''));
        $nuevoTelefono = trim((string)($_POST['telefono'] ?? ''));

        if ($nuevoCorreo === '' || !filter_var($nuevoCorreo, FILTER_VALIDATE_EMAIL)) {
            $errorDatos = 'Ingresa un correo electrónico válido.';
        } elseif ($tablaUsuario === '' || $colId === null || $colCorreo === null) {
            $errorDatos = 'No se encontraron los campos de perfil en la tabla de usuarios.';
        } else {
            try {
                $sets = ["`{$colCorreo}` = ?"];
                $types = "s";
                $params = [$nuevoCorreo];

                if ($colTelefono !== null) {
                    $sets[] = "`{$colTelefono}` = ?";
                    $types .= "s";
                    $params[] = $nuevoTelefono;
                }

                $types .= "i";
                $params[] = $adminId;

                $sqlUpd = "UPDATE `{$tablaUsuario}` SET " . implode(', ', $sets) . " WHERE `{$colId}` = ?";
                $stmtUpd = mysqli_prepare($conexion, $sqlUpd);
                if ($stmtUpd) {
                    mysqli_stmt_bind_param($stmtUpd, $types, ...$params);
                    mysqli_stmt_execute($stmtUpd);
                    mysqli_stmt_close($stmtUpd);
                    $avisoDatos = 'Datos de contacto actualizados.';
                }
            } catch (Throwable $e) {
                $errorDatos = 'No fue posible guardar los cambios en la base de datos.';
            }
            $cargarPerfil();
        }
    } elseif ($accion === 'actualizar_password') {
        $passActual = (string)($_POST['contrasena_actual'] ?? '');
        $passNueva = (string)($_POST['nueva_contrasena'] ?? '');
        $passConfirmar = (string)($_POST['confirmar_contrasena'] ?? '');

        if ($passActual === '' || $passNueva === '' || $passConfirmar === '') {
            $errorPass = 'Completa todos los campos obligatorios para cambiar la contraseña.';
        } elseif ($passNueva !== $passConfirmar) {
            $errorPass = 'La nueva contraseña y su confirmación no coinciden.';
        } elseif (strlen($passNueva) < 6) {
            $errorPass = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($tablaUsuario === '' || $colId === null || $colPassword === null) {
            $errorPass = 'No se encontró la columna de contraseña en la base de datos.';
        } else {
            $hashGuardado = $perfil['password'];
            $coincideActual = false;
            if ($hashGuardado !== '') {
                $coincideActual = password_verify($passActual, $hashGuardado) || hash_equals($hashGuardado, $passActual);
            }

            if (!$coincideActual) {
                $errorPass = 'La contraseña actual no es correcta.';
            } else {
                try {
                    $nuevoHash = password_hash($passNueva, PASSWORD_DEFAULT);
                    $sqlPass = "UPDATE `{$tablaUsuario}` SET `{$colPassword}` = ? WHERE `{$colId}` = ?";
                    $stmtPass = mysqli_prepare($conexion, $sqlPass);
                    if ($stmtPass) {
                        mysqli_stmt_bind_param($stmtPass, "si", $nuevoHash, $adminId);
                        mysqli_stmt_execute($stmtPass);
                        mysqli_stmt_close($stmtPass);
                        $avisoPass = 'Contraseña actualizada correctamente.';
                    }
                } catch (Throwable $e) {
                    $errorPass = 'No fue posible actualizar la contraseña.';
                }
                $cargarPerfil();
            }
        }
    }
}

$nombreUsuario = $perfil['nombre'] !== '' ? $perfil['nombre'] : (string)($_SESSION['admin_nombre'] ?? 'Administrador');
$rolEtiqueta = strtolower($perfil['rol'] !== '' ? $perfil['rol'] : (string)($_SESSION['rol'] ?? 'administrador'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - BiblioDesk</title>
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
            max-width: 1120px;
        }
        .kicker-bd {
            font-size: 0.72rem;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #8c3b2b;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.3rem;
            color: #2c241e;
            margin: 0 0 0.35rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.5rem;
        }
        .perfil-card-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.65rem 1.8rem;
            margin-bottom: 1.4rem;
        }
        .perfil-nombre-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.65rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
        }
        .perfil-meta-bd {
            font-size: 0.86rem;
            color: #5c4d40;
            margin-bottom: 1.25rem;
        }
        .field-label-bd {
            font-size: 0.82rem;
            font-weight: 600;
            color: #2c241e;
            margin-bottom: 0.35rem;
            display: block;
        }
        .input-bd {
            background-color: #ffffff;
            border: 1px solid #e7decb;
            border-radius: 6px;
            padding: 0.55rem 0.85rem;
            font-size: 0.88rem;
            color: #2c241e;
            width: 100%;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.52rem 1.05rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 500;
            display: inline-block;
        }
        .btn-vino:hover {
            background-color: #56100c;
            color: #ffffff;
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
            <span>Mi perfil</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="kicker-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Mi perfil</h1>
            <p class="subtitle-bd">Administra tus datos de contacto y acceso.</p>

            <section class="perfil-card-bd">
                <h2 class="perfil-nombre-bd"><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if ($perfil['matricula'] !== ''): ?>
                    <div class="perfil-meta-bd">Matrícula: <?= htmlspecialchars($perfil['matricula'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php else: ?>
                    <div class="perfil-meta-bd"></div>
                <?php endif; ?>

                <?php if ($avisoDatos !== ''): ?>
                    <div class="alert alert-success py-2 mb-3"><?= htmlspecialchars($avisoDatos, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($errorDatos !== ''): ?>
                    <div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($errorDatos, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="POST" action="mi_perfil.php">
                    <input type="hidden" name="accion" value="guardar_datos">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="correo" class="field-label-bd">Correo electrónico *</label>
                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                class="input-bd"
                                required
                                value="<?= htmlspecialchars($perfil['correo'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="telefono" class="field-label-bd">Teléfono</label>
                            <input
                                type="text"
                                id="telefono"
                                name="telefono"
                                class="input-bd"
                                value="<?= htmlspecialchars($perfil['telefono'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn-vino">Guardar datos</button>
                    </div>
                </form>
            </section>

            <section class="perfil-card-bd">
                <h2 class="perfil-nombre-bd">Cambiar contraseña</h2>
                <p class="perfil-meta-bd">Confirma tu contraseña actual para establecer una nueva.</p>

                <?php if ($avisoPass !== ''): ?>
                    <div class="alert alert-success py-2 mb-3"><?= htmlspecialchars($avisoPass, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($errorPass !== ''): ?>
                    <div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($errorPass, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="POST" action="mi_perfil.php">
                    <input type="hidden" name="accion" value="actualizar_password">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="contrasena_actual" class="field-label-bd">Contraseña actual *</label>
                            <input
                                type="password"
                                id="contrasena_actual"
                                name="contrasena_actual"
                                class="input-bd"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="nueva_contrasena" class="field-label-bd">Nueva contraseña *</label>
                            <input
                                type="password"
                                id="nueva_contrasena"
                                name="nueva_contrasena"
                                class="input-bd"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="confirmar_contrasena" class="field-label-bd">Confirmar nueva contraseña *</label>
                            <input
                                type="password"
                                id="confirmar_contrasena"
                                name="confirmar_contrasena"
                                class="input-bd"
                                required
                            >
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn-vino">Actualizar contraseña</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>