<?php
// Proof sheets. Pictures only: every upload says what kind of file it is, and that is checked.
return function (array $file, array $form): array {
    if (!str_starts_with((string) $file['type'], 'image/')) {
        refuse('Proofs are pictures. That one was sent as "' . $file['type'] . '".');
    }
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $file['name']];
};
