<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/data.php';

function format_price(int|float $price): string {
    $price = (int)$price;
    if ($price >= 100000) {
        return '₹' . number_format($price / 100000, 1) . 'L';
    }
    return '₹' . number_format($price, 0, '.', ',');
}

function match_color(int $pct): string {
    if ($pct >= 75) return '
    if ($pct >= 50) return '
    return '
}

function match_label(int $pct): string {
    if ($pct >= 80) return 'Excellent match';
    if ($pct >= 65) return 'Good match';
    if ($pct >= 50) return 'Fair match';
    return 'Partial match';
}

function score_budget(array $laptop, array $sel): array {
    if (empty($sel['budget'])) return ['s' => 2, 'max' => 3];

    $limit = match ($sel['budget']) {
        'Under ₹30k' => 30000,
        'Under ₹40k' => 40000,
        'Under ₹50k' => 50000,
        'Above ₹50k' => 999999,
        default      => 999999
    };

    if (($sel['budget'] ?? '') === 'Above ₹50k') {
        return ((int)$laptop['price'] > 50000) ? ['s' => 3, 'max' => 3] : ['s' => 1, 'max' => 3];
    }

    if ((int)$laptop['price'] <= $limit) return ['s' => 3, 'max' => 3];
    if ((int)$laptop['price'] <= (int)round($limit * 1.08)) return ['s' => 1, 'max' => 3];
    return ['s' => 0, 'max' => 3];
}

function score_usage(array $laptop, string $usage = ''): array {
    if ($usage === '') return ['s' => 2, 'max' => 3];

    return match ($usage) {
        'Study / Office' => [
            's' => (($laptop['gpuType'] ?? '') === 'Integrated' ? 1 : 0)
                + (($laptop['battery'] ?? '') === 'High' ? 1 : 0)
                + (((float)($laptop['weight'] ?? 99)) <= 1.8 ? 1 : 0),
            'max' => 3
        ],

        'Coding' => [
            's' => (in_array(($laptop['cpuSeries'] ?? ''), ['i5','i7','i9','R5','R7','R9','M2','M3'], true) ? 2
                  : (in_array(($laptop['cpuSeries'] ?? ''), ['i3','R3','M1'], true) ? 1 : 0))
                + (((int)($laptop['ram'] ?? 0) >= 16) ? 1 : 0),
            'max' => 3
        ],
        'Gaming' => [
            's' => (($laptop['gpuType'] ?? '') === 'Dedicated' ? 2 : 0)
                + (((int)($laptop['refreshRate'] ?? 0) >= 120) ? 1 : 0),
            'max' => 3
        ],
        'Editing / AI' => [
            's' => (($laptop['gpuType'] ?? '') === 'Dedicated' ? 1 : 0)
                + (((int)($laptop['ram'] ?? 0) >= 16) ? 1 : 0)
                + (in_array(($laptop['displayType'] ?? ''), ['OLED', 'IPS'], true) ? 1 : 0),
            'max' => 3
        ],
        default => ['s' => 2, 'max' => 3]
    };
}

function score_ram(array $laptop, array $sel): array {
    if (empty($sel['ram']) || $sel['ram'] === 'No preference') return ['s' => 2, 'max' => 2];
    $req = match ($sel['ram']) {
        '8 GB'  => 8,
        '16 GB' => 16,
        '32 GB' => 32,
        default => 0
    };
    if ((int)$laptop['ram'] >= $req) return ['s' => 2, 'max' => 2];
    if ((int)$laptop['ram'] >= $req / 2) return ['s' => 1, 'max' => 2];
    return ['s' => 0, 'max' => 2];
}

function score_storage(array $laptop, array $sel): array {
    if (empty($sel['storage']) || $sel['storage'] === 'Any') return ['s' => 2, 'max' => 2];
    $req = match ($sel['storage']) {
        '256 GB SSD' => 256,
        '512 GB SSD' => 512,
        '1 TB SSD'   => 1024,
        default      => 0
    };
    if ((int)$laptop['storage'] >= $req) return ['s' => 2, 'max' => 2];
    if ((int)$laptop['storage'] >= $req / 2) return ['s' => 1, 'max' => 2];
    return ['s' => 0, 'max' => 2];
}

