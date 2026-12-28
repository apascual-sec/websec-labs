<?php
// Labels. The careful desk: the name has to end in a picture's extension, the file has to
// start like a picture, and it is kept in files/prints/, where nothing is ever run. Then the
// label is printed, with the checksum of the print on it.
return function (array $file, array $form): array {
    if (!in_array(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'], true)) {
        refuse('Prints are .jpg, .jpeg, .png or .gif.');
    }
    if (!starts_like_picture($file['tmp_name'])) {
        refuse('That file does not start like a JPEG, a PNG or a GIF.');
    }
    if (!move_uploaded_file($file['tmp_name'], 'files/prints/' . $file['name'])) {
        refuse('The file could not be kept.');
    }
    $label = (string) shell_exec('sha1sum files/prints/' . $file['name'] . ' 2>&1');
    return ['kept' => 'prints/' . $file['name'], 'said' => "Label:\n" . $label];
};
