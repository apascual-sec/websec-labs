<?php
require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';
boot();

$fresh = core_products('created_at DESC', 8);
$tiles = [
    'keycaps'     => ['Keycaps', 'Eight colourways in PBT and doubleshot ABS.', 1],
    'switches'    => ['Switches', 'Linear, tactile, clicky and one that whispers.', 12],
    'keyboards'   => ['Keyboards', 'Kits from 40% to tenkeyless, all hot-swap.', 16],
    'accessories' => ['Accessories', 'Cables, mats, lube and the tools to open it all up.', 20],
];

page_open('Keycaps, switches and keyboard kits');
?>
<section class="hero">
  <div>
    <h1>Thock, clack or hush.<br>Pick your sound.</h1>
    <p>Keycap sets, switches and keyboard kits from small makers, tested on our own desks before they go on the shelf.</p>
    <p class="hero-cta"><a class="btn" href="/shop?cat=keycaps">Browse keycaps</a> <a class="btn btn-plain" href="/shop?cat=keyboards">Start with a kit</a></p>
  </div>
  <svg class="hero-art" viewBox="0 0 420 250" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" font-family="Archivo, Arial, sans-serif">
    <?php
    $row1 = [['T', '#FFD84D'], ['H', '#FF8FB1'], ['O', '#86E3B5'], ['C', '#B9A5FF'], ['K', '#8CCBFF']];
    foreach ($row1 as $i => [$letter, $fill]) {
        echo keycap(14 + $i * 79, 22 + ($i % 2) * 14, 72, $fill, $letter);
    }
    echo '<rect x="54" y="146" width="312" height="72" rx="15" fill="#FFFFFF" stroke="#141416" stroke-width="3"/>'
       . '<rect x="66" y="152" width="288" height="52" rx="11" fill="#141416" fill-opacity=".06" stroke="#141416" stroke-opacity=".35" stroke-width="1.5"/>';
    ?>
  </svg>
</section>

<section class="tiles" aria-label="Categories">
<?php foreach ($tiles as $slug => [$label, $blurb, $sample]): ?>
  <a class="tile tile-<?= $slug ?>" href="/shop?cat=<?= $slug ?>">
    <div class="tile-art"><?= product_art(core_product($sample)) ?></div>
    <h2><?= $label ?></h2>
    <p><?= $blurb ?></p>
  </a>
<?php endforeach; ?>
</section>

<section>
  <div class="section-head"><h2>Just landed</h2><a href="/shop?cat=keycaps&amp;sort=created_at+desc">See everything new</a></div>
  <div class="grid">
<?php foreach ($fresh as $product) { echo product_card($product); } ?>
  </div>
</section>

<section class="promise">
  <div><h3>Tested before it is listed</h3><p>Every switch gets a week in a daily-driver board. If it scratches, pings or wobbles, we do not sell it.</p></div>
  <div><h3>Ships in two days</h3><p>Orders placed before 14:00 leave the same afternoon. You get a tracking reference by email.</p></div>
  <div><h3>Thirty days to change your mind</h3><p>Unopened sets and kits go back for a full refund. Opened switch packs go back if at least 60 are unused.</p></div>
</section>
<?php page_close();
