<?php
require __DIR__ . '/_datos_inicio.php';

$enlaceCatalogo = 'catalogo.php';
$tituloPagina = $verLibro ? ($libroDetalle['titulo'] ?? 'Detalle del libro') : ($verCatalogo ? 'Catálogo' : 'Inicio');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - <?= inicio_e($tituloPagina) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bd-cafe: #3e2a20;
            --bd-blanco: #fffdf9;
            --bd-beige: #f3e9d2;
            --bd-borde: #e6d9c5;
            --bd-secundario: #646b71;
            --bd-dorado: #926820;
        }
        body { background-color: #faf7f2; color: #3e2a20; font-family: Arial, sans-serif; }
        .navbar-bd, .footer-bd { background-color: #3b2316; color: #f5efe6; }
        .navbar-bd .navbar-nav .nav-link { color: #f5efe6; font-size: 0.92rem; padding: 0.4rem 0.75rem; }
        .navbar-bd .navbar-nav .nav-link:hover, .navbar-bd .navbar-nav .nav-link:focus, .navbar-bd .navbar-nav .nav-link.active { color: #f3ead3; }
        .dropdown-menu-bd { background-color: transparent; border: none; box-shadow: none; padding: 0.5rem 0 0 0; min-width: 195px; }
        .dropdown-menu-bd .dropdown-item {
            background-color: #f3ead3; color: #2c241e; border-radius: 6px;
            padding: 0.55rem 1rem; margin-bottom: 0.45rem; font-size: 0.9rem; font-weight: 500;
            box-shadow: 0 2px 6px rgba(44, 36, 30, 0.14);
        }
        .dropdown-menu-bd .dropdown-item:hover, .dropdown-menu-bd .dropdown-item:focus { background-color: #e7d8b5; color: #2c241e; }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .footer-bd a { color: #e8dccb; text-decoration: none; }
        .footer-bd a:hover { color: #ffffff; text-decoration: underline; }
        .contenido-bd { max-width: 1112px; padding-block: 40px 60px; }
        .portada-inicio {
            position: relative;
            isolation: isolate;
            display: grid;
            grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
            align-items: center;
            gap: 24px;
            min-height: 480px;
            padding: 36px 40px;
            background: var(--bd-beige);
            border-radius: 14px;
        }
        .portada-inicio::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            border-radius: inherit;
            background: url("../uploads/galeria/ilustraciones-biblioteca.jpg") center bottom 14px / min(94%, 920px) auto no-repeat;
            opacity: .24;
            pointer-events: none;
        }
        .presentacion-bd { display: flex; flex-direction: column; align-items: flex-start; gap: 24px; }
        .presentacion-bd > * { margin: 0; }
        .presentacion-bd h1 { font-size: clamp(2rem, 4.2vw, 3rem); font-weight: 700; line-height: 1.35; max-width: 11em; }
        .presentacion-bd .tema-bd { font-size: .75rem; color: var(--bd-secundario); }
        .presentacion-bd .texto-bd { font-size: 1.125rem; line-height: 1.35; color: var(--bd-secundario); }
        .btn.btn-dorado {
            background: var(--bd-dorado);
            color: var(--bd-blanco);
            font-size: .9375rem;
            font-weight: 700;
            border: 0;
            border-radius: 3px;
            padding: .6rem 1rem;
        }
        .btn-dorado:hover, .btn-dorado:focus-visible { background: #795319; }
        .presentacion-bd .btn-dorado { width: min(100%, 230px); }
        .carrusel-libros { padding-right: 74px; }
        .resena-inicio { text-align: center; display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .resena-inicio h2 { font-size: 1.25rem; font-weight: 700; margin: 0; max-width: 260px; }
        .resena-inicio p { font-size: .9375rem; margin: 0; color: var(--bd-secundario); }
        .resena-inicio a, .enlace-volver { color: var(--bd-cafe); font-size: .9375rem; text-underline-offset: .16em; }
        .resena-inicio img { width: 180px; max-width: 100%; height: 270px; object-fit: contain; }
        .libro-mes { background: #e5eddf; padding: .4rem .65rem; border-radius: 5px; font-size: .8125rem; font-weight: 700; }
        .siguiente-libro {
            position: absolute;
            inset: 50% 24px auto auto;
            transform: translateY(-50%);
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            background: var(--bd-blanco);
            border: 0;
            border-radius: 14px;
        }
        .siguiente-libro:hover, .siguiente-libro:focus-visible { background: #fff; box-shadow: 0 0 0 2px var(--bd-dorado); }
        .seccion-libros { margin-top: 48px; }
        .seccion-libros:first-child { margin-top: 0; }
        .titulo-catalogo { font-size: clamp(1.75rem, 3vw, 2.125rem); font-weight: 700; margin-bottom: 20px; }
        .resumen-catalogo { color: var(--bd-secundario); margin-bottom: 20px; }
        #catalogo { scroll-margin-top: 6rem; }
        .libros-bd { --bs-gutter-x: 24px; --bs-gutter-y: 24px; }
        .libro-bd {
            display: flex;
            flex-direction: column;
            gap: 12px;
            height: 100%;
            padding: 20px;
            background: var(--bd-blanco);
            border: 1px solid var(--bd-borde);
            border-radius: 10px;
        }
        .libro-bd img { width: 100%; }
        .cubierta-bd { height: 300px; border-radius: 6px; object-fit: contain; }
        .sin-portada { display: grid; place-items: center; background: var(--bd-beige); padding: .8rem; color: var(--bd-secundario); }
        .libro-bd h3 { font-size: 1.25rem; font-weight: 700; margin: 3px 0 0; }
        .libro-bd p { font-size: .875rem; color: var(--bd-secundario); margin: 0; }
        .libro-bd .btn { margin-top: auto; }
        .detalle-bd { background: var(--bd-blanco); border: 1px solid var(--bd-borde); border-radius: 12px; padding: clamp(1rem, 3vw, 2rem); }
        .detalle-bd img { width: min(100%, 250px); max-height: 350px; display: block; margin-inline: auto; object-fit: contain; }
        @media (max-width: 991.98px) {
            .portada-inicio { padding: 30px 26px; min-height: auto; }
            .portada-inicio::before { background-size: min(94%, 740px) auto; }
            .presentacion-bd { gap: 18px; }
            .resena-inicio img { height: 210px; }
            .carrusel-libros { padding-right: 48px; }
            .siguiente-libro { right: 0; }
            .cubierta-bd { height: 240px; }
        }
        @media (max-width: 767.98px) {
            .portada-inicio { grid-template-columns: 1fr; row-gap: 28px; padding: 24px; }
            .portada-inicio::before { background-size: calc(100% - 24px) auto; }
            .contenido-bd { padding-block: 24px 40px; }
            .carrusel-libros { padding-left: 42px; padding-right: 42px; }
            .siguiente-libro { right: 0; }
            .seccion-libros { margin-top: 32px; }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <nav class="navbar navbar-expand-lg navbar-dark navbar-bd px-3 px-md-5 py-3 sticky-top" aria-label="Navegación principal">
        <div class="container-fluid px-0">
            <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">BiblioDesk</a>
            <button class="navbar-toggler border-light" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                    aria-expanded="false" aria-label="Alternar navegación">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
                <ul class="navbar-nav align-items-lg-center gap-lg-2 my-2 my-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php"<?= !$verLibro && !$verCatalogo ? ' aria-current="page"' : '' ?>>Inicio</a></li>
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
                    <li class="nav-item"><a class="nav-link" href="<?= inicio_e($enlaceCatalogo) ?>">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="noticias.php">Noticias</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">Iniciar sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-3 contenido-bd flex-grow-1">
    <?php if ($verLibro): ?>
        <a href="<?= inicio_e($enlaceCatalogo) ?>" class="enlace-volver d-inline-block mb-4">Volver al catálogo</a>
        <?php if ($libroDetalle): ?>
            <article class="detalle-bd row g-4 mx-0 align-items-center">
                <div class="col-md-4">
                    <?php if ($libroDetalle['portada']): ?>
                        <img src="<?= inicio_e($libroDetalle['portada']) ?>" alt="">
                    <?php else: ?>
                        <div class="cubierta-bd sin-portada">Sin portada</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-8">
                    <h1 class="titulo-catalogo"><?= inicio_e($libroDetalle['titulo']) ?></h1>
                    <p><?= inicio_e($libroDetalle['autor']) ?></p>
                    <p><?= inicio_e(inicio_disponibilidad($libroDetalle['disponibles'])) ?></p>
                    <?php if ($libroDetalle['descripcion']): ?>
                        <p class="mb-0"><?= nl2br(inicio_e($libroDetalle['descripcion'])) ?></p>
                    <?php endif; ?>
                    <a href="../privado/login.php" class="btn btn-dorado mt-3">Iniciar sesión para solicitar préstamo</a>
                </div>
            </article>
        <?php else: ?>
            <h1 class="titulo-catalogo"><?= $sinBase && $idLibro !== false ? 'El catálogo no está disponible' : 'Libro no encontrado' ?></h1>
        <?php endif; ?>
    <?php else: ?>
        <?php if (!$verCatalogo): ?>
            <section class="portada-inicio" aria-labelledby="tituloInicio">
                <div class="presentacion-bd">
                    <p class="tema-bd">DESCUBRE TU PRÓXIMA LECTURA</p>
                    <h1 id="tituloInicio">Una historia te está esperando.</h1>
                    <p class="texto-bd">Explora el catálogo, encuentra tu próximo libro y vive la biblioteca a tu manera.</p>
                    <a class="btn btn-dorado" href="<?= inicio_e($enlaceCatalogo) ?>">Explorar catálogo</a>
                </div>
                <div id="carruselLibros" class="carousel slide carrusel-libros" aria-label="Libros destacados" data-bs-interval="false">
                    <div class="carousel-inner" aria-live="polite">
                        <?php foreach (array_values($destacados) as $indice => $destacado): ?>
                            <div class="carousel-item<?= $indice === 0 ? ' active' : '' ?>">
                                <article class="resena-inicio">
                                    <span class="libro-mes"><?= $indice === 0 ? 'LIBRO DEL MES' : 'LECTURA DESTACADA' ?></span>
                                    <img src="<?= inicio_e($destacado['portada']) ?>" alt="">
                                    <h2><?= inicio_e($destacado['titulo']) ?></h2>
                                    <p><?= inicio_e($destacado['autor']) ?></p>
                                    <a href="<?= inicio_e($destacado['url']) ?>">Conocer este libro</a>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                            <button class="siguiente-libro" type="button" data-bs-target="#carruselLibros"
                                    data-bs-slide="next" aria-controls="carruselLibros" aria-label="Siguiente libro destacado">
                        <span aria-hidden="true">&gt;</span>
                    </button>
                </div>
            </section>
        <?php endif; ?>

        <section class="seccion-libros" id="catalogo" aria-labelledby="tituloCatalogo">
            <?php if ($verCatalogo): ?>
                <h1 class="titulo-catalogo" id="tituloCatalogo">Catálogo</h1>
                <?php if ($sinBase): ?><p class="resumen-catalogo">El catálogo completo no está disponible en este momento. Puedes consultar los libros destacados.</p><?php endif; ?>
            <?php else: ?>
                <h2 class="titulo-catalogo" id="tituloCatalogo">Encuentra tu próxima historia</h2>
                <p class="resumen-catalogo">Novedades de la semana · Clásicos, aventuras y mundos por descubrir.</p>
            <?php endif; ?>
            <?php if ($tarjetas === []): ?>
                <p class="resumen-catalogo">Todavía no hay libros activos en el catálogo.</p>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 libros-bd">
                    <?php foreach ($tarjetas as $libro): ?>
                        <div class="col">
                            <article class="libro-bd">
                                <?php if ($libro['portada']): ?>
                                    <img class="cubierta-bd" src="<?= inicio_e($libro['portada']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <div class="cubierta-bd sin-portada">Sin portada</div>
                                <?php endif; ?>
                                <?php if ($verCatalogo): ?>
                                    <h2 class="h5 fw-bold mb-0"><?= inicio_e($libro['titulo']) ?></h2>
                                <?php else: ?>
                                    <h3><?= inicio_e($libro['titulo']) ?></h3>
                                <?php endif; ?>
                                <p><?= inicio_e($libro['autor']) ?></p>
                                <p><?= inicio_e(inicio_disponibilidad($libro['disponibles'])) ?></p>
                                <a class="btn btn-dorado" href="<?= inicio_e($libro['url']) ?>"
                                   aria-label="Ver libro: <?= inicio_e($libro['titulo']) ?>">Ver libro</a>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    </main>

    <footer class="footer-bd py-5 mt-auto">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <h2 class="h5 fw-bold mb-2 titulo-serif text-white">BiblioDesk</h2>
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
