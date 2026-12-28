<?php
/**
 * Who can be asked to call in at the counter: two customers, each signed in to one department.
 * They do not open your page. Each opens the page they always open, in a real browser, and
 * stays two seconds. Loaded by the exploit server.
 */
$settings = require '/etc/websec/app.php';
$counter  = $settings['urls']['app'];
$customer = fn (string $label, string $name, string $department): array => [
    'label' => $label,
    'visit' => fn (string $url): array => [
        [['name' => 'pr_' . $department, 'value' => $settings['sessions'][$name], 'url' => "$counter/$department/", 'path' => "/$department", 'httpOnly' => true, 'sameSite' => 'Lax']],
        [['goto', "$counter/$department/"], ['wait', 2]],
    ],
];

return [
    'agnes'    => $customer('Agnes · calls for her mail at the letters counter (not your page)', 'agnes', 'letters'),
    'bertrand' => $customer('Bertrand · looks at the new stamps (not your page)', 'bertrand', 'stamps'),
];