function score_brand(array $laptop, array $sel): array {
    if (empty($sel['brand']) || $sel['brand'] === 'Any brand') return ['s' => 2, 'max' => 2];
    $match = strtolower($sel['brand']);
    return str_contains(strtolower((string)($laptop['brand'] ?? '')), $match)
        ? ['s' => 2, 'max' => 2]
        : ['s' => 0, 'max' => 2];
}

function score_os(array $laptop, array $sel): array {
    if (empty($sel['os']) || $sel['os'] === 'Any') return ['s' => 1, 'max' => 1];
    if ($sel['os'] === 'Linux friendly') {
        return (($laptop['os'] ?? '') === 'Windows') ? ['s' => 1, 'max' => 1] : ['s' => 0, 'max' => 1];
    }
    return (($laptop['os'] ?? '') === $sel['os']) ? ['s' => 1, 'max' => 1] : ['s' => 0, 'max' => 1];
}

function score_screen(array $laptop, array $sel): array {
    if (empty($sel['screen']) || $sel['screen'] === 'Any size') return ['s' => 1, 'max' => 1];
    if ($sel['screen'] === '16 inch+') return ((float)($laptop['screenSize'] ?? 0) >= 16) ? ['s' => 1, 'max' => 1] : ['s' => 0, 'max' => 1];
    $req = match ($sel['screen']) {
        '14 inch'    => 14.0,
        '15.6 inch'  => 15.6,
        default      => 0.0
    };
    return (abs(((float)($laptop['screenSize'] ?? 0)) - $req) <= 0.5)
        ? ['s' => 1, 'max' => 1]
        : ['s' => 0, 'max' => 1];
}

function score_battery(array $laptop, array $sel): array {
    if (empty($sel['battery']) || $sel['battery'] === 'Any') return ['s' => 1, 'max' => 1];
    $map = [
        'High priority'   => ['High' => 1, 'Medium' => 0.5, 'Low' => 0],
        'Medium priority' => ['High' => 1, 'Medium' => 1,   'Low' => 0.5],
        'Low priority'    => ['High' => 1, 'Medium' => 1,   'Low' => 1],
    ];
    $table = $map[$sel['battery']] ?? null;
    $score = $table[$laptop['battery'] ?? ''] ?? 0;
    return ['s' => $score, 'max' => 1];
}

function score_build(array $laptop, array $sel): array {
    if (empty($sel['build']) || $sel['build'] === 'No preference') return ['s' => 1, 'max' => 1];
    if (($sel['build'] ?? '') === ($laptop['build'] ?? '')) return ['s' => 1, 'max' => 1];
    if ($sel['build'] === 'Mixed') return ['s' => 0.5, 'max' => 1];
    return ['s' => 0, 'max' => 1];
}

function score_portability(array $laptop, array $sel): array {
    if (empty($sel['portability']) || $sel['portability'] === 'Any') return ['s' => 1, 'max' => 1];
    $maxW = match ($sel['portability']) {
        'Very important' => 1.5,
        'Moderate'       => 2.2,
        'Not important'  => 99,
        default          => 99
    };
    return ((float)($laptop['weight'] ?? 0) <= $maxW)
        ? ['s' => 1, 'max' => 1]
        : ['s' => 0, 'max' => 1];
}

function score_ai(array $laptop, array $sel): array {
    if (empty($sel['ai']) || $sel['ai'] === 'Any' || $sel['ai'] === 'Not required') return ['s' => 1, 'max' => 1];
    if (($sel['ai'] ?? '') === 'AI capable') return !empty($laptop['aiReady']) ? ['s' => 1, 'max' => 1] : ['s' => 0, 'max' => 1];
    return ['s' => 0.5, 'max' => 1];
}

