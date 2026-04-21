<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/recommend.php';

$steps = [
    [
        'key' => 'budget',
        'title' => 'Choose your budget',
        'hint' => 'This is the most important filter — it narrows down the entire list.',
        'options' => [
            ['label' => 'Under ₹30k', 'desc' => 'Best for basic use and portability.'],
            ['label' => 'Under ₹40k', 'desc' => 'Balanced entry-level options.'],
            ['label' => 'Under ₹50k', 'desc' => 'Stronger all-round choices.'],
            ['label' => 'Above ₹50k', 'desc' => 'Higher performance and build quality.'],
        ],
    ],
    [
        'key' => 'usage',
        'title' => 'Pick your main usage',
        'hint' => 'Helps the engine decide CPU, GPU, battery, and display priorities.',
        'options' => [
            ['label' => 'Study / Office', 'desc' => 'Docs, browsing, classes, light multitasking.'],
            ['label' => 'Coding', 'desc' => 'Good CPU, RAM, and keyboard comfort.'],
            ['label' => 'Gaming', 'desc' => 'Dedicated GPU and high refresh display.'],
            ['label' => 'Editing / AI', 'desc' => 'Powerful CPU + GPU + display quality.'],
        ],
    ],
    [
        'key' => 'os',
        'title' => 'Select OS preference',
        'hint' => 'Affects compatibility and user experience.',
        'options' => [
            ['label' => 'Windows', 'desc' => 'Most common, widest laptop variety.'],
            ['label' => 'macOS', 'desc' => 'Apple MacBooks only.'],
            ['label' => 'Linux friendly', 'desc' => 'Good for dev-focused users.'],
            ['label' => 'Any', 'desc' => 'No OS restriction.'],
        ],
    ],
    [
        'key' => 'brand',
        'title' => 'Brand preference',
        'hint' => 'Optional — choose a brand or see the best overall pick.',
        'options' => [
            ['label' => 'Lenovo', 'desc' => 'ThinkPad, IdeaPad, LOQ, Legion.'],
            ['label' => 'HP', 'desc' => 'Pavilion, Victus, ProBook.'],
            ['label' => 'Dell', 'desc' => 'Inspiron, Vostro, Latitude.'],
            ['label' => 'Any brand', 'desc' => 'Show the best option overall.'],
        ],
    ],
    [
        'key' => 'ram',
        'title' => 'How much RAM?',
        'hint' => 'More RAM helps with multitasking and future-proofing.',
        'options' => [
            ['label' => '8 GB', 'desc' => 'Basic usage, limited multitasking.'],
            ['label' => '16 GB', 'desc' => 'Best sweet spot for most users.'],
            ['label' => '32 GB', 'desc' => 'Heavy multitasking and editing.'],
            ['label' => 'No preference', 'desc' => 'Let the system decide.'],
        ],
    ],
    [
        'key' => 'storage',
        'title' => 'Storage preference',
        'hint' => 'Higher storage helps if you keep files, games, or projects locally.',
        'options' => [
            ['label' => '256 GB SSD', 'desc' => 'Budget-friendly minimum.'],
            ['label' => '512 GB SSD', 'desc' => 'Recommended for most users.'],
            ['label' => '1 TB SSD', 'desc' => 'Large storage for heavy use.'],
            ['label' => 'Any', 'desc' => 'No storage restriction.'],
        ],
    ],
    [
        'key' => 'screen',
        'title' => 'Screen size?',
        'hint' => 'Choose based on comfort and portability.',
        'options' => [
            ['label' => '14 inch', 'desc' => 'Portable and compact.'],
            ['label' => '15.6 inch', 'desc' => 'Most common balanced size.'],
            ['label' => '16 inch+', 'desc' => 'Bigger workspace and better visuals.'],
            ['label' => 'Any size', 'desc' => 'No preference.'],
        ],
    ],
    [
        'key' => 'ai',
        'title' => 'AI features needed?',
        'hint' => 'Useful for laptops with NPU / AI acceleration.',
        'options' => [
            ['label' => 'AI capable', 'desc' => 'Prefer newer AI-ready laptops.'],
            ['label' => 'Not required', 'desc' => 'Ignore AI-specific features.'],
            ['label' => 'For learning', 'desc' => 'Balanced and future-proof.'],
            ['label' => 'Any', 'desc' => 'No AI filtering.'],
        ],
    ],
    [
        'key' => 'build',
        'title' => 'Build material?',
        'hint' => 'Choose the feel and durability level you want.',
        'options' => [
            ['label' => 'Plastic', 'desc' => 'Usually cheaper and lighter on budget.'],
            ['label' => 'Metal', 'desc' => 'Premium feel and better durability.'],
            ['label' => 'Mixed', 'desc' => 'Balanced value and build.'],
            ['label' => 'No preference', 'desc' => 'Any build is fine.'],
        ],
    ],
    [
        'key' => 'portability',
        'title' => 'Portability matters?',
        'hint' => 'Good for carrying every day to college or office.',
        'options' => [
            ['label' => 'Very important', 'desc' => 'Thin, light, easy to carry.'],
            ['label' => 'Moderate', 'desc' => 'Balanced portability.'],
            ['label' => 'Not important', 'desc' => 'Performance over weight.'],
            ['label' => 'Any', 'desc' => 'No portability restriction.'],
        ],
    ],
    [
        'key' => 'battery',
        'title' => 'Battery priority?',
        'hint' => 'Useful for students, travel, and long class hours.',
        'options' => [
            ['label' => 'High priority', 'desc' => 'Long battery life matters most.'],
            ['label' => 'Medium priority', 'desc' => 'Balanced battery and performance.'],
            ['label' => 'Low priority', 'desc' => 'Charging is usually available.'],
            ['label' => 'Any', 'desc' => 'No battery restriction.'],
        ],
    ],
];

