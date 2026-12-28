<?php
// Album inbox. Anything is welcome, because it goes to files/inbox/ and nothing is ever run
// from there. The customer says what the file should be called.
return function (array $file, array $form): array {
    $name = trim((string) ($form['save_as'] ?? ''));
    $name = $name !== '' ? $name : $file['name'];
    if (strlen($name) > 120 || !@move_uploaded_file($file['tmp_name'], 'files/inbox/' . $name)) {
        refuse('The file could not be kept under that name.');
    }
    return ['kept' => 'inbox/' . $name];
};
