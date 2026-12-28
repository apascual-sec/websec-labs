<?php
// Drying line. The file is hung up first, so that the scanner can look at it. The scanner is
// slow. If the file is not a picture, by its name and by its first bytes, it comes down again.
return function (array $file, array $form): array {
    $hung = 'files/' . $file['name'];
    if (!move_uploaded_file($file['tmp_name'], $hung)) {
        refuse('The file could not be kept.');
    }
    usleep(1500000);
    if (!preg_match('/\.(jpe?g|png|gif)$/i', $file['name']) || !starts_like_picture($hung)) {
        unlink($hung);
        refuse('The scanner says that is not a picture. It has been taken down.');
    }
    return ['kept' => $file['name']];
};
