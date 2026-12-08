<?php
declare(strict_types=1);

$evidenceTone = static fn (string $state): string => match ($state) {
    'Confirmado por el cliente' => 'evidence-confirmed',
    'Declarado por el profesional' => 'evidence-declared',
    'Corroborado por fuentes independientes' => 'evidence-corroborated',
    'Reportado por tercero' => 'evidence-third-party',
    'Sugerido por PREVERIX' => 'evidence-suggested',
    'Pendiente o en conflicto' => 'evidence-conflict',
    'Validado por el usuario' => 'evidence-user-validated',
    default => 'evidence-neutral',
};
$validityTone = static fn (string $state): string => match ($state) {
    'vigente con evidencia' => 'validity-current',
    'vigencia pendiente' => 'validity-pending',
    'histórico' => 'validity-historic',
    default => 'validity-neutral',
};
$hasOfficialIdentity = $officialClient !== null
    && (int) $officialClient['has_official_source'] === 1
    && $officialClient['estado_evidencia'] === 'Confirmado por el cliente';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>P2 · Directorio | PREVERIX</title>
    <link rel="stylesheet" href="<?= Html::escape($basePath) ?>/assets/app.css">
    <script defer src="<?= Html::escape($basePath) ?>/assets/app.js"></script>
</head>
<body>
<div class="workspace">
    <?php $currentPage = 'p2'; require dirname(__DIR__) . '/partials/sidebar.php'; ?>

    <main class="main-content directory-main">
        <header class="topbar">
            <div class="breadcrumb"><span>PREVERIX</span><span class="crumb-separator">/</span><strong>P2 · Directorio</strong></div>
            <div class="topbar-right"><span class="local-label"><span></span> Entorno local</span></div>
        </header>

        <section class="page-heading directory-heading">
            <div>
                <p class="eyebrow">DIRECTORIO COMERCIAL <span>02</span></p>
                <h1>Directorio</h1>
                <p class="page-intro">Cargos, personas y respaldo registrado, sin inferir titularidad ni autoridad de compra.</p>
            </div>
            <div class="directory-live"><span></span>Datos desde MySQL</div>
        </section>

        <?php if ($error !== null): ?>
            <div class="notice notice-error" role="alert"><span class="notice-icon" aria-hidden="true">!</span><?= Html::escape($error) ?></div>
        <?php endif; ?>

        <?php if ($officialClient !== null): ?>
            <section class="official-context" aria-label="Evidencia institucional del cliente">
                <div class="official-context-mark" aria-hidden="true">O</div>
                <div class="official-context-copy">
                    <span class="context-eyebrow">IDENTIDAD DEL CLIENTE · FUERA DEL LISTADO DE CARGOS Y PERSONAS</span>
                    <strong><?= Html::escape($officialClient['client_name']) ?></strong>
                    <span><?= Html::escape($officialClient['pais']) ?> · Evidencia institucional consultada desde MySQL.</span>
                </div>
                <?php if ($hasOfficialIdentity): ?>
                    <span class="evidence-badge <?= $evidenceTone('Confirmado por el cliente') ?>">Confirmado por el cliente</span>
                <?php else: ?>
                    <span class="evidence-badge evidence-neutral">Sin confirmación oficial registrada</span>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($organizationAssertions !== []): ?>
            <section class="organization-assertions" aria-label="Afirmaciones de la organización">
                <div class="organization-assertions-heading">
                    <div><span class="context-eyebrow">EVIDENCIA DE ORGANIZACIÓN</span><h2>Afirmaciones institucionales</h2></div>
                    <span><?= Html::escape(count($organizationAssertions)) ?> registradas</span>
                </div>
                <?php foreach ($organizationAssertions as $claim): ?>
                    <article class="organization-assertion">
                        <div><span class="relation-caption"><?= Html::escape($claim['atributo']) ?></span><strong><?= Html::escape($claim['valor']) ?></strong></div>
                        <div class="badge-stack"><span class="evidence-badge <?= Html::escape($evidenceTone($claim['estado_evidencia'])) ?>"><?= Html::escape($claim['estado_evidencia']) ?></span><span class="validity-badge <?= Html::escape($validityTone($claim['vigencia'])) ?>"><?= Html::escape($claim['vigencia']) ?></span></div>
                        <span class="directory-source"><?= Html::escape($claim['codigo_demo'] ?? $claim['url_o_documento']) ?> · <?= Html::escape($claim['fecha_dato'] ?? 'Fecha del dato no disponible') ?></span>
                        <small><?= Html::escape($claim['texto_literal']) ?></small>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="directory-metrics" aria-label="Indicadores del directorio">
            <article class="metric-panel">
                <span class="metric-label">Cargos</span>
                <strong><?= Html::escape($counts['cargo']) ?></strong>
                <span class="metric-foot">Registros en MySQL</span>
            </article>
            <article class="metric-panel">
                <span class="metric-label">Personas</span>
                <strong><?= Html::escape($counts['persona']) ?></strong>
                <span class="metric-foot">Personas registradas</span>
            </article>
            <article class="metric-panel metric-panel-results">
                <span class="metric-label">Resultados</span>
                <strong><?= Html::escape($resultCount) ?></strong>
                <span class="metric-foot"><?= $filtersActive ? 'Coincidencias con filtros aplicados' : 'Directorio completo' ?></span>
            </article>
        </section>

        <form class="directory-filters" method="get" action="<?= Html::escape($basePath) ?>/" role="search">
            <input type="hidden" name="page" value="p2">
            <label class="filter-search">
                <span>Buscar</span>
                <input type="search" name="search" maxlength="120" value="<?= Html::escape($filters['search']) ?>" placeholder="Nombre o título">
            </label>
            <label>
                <span>Familia</span>
                <select name="family">
                    <option value="">Todas</option>
                    <?php foreach ($options['families'] as $family): ?>
                        <option value="<?= Html::escape($family) ?>" <?= $filters['family'] === $family ? 'selected' : '' ?>><?= Html::escape($family) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Nivel</span>
                <select name="level">
                    <option value="">Todos</option>
                    <?php foreach ($options['levels'] as $level): ?>
                        <option value="<?= Html::escape($level) ?>" <?= $filters['level'] === $level ? 'selected' : '' ?>><?= Html::escape($level) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Estado de evidencia</span>
                <select name="evidence">
                    <option value="">Todos</option>
                    <?php foreach ($options['evidence_states'] as $state): ?>
                        <option value="<?= Html::escape($state) ?>" <?= $filters['evidence'] === $state ? 'selected' : '' ?>><?= Html::escape($state) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Vigencia</span>
                <select name="validity">
                    <option value="">Todas</option>
                    <?php foreach ($options['validity_states'] as $state): ?>
                        <option value="<?= Html::escape($state) ?>" <?= $filters['validity'] === $state ? 'selected' : '' ?>><?= Html::escape($state) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="filter-actions">
                <button class="filter-submit" type="submit"><span aria-hidden="true">⌕</span> Filtrar</button>
                <a class="filter-clear" href="<?= Html::escape($basePath) ?>/?page=p2">Limpiar filtros</a>
            </div>
        </form>

        <div class="directory-note" role="note">
            <span class="note-mark" aria-hidden="true">i</span>
            <span>Los registros con etiqueta <strong>Simulado</strong> son escenarios sintéticos de prueba, no hechos sobre el cliente. «Sin titular documentado» y «Sin cargo conocido» describen solo lo registrado.</span>
        </div>

        <section class="directory-table-section" aria-labelledby="directory-table-title">
            <div class="table-heading">
                <div><h2 id="directory-table-title">Cargos y personas</h2><p><?= Html::escape($resultCount) ?> registros visibles</p></div>
                <span class="table-total">P2 <b>·</b> Directorio</span>
            </div>
            <div class="table-scroll">
                <table class="directory-table">
                    <thead>
                        <tr>
                            <th scope="col">Registro</th>
                            <th scope="col">Nombre o título</th>
                            <th scope="col">Familia / nivel</th>
                            <th scope="col">Relación</th>
                            <th scope="col">Estado de evidencia</th>
                            <th scope="col">Vigencia</th>
                            <th scope="col">Fuente</th>
                            <th scope="col"><span class="visually-hidden">Acción</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($records as $record): ?>
                        <?php
                        $isCargo = $record['record_type'] === 'cargo';
                        $relationLabel = $isCargo ? 'Titular(es)' : 'Cargo(s)';
                        $emptyRelation = $isCargo ? 'Sin titular documentado' : 'Sin cargo conocido';
                        ?>
                        <tr>
                            <td>
                                <span class="record-type <?= $isCargo ? 'record-type-cargo' : 'record-type-person' ?>"><?= $isCargo ? 'Cargo' : 'Persona' ?></span>
                                <?php if ($record['simulated']): ?><span class="simulation-label">Simulado</span><?php endif; ?>
                            </td>
                            <td class="record-name-cell">
                                <strong><?= Html::escape($record['name']) ?></strong>
                                <?php if (!$isCargo && isset($record['identificador'])): ?><small><?= Html::escape($record['identificador']) ?></small><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record['families'] === [] && $record['levels'] === []): ?>
                                    <span class="muted-value">Sin clasificación</span>
                                <?php else: ?>
                                    <div class="directory-tags">
                                        <?php foreach ($record['families'] as $family): ?><span class="directory-tag"><?= Html::escape($family) ?></span><?php endforeach; ?>
                                        <?php foreach ($record['levels'] as $level): ?><span class="directory-tag directory-tag-level"><?= Html::escape($level) ?></span><?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="relation-caption"><?= Html::escape($relationLabel) ?></span>
                                <?php if ($record['related_records'] === []): ?>
                                    <span class="relation-empty"><?= Html::escape($emptyRelation) ?></span>
                                <?php else: ?>
                                    <div class="relation-list"><?php foreach ($record['related_records'] as $related): ?><span><?= Html::escape($related) ?></span><?php endforeach; ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record['evidence_states'] === []): ?>
                                    <span class="muted-value">Sin afirmaciones asociadas</span>
                                <?php else: ?>
                                    <div class="badge-stack"><?php foreach ($record['evidence_states'] as $state): ?><span class="evidence-badge <?= Html::escape($evidenceTone($state)) ?>"><?= Html::escape($state) ?></span><?php endforeach; ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record['validity_states'] === []): ?>
                                    <span class="muted-value">Sin vigencia registrada</span>
                                <?php else: ?>
                                    <div class="badge-stack"><?php foreach ($record['validity_states'] as $state): ?><span class="validity-badge <?= Html::escape($validityTone($state)) ?>"><?= Html::escape($state) ?></span><?php endforeach; ?></div>
                                <?php endif; ?>
                            </td>
                            <td><div class="directory-source-list"><?php foreach ($record['evidence_sources'] as $source): ?><span><?= Html::escape($source) ?></span><?php endforeach; ?><?php if ($record['evidence_sources'] === []): ?><span class="muted-value">Sin fuente</span><?php endif; ?></div></td>
                            <td><a class="evidence-button" href="<?= Html::escape($basePath) ?>/?page=p3&amp;record_type=<?= Html::escape($record['record_type']) ?>&amp;record_id=<?= Html::escape($record['id']) ?>">Ver evidencia</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($records === []): ?>
                        <tr><td class="empty-results" colspan="8"><strong>No hay coincidencias</strong><span>Prueba otra búsqueda o limpia los filtros.</span></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="page-footer"><span>PREVERIX <b>·</b> Directorio conectado a MySQL</span><span>Los escenarios DEMO se mantienen separados de los hechos documentados.</span></footer>
    </main>
</div>
</body>
</html>