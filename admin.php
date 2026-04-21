<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/recommend.php';

ensure_laptop_storage();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function admin_value(array $editing, string $key, mixed $default = ''): mixed {
    return $editing[$key] ?? $default;
}

function option_selected(mixed $current, mixed $value): string {
    return ((string)$current === (string)$value) ? 'selected' : '';
}

function checked_attr(bool $value): string {
    return $value ? 'checked' : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'load_sample') {
        load_sample_laptops();
        $_SESSION['flash'] = 'Sample data loaded successfully.';
        header('Location: admin.php');
        exit;
    }

    if ($action === 'clear_all') {
        clear_all_laptops();
        $_SESSION['flash'] = 'All laptop records cleared.';
        header('Location: admin.php');
        exit;
    }

    if ($action === 'save') {
        $id = trim((string)($_POST['id'] ?? ''));
        $input = [
            'name' => (string)($_POST['name'] ?? ''),
            'brand' => (string)($_POST['brand'] ?? ''),
            'price' => (int)($_POST['price'] ?? 0),
            'os' => (string)($_POST['os'] ?? 'Windows'),
            'cpuBrand' => (string)($_POST['cpuBrand'] ?? 'Intel'),
            'cpuSeries' => (string)($_POST['cpuSeries'] ?? ''),
            'cpuModel' => (string)($_POST['cpuModel'] ?? ''),
            'gpuType' => (string)($_POST['gpuType'] ?? 'Integrated'),
            'gpuModel' => (string)($_POST['gpuModel'] ?? ''),
            'ram' => (int)($_POST['ram'] ?? 8),
            'storage' => (int)($_POST['storage'] ?? 256),
            'displayType' => (string)($_POST['displayType'] ?? 'IPS'),
            'resolution' => (string)($_POST['resolution'] ?? '1920x1080 (FHD)'),
            'refreshRate' => (int)($_POST['refreshRate'] ?? 60),
            'screenSize' => (float)($_POST['screenSize'] ?? 15.6),
            'battery' => (string)($_POST['battery'] ?? 'Medium'),
            'build' => (string)($_POST['build'] ?? 'Plastic'),
            'weight' => (float)($_POST['weight'] ?? 1.75),
            'aiReady' => !empty($_POST['aiReady']),
            'ports' => (string)($_POST['ports'] ?? 'Basic'),
            'connectivity' => (string)($_POST['connectivity'] ?? 'WiFi 6'),
            'tags' => (string)($_POST['tags'] ?? ''),
        ];

        if ($input['name'] === '' || $input['brand'] === '' || $input['price'] <= 0 || $input['cpuModel'] === '') {
            $_SESSION['flash'] = 'Please fill the required fields.';
            header('Location: admin.php' . ($id !== '' ? '?edit=' . urlencode($id) : ''));
            exit;
        }

        if ($id !== '') {
            update_laptop_record($id, $input);
            $_SESSION['flash'] = 'Laptop updated successfully.';
        } else {
            add_laptop_record($input);
            $_SESSION['flash'] = 'Laptop added successfully.';
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete') {
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id !== '') {
            delete_laptop_record($id);
            $_SESSION['flash'] = 'Laptop deleted.';
        }
        header('Location: admin.php');
        exit;
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$editId = trim((string)($_GET['edit'] ?? ''));
$editing = $editId !== '' ? find_laptop_by_id($editId) : null;
if ($editId !== '' && !$editing) {
    $_SESSION['flash'] = 'Selected laptop was not found.';
    header('Location: admin.php');
    exit;
}

$laptops = get_all_laptops();
$filtered = $laptops;
if ($search !== '') {
    $needle = mb_strtolower($search);
    $filtered = array_values(array_filter($laptops, function (array $laptop) use ($needle): bool {
        $haystack = mb_strtolower(implode(' ', [
            $laptop['name'] ?? '',
            $laptop['brand'] ?? '',
            $laptop['cpuModel'] ?? '',
            $laptop['gpuModel'] ?? '',
            implode(' ', $laptop['tags'] ?? []),
        ]));
        return str_contains($haystack, $needle);
    }));
}

$stats = laptop_stats($laptops);

$form = $editing ?: [
    'id' => '',
    'name' => '',
    'brand' => '',
    'price' => '',
    'cpuBrand' => 'Intel',
    'cpuSeries' => 'i5',
    'cpuModel' => 'i5-12450H',
    'gpuType' => 'Integrated',
    'gpuModel' => 'Intel Iris Xe',
    'ram' => 8,
    'storage' => 256,
    'displayType' => 'IPS',
    'resolution' => '1920x1080 (FHD)',
    'refreshRate' => 60,
    'screenSize' => 15.6,
    'battery' => 'Medium',
    'build' => 'Plastic',
    'weight' => 1.75,
    'os' => 'Windows',
    'aiReady' => false,
    'ports' => 'Basic',
    'connectivity' => 'WiFi 6',
    'tags' => '',
];

$cpuData = get_cpu_options();
$gpuData = get_gpu_options();
$seriesOptions = $cpuData[$form['cpuBrand']] ?? $cpuData['Intel'];
$modelOptions = $seriesOptions[$form['cpuSeries']] ?? reset($seriesOptions);
$gpuModelOptions = $gpuData[$form['gpuType']] ?? $gpuData['Integrated'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — Laptop Guide</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-logo">Laptop <span>Guide</span> Admin</div>
        <div class="topbar-actions">
            <a href="index.php" class="topbar-link">User Site</a>
        </div>
    </header>

    <main class="admin-page">
        <section class="glass admin-form-card">
            <div class="section-head">
                <div>
                    <div class="eyebrow">XML data store</div>
                    <h1><?= $editing ? 'Edit Laptop' : 'Add New Laptop' ?></h1>
                    <p><?= $editing ? 'Update the laptop entry and save your changes.' : 'Add a laptop and it will appear instantly on the user site.' ?></p>
                </div>
                <div class="pill"><?= (int)$stats['count'] ?> laptops</div>
            </div>

            <?php if ($flash !== ''): ?>
                <div class="alert success"><?= h($flash) ?></div>
            <?php endif; ?>

            <form method="post" class="admin-form">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= h($form['id']) ?>">

                <div class="form-grid">
                    <div class="field">
                        <label>Laptop Name *</label>
                        <input type="text" name="name" value="<?= h($form['name']) ?>" placeholder="e.g. HP Victus 15" required>
                    </div>

                    <div class="field">
                        <label>Brand *</label>
                        <input type="text" name="brand" value="<?= h($form['brand']) ?>" placeholder="e.g. HP, Lenovo, Dell" required>
                    </div>

                    <div class="field">
                        <label>Price (₹) *</label>
                        <input type="number" name="price" value="<?= h((string)$form['price']) ?>" min="5000" required>
                    </div>

                    <div class="field">
                        <label>OS</label>
                        <select name="os">
                            <?php foreach (['Windows','macOS','Linux'] as $os): ?>
                                <option value="<?= h($os) ?>" <?= option_selected($form['os'], $os) ?>><?= h($os) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>CPU Brand</label>
                        <select name="cpuBrand">
                            <?php foreach (array_keys($cpuData) as $brand): ?>
                                <option value="<?= h($brand) ?>" <?= option_selected($form['cpuBrand'], $brand) ?>><?= h($brand) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>CPU Series</label>
                        <input type="text" name="cpuSeries" value="<?= h($form['cpuSeries']) ?>" placeholder="e.g. i5, R5, M2">
                    </div>

                    <div class="field full">
                        <label>CPU Model *</label>
                        <input type="text" name="cpuModel" value="<?= h($form['cpuModel']) ?>" placeholder="e.g. i5-13450HX or Ryzen 5 7535U" required>
                    </div>

                    <div class="field">
                        <label>GPU Type</label>
                        <select name="gpuType">
                            <?php foreach (['Integrated','Dedicated'] as $gpuType): ?>
                                <option value="<?= h($gpuType) ?>" <?= option_selected($form['gpuType'], $gpuType) ?>><?= h($gpuType) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>GPU Model</label>
                        <input type="text" name="gpuModel" value="<?= h($form['gpuModel']) ?>" placeholder="e.g. RTX 4050 or Intel Iris Xe">
                    </div>

                    <div class="field">
                        <label>RAM (GB)</label>
                        <select name="ram">
                            <?php foreach ([4,8,16,32,64] as $ram): ?>
                                <option value="<?= $ram ?>" <?= option_selected($form['ram'], $ram) ?>><?= $ram ?> GB</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Storage (GB)</label>
                        <select name="storage">
                            <?php foreach ([128,256,512,1024,2048] as $storage): ?>
                                <option value="<?= $storage ?>" <?= option_selected($form['storage'], $storage) ?>><?= $storage >= 1024 ? ((int)($storage / 1024)) . ' TB' : $storage . ' GB' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Display Type</label>
                        <select name="displayType">
                            <?php foreach (['IPS','OLED','LCD','AMOLED'] as $displayType): ?>
                                <option value="<?= h($displayType) ?>" <?= option_selected($form['displayType'], $displayType) ?>><?= h($displayType) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Resolution</label>
                        <select name="resolution">
                            <?php foreach (['1920x1080 (FHD)','2560x1440 (2K)','3840x2160 (4K)'] as $resolution): ?>
                                <option value="<?= h($resolution) ?>" <?= option_selected($form['resolution'], $resolution) ?>><?= h($resolution) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Refresh Rate (Hz)</label>
                        <select name="refreshRate">
                            <?php foreach ([60,90,120,144,165,240] as $rate): ?>
                                <option value="<?= $rate ?>" <?= option_selected($form['refreshRate'], $rate) ?>><?= $rate ?> Hz</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Screen Size (inches)</label>
                        <input type="number" name="screenSize" step="0.1" min="10" max="18" value="<?= h((string)$form['screenSize']) ?>">
                    </div>

                    <div class="field">
                        <label>Battery Life</label>
                        <select name="battery">
                            <?php foreach (['High','Medium','Low'] as $battery): ?>
                                <option value="<?= h($battery) ?>" <?= option_selected($form['battery'], $battery) ?>><?= h($battery) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Build Material</label>
                        <select name="build">
                            <?php foreach (['Plastic','Metal','Mixed'] as $build): ?>
                                <option value="<?= h($build) ?>" <?= option_selected($form['build'], $build) ?>><?= h($build) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Weight (kg)</label>
                        <input type="number" name="weight" step="0.01" min="0.5" max="5" value="<?= h((string)$form['weight']) ?>">
                    </div>

                    <div class="field">
                        <label>Ports</label>
                        <select name="ports">
                            <?php foreach (['Basic','USB-C','Thunderbolt'] as $ports): ?>
                                <option value="<?= h($ports) ?>" <?= option_selected($form['ports'], $ports) ?>><?= h($ports) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Connectivity</label>
                        <select name="connectivity">
                            <?php foreach (['WiFi 5','WiFi 6','WiFi 6E'] as $connectivity): ?>
                                <option value="<?= h($connectivity) ?>" <?= option_selected($form['connectivity'], $connectivity) ?>><?= h($connectivity) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field full">
                        <label>Tags</label>
                        <input type="text" name="tags" value="<?= h(is_array($form['tags']) ? implode(', ', $form['tags']) : (string)$form['tags']) ?>" placeholder="Study, Office, Coding">
                    </div>

                    <div class="field full">
                        <label class="check-row inline">
                            <input type="checkbox" name="aiReady" value="1" <?= checked_attr((bool)$form['aiReady']) ?>>
                            AI Ready
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn primary"><?= $editing ? 'Save Changes' : 'Add Laptop' ?></button>
                    <a href="admin.php" class="btn">Clear Form</a>
                    <?php if ($editing): ?>
                        <button type="submit" name="action" value="delete" class="btn danger" formnovalidate>Delete Laptop</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <aside class="stats-col">
            <div class="glass stat-card">
                <h3>Database Summary</h3>
                <div class="stat-grid">
                    <div class="stat-box">
                        <span>Total laptops</span>
                        <strong><?= (int)$stats['count'] ?></strong>
                    </div>
                    <div class="stat-box">
                        <span>Brands</span>
                        <strong><?= (int)$stats['brands'] ?></strong>
                    </div>
                    <div class="stat-box">
                        <span>Average price</span>
                        <strong><?= h(format_price((int)$stats['avgPrice'])) ?></strong>
                    </div>
                    <div class="stat-box">
                        <span>Price range</span>
                        <strong><?= h(format_price((int)$stats['minPrice'])) ?> – <?= h(format_price((int)$stats['maxPrice'])) ?></strong>
                    </div>
                </div>
            </div>

            <div class="glass stat-card">
                <h3>Quick Actions</h3>
                <form method="post" class="quick-actions">
                    <button type="submit" name="action" value="load_sample" class="btn success">↺ Load Sample Data</button>
                    <button type="submit" name="action" value="clear_all" class="btn danger">🗑 Clear All Laptops</button>
                    <a href="index.php" class="btn link-btn">→ View User Site</a>
                </form>
            </div>

            <div class="glass stat-card">
                <h3>Search</h3>
                <form method="get" class="search-form">
                    <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search laptops…">
                    <button type="submit" class="btn primary">Search</button>
                </form>
            </div>

            <div class="glass stat-card">
                <h3>How It Works</h3>
                <p class="muted">Data is stored in XML, so the app works without a database server. The user-facing site reads that XML, scores each laptop against the selections, and ranks the best matches first.</p>
            </div>
        </aside>

        <section class="glass table-card">
            <div class="table-head">
                <h2>All Laptops</h2>
                <div class="pill"><?= count($filtered) ?> shown</div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>CPU</th>
                            <th>GPU</th>
                            <th>RAM</th>
                            <th>Storage</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$filtered): ?>
                            <tr><td colspan="8" class="empty-row">No laptops found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($filtered as $item): ?>
                                <tr>
                                    <td><strong><?= h($item['name'] ?? '') ?></strong></td>
                                    <td><?= h($item['brand'] ?? '') ?></td>
                                    <td><?= h(format_price((int)($item['price'] ?? 0))) ?></td>
                                    <td><?= h($item['cpuModel'] ?? '') ?></td>
                                    <td><?= h($item['gpuModel'] ?? '') ?></td>
                                    <td><?= (int)($item['ram'] ?? 0) ?> GB</td>
                                    <td><?= (int)($item['storage'] ?? 0) >= 1024 ? ((int)($item['storage'] / 1024)) . ' TB' : (int)($item['storage'] ?? 0) . ' GB' ?></td>
                                    <td class="action-cell">
                                        <a href="admin.php?edit=<?= urlencode((string)($item['id'] ?? '')) ?>" class="mini-btn">Edit</a>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= h((string)($item['id'] ?? '')) ?>">
                                            <button type="submit" class="mini-btn danger" formnovalidate>Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
