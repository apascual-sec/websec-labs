<?php
// Print orders. Anything can be printed, except the kinds of file on this list.
return function (array $file, array $form): array {
    $banned    = ['php', 'php3', 'php4', 'php5', 'php7', 'pht', 'phps', 'cgi', 'pl', 'py', 'rb', 'sh', 'exe'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($extension, $banned, true)) {
        refuse('The lab does not print .' . $extension . ' files.');
    }
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $file['name']];
};