function score_advanced(array $laptop, array $adv): array {
    $s   = 0;
    $max = 0;

    if (!empty($adv['cpuModel'])) {
        $max += 2;
        if (($laptop['cpuModel'] ?? '') === $adv['cpuModel']) $s += 2;
        elseif (!empty($laptop['cpuSeries']) && !empty($adv['cpuSeries']) && ($laptop['cpuSeries'] ?? '') === $adv['cpuSeries']) $s += 1;
    }
    if (!empty($adv['gpuModel'])) {
        $max += 2;
        if (($laptop['gpuModel'] ?? '') === $adv['gpuModel']) $s += 2;
        elseif (($laptop['gpuType'] ?? '') === ($adv['gpuType'] ?? '')) $s += 1;
    }
    if (!empty($adv['displayType'])) {
        $max += 1;
        if (($laptop['displayType'] ?? '') === $adv['displayType']) $s += 1;
    }
    if (!empty($adv['resolution'])) {
        $max += 1;
        if (($laptop['resolution'] ?? '') === $adv['resolution']) $s += 1;
    }
    if (!empty($adv['refreshRate'])) {
        $max += 1;
        if ((int)($laptop['refreshRate'] ?? 0) >= (int)$adv['refreshRate']) $s += 1;
    }
    if (!empty($adv['connectivity'])) {
        $max += 1;
        $order = ['WiFi 5', 'WiFi 6', 'WiFi 6E'];
        $lIdx  = array_search(($laptop['connectivity'] ?? ''), $order, true);
        $aIdx  = array_search($adv['connectivity'], $order, true);
        if ($lIdx !== false && $aIdx !== false && $lIdx >= $aIdx) $s += 1;
    }
    if (!empty($adv['ports'])) {
        $max += 1;
        $order = ['Basic', 'USB-C', 'Thunderbolt'];
        $lIdx  = array_search(($laptop['ports'] ?? ''), $order, true);
        $aIdx  = array_search($adv['ports'], $order, true);
        if ($lIdx !== false && $aIdx !== false && $lIdx >= $aIdx) $s += 1;
    }

    return ['s' => $s, 'max' => $max];
}

function score_laptop(array $laptop, array $selections, ?array $advancedSel = null): array {
    $criteria = [
        ['key' => 'Budget',      ...score_budget($laptop, $selections)],
        ['key' => 'Usage',       ...score_usage($laptop, (string)($selections['usage'] ?? ''))],
        ['key' => 'RAM',         ...score_ram($laptop, $selections)],
        ['key' => 'Storage',     ...score_storage($laptop, $selections)],
        ['key' => 'Brand',       ...score_brand($laptop, $selections)],
        ['key' => 'OS',          ...score_os($laptop, $selections)],
        ['key' => 'Screen',      ...score_screen($laptop, $selections)],
        ['key' => 'Battery',     ...score_battery($laptop, $selections)],
        ['key' => 'Build',       ...score_build($laptop, $selections)],
        ['key' => 'Portability', ...score_portability($laptop, $selections)],
        ['key' => 'AI',          ...score_ai($laptop, $selections)],
    ];

    $totalS   = 0.0;
    $totalMax = 0.0;
    foreach ($criteria as $c) {
        $totalS   += $c['s'];
        $totalMax += $c['max'];
    }

    if ($advancedSel) {
        $adv       = score_advanced($laptop, $advancedSel);
        $totalS   += $adv['s'];
        $totalMax += $adv['max'];
    }

    $pct = $totalMax > 0 ? (int) round(($totalS / $totalMax) * 100) : 0;

    return [
        'score'    => $totalS,
        'maxScore' => $totalMax,
        'pct'      => $pct,
        'criteria' => $criteria,
    ];
}

