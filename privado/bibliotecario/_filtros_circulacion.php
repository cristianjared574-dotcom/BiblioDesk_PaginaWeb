<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filtrar por estado">
    <?php foreach ($filtros as $clave => $etiqueta): ?>
        <a href="?<?= bd_e(http_build_query(['estado' => $clave, 'buscar' => $buscar])) ?>"
           class="btn <?= $clave === $estado ? 'btn-guinda' : 'btn-crema' ?>"
           <?= $clave === $estado ? 'aria-current="page"' : '' ?>><?= bd_e($etiqueta) ?></a>
    <?php endforeach; ?>
</nav>
<form method="get" class="panel-filtro mb-4">
    <input type="hidden" name="estado" value="<?= bd_e($estado) ?>">
    <div class="row g-3 align-items-end">
        <div class="col-md">
            <label class="form-label" for="buscar">Buscar por folio, matrícula o título</label>
            <input class="form-control" id="buscar" name="buscar" maxlength="150" value="<?= bd_e($buscar) ?>">
        </div>
        <div class="col-md-auto"><button class="btn btn-guinda" type="submit">Buscar</button></div>
    </div>
</form>
