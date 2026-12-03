<?php
$palette = [
    'Black' => ['#202020', '#111111'],
    'White' => ['#f7f6f2', '#d8d6cf'],
    'Charcoal' => ['#48494b', '#292a2c'],
    'Grey' => ['#a1a1a1', '#777777'],
    'Navy Blue' => ['#243b5a', '#14263d'],
    'Sky Blue' => ['#72bde1', '#438fb8'],
    'Royal Blue' => ['#315eaa', '#1d3f7c'],
    'Red' => ['#c33436', '#872022'],
    'Maroon' => ['#702738', '#4b1724'],
    'Burgundy' => ['#84374c', '#55202f'],
    'Forest Green' => ['#315b45', '#1e3d2c'],
    'Olive Green' => ['#747743', '#4e512b'],
    'Beige' => ['#cbb99c', '#a28e70'],
    'Cream' => ['#eee5d3', '#cfc2aa'],
    'Brown' => ['#8b6246', '#60412f'],
    'Chocolate' => ['#5b3b2e', '#38241d'],
    'Lavender' => ['#b5a0d4', '#826a9f'],
    'Purple' => ['#744d98', '#4b2f68'],
    'Pink' => ['#e49aaf', '#bd6e86'],
    'Mustard' => ['#c7a13b', '#927322'],
    'Navy' => ['#243b5a', '#14263d'],
    'Blue' => ['#315eaa', '#1d3f7c'],
    'Heather Grey' => ['#a1a1a1', '#777777'],
    'Ash' => ['#a1a1a1', '#777777'],
    'Forest' => ['#315b45', '#1e3d2c'],
    'Olive' => ['#747743', '#4e512b'],
    'Stone' => ['#cbb99c', '#a28e70'],
    'Oat' => ['#eee5d3', '#cfc2aa'],
    'Rust' => ['#8b6246', '#60412f'],
    'Rose' => ['#e49aaf', '#bd6e86'],
    'Blush' => ['#e49aaf', '#bd6e86'],
    'Sage' => ['#78917b', '#536c57'],
    'Lilac' => ['#b5a0d4', '#826a9f'],
    'Berry' => ['#84374c', '#55202f'],
];
$requestedColor = $_GET['color'] ?? '';
if (!is_string($requestedColor) || !isset($palette[$requestedColor])) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Unsupported product color.');
}

[$fabric, $shade] = $palette[$requestedColor];
header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: public, max-age=86400');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" role="img" aria-labelledby="title">';
echo '<title id="title">Hoodie in ' . htmlspecialchars($requestedColor, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</title>';
echo '<rect width="800" height="1000" fill="#f1efeb"/>';
echo '<circle cx="400" cy="435" r="290" fill="#ffffff" opacity=".45"/>';
echo '<ellipse cx="400" cy="820" rx="190" ry="25" fill="#000000" opacity=".12"/>';
echo '<path d="M321 285c0-91 35-147 79-147s79 56 79 147l-42 63H363z" fill="' . $fabric . '" stroke="' . $shade . '" stroke-width="8" stroke-linejoin="round"/>';
echo '<path d="M355 264c8-55 28-83 45-83s37 28 45 83l-22 49h-46z" fill="' . $shade . '" opacity=".48"/>';
echo '<path d="M322 265l-58 30-58 25-63 153 68 31 52-84v339h274V420l52 84 68-31-63-153-58-25-58-30c-10 48-38 73-78 73s-68-25-78-73z" fill="' . $fabric . '" stroke="' . $shade . '" stroke-width="9" stroke-linejoin="round"/>';
echo '<path d="M347 279c12 47 29 69 53 69s41-22 53-69" fill="none" stroke="' . $shade . '" stroke-width="8" stroke-linecap="round"/>';
echo '<path d="M381 344l-8 92m46-92 8 92" fill="none" stroke="' . $shade . '" stroke-width="7" stroke-linecap="round"/>';
echo '<path d="M319 584q81 37 162 0l-19 107q-62 31-124 0z" fill="' . $shade . '" opacity=".25" stroke="' . $shade . '" stroke-width="6" stroke-linejoin="round"/>';
echo '<path d="M150 472l48 22m404-22-48 22M264 744h272" fill="none" stroke="' . $shade . '" stroke-width="12" stroke-linecap="round" opacity=".85"/>';
echo '</svg>';