function filter_and_rank(array $laptops, array $selections, ?array $advancedSel = null): array {
    if (!$laptops) return [];

    $filtered = $laptops;
    if (!empty($selections['budget'])) {
        $limit = match ($selections['budget']) {
            'Under ₹30k' => 30000,
            'Under ₹40k' => 40000,
            'Under ₹50k' => 50000,
            'Above ₹50k' => 999999,
            default      => 999999
        };
        $filtered = array_values(array_filter($laptops, function (array $laptop) use ($selections, $limit): bool {

            if (($selections['budget'] ?? '') === 'Above ₹50k') {
                return (int)$laptop['price'] > 50000;
            }
            return (int)$laptop['price'] <= (int) round($limit * 1.15);
        }));
    }

    $scored = [];
    foreach ($filtered as $laptop) {
        $scored[] = [
            'laptop' => $laptop,
            'result' => score_laptop($laptop, $selections, $advancedSel),
        ];
    }

    usort($scored, fn($a, $b) => $b['result']['pct'] <=> $a['result']['pct']);
    return $scored;
}

function gpu_badge(array $laptop): string {
    if (($laptop['gpuType'] ?? '') === 'Dedicated') {
        return '<span class="badge badge-gpu">' . h((string)($laptop['gpuModel'] ?? '')) . '</span>';
    }
    return '<span class="badge badge-int">Integrated</span>';
}

function laptop_tags_html(array $laptop): string {
    $tags = $laptop['tags'] ?? [];
    $html = '';
    foreach ($tags as $tag) {
        $html .= '<span class="tag">' . h((string)$tag) . '</span>';
    }
    return $html;
}

function laptop_card_html(array $laptop, array $result, int $rank): string {
    $color    = match_color((int)$result['pct']);
    $label    = match_label((int)$result['pct']);
    $topBadge = $rank === 1 ? '<div class="top-badge">⭐ Best Match</div>' : '';

    $storage = ((int)($laptop['storage'] ?? 0) >= 1024)
        ? ((float)$laptop['storage'] / 1024) . 'TB'
        : ((int)($laptop['storage'] ?? 0)) . 'GB';

    $aiBadge = !empty($laptop['aiReady']) ? '<span class="badge badge-ai">AI Ready</span>' : '';

    return '
    <article class="laptop-card ' . ($rank === 1 ? 'top-card' : '') . '">
      ' . $topBadge . '
      <div class="card-header">
        <div class="card-brand">' . h((string)($laptop['brand'] ?? '')) . '</div>
        <div class="card-price">' . h(format_price((int)($laptop['price'] ?? 0))) . '</div>
      </div>
      <h3 class="card-name">' . h((string)($laptop['name'] ?? '')) . '</h3>

      <div class="match-row">
        <span class="match-label" style="color:' . h($color) . '">' . h($label) . '</span>
        <span class="match-pct" style="color:' . h($color) . '">' . (int)$result['pct'] . '%</span>
      </div>
      <div class="match-bar-bg">
        <div class="match-bar-fill" style="width:' . (int)$result['pct'] . '%;background:' . h($color) . '"></div>
      </div>

      <div class="spec-grid">
        <div class="spec-item"><span class="spec-key">CPU</span><span class="spec-val">' . h((string)($laptop['cpuModel'] ?? '')) . '</span></div>
        <div class="spec-item"><span class="spec-key">GPU</span><span class="spec-val">' . h((string)($laptop['gpuModel'] ?? '')) . '</span></div>
        <div class="spec-item"><span class="spec-key">RAM</span><span class="spec-val">' . (int)($laptop['ram'] ?? 0) . ' GB</span></div>
        <div class="spec-item"><span class="spec-key">Storage</span><span class="spec-val">' . h($storage) . ' SSD</span></div>
        <div class="spec-item"><span class="spec-key">Display</span><span class="spec-val">' . h((string)($laptop['screenSize'] ?? '')) . '" ' . h((string)($laptop['displayType'] ?? '')) . ' ' . (int)($laptop['refreshRate'] ?? 0) . 'Hz</span></div>
        <div class="spec-item"><span class="spec-key">Weight</span><span class="spec-val">' . h((string)($laptop['weight'] ?? '')) . ' kg</span></div>
      </div>

      <div class="card-footer">
        <div class="tags">' . laptop_tags_html($laptop) . '</div>
        <div class="card-meta">' . $aiBadge . gpu_badge($laptop) . '</div>
      </div>
    </article>';
}
