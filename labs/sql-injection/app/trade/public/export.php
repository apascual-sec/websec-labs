<?php
// Price list as CSV. The database server writes the file itself (SELECT ... INTO OUTFILE),
// which is much faster than building it row by row here.
require __DIR__ . '/../lib/bootstrap.php';

$cat  = (int) ($_GET['cat'] ?? 1);
$file = sprintf('pricelist-%d-%s.csv', $cat, date('Ymd-His'));
$path = realpath(EXPORT_DIR) . '/' . $file;

$ok = db()->query(
    "SELECT 'sku', 'product', 'minimum_order', 'unit_price_eur'
     UNION ALL
     SELECT sku, name, moq, unit_price FROM trade_prices WHERE category_id = $cat
     INTO OUTFILE '$path' FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\\n'"
);
if ($ok === false) {
    fail();
}
header('Location: /exports/' . $file);
