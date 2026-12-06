<?php
declare(strict_types=1);

$value = static fn (string $field, string $fallback = ''): string => Html::escape($old[$field] ?? $fallback);
$isCorrection = $mode === 'correct' && $current !== null;
$recordIsSimulated = $selectedRecord !== null && $selectedRecord['simulated'];
$formAction = $isCorrection
    ? $basePath . '/?page=p4&mode=correct&assertion_id=' . (int) $assertionId
    : $basePath . '/?page=p4&mode=new';
$selectedSourceId = (string) ($old['fuente_id'] ?? ($current['fuente_id'] ?? ''));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>P4 · Registrar o corregir afirmación | PREVERIX</title>
    <link rel="stylesheet" href="<?= Html::escape($basePath) ?>/assets/app.css">
</head>
<body>
<div class="workspace">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>

    <main class="main-content assertion-main">
        <header class="topbar">
            <div class="breadcrumb"><span>PREVERIX</span><span class="crumb-separator">/</span><a href="<?= Html::escape($basePath) ?>/?page=p3">P3 · Detalle con evidencia</a><span class="crumb-separator">/</span><strong>P4 · Afirmación</strong></div>
            <div class="topbar-right"><span class="local-label"><span></span> Entorno local</span></div>
        </header>

        <section class="page-heading assertion-heading">
            <div>
                <p class="eyebrow">REGISTRO DE EVIDENCIA <span>04</span></p>
                <h1><?= $isCorrection ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>
                <p class="page-intro"><?= $isCorrection ? 'La corrección crea una versión nueva y conserva la anterior.' : 'Registra un valor factual con su texto literal y una fuente existente.' ?></p>
            </div>
            <span class="assertion-mode-badge <?= $isCorrection ? 'mode-correction' : 'mode-new' ?>"><?= $isCorrection ? 'Nueva versión' : 'Afirmación nueva' ?></span>
        </section>

        <?php if ($flash !== null): ?><div class="notice notice-success" role="status"><span class="notice-icon" aria-hidden="true">✓</span><?= Html::escape($flash) ?></div><?php endif; ?>
        <?php if ($error !== null): ?><div class="notice notice-error" role="alert"><span class="notice-icon" aria-hidden="true">!</span><?= Html::escape($error) ?></div><?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert"><div class="notice-icon" aria-hidden="true">!</div><div><strong>No se pudo guardar la afirmación.</strong><ul><?php foreach ($errors as $message): ?><li><?= Html::escape($message) ?></li><?php endforeach; ?></ul></div></div>
        <?php endif; ?>

        <?php if ($mode === 'correct' && $current === null): ?>
            <div class="assertion-empty"><strong>Selecciona una afirmación vigente desde P3.</strong><a href="<?= Html::escape($basePath) ?>/?page=p3">Volver a Detalle con evidencia</a></div>
        <?php elseif ($records === [] || $sources === []): ?>
            <div class="notice notice-error" role="alert">No hay cargos/personas o fuentes registrados disponibles en MySQL.</div>
        <?php else: ?>
            <?php if ($isCorrection): ?>
                <section class="correction-context" aria-label="Afirmación que se corregirá">
                    <div class="correction-context-head">
                        <div><span class="context-eyebrow">AFIRMACIÓN ACTUAL · ID <?= Html::escape($current['id']) ?></span><strong><?= Html::escape($current['atributo']) ?></strong></div>
                        <span class="version-badge version-current">Versión <?= Html::escape($current['version']) ?> actual</span>
                    </div>
                    <div class="comparison-grid">
                        <div class="comparison-value comparison-before"><span>Valor anterior · se conservará</span><strong><?= nl2br(Html::escape($current['valor'])) ?></strong></div>
                        <div class="comparison-arrow" aria-hidden="true">→</div>
                        <div class="comparison-value comparison-after"><span>Nuevo valor</span><strong><?= nl2br($value('valor', $current['valor'])) ?></strong></div>
                    </div>
                    <div class="history-warning"><span aria-hidden="true">↳</span>La afirmación anterior permanecerá en el historial como versión histórica. No será sobrescrita.</div>
                </section>
            <?php endif; ?>

            <form class="assertion-form" method="post" action="<?= Html::escape($formAction) ?>" novalidate data-assertion-form data-record-simulated="<?= $recordIsSimulated ? '1' : '0' ?>">
                <input type="hidden" name="csrf_token" value="<?= Html::escape($csrfToken) ?>">
                <input type="hidden" name="mode" value="<?= Html::escape($mode) ?>">
                <?php if ($isCorrection): ?>
                    <input type="hidden" name="assertion_id" value="<?= Html::escape($current['id']) ?>">
                    <input type="hidden" name="expected_version" value="<?= Html::escape($current['version']) ?>">
                <?php endif; ?>

                <section class="assertion-form-section" aria-labelledby="assertion-record-title">
                    <div class="section-heading">
                        <div class="section-number">01</div>
                        <div><h2 id="assertion-record-title"><?= $isCorrection ? 'Registro y atributo' : 'Registro relacionado' ?></h2><p><?= $isCorrection ? 'El sujeto y el atributo se heredan de la versión vigente.' : 'Elige el cargo o persona que respalda este dato.' ?></p></div>
                    </div>
                    <?php if ($isCorrection): ?>
                        <div class="locked-record">
                            <span><?= $current['sujeto_tipo'] === 'cargo' ? 'Cargo' : 'Persona' ?> · <?= Html::escape($current['atributo']) ?></span>
                            <strong><?= Html::escape($selectedRecord['titulo_original'] ?? $selectedRecord['nombre'] ?? '') ?></strong>
                            <?php if ($recordIsSimulated): ?><span class="simulation-label">Simulado<?= $selectedRecord['record_type'] === 'persona' ? ' · ' . Html::escape($selectedRecord['identificador']) : '' ?></span><?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="assertion-form-grid">
                            <label class="field">
                                <span>Cargo o persona <b>*</b></span>
                                <select name="record_selection" data-record-selector required>
                                    <option value="">Seleccionar registro</option>
                                    <?php foreach (['cargo' => 'Cargos', 'persona' => 'Personas'] as $type => $label): ?>
                                        <?php $group = array_filter($records, static fn (array $item): bool => $item['record_type'] === $type); ?>
                                        <?php if ($group !== []): ?>
                                            <optgroup label="<?= Html::escape($label) ?>">
                                                <?php foreach ($group as $item): ?>
                                                    <?php $recordValue = $item['record_type'] . ':' . $item['id']; ?>
                                                    <option value="<?= Html::escape($recordValue) ?>" data-simulated="<?= $item['simulated'] ? '1' : '0' ?>" <?= ($old['record_type'] ?? '') === $item['record_type'] && (int) ($old['record_id'] ?? 0) === $item['id'] ? 'selected' : '' ?>><?= Html::escape($item['display_name']) ?><?= $item['simulated'] ? ' · Simulado' : '' ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="record_type" value="<?= Html::escape($old['record_type'] ?? '') ?>" data-record-type>
                                <input type="hidden" name="record_id" value="<?= Html::escape($old['record_id'] ?? '') ?>" data-record-id>
                                <small>Los registros Demo solo pueden asociarse a fuentes DEMO.</small>
                            </label>
                            <label class="field">
                                <span>Atributo <b>*</b></span>
                                <input type="text" name="atributo" maxlength="128" value="<?= $value('atributo') ?>" required>
                            </label>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="assertion-form-section" aria-labelledby="assertion-content-title">
                    <div class="section-heading">
                        <div class="section-number">02</div>
                        <div><h2 id="assertion-content-title">Contenido y clasificación</h2><p>El estado se guarda tal como se selecciona; no se deriva de la fuente.</p></div>
                    </div>
                    <?php if ($isCorrection): ?><div class="locked-attribute"><span>Atributo</span><strong><?= Html::escape($current['atributo']) ?></strong></div><?php endif; ?>
                    <div class="assertion-form-grid">
                        <label class="field field-wide">
                            <span>Valor <b>*</b></span>
                            <textarea name="valor" rows="3" maxlength="20000" required><?= $value('valor', $current['valor'] ?? '') ?></textarea>
                        </label>
                        <label class="field field-wide">
                            <span>Texto literal de respaldo <b>*</b></span>
                            <textarea name="texto_literal" rows="3" maxlength="20000" required><?= $value('texto_literal', $current['texto_literal'] ?? '') ?></textarea>
                        </label>
                        <label class="field">
                            <span>Estado de evidencia <b>*</b></span>
                            <select name="estado_evidencia" required>
                                <option value="">Seleccionar estado</option>
                                <?php foreach ($evidenceStates as $state): ?><option value="<?= Html::escape($state) ?>" <?= ($old['estado_evidencia'] ?? $current['estado_evidencia'] ?? '') === $state ? 'selected' : '' ?>><?= Html::escape($state) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span>Vigencia <b>*</b></span>
                            <select name="vigencia" required>
                                <option value="">Seleccionar vigencia</option>
                                <?php foreach ($validityStates as $state): ?><option value="<?= Html::escape($state) ?>" <?= ($old['vigencia'] ?? $current['vigencia'] ?? '') === $state ? 'selected' : '' ?>><?= Html::escape($state) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </section>

                <section class="assertion-form-section" aria-labelledby="assertion-source-title">
                    <div class="section-heading">
                        <div class="section-number">03</div>
                        <div><h2 id="assertion-source-title">Fuente obligatoria</h2><p>La fuente se selecciona del catálogo existente en MySQL.</p></div>
                    </div>
                    <label class="field source-required-field">
                        <span>Fuente de respaldo <b>*</b></span>
                        <select name="fuente_id" required>
                            <option value="">Seleccionar fuente</option>
                            <?php foreach ($sources as $source): ?>
                                <option value="<?= Html::escape($source['id']) ?>" data-official="<?= $source['oficial_cliente'] ? '1' : '0' ?>" data-demo="<?= $source['is_demo'] ? '1' : '0' ?>" <?= $selectedSourceId === (string) $source['id'] ? 'selected' : '' ?>><?= Html::escape('Fuente ' . $source['id'] . ' · ' . ($source['is_demo'] ? 'DEMO / Simulada' : ($source['oficial_cliente'] ? 'Oficial del cliente' : 'No oficial')) . ' · ' . $source['url_o_documento']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="source-safety-note" role="note"><span aria-hidden="true">i</span><span>Las afirmaciones de registros Simulados requieren fuente DEMO. Un registro real requiere fuente oficial. El estado de evidencia se selecciona de forma independiente.</span></div>
                </section>

                <footer class="assertion-form-actions">
                    <a class="back-directory" href="<?= Html::escape($basePath) ?>/?page=p3<?= $isCorrection ? '&amp;record_type=' . Html::escape($current['sujeto_tipo']) . '&amp;record_id=' . Html::escape($current['sujeto_id']) : '' ?>">Cancelar</a>
                    <button class="save-button" type="submit"><span aria-hidden="true">↗</span><?= $isCorrection ? 'Guardar nueva versión' : 'Registrar afirmación' ?></button>
                </footer>
            </form>
        <?php endif; ?>

        <footer class="page-footer"><span>PREVERIX <b>·</b> Persistencia con MySQL</span><span>Las correcciones conservan las versiones anteriores.</span></footer>
    </main>
</div>
<script defer src="<?= Html::escape($basePath) ?>/assets/p4.js"></script>
</body>
</html>