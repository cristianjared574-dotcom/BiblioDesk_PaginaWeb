<?php
if (!isset($titulo, $secciones)) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body.pagina-informativa { background-color: #fcfaf5; color: #2c241e; }
        .navbar-bd, .footer-bd { background-color: #3b2316; color: #f5efe6; }
        .navbar-bd .navbar-nav .nav-link { color: #f5efe6; font-size: 0.92rem; padding: 0.4rem 0.75rem; }
        .navbar-bd .navbar-nav .nav-link:hover, .navbar-bd .navbar-nav .nav-link:focus,
        .navbar-bd .navbar-nav .nav-link.active { color: #f3ead3; }
        .dropdown-menu-bd { background-color: transparent; border: none; box-shadow: none; padding: 0.5rem 0 0 0; min-width: 195px; }
        .dropdown-menu-bd .dropdown-item {
            background-color: #f3ead3; color: #2c241e; border-radius: 6px;
            padding: 0.55rem 1rem; margin-bottom: 0.45rem; font-size: 0.9rem; font-weight: 500;
            box-shadow: 0 2px 6px rgba(44, 36, 30, 0.14);
        }
        .dropdown-menu-bd .dropdown-item:hover, .dropdown-menu-bd .dropdown-item:focus { background-color: #e7d8b5; color: #2c241e; }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .tarjeta-paso {
            background-color: #ffffff;
            border: 1px solid #f1ece0;
            border-radius: 12px;
            padding: 1.5rem 1.75rem;
        }
        .footer-bd a { color: #e8dccb; text-decoration: none; }
        .footer-bd a:hover { color: #ffffff; text-decoration: underline; }

        .pagina-informativa { min-height: 100vh; display: flex; flex-direction: column; }
        .pagina-informativa main { width: 100%; max-width: 920px; flex: 1; }
        .pagina-informativa .dropdown-menu-bd { background-color: #fefdf9; border: 1px solid #e6decb; border-radius: 10px; padding: .65rem; min-width: 195px; }
        .pagina-informativa .dropdown-menu-bd .dropdown-item { box-shadow: none; font-weight: 600; margin-bottom: .25rem; }
        .pagina-informativa .dropdown-menu-bd li:last-child .dropdown-item { margin-bottom: 0; }
        .pagina-informativa .dropdown-menu-bd .dropdown-item.active { background-color: #e7d8b5; }
        .pagina-informativa .derechos-bd { color: #cbbba6; font-size: .78rem; }
        .enlace-fuente { color: #6d422b; }
        .enlace-fuente:hover, .enlace-fuente:focus { color: #3b2316; }

        .btn-volver-inicio {
            background-color: #F4E9D4;
            border-color: #F4E9D4;
            color: #2C241E;
        }

        .btn-volver-inicio:hover {
            background-color: #E7D8B5;
            border-color: #E7D8B5;
            color: #2C241E;
        }
    </style>
</head>
<body class="pagina-informativa">

    <header class="sticky-top">
        <nav aria-label="Navegación principal" class="navbar navbar-expand-lg navbar-dark navbar-bd px-3 px-md-5 py-3">
            <div class="container-fluid px-0">
                <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">BiblioDesk</a>
                <button class="navbar-toggler border-light" type="button" data-bs-toggle="collapse"
                        data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                        aria-expanded="false" aria-label="Alternar navegación">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
                    <ul class="navbar-nav align-items-lg-center gap-lg-2 my-2 my-lg-0">
                        <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                        <?php require __DIR__ . '/menu_quienes_somos.php'; ?>
                        <li class="nav-item"><a class="nav-link" href="catalogo.php">Catálogo</a></li>
                        <li class="nav-item"><a class="nav-link" href="noticias.php">Noticias</a></li>
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">Iniciar sesión</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container py-5">
        <div class="mb-4">
            <h1 class="display-6 fw-normal titulo-serif mb-2"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if (isset($introduccion)): ?>
                <p class="text-muted mb-0"><?= htmlspecialchars($introduccion, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($secciones as $paso): ?>
                <section class="tarjeta-paso">
                    <h2 class="h5 fw-bold titulo-serif mb-2">
                        <?= htmlspecialchars($paso['titulo'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <p class="text-muted small mb-0" style="line-height: 1.65;">
                        <?= htmlspecialchars($paso['texto'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </section>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($fuentes)): ?>
            <section class="tarjeta-paso mt-3" aria-labelledby="tituloFuentes">
                <h2 class="h5 fw-bold titulo-serif mb-2" id="tituloFuentes">Fuentes de consulta</h2>
                <ul class="small ps-3 mb-0">
                    <?php foreach ($fuentes as $nombreFuente => $urlFuente): ?>
                        <li class="mb-1">
                            <a class="enlace-fuente" href="<?= htmlspecialchars($urlFuente, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($nombreFuente, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php if ($mostrarVolver ?? false): ?>
            <a class="btn btn-volver-inicio fw-semibold mt-4" href="index.php">Volver al inicio</a>
        <?php endif; ?>
    </main>

    <footer class="footer-bd py-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <h2 class="h5 fw-bold mb-2 titulo-serif text-white">BiblioDesk</h2>
                    <p class="small mb-1 text-light">Un espacio para descubrir.</p>
                    <p class="small mb-1 text-light">Biblioteca Pública Regional</p>
                    <p class="small mb-3 text-light">Lic. Benito Pablo Juárez García</p>
                    <p class="small mb-0 derechos-bd">&copy; 2026 BiblioDesk · Proyecto académico UTHH</p>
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
                    <a href="reglamento.php" <?= ($pagina ?? '') === 'reglamento.php' ? 'aria-current="page"' : '' ?>>Reglamento</a>
                    <a href="privacidad.php">Aviso de privacidad</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
