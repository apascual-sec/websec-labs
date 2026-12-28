<?php
/** Builds Dogear's shelf from scratch. Run by the entrypoint on every start, as the web user. */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

@unlink(DB_FILE);
db()->exec('CREATE TABLE links (id INTEGER PRIMARY KEY, url TEXT NOT NULL, title TEXT NOT NULL, note TEXT NOT NULL, created INTEGER NOT NULL)');
$add = db()->prepare('INSERT INTO links (url, title, note, created) VALUES (?, ?, ?, ?)');
foreach ([
    ['https://longreads.example/the-last-lighthouse-keeper', 'The last lighthouse keeper', 'Forty years of weather logs, written by hand, and the man who would rather not retire.'],
    ['https://bread.example/why-your-starter-died', 'Why your starter died', 'It was the tap water. It is always the tap water.'],
    ['https://maps.example/streets-named-after-nobody', 'Streets named after nobody', 'A city renamed 300 streets in one afternoon. Nobody told the postmen.'],
    ['https://tools.example/a-field-guide-to-screwdrivers', 'A field guide to screwdrivers', 'There are eleven kinds and you own the wrong one.'],
    ['https://night.example/what-the-night-bus-knows', 'What the night bus knows', 'Route N62, 3 a.m., and the regulars who ride it to stay warm.'],
    ['https://type.example/the-comma-that-cost-a-million', 'The comma that cost a million', 'A contract, a missing comma and four years in court.'],
    ['https://birds.example/pigeons-are-better-at-this-than-you', 'Pigeons are better at this than you', 'Homing, counting and telling a Monet from a Picasso.'],
    ['https://radio.example/numbers-stations-still-on-air', 'Numbers stations, still on air', 'Somebody is still reading five-digit groups into the night.'],
    ['https://garden.example/the-year-of-the-bean', 'The year of the bean', 'Plot 31B, twelve months, one very good harvest.'],
] as $i => [$url, $title, $note]) {
    $add->execute([$url, $title, $note, time() - 86400 * (9 - $i)]);
}
echo "[seed] 9 links on the shelf\n";
