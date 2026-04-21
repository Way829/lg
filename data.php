<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

const LAPTOP_DATA_DIR = __DIR__ . '/../data';
const LAPTOP_XML_FILE = LAPTOP_DATA_DIR . '/laptops.xml';
const LAPTOP_XML_SAMPLE_FILE = LAPTOP_DATA_DIR . '/sample-laptops.xml';

function get_cpu_options(): array {
    return [
        'Intel' => [
            'i3' => ['i3-1215U'],
            'i5' => ['i5-12450H', 'i5-13450HX'],
            'i7' => ['i7-12700H', 'i7-13700H'],
            'i9' => ['i9-13900HX'],
        ],
        'Ryzen' => [
            'R5' => ['Ryzen 5 5500U', 'Ryzen 5 7535U'],
            'R7' => ['Ryzen 7 7840HS'],
            'R9' => ['Ryzen 9 7940HS'],
        ],
        'Apple' => [
            'M1' => ['M1'],
            'M2' => ['M2'],
            'M3' => ['M3'],
        ],
    ];
}

function get_gpu_options(): array {
    return [
        'Integrated' => ['Intel Iris Xe', 'AMD Radeon'],
        'Dedicated'  => ['RTX 3050', 'RTX 4050', 'RTX 4060'],
    ];
}

