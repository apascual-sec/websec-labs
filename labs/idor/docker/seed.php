<?php
/**
 * Builds Pawprint's database from scratch. Run by the entrypoint on every start, as the web
 * user, with the flags of this container in LAB_FLAGS (JSON: challenge id => flag).
 *
 * The clinic's records are the same on every start (the generator is seeded with a constant);
 * only the flags and the card identifiers change.
 */
declare(strict_types=1);
require '/srv/app/lib/bootstrap.php';

$flags = json_decode((string) getenv('LAB_FLAGS'), true) ?: [];
$flag  = fn(string $id): string => (string) ($flags[$id] ?? 'FLAG{idor_unset}');

@unlink(DB_FILE);
db()->exec(<<<SQL
CREATE TABLE clients (
    id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL, name TEXT NOT NULL,
    email TEXT NOT NULL DEFAULT '', card TEXT UNIQUE NOT NULL, billing_profile_id INTEGER NOT NULL DEFAULT 0,
    joined TEXT NOT NULL DEFAULT '');
CREATE TABLE sessions (token TEXT PRIMARY KEY, client_id INTEGER NOT NULL, created INTEGER NOT NULL);
CREATE TABLE pets (
    id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL, name TEXT NOT NULL, species TEXT NOT NULL,
    breed TEXT NOT NULL, born TEXT NOT NULL, chip TEXT NOT NULL, notes TEXT NOT NULL);
CREATE TABLE sitters (pet_id INTEGER NOT NULL, client_id INTEGER NOT NULL, PRIMARY KEY (pet_id, client_id));
CREATE TABLE care_plans (pet_id INTEGER PRIMARY KEY, plan TEXT NOT NULL);
CREATE TABLE invoices (id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL, pet_id INTEGER NOT NULL, issued TEXT NOT NULL, label TEXT NOT NULL, cents INTEGER NOT NULL, note TEXT NOT NULL);
CREATE TABLE certificates (number TEXT PRIMARY KEY, client_id INTEGER NOT NULL, pet_id INTEGER NOT NULL, vaccine TEXT NOT NULL, given TEXT NOT NULL, remarks TEXT NOT NULL);
CREATE TABLE results (id INTEGER PRIMARY KEY, ref TEXT NOT NULL DEFAULT '', client_id INTEGER NOT NULL, pet_id INTEGER NOT NULL, test TEXT NOT NULL, taken TEXT NOT NULL, summary TEXT NOT NULL);
CREATE INDEX results_ref ON results (ref);
CREATE TABLE prescriptions (id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL, pet_id INTEGER NOT NULL, drug TEXT NOT NULL, dose TEXT NOT NULL, issued TEXT NOT NULL, pharmacy_note TEXT NOT NULL);
CREATE TABLE visits (id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL, pet_id INTEGER NOT NULL, day TEXT NOT NULL, vet TEXT NOT NULL, reason TEXT NOT NULL, notes TEXT NOT NULL);
CREATE TABLE cards (card TEXT PRIMARY KEY, tier TEXT NOT NULL, points INTEGER NOT NULL, pickup_code TEXT NOT NULL);
CREATE TABLE statements (client_id INTEGER PRIMARY KEY, memo TEXT NOT NULL);
CREATE TABLE billing_profiles (id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL, company TEXT NOT NULL, address TEXT NOT NULL, vat TEXT NOT NULL, po_code TEXT NOT NULL);
CREATE TABLE spotlight (pet_id INTEGER PRIMARY KEY);
SQL);

mt_srand(20261228);
$pick = fn(array $from) => $from[mt_rand(0, count($from) - 1)];
$year = (int) date('Y');
$day  = fn(): string => sprintf('%d-%02d-%02d', $year - mt_rand(0, 1), mt_rand(1, 12), mt_rand(1, 28));

