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
$formatDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return 'Fecha del dato no disponible';
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date === false ? $value : $date->format('d/m/Y');
};
$affirmationsByKey = [];
foreach ($affirmations as $affirmation) {
    $affirmationsByKey[$affirmation['clave_logica']][] = $affirmation;
}
$historicalCount = count(array_filter($affirmations, static fn (array $item): bool => $item['es_historico']));
$hasSuggested = count(array_filter(
    $affirmations,
    static fn (array $item): bool => $item['estado_evidencia'] === 'Sugerido por PREVERIX'
)) > 0;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>P3 · Detalle con evidencia | PREVERIX</title>
    <link rel="stylesheet" href="<?= Html::escape($basePath) ?>/assets/app.css">
</head>
<body>
<div class="workspace">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>

    <main class="main-content detail-main">
        <header class="topbar">
            <div class="breadcrumb"><span>PREVERIX</span><span class="crumb-separator">/</span><a href="<?= Html::escape($basePath) ?>/?page=p2">P2 · Directorio</a><span class="crumb-separator">/</span><strong>P3 · Detalle con evidencia</strong></div>
            <div class="topbar-right"><span class="local-label"><span></span> Entorno local</span></div>
        </header>

        <section class="page-heading detail-heading">
            <div>
                <p class="eyebrow">REGISTRO Y TRAZABILIDAD <span>03</span></p>
                <h1>Detalle con evidencia</h1>
                <p class="page-intro">Afirmaciones, fuentes y versiones vinculadas al registro seleccionado.</p>
            </div>
            <?php if ($record !== null): ?>
                <span class="detail-type-badge <?= $recordType === 'cargo' ? 'record-type-cargo' : 'record-type-person' ?>"><?= $recordType === 'cargo' ? 'Cargo' : 'Persona' ?></span>
            <?php endif; ?>
        </section>

        <?php if ($flash !== null): ?>
            <div class="notice notice-success" role="status"><span class="notice-icon" aria-hidden="true">✓</span><?= Html::escape($flash) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="notice notice-error" role="alert"><span class="notice-icon" aria-hidden="true">!</span><?= Html::escape($error) ?></div>
        <?php endif; ?>

        <section class="detail-selector" aria-labelledby="selector-title">
            <div class="detail-selector-heading">
                <div><h2 id="selector-title"><?= $record === null ? 'Seleccionar registro' : 'Abrir otro registro' ?></h2><p>Elige cualquier cargo o persona registrada en MySQL.</p></div>
                <a class="back-directory" href="<?= Html::escape($basePath) ?>/?page=p2">← Volver al directorio</a>
            </div>
            <form class="detail-select-form" method="get" action="<?= Html::escape($basePath) ?>/">
                <input type="hidden" name="page" value="p3">
                <label class="field">
                    <span>Cargo o persona</span>
                    <select name="record" required>
                        <option value="">Selecciona un registro</option>
                        <?php foreach (['cargo' => 'Cargos', 'persona' => 'Personas'] as $type => $label): ?>
                            <?php $group = array_filter($selectableRecords, static fn (array $item): bool => $item['record_type'] === $type); ?>
                            <?php if ($group !== []): ?>
                                <optgroup label="<?= Html::escape($label) ?>">
                                    <?php foreach ($group as $item): ?>
                                        <?php $key = $item['record_type'] . ':' . $item['id']; ?>
                                        <option value="<?= Html::escape($key) ?>" <?= $selectionKey === $key ? 'selected' : '' ?>><?= Html::escape($item['display_name']) ?><?= $item['simulated'] ? ' · Simulado' : '' ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="filter-submit" type="submit">Ver detalle</button>
            </form>
        </section>

        <?php if ($record !== null): ?>
            <?php
            $isCargo = $recordType === 'cargo';
            $displayName = $isCargo ? $record['titulo_original'] : $record['nombre'];
            ?>
            <section class="detail-record-card" aria-labelledby="record-title">
                <div class="detail-card-heading">
                    <div class="detail-record-mark <?= $isCargo ? 'record-type-cargo' : 'record-type-person' ?>" aria-hidden="true"><?= $isCargo ? 'C' : 'P' ?></div>
                    <div class="detail-record-title">
                        <span class="detail-kicker">REGISTRO <?= $isCargo ? 'DE CARGO' : 'DE PERSONA' ?></span>
                        <h2 id="record-title"><?= Html::escape($displayName) ?></h2>
                        <?php if ($record['simulated']): ?><span class="simulation-label">Simulado<?= !$isCargo ? ' · ' . Html::escape($record['identificador']) : '' ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="detail-fields-grid">
                    <?php if ($isCargo): ?>
                        <div class="detail-field"><span>Título original</span><strong><?= Html::escape($record['titulo_original']) ?></strong></div>
                        <div class="detail-field"><span>Idioma original</span><strong><?= Html::escape($record['idioma']) ?></strong></div>
                        <div class="detail-field"><span>Traducción</span><strong><?= $record['traduccion'] !== null && $record['traduccion'] !== '' ? Html::escape($record['traduccion']) : 'Traducción no registrada' ?></strong></div>
                        <div class="detail-field"><span>Familia</span><strong><?= $record['familia'] !== null ? Html::escape($record['familia']) : 'Sin familia registrada' ?></strong></div>
                        <div class="detail-field"><span>Nivel</span><strong><?= $record['nivel'] !== null ? Html::escape($record['nivel']) : 'Sin nivel registrado' ?></strong></div>
                        <div class="detail-field"><span>Titularidad</span><strong><?= $record['related_records'] !== [] ? Html::escape(implode(', ', $record['related_records'])) : 'Sin titular documentado' ?></strong></div>
                    <?php else: ?>
                        <div class="detail-field"><span>Nombre</span><strong><?= Html::escape($record['nombre']) ?></strong></div>
                        <div class="detail-field"><span>Identificador</span><strong><?= Html::escape($record['identificador']) ?></strong></div>
                        <div class="detail-field"><span>Cargo(s) vinculado(s)</span><strong><?= $record['related_records'] !== [] ? Html::escape(implode(', ', $record['related_records'])) : 'Sin cargo conocido' ?></strong></div>
                        <div class="detail-field detail-person-source"><span>Fuente oficial de persona</span>
                            <?php if ($record['fuente_oficial_id'] !== null): ?>
                                <strong>Fuente ID <?= Html::escape($record['fuente_oficial_id']) ?><?= $record['person_source_official'] ? ' · Oficial' : '' ?></strong>
                                <?php $personSourceUrl = ExternalUrl::validate($record['person_source_url']); ?>
                                <?php if ($personSourceUrl !== null): ?>
                                    <a href="<?= Html::escape($personSourceUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir fuente externa ↗</a>
                                <?php else: ?>
                                    <strong><?= Html::escape($record['person_source_url'] ?? 'Referencia no registrada') ?></strong>
                                <?php endif; ?>
                                <small><?= Html::escape($record['person_source_section'] ?? 'Sección no registrada') ?> · <?= Html::escape($formatDate($record['person_source_data_at'])) ?> · Consultada <?= Html::escape($formatDate($record['person_source_consulted_at'])) ?></small>
                            <?php else: ?>
                                <strong>No registrada</strong>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($hasSuggested): ?>
                <div class="directory-note detail-inference-note" role="note">
                    <span class="note-mark" aria-hidden="true">i</span>
                    <span>Este registro contiene afirmaciones <strong>Sugerido por PREVERIX</strong>. Son sugerencias y no hechos confirmados; revisa su fuente y vigencia por separado.</span>
                </div>
            <?php endif; ?>

            <section class="detail-section" aria-labelledby="affirmations-title">
                <div class="detail-section-heading"><div><h2 id="affirmations-title">Afirmaciones y fuentes</h2><p><?= Html::escape(count($affirmations)) ?> afirmaciones asociadas al registro</p></div></div>
                <?php if ($affirmations !== []): ?>
                    <div class="assertion-list">
                        <?php foreach ($affirmations as $affirmation): ?>
                            <article class="assertion-card">
                                <header class="assertion-card-heading">
                                    <div><span class="assertion-attribute-label">ATRIBUTO</span><h3><?= Html::escape($affirmation['atributo']) ?></h3></div>
                                    <span class="version-badge <?= $affirmation['es_historico'] ? 'version-historical' : 'version-current' ?>"><?= $affirmation['es_historico'] ? 'Histórica' : 'Actual' ?> · v<?= Html::escape($affirmation['version']) ?></span>
                                </header>
                                <dl class="assertion-values">
                                    <div><dt>Valor</dt><dd><?= nl2br(Html::escape($affirmation['valor'])) ?></dd></div>
                                    <?php if (!empty($affirmation['idioma_extraido'])): ?>
                                        <div><dt>Idioma original</dt><dd><?= Html::escape($affirmation['idioma_extraido']) ?></dd></div>
                                        <?php if ($affirmation['traduccion_es'] !== null): ?><div><dt>Traducción al español</dt><dd><?= Html::escape($affirmation['traduccion_es']) ?></dd></div><?php endif; ?>
                                    <?php endif; ?>
                                    <div><dt>Texto literal</dt><dd><?= nl2br(Html::escape($affirmation['texto_literal'])) ?></dd></div>
                                </dl>
                                <div class="assertion-state-row">
                                    <div><span>Estado de evidencia</span><strong class="evidence-badge <?= Html::escape($evidenceTone($affirmation['estado_evidencia'])) ?>"><?= Html::escape($affirmation['estado_evidencia']) ?></strong></div>
                                    <div><span>Vigencia</span><strong class="validity-badge <?= Html::escape($validityTone($affirmation['vigencia'])) ?>"><?= Html::escape($affirmation['vigencia']) ?></strong></div>
                                    <div><span>Versión</span><strong><?= Html::escape($affirmation['version']) ?><?= $affirmation['version_previa_id'] !== null ? ' · previa ID ' . Html::escape($affirmation['version_previa_id']) : ' · inicial' ?></strong></div>
                                </div>
                                <?php if (!$affirmation['es_historico']): ?>
                                    <a class="correction-link" href="<?= Html::escape($basePath) ?>/?page=p4&amp;mode=correct&amp;assertion_id=<?= Html::escape($affirmation['id']) ?>">Corregir afirmación</a>
                                <?php else: ?>
                                    <span class="historical-lock-note">La versión histórica se conserva; corrige la versión actual.</span>
                                <?php endif; ?>

                                <div class="source-card">
                                    <div class="source-card-heading">
                                        <div><span class="source-kicker">FUENTE PRINCIPAL · ID <?= Html::escape($affirmation['fuente_id']) ?></span><strong><?= Html::escape($affirmation['autor'] ?? 'Autor no registrado') ?></strong></div>
                                        <span class="source-kind <?= $affirmation['oficial_cliente'] ? 'source-official' : 'source-synthetic' ?>"><?= $affirmation['oficial_cliente'] ? 'Fuente oficial' : (str_starts_with($affirmation['url_o_documento'], 'DEMO-') ? 'Fuente simulada' : 'Fuente no oficial') ?></span>
                                    </div>
                                    <div class="source-detail-grid">
                                        <div><span>Referencia</span>
                                            <?php $sourceUrl = ExternalUrl::validate($affirmation['url_o_documento']); ?>
                                            <?php if ($sourceUrl !== null): ?>
                                                <a href="<?= Html::escape($sourceUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir fuente externa ↗</a>
                                            <?php else: ?>
                                                <strong><?= Html::escape($affirmation['url_o_documento']) ?></strong>
                                            <?php endif; ?>
                                        </div>
                                        <div><span>Sección</span><strong><?= Html::escape($affirmation['seccion'] ?? 'No registrada') ?></strong></div>
                                        <div><span>Fecha del dato</span><strong><?= Html::escape($formatDate($affirmation['fecha_dato'])) ?></strong></div>
                                        <div><span>Fecha de consulta</span><strong><?= Html::escape($formatDate($affirmation['fecha_consulta'])) ?></strong></div>
                                    </div>
                                    <?php if ($affirmation['texto_fuente'] !== null && $affirmation['texto_fuente'] !== ''): ?>
                                        <details class="source-excerpt"><summary>Texto fuente registrado</summary><p><?= nl2br(Html::escape($affirmation['texto_fuente'])) ?></p></details>
                                    <?php endif; ?>

                                    <?php if (!empty($sourcesByAffirmation[$affirmation['id']])): ?>
                                        <div class="supplementary-sources"><span>Fuentes complementarias</span>
                                            <?php foreach ($sourcesByAffirmation[$affirmation['id']] as $source): ?>
                                                <?php $supplementaryUrl = ExternalUrl::validate($source['url_o_documento']); ?>
                                                <div class="supplementary-source">
                                                    <strong>Fuente ID <?= Html::escape($source['fuente_id']) ?><?= $source['oficial_cliente'] ? ' · Oficial' : ' · Complementaria' ?></strong>
                                                    <?php if ($supplementaryUrl !== null): ?><a href="<?= Html::escape($supplementaryUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir fuente ↗</a><?php else: ?><span><?= Html::escape($source['url_o_documento']) ?></span><?php endif; ?>
                                                    <span>Fecha del dato: <?= Html::escape($formatDate($source['fecha_dato'])) ?></span>
                                                    <span>Consultada: <?= Html::escape($formatDate($source['fecha_consulta'])) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="detail-empty-state"><strong>Sin afirmaciones registradas</strong><span>Este registro no tiene afirmaciones asociadas en MySQL.</span></div>
                <?php endif; ?>
            </section>

            <section class="detail-section version-history" aria-labelledby="history-title">
                <div class="detail-section-heading"><div><h2 id="history-title">Historial de versiones</h2><p><?= Html::escape($historicalCount) ?> versiones históricas; las actuales se mantienen separadas.</p></div></div>
                <?php if (count($affirmationsByKey) > 0): ?>
                    <div class="history-groups">
                        <?php foreach ($affirmationsByKey as $logicalKey => $versions): ?>
                            <article class="history-group">
                                <h3><?= Html::escape($logicalKey) ?></h3>
                                <ol class="history-timeline">
                                    <?php foreach ($versions as $version): ?>
                                        <li class="<?= $version['es_historico'] ? 'is-historical' : 'is-current' ?>">
                                            <span class="timeline-marker" aria-hidden="true"></span>
                                            <div class="timeline-entry">
                                                <div class="timeline-heading"><strong>Versión <?= Html::escape($version['version']) ?></strong><span class="version-badge <?= $version['es_historico'] ? 'version-historical' : 'version-current' ?>"><?= $version['es_historico'] ? 'Histórica' : 'Actual' ?></span></div>
                                                <span class="timeline-attribute"><?= Html::escape($version['atributo']) ?></span>
                                                <p><?= nl2br(Html::escape($version['valor'])) ?></p>
                                                <small>Estado: <?= Html::escape($version['estado_evidencia']) ?> · Vigencia: <?= Html::escape($version['vigencia']) ?></small>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="detail-empty-state"><strong>Sin historial registrado</strong><span>No hay afirmaciones ni versiones anteriores para este registro.</span></div>
                <?php endif; ?>
            </section>
        <?php elseif ($error === null): ?>
            <div class="detail-empty-state detail-select-hint"><strong>Selecciona un registro para consultar su evidencia</strong><span>Puedes elegirlo aquí o abrir P3 desde el botón «Ver evidencia» del directorio.</span></div>
        <?php endif; ?>

        <footer class="page-footer"><span>PREVERIX <b>·</b> Detalle conectado a MySQL</span><span>Los estados se muestran tal como están registrados en cada afirmación.</span></footer>
    </main>
</div>
</body>
</html>