<?php
/**
 * Local SVG placeholder image generator.
 * Keeps the site fully self-contained (no external placeholder services).
 * Usage: /placeholder.php?text=Product+Name&w=400&h=400&bg=RRGGBB&fg=RRGGBB&label=slug
 */

$w = max(50, min(1600, (int)($_GET['w'] ?? 400)));
$h = max(50, min(1600, (int)($_GET['h'] ?? 400)));
$text = mb_substr((string)($_GET['text'] ?? 'Bazaar'), 0, 40);
$label = (string)($_GET['label'] ?? '');
$bg = (string)($_GET['bg'] ?? 'f5f5f5');
$fg = (string)($_GET['fg'] ?? '888888');

// Validate hex colors
if (!preg_match('/^[0-9a-fA-F]{6}$/', $bg)) $bg = 'f5f5f5';
if (!preg_match('/^[0-9a-fA-F]{6}$/', $fg)) $fg = '888888';

// Word wrap
$words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: ['Bazaar'];
$lines = [];
$current = '';
foreach ($words as $word) {
    if (mb_strlen($current . ' ' . $word) * $w / 18 > $w * 0.9 && $current !== '') {
        $lines[] = $current;
        $current = $word;
    } else {
        $current = $current === '' ? $word : $current . ' ' . $word;
    }
}
if ($current !== '') $lines[] = $current;
if (count($lines) > 3) $lines = array_slice($lines, 0, 3);

$fontSize = max(10, min(48, (int)($w / 11)));
$lineHeight = (int)($fontSize * 1.4);
$startY = (int)($h / 2 - (count($lines) - 1) * $lineHeight / 2);

$svgLines = '';
$i = 0;
foreach ($lines as $line) {
    $y = $startY + $i * $lineHeight;
    $svgLines .= '<text x="50%" y="' . $y . '" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="' . $fontSize . '" fill="#' . e($fg) . '">' . htmlspecialchars($line, ENT_XML1, 'UTF-8') . '</text>';
    $i++;
}

// Tiny decorative storefront glyph in a corner
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
     . '<rect width="100%" height="100%" fill="#' . e($bg) . '"/>'
     . '<rect x="0" y="0" width="100%" height="4" fill="#ff6b00"/>'
     . '<g opacity="0.15" transform="translate(' . (int)($w / 2 - 30) . ',' . (int)($h - 70) . ')"><path fill="#' . e($fg) . '" d="M60 20 L20 20 L8 46 L28 46 L38 30 L48 46 L70 46 L56 26 L60 20 Z"/></g>'
     . $svgLines
     . '<text x="50%" y="' . (int)($h - 14) . '" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="' . max(8, (int)($fontSize * 0.4)) . '" fill="#' . e($fg) . '" opacity="0.6">' . htmlspecialchars($label !== '' ? $label : 'Bazaar', ENT_XML1, 'UTF-8') . '</text>'
     . '</svg>';

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400');
echo $svg;