// ---- the clinic's clients: [username, name, pet, species, breed, born] ----------------------
$people = [
    ['wilhelmina', 'Wilhelmina Prowse',       'Crumpet',   'Dog',      'Border terrier',     2019],
    ['anselm',     'Anselm Okoro',            'Fig',       'Cat',      'Domestic shorthair', 2021],
    ['dorothea',   'Dorothea Vance',          'Pickle',    'Ferret',   'Sable',              2023],
    ['leopold',    'Leopold Strand',          'Marzipan',  'Rabbit',   'Mini lop',           2022],
    ['saoirse',    'Saoirse Bellamy',         'Tuppence',  'Dog',      'Whippet',            2018],
    ['odalys',     'Odalys Brandt',           'Pistachio', 'Cat',      'Russian blue',       2016],
    ['thaddeus',   'Thaddeus Moorcroft',      'Bramble',   'Dog',      'Springer spaniel',   2020],
    ['teodor',     'Teodor Lindqvist',        'Ravioli',   'Dog',      'Dachshund',          2019],
    ['clementine', 'Clementine Ashby',        'Saffron',   'Cat',      'Ginger tabby',       2017],
    ['marguerite', 'Marguerite Achebe',       'Dumpling',  'Rabbit',   'Flemish giant',      2022],
    ['percival',   'Percival Hargreave',      'Otto',      'Dog',      'Schnauzer',          2015],
    ['casimir',    'Casimir Dufour',          'Noodle',    'Dog',      'Greyhound',          2018],
    ['isolde',     'Isolde Ravenscroft',      'Tansy',     'Cat',      'Maine coon',         2020],
    ['henrietta',  'Henrietta Solberg',       'Juniper',   'Dog',      'Labrador',           2014],
    ['ignatius',   'Ignatius Ferro',          'Admiral',   'Parrot',   'African grey',       2009],
    ['rosalind',   'Rosalind Okonkwo-Hale',   'Brisket',   'Dog',      'English bulldog',    2017],
    ['bartholomew', 'Bartholomew Nkemelu',    'Gnocchi',   'Cat',      'British shorthair',  2019],
    ['philippa',   'Philippa Castellanos',    'Mango',     'Tortoise', 'Hermann\'s',         1985],
    ['shelter',    'Harbour Lane Dog Shelter', 'Kennel block A', 'Dog', 'Various',           2024],
    ['evander',    'Evander Pryce',           'Sprout',    'Rabbit',   'Dutch',              2023],
    ['ottilie',    'Ottilie Fairweather',     'Mochi',     'Cat',      'Ragdoll',            2021],
    ['lysander',   'Lysander Achterberg',     'Truffle',   'Dog',      'Lagotto',            2022],
    ['cordelia',   'Cordelia Nwosu',          'Pepper',    'Ferret',   'Albino',             2022],
    ['ambrose',    'Ambrose Tillingham',      'Clove',     'Cat',      'Bengal',             2018],
    ['winifred',   'Winifred Zielinski',      'Barley',    'Dog',      'Beagle',             2016],
    ['florian',    'Florian Delacroix',       'Quince',    'Parrot',   'Cockatiel',          2020],
];
$companies = [
    'shelter' => ['Harbour Lane Dog Shelter', 'Unit 3, Harbour Lane', 'GB 482 9911 07'],
    'percival' => ['Hargreave & Daughters, Saddlers', '2 Tannery Row', 'GB 310 4457 62'],
    'isolde' => ['Ravenscroft Cattery', 'Mill House, Saltmarsh Road', 'GB 771 2096 18'],
    'winifred' => ['Zielinski Farm Park', 'Fenwick Lane', 'GB 598 3340 21'],
];
$petNotes   = ['Nervous with strangers. Approach from the side.', 'Loves the scales, hates the thermometer.', 'Needs a muzzle for nail trims.', 'Will do anything for cheese.', 'Travels badly. Offer water on arrival.', 'Sheds on the vet. Every time.'];
$plans      = ['Nothing booked for today.', 'Fasting from midnight for tomorrow\'s procedure.', 'Short walks only. Medication at 8 and 8.', 'Bandage change this afternoon.', 'Weigh-in at reception, no appointment needed.'];
$labels     = ['Annual check-up', 'Booster vaccination', 'Dental scale and polish', 'Nail trim', 'X-ray, left hind leg', 'Microchip', 'Flea treatment', 'Stitches removed', 'Blood panel', 'Ear infection: drops and follow-up', 'Neutering', 'Overnight observation'];
$deskNotes  = ['Paid by card at the desk.', 'Insurance claim sent.', 'Paid in two instalments.', 'Discount for the second pet applied.', 'Owner asked for an itemised copy.', 'Paid by bank transfer.'];
$vaccines   = ['Rabies', 'Annual booster', 'Kennel cough', 'Leptospirosis', 'Feline leukaemia', 'Myxomatosis'];
$remarks    = ['No reaction observed.', 'Mild swelling at the site, gone by evening.', 'Next dose due in twelve months.', 'Travel pass not requested.', 'Given with the annual check-up.'];
$tests      = ['Routine blood panel', 'Urinalysis', 'Thyroid check', 'Skin scrape', 'Faecal sample', 'Allergy panel'];
$summaries  = ['All values within the normal range.', 'Slightly raised liver enzymes. Recheck in a month.', 'Negative.', 'Mites found. Treatment started.', 'Mild dehydration. Encourage drinking.'];
$drugs      = ['Flea and tick drops', 'Ear drops', 'Antibiotic tablets', 'Joint supplement', 'Eye ointment', 'Worming paste', 'Anti-inflammatory syrup'];
$doses      = ['One a day with food', 'Twice a day for a week', 'One pipette a month', 'Three drops in each ear, morning and night', 'Half a tablet at bedtime'];
$pharmacy   = ['Over the counter. No code needed.', 'Repeat allowed twice.', 'Keep refrigerated.', 'Give the leaflet with it.'];
$reasons    = ['Check-up', 'Limping', 'Vaccination', 'Off food', 'Itchy ears', 'Post-op review', 'Weight check'];
$visitNotes = ['Weighed and examined. Nothing to worry about.', 'Stitches healing well. Cone stays on for three more days.', 'Owner advised to cut down on treats.', 'Booked for a dental next month.', 'Ears cleaned. Drops prescribed.'];
$vets       = ['Dr. Amara Whitlock', 'Dr. Jonas Pettifer', 'Dr. Ines Calloway'];
$tiers      = ['Kitten', 'Kitten', 'Silver', 'Silver', 'Gold'];

