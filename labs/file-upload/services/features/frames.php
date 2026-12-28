<?php
// Frames. A frame is an SVG drawing. It is read as XML, entities and all, to find its title
// and its size for the label on the shelf.
return function (array $file, array $form): array {
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'svg') {
        refuse('Frames are .svg drawings.');
    }
    $drawing = new DOMDocument();
    if (!@$drawing->loadXML((string) file_get_contents($file['tmp_name']), LIBXML_NOENT | LIBXML_DTDLOAD | LIBXML_NONET)) {
        refuse('That drawing cannot be read: it is not well-formed XML.');
    }
    $svg = $drawing->documentElement;
    if ($svg === null || $svg->localName !== 'svg') {
        refuse('The drawing has to be an <svg>.');
    }
    $title = trim((string) $drawing->getElementsByTagName('title')->item(0)?->textContent);
    $name  = bin2hex(random_bytes(4)) . '.svg';
    if (!move_uploaded_file($file['tmp_name'], 'files/' . $name)) {
        refuse('The file could not be kept.');
    }
    return ['kept' => $name, 'said' => 'Shelf label: "' . ($title !== '' ? $title : 'untitled') . '", '
        . ($svg->getAttribute('width') ?: '?') . ' by ' . ($svg->getAttribute('height') ?: '?')];
};
