<?php
// Flatbed scans. Names can lie, so the file is opened: it has to start like a JPEG, a PNG or a GIF.
return function (array $file, array $form): array {
    if (!starts_like_picture($file['tmp_name'])) {
        refuse('That file does not start like a JPEG, a PNG or a GIF.');
    }
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $file['name']];
};
