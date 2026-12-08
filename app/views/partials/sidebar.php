<?php
declare(strict_types=1);

$navigationItems = [
    ['page' => 'p1', 'index' => 'P1', 'label' => 'Ficha de expediente', 'url' => $basePath . '/'],
    ['page' => 'p2', 'index' => 'P2', 'label' => 'Directorio', 'url' => $basePath . '/?page=p2'],
    ['page' => 'p3', 'index' => 'P3', 'label' => 'Detalle con evidencia', 'url' => $basePath . '/?page=p3'],
    ['page' => 'p4', 'index' => 'P4', 'label' => 'Registrar o corregir afirmación', 'url' => $basePath . '/?page=p4&mode=new'],
    ['page' => 'extract', 'index' => 'IA', 'label' => 'Extraer afirmaciones', 'url' => $basePath . '/?page=extract'],
];
?>
<aside class="sidebar" aria-label="Navegación principal">
    <a class="brand" href="<?= Html::escape($basePath) ?>/" aria-label="PREVERIX, pantalla P1">
        <span class="brand-mark" aria-hidden="true">P</span>
        <span class="brand-name">PREVERIX<span>INTELIGENCIA COMERCIAL</span></span>
    </a>

    <div class="nav-caption">ESPACIO DE TRABAJO</div>
    <nav class="primary-nav" aria-label="Pantallas del PMV">
        <?php foreach ($navigationItems as $item): ?>
            <?php if ($item['url'] !== null): ?>
                <a class="nav-item <?= $currentPage === $item['page'] ? 'is-active' : '' ?>" href="<?= Html::escape($item['url']) ?>" <?= $currentPage === $item['page'] ? 'aria-current="page"' : '' ?>>
                    <span class="nav-index"><?= Html::escape($item['index']) ?></span><span><?= Html::escape($item['label']) ?></span>
                </a>
            <?php else: ?>
                <span class="nav-item is-disabled" aria-disabled="true">
                    <span class="nav-index"><?= Html::escape($item['index']) ?></span><span><?= Html::escape($item['label']) ?></span><span class="nav-lock">Pendiente</span>
                </span>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <span class="connection-dot" aria-hidden="true"></span>
        <span>Base local <strong>MySQL</strong></span>
        <span class="sidebar-version">XAMPP</span>
    </div>
</aside>