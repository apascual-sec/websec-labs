<?php
// Catalogue lookups (all through prepared statements) and the drawings that stand in for
// product photos. Each drawing is built from the three colours stored with the product.
declare(strict_types=1);

const CATEGORIES = [
    'keycaps'     => 'Keycaps',
    'switches'    => 'Switches',
    'keyboards'   => 'Keyboards',
    'accessories' => 'Accessories',
];

function core_product(int $id): ?array
{
    static $cache = [];
    if (!array_key_exists($id, $cache)) {
        $stmt = db('core')->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $cache[$id] = $stmt->get_result()->fetch_assoc() ?: null;
    }
    return $cache[$id];
}

function core_products(string $order = 'created_at DESC', int $limit = 24): array
{
    $allowed = ['created_at DESC', 'price ASC', 'name ASC'];
    $order   = in_array($order, $allowed, true) ? $order : 'created_at DESC';
    $stmt    = db('core')->prepare("SELECT * FROM products ORDER BY $order LIMIT ?");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// A product tile. $row needs id, name, price and tagline; the artwork comes from the catalogue.
function product_card(array $row): string
{
    $id   = (int) ($row['id'] ?? 0);
    $core = core_product($id);
    $href = $core ? '/product?id=' . $id : '#';
    return '<a class="card" href="' . $href . '">'
         . '<div class="card-art">' . product_art($core) . '</div>'
         . '<div class="card-body"><h3>' . h($row['name'] ?? '') . '</h3>'
         . '<p>' . h($row['tagline'] ?? '') . '</p>'
         . '<span class="price">' . money($row['price'] ?? '') . '</span></div></a>';
}

function ink_on(string $hex): string
{
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? '#141416' : '#FFFFFF';
}

function keycap(float $x, float $y, float $size, string $fill, string $legend = ''): string
{
    $inset = $size * 0.14;
    $top   = $size - 2 * $inset;
    $text  = $legend === '' ? '' : sprintf(
        '<text x="%.1f" y="%.1f" font-size="%.1f" font-weight="800" text-anchor="middle" fill="%s">%s</text>',
        $x + $size / 2, $y + $inset * 0.6 + $top * 0.68, $top * 0.52, ink_on($fill), h($legend)
    );
    return sprintf(
        '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%.1f" fill="%s" stroke="#141416" stroke-width="3"/>'
        . '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%.1f" fill="#FFFFFF" fill-opacity=".22" stroke="#141416" stroke-opacity=".35" stroke-width="1.5"/>%s',
        $x, $y, $size, $size, $size * 0.2, $fill,
        $x + $inset, $y + $inset * 0.6, $top, $top, $size * 0.14, $text
    );
}

function product_art(?array $p): string
{
    $open = '<svg viewBox="0 0 240 180" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="'
          . h($p['name'] ?? 'Product') . '" font-family="Archivo, Arial, sans-serif">';
    if ($p === null) {
        return $open . '<rect width="240" height="180" fill="#ECECF1"/>' . keycap(88, 58, 64, '#FFFFFF', '?') . '</svg>';
    }
    [$c1, $c2, $c3] = [$p['c1'], $p['c2'], $p['c3']];
    $out = $open;
    switch ($p['category']) {
        case 'keycaps':
            $out .= '<rect width="240" height="180" fill="' . $c2 . '" fill-opacity=".35"/>';
            $letters = str_split(strtoupper(preg_replace('/[^a-z]/i', '', $p['name']) . 'THOCK'));
            $fills   = [$c1, $c1, $c2, $c3, $c1, $c1, $c2, $c1];
            foreach ($fills as $i => $fill) {
                $out .= keycap(22 + ($i % 4) * 50, 38 + intdiv($i, 4) * 54, 46, $fill, $letters[$i]);
            }
            break;

        case 'switches':
            $out .= '<rect width="240" height="180" fill="' . $c2 . '"/>';
            foreach ([[46, 0.75], [120, 1.0], [194, 0.75]] as [$cx, $k]) {
                $w = 62 * $k;
                $x = $cx - $w / 2;
                $y = 100 - $w / 2;
                $out .= sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%.1f" fill="#FFFFFF" stroke="#141416" stroke-width="3"/>', $x, $y + $w * 0.28, $w, $w * 0.72, 7 * $k);
                $out .= sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%.1f" fill="%s" fill-opacity=".45" stroke="#141416" stroke-width="3"/>', $x + $w * 0.1, $y + $w * 0.08, $w * 0.8, $w * 0.5, 6 * $k, $c1);
                $out .= sprintf('<path d="M%.1f %.1f h%.1f v%.1f h%.1f v%.1f h%.1f v%.1f h%.1f v%.1f h%.1f v%.1f h%.1f z" fill="%s" stroke="#141416" stroke-width="2.5" stroke-linejoin="round"/>',
                    $cx - $w * 0.07, $y - $w * 0.16, $w * 0.14, $w * 0.11, $w * 0.11, $w * 0.14, -$w * 0.11, $w * 0.11, -$w * 0.14, -$w * 0.11, -$w * 0.11, -$w * 0.14, $w * 0.11, $c1);
                $out .= sprintf('<path d="M%.1f %.1f v%.1f M%.1f %.1f v%.1f" stroke="#141416" stroke-width="3" stroke-linecap="round"/>', $cx - $w * 0.2, $y + $w, 9 * $k, $cx + $w * 0.2, $y + $w, 9 * $k);
            }
            break;

        case 'keyboards':
            $out .= '<rect width="240" height="180" fill="' . $c3 . '" fill-opacity=".4"/>';
            $out .= '<rect x="18" y="46" width="204" height="92" rx="14" fill="' . $c1 . '" stroke="#141416" stroke-width="3"/>';
            for ($r = 0; $r < 4; $r++) {
                $x = 28;
                $widths = [[12, 12, 12, 12, 12, 12, 12, 12, 12, 12, 12, 19], [19, 12, 12, 12, 12, 12, 12, 12, 12, 12, 12, 12], [24, 12, 12, 12, 12, 12, 12, 12, 12, 12, 22], [15, 15, 15, 70, 15, 15, 9, 9]][$r];
                foreach ($widths as $i => $w) {
                    $edge = $i === 0 || $i === count($widths) - 1;
                    $fill = $r === 3 && $w > 40 ? $c3 : ($edge ? $c3 : $c2);
                    $out .= sprintf('<rect x="%d" y="%d" width="%d" height="15" rx="3.5" fill="%s" stroke="#141416" stroke-width="1.8"/>', $x, 56 + $r * 19, $w, $fill);
                    $x += $w + 3;
                }
            }
            break;

        default:
            $out .= '<rect width="240" height="180" fill="' . $c2 . '"/>';
            $kind = substr($p['sku'], -4);
            if ($kind === 'COIL') {
                $d = 'M26 120 C 50 120, 54 92, 70 92';
                for ($i = 0; $i < 7; $i++) {
                    $x = 70 + $i * 13;
                    $d .= sprintf(' C %d 60, %d 60, %d 92 C %d 122, %d 122, %d 92', $x + 2, $x + 16, $x + 13, $x + 11, $x - 3, $x + 13);
                }
                $out .= '<path d="' . $d . ' C 182 92, 190 62, 214 62" fill="none" stroke="#141416" stroke-width="11" stroke-linecap="round"/>'
                      . '<path d="' . $d . ' C 182 92, 190 62, 214 62" fill="none" stroke="' . $c1 . '" stroke-width="6" stroke-linecap="round"/>'
                      . '<rect x="204" y="52" width="24" height="20" rx="4" fill="' . $c3 . '" stroke="#141416" stroke-width="3"/>';
            } elseif ($kind === 'MATW') {
                $out .= '<rect x="20" y="42" width="200" height="96" rx="10" fill="' . $c1 . '" stroke="#141416" stroke-width="3"/>';
                foreach ([[30, 18], [44, 28], [58, 38]] as [$rx, $ry]) {
                    $out .= sprintf('<ellipse cx="86" cy="92" rx="%d" ry="%d" fill="none" stroke="%s" stroke-width="2"/>', $rx, $ry, $c2);
                    $out .= sprintf('<ellipse cx="168" cy="84" rx="%.0f" ry="%.0f" fill="none" stroke="%s" stroke-width="2"/>', $rx * 0.6, $ry * 0.7, $c3);
                }
            } elseif ($kind === 'LUBE') {
                $out .= '<rect x="74" y="74" width="62" height="70" rx="9" fill="#FFFFFF" stroke="#141416" stroke-width="3"/>'
                      . '<rect x="74" y="104" width="62" height="40" rx="9" fill="' . $c1 . '" stroke="#141416" stroke-width="3"/>'
                      . '<rect x="68" y="58" width="74" height="20" rx="6" fill="' . $c3 . '" stroke="#141416" stroke-width="3"/>'
                      . '<path d="M160 144 L186 52" stroke="#141416" stroke-width="7" stroke-linecap="round"/>'
                      . '<path d="M160 144 L186 52" stroke="' . $c1 . '" stroke-width="3" stroke-linecap="round"/>'
                      . '<path d="M183 60 L191 34 L194 60 Z" fill="' . $c3 . '" stroke="#141416" stroke-width="2.5" stroke-linejoin="round"/>';
            } elseif ($kind === 'PULL') {
                $out .= '<rect x="96" y="34" width="48" height="58" rx="10" fill="' . $c1 . '" stroke="#141416" stroke-width="3"/>'
                      . '<path d="M106 92 C 96 120, 96 136, 106 150 M134 92 C 144 120, 144 136, 134 150" fill="none" stroke="#141416" stroke-width="5" stroke-linecap="round"/>'
                      . '<path d="M106 150 h9 M134 150 h-9" stroke="#141416" stroke-width="5" stroke-linecap="round"/>';
            } else {
                foreach ([[34, 116, $c1], [44, 94, '#FFFFFF'], [54, 72, $c1]] as [$x, $y, $fill]) {
                    $out .= sprintf('<path d="M%d %d h150 l22 -22 h-150 z" fill="%s" stroke="#141416" stroke-width="3" stroke-linejoin="round"/>', $x, $y + 22, $fill);
                }
            }
    }
    return $out . '</svg>';
}
