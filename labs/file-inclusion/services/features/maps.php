<?php
// Map sheets. They are in sheets/, and nobody leaves that folder: ".." is refused.
$sheet = $_GET['sheet'] ?? 'north.txt';

section_head('maps', 'Hand-drawn sheets of the valley, one per square. Print them, fold them, lose them.');
picks('maps', 'sheet', ['north.txt' => 'North sheet', 'south.txt' => 'South sheet'], $sheet);

if (str_contains($sheet, '..')) {
    refuse('Sheet names cannot contain "..".');
} else {
    chdir('sheets');
    echo '<pre class="doc">';
    readfile($sheet);
    echo '</pre>';
}
