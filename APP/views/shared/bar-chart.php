<?php
$chartItems = $chartItems ?? [];
$chartType = $chartType ?? 'bar';
$chartLabels = [
    'CONTROLE_CONTINU' => 'Contrôle continu', 'EXAMEN' => 'Examen',
    'TP' => 'TP', 'TD' => 'TD', 'PROJET' => 'Projet',
    'RATTRAPAGE' => 'Rattrapage', 'AUTRE' => 'Autre',
];
$palette = ['#299ac2', '#f4a640', '#ef6370', '#7b78dc', '#40b58a', '#e27c43', '#55a6dc'];
$items = array_map(static function ($item) use ($chartLabels) {
    $raw = (string) ($item['label'] ?? '');
    return ['label' => $chartLabels[$raw] ?? $raw, 'value' => max(0, (float) ($item['value'] ?? 0))];
}, $chartItems);
$maxValue = max(array_column($items, 'value') ?: [0]);
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$format = static fn($value) => rtrim(rtrim(number_format((float) $value, 2, ',', ' '), '0'), ',');
?>
<section class="chart-card" aria-label="<?= $escape($chartTitle) ?>">
    <header class="chart-card-header">
        <div><h3><?= $escape($chartTitle) ?></h3>
        <?php if (!empty($chartSubtitle)): ?><p><?= $escape($chartSubtitle) ?></p><?php endif; ?></div>
    </header>
    <?php if (!$items || $maxValue <= 0): ?>
        <p class="chart-empty">Aucune donnée disponible pour cette période.</p>
    <?php elseif ($chartType === 'donut'): ?>
        <?php $total = array_sum(array_column($items, 'value')); $offset = 0; ?>
        <div class="donut-chart-layout">
            <svg class="donut-chart" viewBox="0 0 220 220" role="img" aria-label="<?= $escape($chartTitle) ?>">
                <circle cx="110" cy="110" r="78" fill="none" stroke="#edf2f6" stroke-width="25" />
                <?php foreach ($items as $index => $item): $dash = ($item['value'] / $total) * 490.09; ?>
                    <circle cx="110" cy="110" r="78" fill="none" stroke="<?= $palette[$index % count($palette)] ?>" stroke-width="25"
                        stroke-dasharray="<?= number_format($dash, 2, '.', '') ?> 490.09" stroke-dashoffset="<?= number_format(-$offset, 2, '.', '') ?>" transform="rotate(-90 110 110)">
                        <title><?= $escape($item['label']) ?> : <?= $escape($format($item['value'])) ?></title>
                    </circle>
                    <?php $offset += $dash; ?>
                <?php endforeach; ?>
                <text x="110" y="104" text-anchor="middle" class="donut-total"><?= $escape($format($total)) ?></text>
                <text x="110" y="126" text-anchor="middle" class="donut-caption">évaluations</text>
            </svg>
            <ul class="chart-legend">
                <?php foreach ($items as $index => $item): ?>
                    <li><span class="chart-legend-swatch" style="--legend-color: <?= $palette[$index % count($palette)] ?>"></span><span><?= $escape($item['label']) ?></span><strong><?= $escape($format($item['value'])) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php else: ?>
        <?php
        $count = count($items);
        $plotX = 48;
        $plotY = 16;
        $plotHeight = 194;
        $isDense = $count > 9;
        $slotWidth = $chartType === 'bar'
            ? ($isDense ? 56 : 520 / max(1, $count))
            : ($isDense ? 56 : 520 / max(1, $count - 1));
        $plotWidth = $isDense
            ? $slotWidth * ($chartType === 'bar' ? $count : max(1, $count - 1))
            : 520;
        $svgWidth = $plotX + $plotWidth + 32;
        $baseline = $plotY + $plotHeight;
        $tickMax = max(1, (int) ceil($maxValue));
        $tickStep = max(1, (int) ceil($tickMax / 4));
        $points = [];
        foreach ($items as $index => $item) {
            $x = $chartType === 'bar' ? $plotX + $slotWidth * $index + $slotWidth / 2 : $plotX + ($count > 1 ? $plotWidth * $index / ($count - 1) : $plotWidth / 2);
            $y = $baseline - ($item['value'] / $tickMax) * $plotHeight;
            $points[] = [$x, $y];
        }
        ?>
        <div class="chart-plot-scroll">
            <svg class="data-chart<?= $isDense ? ' is-dense' : '' ?>"<?= $isDense ? ' style="min-width: ' . number_format($svgWidth, 1, '.', '') . 'px"' : '' ?> viewBox="0 0 <?= number_format($svgWidth, 1, '.', '') ?> 292" role="img" aria-label="<?= $escape($chartTitle) ?>">
                <?php for ($tick = 0; $tick <= $tickMax; $tick += $tickStep): $y = $baseline - ($tick / $tickMax) * $plotHeight; ?>
                    <line x1="<?= $plotX ?>" y1="<?= number_format($y, 1, '.', '') ?>" x2="<?= number_format($plotX + $plotWidth, 1, '.', '') ?>" y2="<?= number_format($y, 1, '.', '') ?>" class="chart-grid-line" />
                    <text x="<?= $plotX - 9 ?>" y="<?= number_format($y + 4, 1, '.', '') ?>" text-anchor="end" class="chart-axis-label"><?= $escape($format($tick)) ?></text>
                <?php endfor; ?>
                <line x1="<?= $plotX ?>" y1="<?= $baseline ?>" x2="<?= number_format($plotX + $plotWidth, 1, '.', '') ?>" y2="<?= $baseline ?>" class="chart-axis-line" />
                <?php if ($chartType === 'line'): ?>
                    <defs><linearGradient id="chart-area-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#299ac2" stop-opacity=".22" /><stop offset="100%" stop-color="#299ac2" stop-opacity="0" /></linearGradient></defs>
                    <polygon points="<?= number_format($points[0][0], 1, '.', '') ?>,<?= $baseline ?> <?= implode(' ', array_map(static fn($point) => number_format($point[0], 1, '.', '') . ',' . number_format($point[1], 1, '.', ''), $points)) ?> <?= number_format($points[count($points) - 1][0], 1, '.', '') ?>,<?= $baseline ?>" fill="url(#chart-area-fill)" />
                    <polyline points="<?= implode(' ', array_map(static fn($point) => number_format($point[0], 1, '.', '') . ',' . number_format($point[1], 1, '.', ''), $points)) ?>" class="chart-line-path" />
                    <?php foreach ($items as $index => $item): [$x, $y] = $points[$index]; ?>
                        <circle cx="<?= number_format($x, 1, '.', '') ?>" cy="<?= number_format($y, 1, '.', '') ?>" r="5" class="chart-line-point"><title><?= $escape($item['label']) ?> : <?= $escape($format($item['value'])) ?></title></circle>
                        <text x="<?= number_format($x, 1, '.', '') ?>" y="<?= number_format(max($plotY + 12, $y - 12), 1, '.', '') ?>" text-anchor="middle" class="chart-data-label"><?= $escape($format($item['value'])) ?></text>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($items as $index => $item): [$x, $y] = $points[$index]; $barWidth = min(34, $slotWidth * 0.58); ?>
                        <rect x="<?= number_format($x - $barWidth / 2, 1, '.', '') ?>" y="<?= number_format($y, 1, '.', '') ?>" width="<?= number_format($barWidth, 1, '.', '') ?>" height="<?= number_format(max(0, $baseline - $y), 1, '.', '') ?>" rx="5" class="chart-bar-rect" style="--bar-color: <?= $palette[$index % count($palette)] ?>"><title><?= $escape($item['label']) ?> : <?= $escape($format($item['value'])) ?></title></rect>
                        <text x="<?= number_format($x, 1, '.', '') ?>" y="<?= number_format(max($plotY + 12, $y - 7), 1, '.', '') ?>" text-anchor="middle" class="chart-data-label"><?= $escape($format($item['value'])) ?></text>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php foreach ($items as $index => $item): [$x] = $points[$index]; ?>
                    <text x="<?= number_format($x, 1, '.', '') ?>" y="<?= $baseline + 22 ?>" text-anchor="end" class="chart-category-label" transform="rotate(-35 <?= number_format($x, 1, '.', '') ?> <?= $baseline + 22 ?>)"><title><?= $escape($item['label']) ?></title><?= $escape(mb_strimwidth($item['label'], 0, 19, '…', 'UTF-8')) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
    <?php endif; ?>
</section>
