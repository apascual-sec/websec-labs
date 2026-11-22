<?php require __DIR__.'/lib.php';
$labs   = LABS();
$solved = solved_set();
$total  = count($labs);
$done   = count(array_intersect($solved, array_column($labs, 0)));
$circ   = 251.2;
$off    = $circ * (1 - ($total ? $done / $total : 0));

page_head('Labs');
?>
<div class="hero">
  <div>
    <div class="kick">Information-disclosure range</div>
    <h1>Nine sites. Each one talking too much.</h1>
    <p>Every page below is an ordinary site that leaks something it shouldn't — in its HTML, its
    JavaScript, a file it left exposed, or an error it shows too freely. Find what's leaking, read
    it, and follow it to the flag. Recon first, exploit second. We never tell you where to look.</p>
  </div>
  <div class="ring">
    <svg width="92" height="92" viewBox="0 0 92 92">
      <circle cx="46" cy="46" r="40" fill="none" stroke="#1c2838" stroke-width="8"/>
      <circle cx="46" cy="46" r="40" fill="none" stroke="#ff6a4d" stroke-width="8"
        stroke-linecap="round" stroke-dasharray="<?=$circ?>" stroke-dashoffset="<?=round($off,1)?>"/>
      <text x="46" y="52" text-anchor="middle" transform="rotate(90 46 46)"
        fill="#c9d4df" font-size="19" font-weight="700"><?=$done?>/<?=$total?></text>
    </svg>
    <span class="lbl">flags found</span>
  </div>
</div>

<div class="backend">
  <span class="b"><b>Backend:</b> PHP 8.2 + Apache</span>
  <span class="b"><b>Toolkit:</b> curl · grep · js-beautify · git-dumper · gitleaks</span>
  <span class="b"><b>Scope:</b> loopback only · intentionally leaky</span>
</div>

<?php
if (isset($_GET['ok']))  echo '<div class="note ok">Correct — flag accepted. Progress saved.</div>';
if (isset($_GET['bad'])) echo '<div class="note bad">That flag doesn\'t match any lab. Keep digging.</div>';
?>

<form class="flagbar" method="post" action="/submit.php">
  <span class="tag">Found a flag?</span>
  <input name="flag" placeholder="FLAG{…}" autocomplete="off">
  <input type="hidden" name="from" value="index">
  <button>Submit</button>
</form>

<div class="grid">
<?php $n = 0; foreach ($labs as [$slug,$name,$path,$kick,$diff]): $n++;
  $sv = in_array($slug, $solved, true); ?>
  <a class="card" href="<?=htmlspecialchars($path)?>">
    <div class="no"><?=$n?></div>
    <h3><?=htmlspecialchars($name)?></h3>
    <div class="ep"><?=htmlspecialchars($kick)?></div>
    <div class="meta">
      <div class="dots">
        <?php for ($i=1;$i<=3;$i++) echo '<i class="'.($i<=$diff?'on':'').'"></i>'; ?>
      </div>
      <span class="pill <?=$sv?'solved':'open'?>"><?=$sv?'solved ✓':'unsolved'?></span>
    </div>
  </a>
<?php endforeach; ?>
</div>
<?php page_foot();
