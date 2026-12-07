<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombreRemitente = trim((string)($_SESSION['usuario_nombre'] ?? ''));
$correoRemitente = trim((string)($_SESSION['usuario_correo'] ?? ''));
$asunto = '';
$mensaje = '';
$errores = [];
$enviado = (isset($_GET['enviado']) && $_GET['enviado'] === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreRemitente = trim((string)($_POST['nombre'] ?? ''));
    $correoRemitente = trim((string)($_POST['correo'] ?? ''));
    $asunto = trim((string)($_POST['asunto'] ?? ''));
    $mensaje = trim((string)($_POST['mensaje'] ?? ''));

    if ($nombreRemitente === '') {
        $errores[] = 'El campo Nombre es obligatorio.';
    }
    if ($correoRemitente === '' || !filter_var($correoRemitente, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($asunto === '') {
        $errores[] = 'El campo Asunto es obligatorio.';
    }
    if ($mensaje === '') {
        $errores[] = 'Escribe tu mensaje antes de enviar.';
    }

    if (empty($errores)) {
        $idUsuario = (!empty($_SESSION['usuario_id']) && ctype_digit((string)$_SESSION['usuario_id']))
            ? (int)$_SESSION['usuario_id']
            : null;

        $sql = "INSERT INTO MENSAJE_CONTACTO
                    (ID_USUARIO, NOMBRE_REMITENTE, CORREO_REMITENTE, ASUNTO, MENSAJE, ESTADO)
                VALUES (?, ?, ?, ?, ?, 'NO_LEIDO')";
        $stmt = mysqli_prepare($conexion, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "issss",
                $idUsuario,
                $nombreRemitente,
                $correoRemitente,
                $asunto,
                $mensaje
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: contacto.php?enviado=1');
                exit;
            }

            $errores[] = 'No se pudo guardar tu mensaje: ' . mysqli_error($conexion);
            mysqli_stmt_close($stmt);
        } else {
            $errores[] = 'Error al preparar el envío del mensaje.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Contacto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fcfaf5; color: #2c241e; }
        .font-serif-bd { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .navbar-bd, .footer-bd { background-color: #3b2316; color: #f5efe6; }
        .navbar-bd .nav-link { color: #f5efe6; font-size: 0.92rem; padding: 0.4rem 0.75rem; }
        .navbar-bd .nav-link:hover, .navbar-bd .nav-link:focus, .navbar-bd .nav-link.active { color: #f3ead3; }
        .navbar-bd .navbar-toggler {
            border-color: rgba(245, 239, 230, 0.5);
            padding: 0.35rem 0.6rem;
        }
        .navbar-bd .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(243, 234, 211, 0.25);
        }
        .navbar-bd .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(245, 239, 230, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2.2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        .btn-guinda { background-color: #691b14; color: #ffffff; border: none; border-radius: 7px; }
        .btn-guinda:hover, .btn-guinda:focus, .btn-guinda:active { background-color: #51130e; color: #ffffff; }
        .form-control { background-color: #fcfaf5; border-color: #e6decb; }
        .footer-bd a { color: #e8dccb; text-decoration: none; }
        .footer-bd a:hover { color: #ffffff; text-decoration: underline; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-bd px-3 px-md-5 py-3 sticky-top">
        <div class="container-fluid px-0">
            <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">BiblioDesk</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                    aria-expanded="false" aria-label="Alternar navegación">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
                <ul class="navbar-nav align-items-lg-center gap-lg-2 my-2 my-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="dropdownQuienesSomos"
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">¿Quiénes somos?</a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-bd" aria-labelledby="dropdownQuienesSomos">
                            <li><a class="dropdown-item" href="historia.php">Historia</a></li>
                            <li><a class="dropdown-item" href="mision.php">Misión</a></li>
                            <li><a class="dropdown-item" href="vision.php">Visión</a></li>
                            <li><a class="dropdown-item" href="objetivos.php">Objetivos</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="catalogo.php">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="noticias.php">Noticias</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">Iniciar sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5" style="max-width: 820px;">
        <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
            BiblioDesk &middot; Biblioteca
        </div>
        <h1 class="font-serif-bd fw-bold mt-1 mb-1">Contacto</h1>
        <p class="text-muted mb-4">Envía tus dudas, sugerencias o solicitudes a la administración de la biblioteca.</p>

        <?php if ($enviado): ?>
            <div class="alert alert-success">
                Tu mensaje fue enviado correctamente. El equipo de la biblioteca lo revisará a la brevedad.
            </div>
        <?php endif; ?>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errores as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="bg-white border rounded-3 p-4 shadow-sm" style="border-color: #ebe4d5 !important;">
            <form method="POST" action="contacto.php" autocomplete="off">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="nombre" class="form-label small fw-bold">Nombre completo *</label>
                        <input type="text" name="nombre" id="nombre" class="form-control"
                               autocomplete="off" required
                               value="<?= htmlspecialchars($nombreRemitente, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="correo" class="form-label small fw-bold">Correo electrónico *</label>
                        <input type="email" name="correo" id="correo" class="form-control"
                               autocomplete="off" required
                               value="<?= htmlspecialchars($correoRemitente, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12">
                        <label for="asunto" class="form-label small fw-bold">Asunto *</label>
                        <input type="text" name="asunto" id="asunto" class="form-control"
                               autocomplete="off" required
                               value="<?= htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12">
                        <label for="mensaje" class="form-label small fw-bold">Mensaje *</label>
                        <textarea name="mensaje" id="mensaje" rows="5" class="form-control"
                                  required><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-guinda fw-semibold px-4 py-2">Enviar mensaje</button>
                </div>
            </form>
        </div>
    </main>

    <footer class="footer-bd py-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <h5 class="fw-bold mb-2">BiblioDesk</h5>
                    <p class="small mb-1 text-light">Un espacio para descubrir.</p>
                    <p class="small mb-1 text-light">Biblioteca Pública Regional</p>
                    <p class="small mb-3 text-light">Lic. Benito Pablo Juárez García</p>
                    <p class="small mb-0" style="color: #cbbba6; font-size: 0.78rem;">&copy; 2026 BiblioDesk · Proyecto académico UTHH</p>
                </div>
                <div class="col-12 col-sm-4 col-lg-2 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Ayuda y servicios</div>
                    <a href="servicios.php">Servicios</a>
                    <a href="preguntas_frecuentes.php">Preguntas frecuentes</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Contacto y ubicación</div>
                    <a href="contacto.php">Contacto</a>
                    <a href="ubicacion.php">Ubicación</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Información legal</div>
                    <a href="condiciones.php">Condiciones de uso</a>
                    <a href="reglamento.php">Reglamento</a>
                    <a href="privacidad.php">Aviso de privacidad</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>