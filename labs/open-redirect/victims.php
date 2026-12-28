<?php
/**
 * Who can be sent to a page on the exploit server: the regular of each door. They open your
 * page in a real browser, already signed in to Usher. Loaded by the exploit server.
 */
require_once '/srv/app/lib/bootstrap.php';

$regular = fn (string $name, string $label): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [[], [['goto', visit_url($name)], ['goto', $url], ['wait', 4]]],
];

return [
    'ada'  => $regular('ada', 'Ada · comes in through the foyer'),
    'bram' => $regular('bram', 'Bram · a seat in the stalls'),
    'cleo' => $regular('cleo', 'Cleo · a seat in the circle'),
    'dov'  => $regular('dov', 'Dov · meets people at the bar'),
    'esme' => $regular('esme', 'Esme · works in the box office'),
    'finn' => $regular('finn', 'Finn · up in the gallery'),
    'gwen' => $regular('gwen', 'Gwen · uses the stage door'),
    'hana' => $regular('hana', 'Hana · the royal box, when it is free'),
];
