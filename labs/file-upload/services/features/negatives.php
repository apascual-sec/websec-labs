<?php
// Negatives. The name has to say that the file is a picture.
return function (array $file, array $form): array {
    if (!preg_match('/\.(jpe?g|png|gif)/i', $file['name'])) {
        refuse('Negatives are scanned as .jpg, .png or .gif.');
    }
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $file['name']];
};
