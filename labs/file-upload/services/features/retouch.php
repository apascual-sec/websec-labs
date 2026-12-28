<?php
// Retouching. Whatever makes a name look like a program is taken off it before the file is kept.
return function (array $file, array $form): array {
    $name = str_ireplace(['.php', '.phtml', '.phar'], '', $file['name']);
    if ($name === '' || !move_uploaded_file($file['tmp_name'], 'files/' . $name)) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $name];
};
