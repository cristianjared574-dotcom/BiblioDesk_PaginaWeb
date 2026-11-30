<?php
$prefijoQuienesSomos = $prefijoQuienesSomos ?? '';
$seccionesQuienesSomos = [
    'historia.php' => 'Historia',
    'mision.php' => 'Misión',
    'vision.php' => 'Visión',
    'objetivos.php' => 'Objetivos',
];
?>
<li class="nav-item dropdown">
    <button class="nav-link dropdown-toggle border-0 bg-transparent" type="button"
            id="dropdownQuienesSomos" data-bs-toggle="dropdown" aria-expanded="false">
        ¿Quiénes somos?
    </button>
    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-bd" aria-labelledby="dropdownQuienesSomos">
        <?php foreach ($seccionesQuienesSomos as $archivoQuienesSomos => $etiquetaQuienesSomos): ?>
            <?php $seccionActiva = ($pagina ?? '') === $archivoQuienesSomos; ?>
            <li>
                <a class="dropdown-item<?= $seccionActiva ? ' active' : '' ?>"
                   href="<?= htmlspecialchars($prefijoQuienesSomos . $archivoQuienesSomos, ENT_QUOTES, 'UTF-8') ?>"
                   <?= $seccionActiva ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($etiquetaQuienesSomos, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</li>
