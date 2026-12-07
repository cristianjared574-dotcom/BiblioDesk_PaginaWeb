<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$categoriasFaq = [];
$resFaq = mysqli_query(
    $conexion,
    "SELECT ID_PREGUNTA, CATEGORIA, PREGUNTA, RESPUESTA
     FROM PREGUNTAS
     WHERE ESTADO = 'ACTIVO'
     ORDER BY CATEGORIA ASC, ORDEN ASC, ID_PREGUNTA ASC"
);

if ($resFaq) {
    $indices = [];
    while ($fila = mysqli_fetch_assoc($resFaq)) {
        $cat = trim((string)($fila['CATEGORIA'] ?? 'General'));
        if ($cat === '') {
            $cat = 'General';
        }
        if (!isset($indices[$cat])) {
            $indices[$cat] = count($categoriasFaq);
            $categoriasFaq[] = [
                'categoria' => $cat,
                'preguntas' => []
            ];
        }
        $idx = $indices[$cat];
        $categoriasFaq[$idx]['preguntas'][] = [
            'pregunta'  => (string)($fila['PREGUNTA'] ?? ''),
            'respuesta' => (string)($fila['RESPUESTA'] ?? '')
        ];
    }
    mysqli_free_result($resFaq);
}

$apartadoActivo = isset($_GET['apartado']) ? (int)$_GET['apartado'] : 0;
if ($apartadoActivo < 0 || $apartadoActivo >= count($categoriasFaq)) {
    $apartadoActivo = 0;
}
$grupoActual = $categoriasFaq[$apartadoActivo] ?? ['categoria' => 'Preguntas frecuentes', 'preguntas' => []];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Preguntas frecuentes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fcfaf5; color: #2c241e; }
        .navbar-bd, .footer-bd { background-color: #3b2316; color: #f5efe6; }
        .navbar-bd .nav-link {
            color: #f5efe6;
            font-size: 0.92rem;
            padding: 0.4rem 0.75rem;
        }
        .navbar-bd .nav-link:hover,
        .navbar-bd .nav-link:focus,
        .navbar-bd .nav-link.active {
            color: #f3ead3;
        }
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
        .dropdown-menu-bd {
            background-color: transparent;
            border: none;
            box-shadow: none;
            padding: 0.5rem 0 0 0;
            min-width: 195px;
        }
        .dropdown-menu-bd .dropdown-item {
            background-color: #f3ead3;
            color: #2c241e;
            border-radius: 6px;
            padding: 0.55rem 1rem;
            margin-bottom: 0.45rem;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 2px 6px rgba(44, 36, 30, 0.14);
        }
        .dropdown-menu-bd .dropdown-item:hover,
        .dropdown-menu-bd .dropdown-item:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .kicker-bd {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9a5a3a;
            font-weight: 700;
        }
        .boton-apartado {
            display: inline-block;
            background-color: #f3ead3;
            color: #2c241e;
            border-radius: 7px;
            padding: 0.52rem 1rem;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
        }
        .boton-apartado:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .boton-apartado.activo {
            background-color: #691b14;
            color: #ffffff;
        }
        .faq-item {
            background-color: #ffffff;
            border: 1px solid #ebe4d5;
            border-radius: 6px;
            margin-bottom: 0.65rem;
            overflow: hidden;
        }
        .faq-trigger {
            width: 100%;
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            text-align: left;
            padding: 0.85rem 1.15rem;
            font-size: 0.94rem;
            font-weight: 500;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        .faq-trigger.collapsed {
            background-color: #ffffff;
        }
        .faq-respuesta {
            padding: 0.9rem 1.15rem;
            font-size: 0.88rem;
            color: #5a4e43;
            background-color: #ffffff;
            border-top: 1px solid #f0e9d8;
        }
        .chevron-bd {
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .faq-trigger.collapsed .chevron-bd {
            transform: rotate(180deg);
        }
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
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            ¿Quiénes somos?
                        </a>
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

    <main class="container py-5">
        <div class="kicker-bd mb-1">Centro de ayuda</div>
        <h1 class="fw-bold mb-1">Preguntas frecuentes</h1>
        <p class="text-muted mb-4">Selecciona un apartado para consultar las preguntas correspondientes.</p>

        <?php if (!empty($categoriasFaq)): ?>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <?php foreach ($categoriasFaq as $idxCat => $catObj): ?>
                    <a href="preguntas_frecuentes.php?apartado=<?= (int)$idxCat ?>"
                       class="boton-apartado <?= $apartadoActivo === $idxCat ? 'activo' : '' ?>">
                        <?= htmlspecialchars((string)$catObj['categoria'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <h2 class="h5 fw-bold mb-3">
                <?= htmlspecialchars((string)$grupoActual['categoria'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <div class="accordion" id="acordeonFaqBD">
                <?php foreach ($grupoActual['preguntas'] as $idxPreg => $itemPreg): ?>
                    <?php
                    $colId = 'faqCol_' . $apartadoActivo . '_' . $idxPreg;
                    $esPrimero = ($idxPreg === 0);
                    ?>
                    <div class="faq-item">
                        <button type="button"
                                class="faq-trigger <?= $esPrimero ? '' : 'collapsed' ?>"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= $colId ?>"
                                aria-expanded="<?= $esPrimero ? 'true' : 'false' ?>"
                                aria-controls="<?= $colId ?>">
                            <span><?= htmlspecialchars((string)$itemPreg['pregunta'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="chevron-bd" aria-hidden="true">&#94;</span>
                        </button>
                        <div id="<?= $colId ?>"
                             class="collapse <?= $esPrimero ? 'show' : '' ?>"
                             data-bs-parent="#acordeonFaqBD">
                            <div class="faq-respuesta">
                                <?= nl2br(htmlspecialchars((string)$itemPreg['respuesta'], ENT_QUOTES, 'UTF-8')) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="faq-item p-4 text-center text-muted">
                No hay preguntas frecuentes activas por el momento.
            </div>
        <?php endif; ?>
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