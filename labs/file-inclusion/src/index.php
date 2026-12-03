<?php require __DIR__.'/lib.php';
$chals  = CHALLENGES();
$solved = solved_set();
$total  = count($chals);
$done   = count(array_intersect($solved, array_column($chals, 0)));
$circ   = 251.2;
$off    = $circ * (1 - ($total ? $done / $total : 0));

page_head('Challenges');
?>
<div class="hero">
  <div>
    <div class="kick">File inclusion range</div>
    <h1>Eight features. Eight ways in.</h1>
    <p>Each page below is an ordinary-looking feature of this app. Every one has a hidden
    file-inclusion flaw — we don't tell you which. Probe the parameter, work out the filter,
    bypass it in the URL, pull the flag and submit it.</p>
  </div>
  <div class="ring">
    <svg width="92" height="92" viewBox="0 0 92 92">
      <circle cx="46" cy="46" r="40" fill="none" stroke="#1c2838" stroke-width="8"/>
      <circle cx="46" cy="46" r="40" fill="none" stroke="#2bd4a0" stroke-width="8"
        stroke-linecap="round" stroke-dasharray="<?=$circ?>" stroke-dashoffset="<?=round($off,1)?>"/>
      <text x="46" y="52" text-anchor="middle" transform="rotate(90 46 46)"
        fill="#c9d4df" font-size="19" font-weight="700"><?=$done?>/<?=$total?></text>
    </svg>
    <span class="lbl">flags found</span>
  </div>
</div>

<?php
if (isset($_GET['ok']))  echo '<div class="note ok">Correct — flag accepted. Progress saved.</div>';
if (isset($_GET['bad'])) echo '<div class="note bad">That flag doesn\'t match any challenge. Keep digging.</div>';
?>

<form class="flagbar" method="post" action="/submit.php">
  <span class="tag">Found a flag?</span>
  <input name="flag" placeholder="FLAG{…}" autocomplete="off">
  <input type="hidden" name="from" value="index">
  <button>Submit</button>
</form>

<div class="grid">
<?php $n = 0; foreach ($chals as [$slug,$name,$path,$param,$diff,$def]): $n++;
  $sv = in_array($slug, $solved, true);
  $href = $path.'?'.$param.'='.rawurlencode($def); ?>
  <a class="card" href="<?=htmlspecialchars($href)?>">
    <div class="no"><?=$n?></div>
    <h3><?=htmlspecialchars($name)?></h3>
    <div class="ep mono">GET <?=htmlspecialchars($path)?>?<b><?=htmlspecialchars($param)?>=</b></div>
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
