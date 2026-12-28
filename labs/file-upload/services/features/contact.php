<?php
// Contact sheets. A zip of pictures is unpacked into a folder of its own under files/sheets/,
// and nothing is ever run from there. Each file is written where the archive says it goes.
return function (array $file, array $form): array {
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'zip') {
        refuse('A contact sheet comes as a .zip of pictures.');
    }
    $sheet = 'files/sheets/' . bin2hex(random_bytes(3));
    mkdir($sheet, 0755, true);
    $unpacked = [];
    foreach (zip_entries($file['tmp_name']) as $name => $bytes) {
        if ($name === '' || str_ends_with($name, '/') || strlen($name) > 120) {
            continue;
        }
        @mkdir(dirname($sheet . '/' . $name), 0755, true);
        if (@file_put_contents($sheet . '/' . $name, $bytes) !== false) {
            $unpacked[] = $name;
        }
    }
    if (!$unpacked) {
        refuse('There was nothing to unpack in that archive.');
    }
    return ['said' => 'Unpacked into ' . $sheet . "/:\n" . implode("\n", $unpacked)];
};
