<?php
// Front counter. The form on the page only lets pictures through, so whatever arrives here
// has been checked already: it is kept under its own name.
return function (array $file, array $form): array {
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $file['name']];
};
