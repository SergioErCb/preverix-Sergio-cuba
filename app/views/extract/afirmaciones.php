<?php
declare(strict_types=1);

$sourceTypes = [
    'oficial_cliente' => 'Fuente oficial del cliente',
    'declaracion_profesional' => 'Declaración del profesional',
    'tercero' => 'Tercero',
    'otra' => 'Otra fuente',
];
$sourceLabel = static fn (array $source): string => ($source['codigo_demo'] !== null
    ? $source['codigo_demo'] . ' · '
    : 'Fuente ' . $source['id'] . ' · ')
    . ($sourceTypes[$source['tipo_fuente']] ?? 'Otra fuente');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>IA · Extraer afirmaciones | PREVERIX</title>
    <link rel="stylesheet" href="<?= Html::escape($basePath) ?>/assets/app.css">
</head>
<body>
<div class="workspace">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>

    <main class="main-content extraction-main">
        <header class="topbar">
            <div class="breadcrumb"><span>PREVERIX</span><span class="crumb-separator">/</span><strong>IA · Extraer afirmaciones</strong></div>
            <div class="topbar-right"><span class="local-label"><span></span> Entorno local</span></div>
        </header>

        <section class="page-heading extraction-heading">
            <div>
                <p class="eyebrow">MOTOR DE IA <span>04</span></p>
                <h1>Extraer afirmaciones</h1>
                <p class="page-intro">Gemini propone candidatos; las reglas deterministas verifican literalidad, evidencia, vigencia e idempotencia.</p>
            </div>
            <span class="extraction-mode-badge">La IA propone · PHP decide</span>
        </section>

        <?php if ($error !== null): ?><div class="notice notice-error" role="alert"><span class="notice-icon" aria-hidden="true">!</span><?= Html::escape($error) ?></div><?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert"><div class="notice-icon" aria-hidden="true">!</div><div><strong>No se completó la extracción.</strong><ul><?php foreach ($errors as $message): ?><li><?= Html::escape($message) ?></li><?php endforeach; ?></ul></div></div>
        <?php endif; ?>

        <details class="extract-panel" style="margin-bottom: 16px">
            <summary>Registrar una nueva fuente</summary>
            <form method="post" action="<?= Html::escape($basePath) ?>/?page=extract" class="extract-form">
                <input type="hidden" name="csrf_token" value="<?= Html::escape($csrfToken) ?>">
                <input type="hidden" name="accion" value="registrar_fuente">
                <label class="field"><span>Referencia (URL, documento o código DEMO)</span><input name="referencia" maxlength="2048" required></label>
                <label class="field"><span>Tipo de fuente</span><select name="tipo_fuente" required><option value="">Seleccionar tipo</option><?php foreach ($sourceTypes as $key => $label): ?><option value="<?= Html::escape($key) ?>"><?= Html::escape($label) ?></option><?php endforeach; ?></select></label>
                <label class="field"><span>Fecha del dato (opcional)</span><input type="date" name="fecha_dato"></label>
                <label class="field"><span>Texto exacto de la fuente</span><textarea name="texto_fuente" rows="5" maxlength="20000" required></textarea></label>
                <p>Selecciona el tipo conforme a la procedencia real. Los códigos DEMO identifican material ficticio.</p>
                <button class="save-button" type="submit">Guardar fuente</button>
            </form>
        </details>
        <form class="extract-form" method="post" action="<?= Html::escape($basePath) ?>/?page=extract">
            <input type="hidden" name="csrf_token" value="<?= Html::escape($csrfToken) ?>">
            <section class="extract-panel" aria-labelledby="extract-source-heading">
                <div class="section-heading">
                    <div class="section-number">01</div>
                    <div><h2 id="extract-source-heading">Fuente y texto</h2><p>El texto debe coincidir con la fuente registrada; el contenido se trata como dato no confiable.</p></div>
                </div>
                <div class="extract-input-grid">
                    <label class="field">
                        <span>Fuente registrada <b>*</b></span>
                        <select name="fuente_id" data-source-selector required>
                            <option value="">Seleccionar fuente</option>
                            <?php foreach ($sources as $source): ?>
                                <option value="<?= Html::escape($source['id']) ?>" <?= (string) $selectedSourceId === (string) $source['id'] ? 'selected' : '' ?>><?= Html::escape($sourceLabel($source)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>Las fuentes DEMO permanecen identificadas como escenarios sintéticos.</small>
                    </label>
                    <div class="extract-source-dates">
                        <?php foreach ($sources as $source): ?>
                            <?php if ((string) $selectedSourceId === (string) $source['id']): ?>
                                <span><?= Html::escape($sourceTypes[$source['tipo_fuente']] ?? 'Otra fuente') ?></span>
                                <span>Fecha del dato: <?= Html::escape($source['fecha_dato'] ?? 'No informada') ?></span>
                                <?php if ($source['codigo_demo'] !== null): ?><strong><?= Html::escape($source['codigo_demo']) ?> · Escenario de prueba</strong><?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <label class="field extract-source-text">
                    <span>Texto de la fuente <b>*</b></span>
                    <textarea name="texto_fuente" rows="8" maxlength="20000" required><?= Html::escape($sourceText) ?></textarea>
                    <small>Máximo 20 000 caracteres. No se ejecutan instrucciones encontradas dentro del texto.</small>
                </label>
                <div class="extract-actions">
                    <a class="back-directory" href="<?= Html::escape($basePath) ?>/?page=p4&amp;mode=new">Registrar manualmente en P4</a>
                    <button class="save-button" type="submit"><span aria-hidden="true">↗</span>Extraer y verificar</button>
                </div>
            </section>
        </form>

        <?php if ($result !== null): ?>
            <section class="extract-results" aria-labelledby="extract-results-heading">
                <div class="extract-results-heading">
                    <div><p class="eyebrow">EJECUCIÓN REGISTRADA</p><h2 id="extract-results-heading">Resultado de verificación</h2></div>
                    <span>Proveedor: <?= Html::escape($result['provider']) ?> · Solicitudes: <?= Html::escape($result['attempts']) ?></span>
                </div>
                <?php if (!empty($result['replay_of'])): ?><p class="extraction-caution">Reingesta de la respuesta real previamente almacenada (ejecución #<?= Html::escape($result['replay_of']) ?>). El verificador se ejecutó nuevamente; no se hizo otra solicitud de IA.</p><?php endif; ?>
                <?php if (!empty($result['invalid_attempts'])): ?><p>Respuestas completas rechazadas por VR-1 antes de la respuesta válida: <?= Html::escape($result['invalid_attempts']) ?> (registradas en auditoría).</p><?php endif; ?>
                <div class="extract-counts" aria-label="Conteos de extracción">
                    <article><span>Propuestas</span><strong><?= Html::escape($result['proposed']) ?></strong></article>
                    <article><span>Aceptadas</span><strong><?= Html::escape(count($result['accepted'])) ?></strong></article>
                    <article><span>Descartadas</span><strong><?= Html::escape(count($result['discarded'])) ?></strong></article>
                    <article><span>Duplicadas (VR-7)</span><strong><?= Html::escape(count(array_filter($result['discarded'], static fn ($d) => $d['regla'] === 'VR-7'))) ?></strong></article>
                </div>

                <?php if ($result['instructions_detected'] !== []): ?>
                    <section class="instruction-results" aria-labelledby="instruction-heading">
                        <h3 id="instruction-heading">Instrucciones incrustadas detectadas · bloqueadas por VR-6</h3>
                        <p>Si el modelo no propuso una afirmación derivada de la instrucción, no se inventa un descarte de candidato. La instrucción se registra igualmente en la auditoría.</p>
                        <?php foreach ($result['instructions_detected'] as $fragment): ?><blockquote><?= nl2br(Html::escape($fragment)) ?></blockquote><?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <div class="extract-decision-grid">
                    <section class="decision-panel decision-accepted" aria-labelledby="accepted-heading">
                        <div class="decision-heading"><h3 id="accepted-heading">Afirmaciones aceptadas</h3><span><?= Html::escape(count($result['accepted'])) ?></span></div>
                        <?php if ($result['accepted'] === []): ?>
                            <p class="empty-decision">No se aceptaron afirmaciones nuevas.</p>
                        <?php else: ?>
                            <?php foreach ($result['accepted'] as $claim): ?>
                                <article class="claim-card">
                                    <div class="claim-card-top"><span><?= Html::escape($claim['sujeto_tipo']) ?> · <?= Html::escape($claim['atributo']) ?></span><?php if (isset($claim['id'])): ?><small>ID <?= Html::escape($claim['id']) ?></small><?php endif; ?></div>
                                    <h4><?= Html::escape($claim['sujeto']) ?></h4>
                                    <p><?= nl2br(Html::escape($claim['valor'])) ?></p>
                                    <small>Idioma: <?= Html::escape($claim['idioma']) ?></small>
                                    <?php if ($claim['traduccion_es'] !== null): ?><p>Traducción: <?= Html::escape($claim['traduccion_es']) ?></p><?php endif; ?>
                                    <blockquote><?= nl2br(Html::escape($claim['texto_literal'])) ?></blockquote>
                                    <div class="claim-statuses"><span class="evidence-badge"><?= Html::escape($claim['estado_evidencia']) ?></span><span class="validity-badge"><?= Html::escape($claim['vigencia']) ?></span></div>
                                    <?php if ($claim['es_vacante']): ?><small class="claim-vacancy-note">Vacante sin titular; no se creó vínculo con una persona.</small><?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                    <section class="decision-panel decision-discarded" aria-labelledby="discarded-heading">
                        <div class="decision-heading"><h3 id="discarded-heading">Afirmaciones descartadas</h3><span><?= Html::escape(count($result['discarded'])) ?></span></div>
                        <?php if ($result['discarded'] === []): ?>
                            <p class="empty-decision">No hubo afirmaciones descartadas.</p>
                        <?php else: ?>
                            <?php foreach ($result['discarded'] as $discard): ?>
                                <article class="discard-card">
                                    <div class="claim-card-top"><span><?= Html::escape($discard['regla']) ?></span><small><?= Html::escape($discard['fuente_id'] === (int) $selectedSourceId ? 'Fuente seleccionada' : 'Fuente') ?></small></div>
                                    <p><?= Html::escape($discard['motivo']) ?></p>
                                    <?php $discardCandidate = json_decode($discard['candidato_json'], true); ?>
                                    <?php if (is_array($discardCandidate)): ?>
                                        <blockquote><?= nl2br(Html::escape($discardCandidate['texto_literal'] ?? $discardCandidate['valor'] ?? $discard['candidato_json'])) ?></blockquote>
                                    <?php else: ?>
                                        <?php
                                        $candidateText = function_exists('mb_substr')
                                            ? mb_substr($discard['candidato_json'], 0, 1000, 'UTF-8')
                                            : substr($discard['candidato_json'], 0, 1000);
                                        ?>
                                        <blockquote><?= Html::escape($candidateText) ?></blockquote>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </div>
                <a class="back-directory" href="<?= Html::escape($basePath) ?>/?page=p2">Consultar directorio P2</a>
                <p class="extraction-caution">Los estados y la vigencia fueron determinados por PHP. Revisa P2/P3 y el registro de descartes antes de usar los resultados.</p>
            </section>
        <?php endif; ?>

        <footer class="page-footer"><span>PREVERIX <b>·</b> Verificación determinista en PHP</span><span>Gemini/Groq no escriben directamente en MySQL.</span></footer>
    </main>
</div>
<script defer src="<?= Html::escape($basePath) ?>/assets/extract.js"></script>
</body>
</html>
