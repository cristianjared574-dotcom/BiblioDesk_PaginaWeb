<form method="get" class="panel-filtro mb-4" role="search">
    <input type="hidden" name="vista" value="<?= bd_e($vista) ?>">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-6">
            <label class="form-label" for="buscar">Buscar por folio, matrícula o título</label>
            <input type="search" class="form-control" id="buscar" name="buscar" maxlength="150" value="<?= bd_e($buscar) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado">
                <?php foreach ($filtros as $clave => $etiqueta): ?>
                <option value="<?= bd_e($clave) ?>" <?= $clave === $estado ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="periodo"><?= $vista === 'prestamos' ? 'Fecha de entrega' : 'Fecha de solicitud' ?></label>
            <select class="form-select" id="periodo" name="periodo">
                <?php foreach ($periodos as $clave => $etiqueta): ?>
                <option value="<?= bd_e((string) $clave) ?>" <?= (string) $clave === $periodo ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="desde">Desde</label>
            <input type="date" class="form-control" id="desde" name="desde" value="<?= bd_e($desde) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="hasta">Hasta</label>
            <input type="date" class="form-control" id="hasta" name="hasta" value="<?= bd_e($hasta) ?>">
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-guinda">Buscar</button>
            <a href="?vista=<?= bd_e($vista) ?>" class="btn btn-crema">Limpiar</a>
        </div>
    </div>
    <p class="small text-muted mb-0 mt-2">Elige «Rango personalizado» para aplicar las fechas Desde y Hasta.</p>
</form>