$cpuData = get_cpu_options();
$gpuData = get_gpu_options();

function normalize_advanced(array $input, array $cpuData, array $gpuData): array {
    $result = [
        'cpuBrand' => trim((string)($input['cpuBrand'] ?? '')),
        'cpuSeries' => trim((string)($input['cpuSeries'] ?? '')),
        'cpuModel' => trim((string)($input['cpuModel'] ?? '')),
        'gpuType' => trim((string)($input['gpuType'] ?? '')),
        'gpuModel' => trim((string)($input['gpuModel'] ?? '')),
        'displayType' => trim((string)($input['displayType'] ?? '')),
        'resolution' => trim((string)($input['resolution'] ?? '')),
        'refreshRate' => trim((string)($input['refreshRate'] ?? '')),
        'connectivity' => trim((string)($input['connectivity'] ?? '')),
        'ports' => trim((string)($input['ports'] ?? '')),
    ];

    if ($result['cpuBrand'] === '' || !isset($cpuData[$result['cpuBrand']])) {
        $result['cpuBrand'] = 'Intel';
    }
    if ($result['cpuSeries'] === '' || !isset($cpuData[$result['cpuBrand']][$result['cpuSeries']])) {
        $result['cpuSeries'] = array_key_first($cpuData[$result['cpuBrand']]);
    }
    if ($result['cpuModel'] === '' || !in_array($result['cpuModel'], $cpuData[$result['cpuBrand']][$result['cpuSeries']], true)) {
        $result['cpuModel'] = $cpuData[$result['cpuBrand']][$result['cpuSeries']][0];
    }

    if ($result['gpuType'] === '' || !isset($gpuData[$result['gpuType']])) {
        $result['gpuType'] = 'Integrated';
    }
    if ($result['gpuModel'] === '' || !in_array($result['gpuModel'], $gpuData[$result['gpuType']], true)) {
        $result['gpuModel'] = $gpuData[$result['gpuType']][0];
    }

    $displayOptions = ['IPS', 'OLED', 'LCD', 'AMOLED'];
    if ($result['displayType'] === '' || !in_array($result['displayType'], $displayOptions, true)) {
        $result['displayType'] = 'IPS';
    }

    $resolutionOptions = ['1920x1080 (FHD)', '2560x1440 (2K)', '3840x2160 (4K)'];
    if ($result['resolution'] === '' || !in_array($result['resolution'], $resolutionOptions, true)) {
        $result['resolution'] = '1920x1080 (FHD)';
    }

    $refreshOptions = ['60', '90', '120', '144', '165', '240'];
    if ($result['refreshRate'] === '' || !in_array($result['refreshRate'], $refreshOptions, true)) {
        $result['refreshRate'] = '60';
    }

    $connectivityOptions = ['WiFi 5', 'WiFi 6', 'WiFi 6E'];
    if ($result['connectivity'] === '' || !in_array($result['connectivity'], $connectivityOptions, true)) {
        $result['connectivity'] = 'WiFi 6';
    }

    $portOptions = ['Basic', 'USB-C', 'Thunderbolt'];
    if ($result['ports'] === '' || !in_array($result['ports'], $portOptions, true)) {
        $result['ports'] = 'USB-C';
    }

    return $result;
}

ensure_laptop_storage();