function ensure_laptop_storage(): void {
    if (!is_dir(LAPTOP_DATA_DIR)) {
        mkdir(LAPTOP_DATA_DIR, 0777, true);
    }
    if (!file_exists(LAPTOP_XML_FILE) && file_exists(LAPTOP_XML_SAMPLE_FILE)) {
        copy(LAPTOP_XML_SAMPLE_FILE, LAPTOP_XML_FILE);
    }
    if (!file_exists(LAPTOP_XML_FILE)) {
        file_put_contents(LAPTOP_XML_FILE, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<laptops></laptops>\n");
    }
}

function xml_escape_text(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xml_unescape_text(string $value): string {
    return html_entity_decode($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function extract_tag_value(string $block, string $tag, string $default = ''): string {
    if (!preg_match('~<' . preg_quote($tag, '~') . '>(.*?)</' . preg_quote($tag, '~') . '>~si', $block, $m)) {
        return $default;
    }
    return trim(xml_unescape_text($m[1]));
}

function parse_laptop_block(string $attrs, string $block): array {
    $id = '';
    if (preg_match('~id="([^"]*)"~i', $attrs, $m)) {
        $id = xml_unescape_text($m[1]);
    }

    $tags = [];
    if (preg_match('~<tags>(.*?)</tags>~si', $block, $tagBlock)) {
        if (preg_match_all('~<tag>(.*?)</tag>~si', $tagBlock[1], $tagMatches)) {
            foreach ($tagMatches[1] as $tag) {
                $tag = trim(xml_unescape_text($tag));
                if ($tag !== '') $tags[] = $tag;
            }
        }
    }

    return [
        'id'           => $id,
        'name'         => extract_tag_value($block, 'name'),
        'brand'        => extract_tag_value($block, 'brand'),
        'price'        => (int) extract_tag_value($block, 'price', '0'),
        'cpuBrand'     => extract_tag_value($block, 'cpuBrand'),
        'cpuSeries'    => extract_tag_value($block, 'cpuSeries'),
        'cpuModel'     => extract_tag_value($block, 'cpuModel'),
        'gpuType'      => extract_tag_value($block, 'gpuType'),
        'gpuModel'     => extract_tag_value($block, 'gpuModel'),
        'ram'          => (int) extract_tag_value($block, 'ram', '0'),
        'storage'      => (int) extract_tag_value($block, 'storage', '0'),
        'displayType'  => extract_tag_value($block, 'displayType'),
        'resolution'   => extract_tag_value($block, 'resolution'),
        'refreshRate'  => (int) extract_tag_value($block, 'refreshRate', '0'),
        'screenSize'   => (float) extract_tag_value($block, 'screenSize', '0'),
        'battery'      => extract_tag_value($block, 'battery'),
        'build'        => extract_tag_value($block, 'build'),
        'weight'       => (float) extract_tag_value($block, 'weight', '0'),
        'os'           => extract_tag_value($block, 'os'),
        'aiReady'      => filter_var(extract_tag_value($block, 'aiReady', 'false'), FILTER_VALIDATE_BOOLEAN),
        'ports'        => extract_tag_value($block, 'ports'),
        'connectivity' => extract_tag_value($block, 'connectivity'),
        'tags'         => $tags,
    ];
}

function load_laptops_from_xml(string $file = LAPTOP_XML_FILE): array {
    ensure_laptop_storage();
    if (!file_exists($file)) return [];

    $contents = file_get_contents($file);
    if ($contents === false || trim($contents) === '') return [];

    $items = [];
    if (preg_match_all('~<laptop\b([^>]*)>(.*?)</laptop>~si', $contents, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $items[] = parse_laptop_block($match[1] ?? '', $match[2] ?? '');
        }
    }
    return $items;
}

function build_laptop_xml(array $laptop): string {
    $fields = [
        'name','brand','price','cpuBrand','cpuSeries','cpuModel','gpuType','gpuModel',
        'ram','storage','displayType','resolution','refreshRate','screenSize',
        'battery','build','weight','os','aiReady','ports','connectivity'
    ];

    $out = "  <laptop id=\"" . xml_escape_text($laptop['id'] ?? '') . "\">\n";
    foreach ($fields as $field) {
        $out .= "    <{$field}>" . xml_escape_text($laptop[$field] ?? '') . "</{$field}>\n";
    }
    $out .= "    <tags>\n";
    foreach (($laptop['tags'] ?? []) as $tag) {
        $out .= "      <tag>" . xml_escape_text($tag) . "</tag>\n";
    }
    $out .= "    </tags>\n";
    $out .= "  </laptop>\n";
    return $out;
}

function save_laptops_to_xml(array $laptops, string $file = LAPTOP_XML_FILE): bool {
    ensure_laptop_storage();
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<laptops updatedAt=\"" . xml_escape_text(gmdate('c')) . "\">\n";
    foreach ($laptops as $laptop) {
        $xml .= build_laptop_xml($laptop);
    }
    $xml .= "</laptops>\n";
    return file_put_contents($file, $xml) !== false;
}

function generate_laptop_id(array $laptops): string {
    $existing = [];
    foreach ($laptops as $laptop) {
        if (!empty($laptop['id'])) $existing[] = (string)$laptop['id'];
    }

    do {
        $id = 'laptop_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
    } while (in_array($id, $existing, true));

    return $id;
}

function normalize_laptop_input(array $input, ?string $id = null): array {
    $tags = [];
    if (!empty($input['tags'])) {
        if (is_array($input['tags'])) {
            $tags = $input['tags'];
        } else {
            $tags = array_filter(array_map('trim', explode(',', (string)$input['tags'])));
        }
    }

    return [
        'id'           => $id ?? (string)($input['id'] ?? ''),
        'name'         => trim((string)($input['name'] ?? '')),
        'brand'        => trim((string)($input['brand'] ?? '')),
        'price'        => (int)($input['price'] ?? 0),
        'cpuBrand'     => trim((string)($input['cpuBrand'] ?? 'Intel')),
        'cpuSeries'    => trim((string)($input['cpuSeries'] ?? '')),
        'cpuModel'     => trim((string)($input['cpuModel'] ?? '')),
        'gpuType'      => trim((string)($input['gpuType'] ?? 'Integrated')),
        'gpuModel'     => trim((string)($input['gpuModel'] ?? '')),
        'ram'          => (int)($input['ram'] ?? 8),
        'storage'      => (int)($input['storage'] ?? 256),
        'displayType'  => trim((string)($input['displayType'] ?? 'IPS')),
        'resolution'   => trim((string)($input['resolution'] ?? '1920x1080 (FHD)')),
        'refreshRate'  => (int)($input['refreshRate'] ?? 60),
        'screenSize'   => (float)($input['screenSize'] ?? 15.6),
        'battery'      => trim((string)($input['battery'] ?? 'Medium')),
        'build'        => trim((string)($input['build'] ?? 'Plastic')),
        'weight'       => (float)($input['weight'] ?? 1.75),
        'os'           => trim((string)($input['os'] ?? 'Windows')),
        'aiReady'      => !empty($input['aiReady']),
        'ports'        => trim((string)($input['ports'] ?? 'Basic')),
        'connectivity' => trim((string)($input['connectivity'] ?? 'WiFi 6')),
        'tags'         => array_values(array_filter(array_map('trim', $tags))),
    ];
}

function get_all_laptops(): array {
    return load_laptops_from_xml(LAPTOP_XML_FILE);
}

function find_laptop_by_id(string $id): ?array {
    foreach (get_all_laptops() as $laptop) {
        if (($laptop['id'] ?? '') === $id) return $laptop;
    }
    return null;
}

function add_laptop_record(array $input): array {
    $laptops  = get_all_laptops();
    $laptop   = normalize_laptop_input($input, generate_laptop_id($laptops));
    $laptops[] = $laptop;
    save_laptops_to_xml($laptops);
    return $laptop;
}

function update_laptop_record(string $id, array $input): bool {
    $laptops = get_all_laptops();
    foreach ($laptops as $index => $laptop) {
        if (($laptop['id'] ?? '') === $id) {
            $updated          = normalize_laptop_input(array_merge($laptop, $input), $id);
            $laptops[$index]  = $updated;
            return save_laptops_to_xml($laptops);
        }
    }
    return false;
}

function delete_laptop_record(string $id): bool {
    $laptops = array_values(array_filter(get_all_laptops(), fn($item) => ($item['id'] ?? '') !== $id));
    return save_laptops_to_xml($laptops);
}

function clear_all_laptops(): bool {
    return save_laptops_to_xml([]);
}

function load_sample_laptops(): bool {
    if (!file_exists(LAPTOP_XML_SAMPLE_FILE)) return false;
    $data = load_laptops_from_xml(LAPTOP_XML_SAMPLE_FILE);
    return save_laptops_to_xml($data);
}

function laptop_stats(array $laptops): array {
    $count  = count($laptops);
    $brands = [];
    $prices = [];

    foreach ($laptops as $laptop) {
        $brand = trim((string)($laptop['brand'] ?? ''));
        if ($brand !== '') $brands[$brand] = true;
        if (isset($laptop['price'])) $prices[] = (int)$laptop['price'];
    }

    if ($count === 0 || $prices === []) {
        return ['count' => $count, 'brands' => count($brands), 'minPrice' => 0, 'maxPrice' => 0, 'avgPrice' => 0];
    }

    return [
        'count'    => $count,
        'brands'   => count($brands),
        'minPrice' => min($prices),
        'maxPrice' => max($prices),
        'avgPrice' => (int) round(array_sum($prices) / count($prices)),
    ];
}