$db = db();
$db->beginTransaction();
$nobody = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT, ['cost' => 4]);
$client = [];    // username => client number
$petOf  = [];    // username => pet number
foreach ($people as $index => [$username, $name, $pet, $species, $breed, $born]) {
    $id   = $index + 1;
    $card = uuid4();
    q('INSERT INTO clients (id, username, password, name, email, card, billing_profile_id, joined) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
      [$id, $username, $nobody, $name, $username . '@example.test', $card, 300 + $id, (string) mt_rand(2012, $year - 1)]);
    q('INSERT INTO pets (client_id, name, species, breed, born, chip, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, $pet, $species, $breed, (string) $born, '9851' . mt_rand(10000000, 99999999), $pick($petNotes)]);
    $client[$username] = $id;
    $petOf[$username]  = (int) $db->lastInsertId();
    q('INSERT INTO care_plans (pet_id, plan) VALUES (?, ?)', [$petOf[$username], $pick($plans)]);
    q('INSERT INTO cards (card, tier, points, pickup_code) VALUES (?, ?, ?, ?)', [$card, $pick($tiers), mt_rand(2, 190) * 10, 'Nothing to collect.']);
    q('INSERT INTO statements (client_id, memo) VALUES (?, ?)', [$id, $pick(['Pays at the desk.', 'Pays by card.', 'Insurance pays directly.', 'Monthly account.'])]);
    [$company, $address, $vat] = $companies[$username] ?? [$name, mt_rand(1, 90) . ' ' . $pick(['Quay Street', 'Saltmarsh Road', 'Ropewalk', 'Fenwick Lane', 'Tannery Row']), ''];
    q('INSERT INTO billing_profiles (id, client_id, company, address, vat, po_code) VALUES (?, ?, ?, ?, ?, ?)', [300 + $id, $id, $company, $address, $vat, $vat === '' ? '' : 'PO-' . mt_rand(1000, 9999)]);
}
// A second pet for a few households.
foreach ([['saoirse', 'Thimble', 'Cat', 'Tortoiseshell', 2022], ['thaddeus', 'Moss', 'Dog', 'Springer spaniel', 2023], ['ottilie', 'Udon', 'Cat', 'Ragdoll', 2023]] as [$username, $pet, $species, $breed, $born]) {
    q('INSERT INTO pets (client_id, name, species, breed, born, chip, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$client[$username], $pet, $species, $breed, (string) $born, '9851' . mt_rand(10000000, 99999999), $pick($petNotes)]);
    q('INSERT INTO care_plans (pet_id, plan) VALUES (?, ?)', [(int) $db->lastInsertId(), $pick($plans)]);
}
$usernames = array_keys($client);
$someone   = function () use ($usernames, $pick, $client, $petOf): array {
    $username = $pick($usernames);
    return [$client[$username], $petOf[$username]];
};

// ---- the records ----------------------------------------------------------------------------
for ($id = 1001; $id <= 1042; $id++) {
    [$who, $pet] = $someone();
    q('INSERT INTO invoices (id, client_id, pet_id, issued, label, cents, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, $who, $pet, $day(), $pick($labels), mt_rand(18, 420) * 100, $pick($deskNotes)]);
}
for ($n = 1; $n <= 164; $n++) {
    [$who, $pet] = $someone();
    q('INSERT INTO certificates (number, client_id, pet_id, vaccine, given, remarks) VALUES (?, ?, ?, ?, ?, ?)',
      [sprintf('PP-%d-%04d', $year, $n), $who, $pet, $pick($vaccines), $day(), $pick($remarks)]);
}
for ($id = 1; $id <= 58; $id++) {
    [$who, $pet] = $someone();
    q('INSERT INTO results (id, ref, client_id, pet_id, test, taken, summary) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, md5((string) $id), $who, $pet, $pick($tests), $day(), $pick($summaries)]);
}
for ($id = 5001; $id <= 5040; $id++) {
    [$who, $pet] = $someone();
    q('INSERT INTO prescriptions (id, client_id, pet_id, drug, dose, issued, pharmacy_note) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, $who, $pet, $pick($drugs), $pick($doses), $day(), $pick($pharmacy)]);
}
for ($id = 201; $id <= 260; $id++) {
    [$who, $pet] = $someone();
    q('INSERT INTO visits (id, client_id, pet_id, day, vet, reason, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, $who, $pet, $day(), $pick($vets), $pick($reasons), $pick($visitNotes)]);
}

// ---- one record per challenge, each reachable through its own feature only ------------------
$own = fn(string $username): array => [$client[$username], $petOf[$username]];
q('UPDATE invoices SET client_id = ?, pet_id = ?, label = ?, cents = 38600, note = ? WHERE id = 1017',
  [...$own('odalys'), 'Dental extraction under anaesthetic', 'Paid in cash. Receipt code ' . $flag('invoice') . '. Keep it for the insurance claim.']);
q('UPDATE certificates SET client_id = ?, pet_id = ?, vaccine = ?, remarks = ? WHERE number = ?',
  [...$own('teodor'), 'Rabies', 'Travel pass issued. Border control code ' . $flag('certificate') . '.', sprintf('PP-%d-0093', $year)]);
q('UPDATE results SET client_id = ?, pet_id = ?, test = ?, summary = ? WHERE id = 37',
  [...$own('marguerite'), 'Biopsy', 'Sent to the reference laboratory. Access code for their portal: ' . $flag('labresult')]);
q('UPDATE care_plans SET plan = ? WHERE pet_id = ?',
  ['Staying overnight in the aviary. Handover word for the night nurse: ' . $flag('careplan'), $petOf['ignatius']]);
q('UPDATE prescriptions SET client_id = ?, pet_id = ?, drug = ?, dose = ?, pharmacy_note = ? WHERE id = 5023',
  [...$own('rosalind'), 'Tramadol 50 mg', 'One tablet twice a day for five days', 'Controlled item. Collection code ' . $flag('print') . '. Hand over to the owner only.']);
q('UPDATE pets SET notes = ? WHERE id = ?',
  ['Boards in kennel 4 every August. Door code ' . $flag('sitter') . '. Walks at 7 and at 5.', $petOf['casimir']]);
q('UPDATE statements SET memo = ? WHERE client_id = ?',
  ['Direct debit on the 1st of the month. Mandate reference ' . $flag('statement') . '.', $client['henrietta']]);
q('UPDATE visits SET client_id = ?, pet_id = ?, vet = ?, reason = ?, notes = ? WHERE id = 233',
  [...$own('bartholomew'), 'Dr. Ines Calloway', 'Second opinion', 'Owner to ring Dr. Calloway on the private line. PIN ' . $flag('visit') . '.']);
q('UPDATE cards SET tier = ?, points = 1840, pickup_code = ? WHERE card = (SELECT card FROM clients WHERE id = ?)',
  ['Gold', 'Hamper for the pet of the month. Pickup code ' . $flag('card'), $client['philippa']]);
q('INSERT INTO spotlight (pet_id) VALUES (?)', [$petOf['philippa']]);
q('UPDATE billing_profiles SET po_code = ? WHERE client_id = ?', [$flag('billing'), $client['shelter']]);
$db->commit();

echo '[idor] database ready: ', (int) row('SELECT COUNT(*) AS n FROM clients')['n'], ' clients, ',
     (int) row('SELECT COUNT(*) AS n FROM pets')['n'], " pets\n";