$errors = [];
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if (!isset($_SESSION['current_step'])) {
    $_SESSION['current_step'] = 0;
}
if (!isset($_SESSION['selections'])) {
    $_SESSION['selections'] = [];
}
if (!isset($_SESSION['advanced'])) {
    $_SESSION['advanced'] = [];
}
if (!isset($_SESSION['advanced_enabled'])) {
    $_SESSION['advanced_enabled'] = false;
}

$currentStep = (int)$_SESSION['current_step'];
$selections = $_SESSION['selections'];
$advanced = normalize_advanced($_SESSION['advanced'], $cpuData, $gpuData);
$advancedEnabled = (bool)$_SESSION['advanced_enabled'];
$completed = (bool)($_SESSION['completed'] ?? false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'next');
    $postedStep = (int)($_POST['current_step'] ?? $currentStep);
    $postedChoice = trim((string)($_POST['choice'] ?? ''));
    $postedAdvanced = is_array($_POST['advanced'] ?? null) ? $_POST['advanced'] : [];
    $advancedEnabled = !empty($_POST['advanced_enabled']);

    $_SESSION['advanced_enabled'] = $advancedEnabled;
    $_SESSION['advanced'] = normalize_advanced($postedAdvanced, $cpuData, $gpuData);

    if ($action === 'reset') {
        $_SESSION['current_step'] = 0;
        $_SESSION['selections'] = [];
        $_SESSION['advanced'] = [];
        $_SESSION['advanced_enabled'] = false;
        $_SESSION['completed'] = false;
        header('Location: index.php');
        exit;
    }

    if ($postedStep < 0) $postedStep = 0;
    if ($postedStep >= count($steps)) $postedStep = count($steps) - 1;

    $currentKey = $steps[$postedStep]['key'];

    if ($action === 'back') {
        $_SESSION['current_step'] = max(0, $postedStep - 1);
        $_SESSION['completed'] = false;
        header('Location: index.php');
        exit;
    }

    if ($action === 'next') {
        if ($postedChoice === '') {
            $errors[] = 'Please choose one option before continuing.';
        } else {
            $_SESSION['selections'][$currentKey] = $postedChoice;
            $_SESSION['current_step'] = min(count($steps) - 1, $postedStep + 1);
            $_SESSION['completed'] = ($_SESSION['current_step'] === count($steps) - 1 && count($_SESSION['selections']) === count($steps));
            header('Location: index.php');
            exit;
        }
    }

    $currentStep = (int)$_SESSION['current_step'];
    $selections = $_SESSION['selections'];
    $advanced = normalize_advanced($_SESSION['advanced'], $cpuData, $gpuData);
    $advancedEnabled = (bool)$_SESSION['advanced_enabled'];
    $completed = (bool)($_SESSION['completed'] ?? false);
}

$currentStep = min(max(0, $currentStep), count($steps) - 1);
$currentStepDef = $steps[$currentStep];
$selectedChoice = $selections[$currentStepDef['key']] ?? '';

$laptops = get_all_laptops();
$shouldShowResults = !empty($selections) || $advancedEnabled || $completed;
$scored = $shouldShowResults ? filter_and_rank($laptops, $selections, $advancedEnabled ? $advanced : null) : [];

$advancedSummary = $advancedEnabled ? $advanced : [
    'cpuBrand' => '—',
    'cpuSeries' => '—',
    'cpuModel' => '—',
    'gpuType' => '—',
    'gpuModel' => '—',
    'displayType' => '—',
    'resolution' => '—',
    'refreshRate' => '—',
    'connectivity' => '—',
    'ports' => '—',
];

function options_for_brand(array $cpuData, string $brand): array {
    if ($brand !== '' && isset($cpuData[$brand])) return $cpuData[$brand];
    return $cpuData['Intel'];
}

$selectedCpuBrand = $advanced['cpuBrand'] ?: 'Intel';
$selectedCpuSeries = $advanced['cpuSeries'] ?: array_key_first($cpuData[$selectedCpuBrand]);
$seriesOptions = options_for_brand($cpuData, $selectedCpuBrand);
$modelOptions = $seriesOptions[$selectedCpuSeries] ?? reset($seriesOptions);

$selectedGpuType = $advanced['gpuType'] ?: 'Integrated';
$gpuModelOptions = $gpuData[$selectedGpuType] ?? $gpuData['Integrated'];

