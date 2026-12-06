<?php
declare(strict_types=1);

$value = static fn (string $field, string $fallback = ''): string => Html::escape($expediente[$field] ?? $fallback);
$selectedOrganization = (string) ($expediente['organizacion_id'] ?? '');
$rfqValidated = (int) ($expediente['rfq_validada'] ?? 0) === 1;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title>P1 · Ficha de expediente | PREVERIX</title>
    <link rel="stylesheet" href="<?= Html::escape($basePath) ?>/assets/app.css">
    <script defer src="<?= Html::escape($basePath) ?>/assets/app.js"></script>
</head>
<body>
<div class="workspace">
    <?php $currentPage = 'p1'; require dirname(__DIR__) . '/partials/sidebar.php'; ?>

    <main class="main-content">
        <header class="topbar">
            <div class="breadcrumb"><span>PREVERIX</span><span class="crumb-separator">/</span><strong>P1 · Ficha de expediente</strong></div>
            <div class="topbar-right"><span class="local-label"><span></span> Entorno local</span></div>
        </header>

        <section class="page-heading">
            <div>
                <p class="eyebrow">EXPEDIENTE COMERCIAL <span>01</span></p>
                <h1>Ficha de expediente</h1>
                <p class="page-intro">Datos del caso y objetivo de ingreso, consultados desde la base PREVERIX.</p>
            </div>
            <div class="record-status <?= $expediente === null ? 'status-draft' : 'status-saved' ?>">
                <span class="status-pulse" aria-hidden="true"></span>
                <span><?= $expediente === null ? 'Sin guardar' : 'Expediente activo' ?></span>
            </div>
        </section>

        <?php if ($flash !== null): ?>
            <div class="notice notice-success" role="status"><span class="notice-icon" aria-hidden="true">✓</span><?= Html::escape($flash) ?></div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert">
                <div class="notice-icon" aria-hidden="true">!</div>
                <div><strong>No se pudo guardar la ficha.</strong><ul><?php foreach ($errors as $error): ?><li><?= Html::escape($error) ?></li><?php endforeach; ?></ul></div>
            </div>
        <?php endif; ?>

        <?php if ($organizations === []): ?>
            <div class="notice notice-error" role="alert">No hay organizaciones registradas en MySQL. Registra el cliente en la base de evidencias antes de crear el expediente.</div>
        <?php else: ?>
            <form class="expediente-form" method="post" action="<?= Html::escape($basePath) ?>/" novalidate data-expediente-form>
                <input type="hidden" name="csrf_token" value="<?= Html::escape($csrfToken) ?>">

                <section class="form-section" aria-labelledby="section-client-title">
                    <div class="section-heading">
                        <div class="section-number">01</div>
                        <div><h2 id="section-client-title">Cliente y alcance</h2><p>Entidad del expediente y contexto comercial.</p></div>
                    </div>
                    <div class="form-grid form-grid-two">
                        <label class="field">
                            <span>Cliente <b>*</b></span>
                            <select name="organizacion_id" required data-client-select>
                                <option value="">Seleccionar cliente</option>
                                <?php foreach ($organizations as $organization): ?>
                                    <option value="<?= Html::escape($organization['id']) ?>" data-country="<?= Html::escape($organization['pais']) ?>" <?= (string) $organization['id'] === $selectedOrganization ? 'selected' : '' ?>><?= Html::escape($organization['razon_social']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>La lista procede de ORGANIZACION.</small>
                        </label>
                        <label class="field">
                            <span>País <b>*</b></span>
                            <input type="text" name="pais" maxlength="100" value="<?= $value('pais') ?>" required autocomplete="country-name" data-country-field>
                        </label>
                        <label class="field">
                            <span>Sector <b>*</b></span>
                            <input type="text" name="sector" maxlength="255" value="<?= $value('sector') ?>" required>
                        </label>
                        <label class="field">
                            <span>Oferta <b>*</b></span>
                            <input type="text" name="oferta" maxlength="255" value="<?= $value('oferta') ?>" required>
                        </label>
                        <label class="field field-wide">
                            <span>Relación actual <b>*</b></span>
                            <input type="text" name="relacion_actual" maxlength="255" value="<?= $value('relacion_actual') ?>" required>
                        </label>
                        <label class="field field-wide">
                            <span>Áreas de interés <b>*</b></span>
                            <textarea name="areas_interes" rows="2" required><?= $value('areas_interes') ?></textarea>
                        </label>
                    </div>
                </section>

                <section class="form-section" aria-labelledby="section-objective-title">
                    <div class="section-heading">
                        <div class="section-number">02</div>
                        <div><h2 id="section-objective-title">Ruta y objetivo</h2><p>Meta principal y parámetros de la investigación.</p></div>
                    </div>
                    <div class="form-grid form-grid-two">
                        <label class="field">
                            <span>Ruta <b>*</b></span>
                            <input type="text" name="ruta" maxlength="64" value="<?= $value('ruta') ?>" required>
                        </label>
                        <label class="field">
                            <span>Idiomas <b>*</b></span>
                            <input type="text" name="idiomas" maxlength="128" value="<?= $value('idiomas') ?>" required>
                        </label>
                        <label class="field field-wide">
                            <span>Objetivo <b>*</b></span>
                            <textarea name="objetivo" rows="3" required><?= $value('objetivo') ?></textarea>
                        </label>
                        <label class="field">
                            <span>Profundidad <b>*</b></span>
                            <input type="text" name="profundidad" maxlength="64" value="<?= $value('profundidad') ?>" required>
                        </label>
                        <label class="field">
                            <span>Modo <b>*</b></span>
                            <input type="text" name="modo" maxlength="64" value="<?= $value('modo') ?>" required>
                        </label>
                        <label class="field">
                            <span>Formato <b>*</b></span>
                            <input type="text" name="formato" maxlength="64" value="<?= $value('formato') ?>" required>
                        </label>
                    </div>
                </section>

                <section class="milestone-strip" aria-label="Estado de la meta R01">
                    <div class="milestone-mark" aria-hidden="true">R1</div>
                    <div class="milestone-copy"><strong>Primera RFQ por vía oficial</strong><span><?= $rfqValidated ? 'Constancia registrada y validada.' : 'Pendiente · requiere fecha, constancia oficial y validación del usuario.' ?></span></div>
                    <span class="milestone-state <?= $rfqValidated ? 'milestone-complete' : '' ?>"><?= $rfqValidated ? 'Validada' : 'Pendiente' ?></span>
                </section>

                <footer class="form-actions">
                    <span class="required-note"><b>*</b> Campos obligatorios</span>
                    <span class="form-dirty" data-dirty-indicator aria-live="polite"></span>
                    <button class="save-button" type="submit"><span aria-hidden="true">↗</span><?= $expediente === null ? 'Crear expediente' : 'Guardar cambios' ?></button>
                </footer>
            </form>
        <?php endif; ?>

        <footer class="page-footer"><span>PREVERIX <b>·</b> Expediente conectado a MySQL</span><span>Los cambios se guardan al confirmar el formulario.</span></footer>
    </main>
</div>
</body>
</html>