$stepsCount = count($steps);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laptop Buying Guide</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-logo">Laptop <span>Guide</span></div>
        <div class="topbar-actions">
            <a href="admin.php" class="topbar-link">Admin Panel</a>
        </div>
    </header>

    <main class="page">
        <section class="main-col">
            <div class="glass hero">
                <div class="eyebrow">PHP + XML edition</div>
                <h1>Find the right laptop without JavaScript.</h1>
                <p class="lead">
                    Choose your preferences one step at a time. The site scores every laptop from the XML store and ranks the best match first.
                </p>
            </div>

            <div class="glass wizard">
                <div class="wizard-head">
                    <div>
                        <div class="step-label">Step <?= $currentStep + 1 ?> of <?= $stepsCount ?></div>
                        <h2><?= h($currentStepDef['title']) ?></h2>
                        <p><?= h($currentStepDef['hint']) ?></p>
                    </div>
                    <div class="progress-wrap">
                        <div class="progress-meta">
                            <span><?= $currentStep + 1 ?>/<?= $stepsCount ?></span>
                            <span><?= round((($currentStep + 1) / $stepsCount) * 100) ?>%</span>
                        </div>
                        <div class="progress-bar"><div class="progress-fill" style="width: <?= (($currentStep + 1) / $stepsCount) * 100 ?>%"></div></div>
                    </div>
                </div>

                <?php if ($flash !== ''): ?>
                    <div class="alert success"><?= h($flash) ?></div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert error"><?= h(implode(' ', $errors)) ?></div>
                <?php endif; ?>

                <form method="post" class="wizard-form">
                    <input type="hidden" name="current_step" value="<?= $currentStep ?>">
                    <div class="options-grid">
                        <?php foreach ($currentStepDef['options'] as $option): ?>
                            <?php $checked = ($selectedChoice === $option['label']); ?>
                            <label class="option-card <?= $checked ? 'active' : '' ?>">
                                <input type="radio" name="choice" value="<?= h($option['label']) ?>" <?= $checked ? 'checked' : '' ?>>
                                <div class="option-text">
                                    <strong><?= h($option['label']) ?></strong>
                                    <span><?= h($option['desc']) ?></span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="nav-row">
                        <button type="submit" name="action" value="back" class="btn" <?= $currentStep === 0 ? 'disabled' : '' ?>>Back</button>
                        <button type="submit" name="action" value="next" class="btn primary"><?= $currentStep === $stepsCount - 1 ? 'Finish' : 'Next' ?></button>
                        <button type="submit" name="action" value="reset" class="btn danger">Reset</button>
                    </div>

                    <details class="advanced-box" <?= $advancedEnabled ? 'open' : '' ?>>
                        <summary>Advanced filters</summary>
                        <div class="advanced-note">Optional. These fields add bonus scoring and can help narrow down a closer match.</div>

                        <input type="hidden" name="advanced_enabled" value="0">
                        <label class="check-row">
                            <input type="checkbox" name="advanced_enabled" value="1" <?= $advancedEnabled ? 'checked' : '' ?>>
                            Enable advanced scoring
                        </label>

                        <div class="advanced-grid">
                            <div class="field">
                                <label>CPU Brand</label>
                                <select name="advanced[cpuBrand]">
                                    <?php foreach (array_keys($cpuData) as $brand): ?>
                                        <option value="<?= h($brand) ?>" <?= $selectedCpuBrand === $brand ? 'selected' : '' ?>><?= h($brand) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>CPU Series</label>
                                <select name="advanced[cpuSeries]">
                                    <?php foreach (array_keys($seriesOptions) as $series): ?>
                                        <option value="<?= h($series) ?>" <?= $selectedCpuSeries === $series ? 'selected' : '' ?>><?= h($series) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>CPU Model</label>
                                <select name="advanced[cpuModel]">
                                    <?php foreach ($modelOptions as $model): ?>
                                        <option value="<?= h($model) ?>" <?= ($advanced['cpuModel'] === $model) ? 'selected' : '' ?>><?= h($model) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>GPU Type</label>
                                <select name="advanced[gpuType]">
                                    <?php foreach (array_keys($gpuData) as $type): ?>
                                        <option value="<?= h($type) ?>" <?= $selectedGpuType === $type ? 'selected' : '' ?>><?= h($type) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>GPU Model</label>
                                <select name="advanced[gpuModel]">
                                    <?php foreach ($gpuModelOptions as $gpuModel): ?>
                                        <option value="<?= h($gpuModel) ?>" <?= ($advanced['gpuModel'] === $gpuModel) ? 'selected' : '' ?>><?= h($gpuModel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Display Type</label>
                                <select name="advanced[displayType]">
                                    <?php foreach (['IPS','OLED','LCD','AMOLED'] as $displayType): ?>
                                        <option value="<?= h($displayType) ?>" <?= $advanced['displayType'] === $displayType ? 'selected' : '' ?>><?= h($displayType) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Resolution</label>
                                <select name="advanced[resolution]">
                                    <?php foreach (['1920x1080 (FHD)','2560x1440 (2K)','3840x2160 (4K)'] as $resolution): ?>
                                        <option value="<?= h($resolution) ?>" <?= $advanced['resolution'] === $resolution ? 'selected' : '' ?>><?= h($resolution) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Refresh Rate</label>
                                <select name="advanced[refreshRate]">
                                    <?php foreach (['60','90','120','144','165','240'] as $refreshRate): ?>
                                        <option value="<?= h($refreshRate) ?>" <?= $advanced['refreshRate'] === $refreshRate ? 'selected' : '' ?>><?= h($refreshRate) ?> Hz</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Connectivity</label>
                                <select name="advanced[connectivity]">
                                    <?php foreach (['WiFi 5','WiFi 6','WiFi 6E'] as $connectivity): ?>
                                        <option value="<?= h($connectivity) ?>" <?= $advanced['connectivity'] === $connectivity ? 'selected' : '' ?>><?= h($connectivity) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label>Ports</label>
                                <select name="advanced[ports]">
                                    <?php foreach (['Basic','USB-C','Thunderbolt'] as $ports): ?>
                                        <option value="<?= h($ports) ?>" <?= $advanced['ports'] === $ports ? 'selected' : '' ?>><?= h($ports) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </details>
                </form>
            </div>

            <div class="glass results-card">
                <div class="results-head">
                    <div>
                        <h2>Top recommendations</h2>
                        <p>Ranked by how closely each laptop matches the current selections.</p>
                    </div>
                    <div class="result-count"><?= $shouldShowResults ? count($scored) . ' laptop' . (count($scored) === 1 ? '' : 's') . ' found' : 'Choose a few options first' ?></div>
                </div>

                <?php if (!$shouldShowResults): ?>
                    <div class="empty-state">
                        Start with the first question to see ranked matches here.
                    </div>
                <?php elseif (empty($scored)): ?>
                    <div class="empty-state">
                        No laptops match your current filters. Try adjusting the budget or brand preference.
                    </div>
                <?php else: ?>
                    <div class="results-grid">
                        <?php foreach ($scored as $index => $item): ?>
                            <?= laptop_card_html($item['laptop'], $item['result'], $index + 1) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <aside class="side-col">
            <div class="glass sidebar-card">
                <h3>Your selections</h3>
                <div class="summary-list">
                    <?php
                    $summaryKeys = ['budget','usage','os','brand','ram','storage','screen','ai','build','portability','battery'];
                    $summaryLabels = ['Budget','Usage','OS','Brand','RAM','Storage','Screen','AI','Build','Portability','Battery'];
                    foreach ($summaryKeys as $i => $key):
                    ?>
                        <div class="summary-item">
                            <span><?= h($summaryLabels[$i]) ?></span>
                            <strong><?= h($selections[$key] ?? '—') ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="glass sidebar-card">
                <h3>Advanced scoring</h3>
                <div class="summary-list compact">
                    <div class="summary-item"><span>CPU Brand</span><strong><?= h($advancedSummary['cpuBrand']) ?></strong></div>
                    <div class="summary-item"><span>CPU Series</span><strong><?= h($advancedSummary['cpuSeries']) ?></strong></div>
                    <div class="summary-item"><span>CPU Model</span><strong><?= h($advancedSummary['cpuModel']) ?></strong></div>
                    <div class="summary-item"><span>GPU Type</span><strong><?= h($advancedSummary['gpuType']) ?></strong></div>
                    <div class="summary-item"><span>GPU Model</span><strong><?= h($advancedSummary['gpuModel']) ?></strong></div>
                    <div class="summary-item"><span>Display</span><strong><?= h($advancedSummary['displayType']) ?></strong></div>
                    <div class="summary-item"><span>Resolution</span><strong><?= h($advancedSummary['resolution']) ?></strong></div>
                    <div class="summary-item"><span>Refresh</span><strong><?= h($advancedSummary['refreshRate']) ?> Hz</strong></div>
                    <div class="summary-item"><span>Connectivity</span><strong><?= h($advancedSummary['connectivity']) ?></strong></div>
                    <div class="summary-item"><span>Ports</span><strong><?= h($advancedSummary['ports']) ?></strong></div>
                </div>
            </div>

            <div class="glass sidebar-card">
                <h3>Tip</h3>
                <p class="muted">
                    Use the wizard first, then turn on advanced filters only when you want tighter matching.
                </p>
            </div>
        </aside>
    </main>
</body>
</html>
