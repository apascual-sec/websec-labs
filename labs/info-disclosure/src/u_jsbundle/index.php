<?php
require __DIR__.'/../lib.php';
$slug = 'jsbundle';
$css = ':root{--accent:#a78bfa;--accent-d:#6d4bc7}'
     . '.kb{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:14px 0}'
     . '.kc{background:var(--code);border:1px solid var(--border);border-radius:10px;padding:10px}'
     . '.kc>h4{margin:0 0 9px;font-size:11.5px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;display:flex;justify-content:space-between}'
     . '.kc>h4 span{color:var(--accent-d)}'
     . '.kt{background:var(--panel);border:1px solid var(--border);border-radius:8px;padding:9px 10px;margin-bottom:8px}'
     . '.kt .tt{font-size:12.5px;color:var(--soft)}'
     . '.kt .tm{display:flex;align-items:center;gap:6px;margin-top:8px}'
     . '.chip{font-size:9.5px;padding:2px 7px;border-radius:20px;background:#2a2055;color:#c4b5fd}'
     . '.ava{width:18px;height:18px;border-radius:50%;margin-left:auto;background:linear-gradient(135deg,var(--accent),var(--accent-d))}';
doc_open('TaskFlow', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#16112b"/>
      <?php $cols=['#6d4bc7','#a78bfa','#34d399']; for($c=0;$c<3;$c++){ $x=60+$c*320; ?>
      <g transform="translate(<?=$x?>,0)">
        <rect x="0" y="22" width="280" height="118" rx="10" fill="#1d1640" stroke="#2a2055"/>
        <rect x="16" y="36" width="70" height="8" rx="4" fill="<?=$cols[$c]?>" opacity=".8"/>
        <circle cx="258" cy="40" r="9" fill="#241b4d"/><text x="258" y="44" text-anchor="middle" font-size="11" fill="#a78bfa"><?=($c+1)*2?></text>
        <?php for($k=0;$k<2;$k++){ $ty=58+$k*38; ?>
        <rect x="16" y="<?=$ty?>" width="248" height="30" rx="6" fill="#241b4d"/>
        <rect x="26" y="<?=$ty+8?>" width="150" height="6" rx="3" fill="#312566"/>
        <circle cx="252" cy="<?=$ty+15?>" r="7" fill="#<?=['a78bfa','34d399','fbbf24'][($c+$k)%3]?>"/>
        <?php } ?>
      </g>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">✓</div>
      <div><h1>TaskFlow</h1><div class="tagline">your team's work, organised</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('Everything the front-end can do is in its JavaScript — including things the UI never shows you. Find the admin export and its key, and read the flag.')?>

    <div class="kb">
      <div class="kc"><h4>To do <span>3</span></h4>
        <div class="kt"><div class="tt">Design review for v2</div><div class="tm"><span class="chip">design</span><span class="ava"></span></div></div>
        <div class="kt"><div class="tt">Write release notes</div><div class="tm"><span class="chip">docs</span><span class="ava"></span></div></div>
      </div>
      <div class="kc"><h4>In progress <span>2</span></h4>
        <div class="kt"><div class="tt">Ship v2 API</div><div class="tm"><span class="chip">backend</span><span class="ava"></span></div></div>
        <div class="kt"><div class="tt">Fix login redirect</div><div class="tm"><span class="chip">bug</span><span class="ava"></span></div></div>
      </div>
      <div class="kc"><h4>Done <span>5</span></h4>
        <div class="kt"><div class="tt">Onboarding flow</div><div class="tm"><span class="chip">ux</span><span class="ava"></span></div></div>
        <div class="kt"><div class="tt">Billing webhook</div><div class="tm"><span class="chip">backend</span><span class="ava"></span></div></div>
      </div>
    </div>

    <?=hints_block([
      'The page loads <code>/u_jsbundle/app.min.js</code>. Download it and beautify it: <code>curl -s .../app.min.js | js-beautify -</code> (or prettier).',
      'Grep the readable code for <code>key</code> and <code>/api</code> or <code>export</code>. There\'s a hardcoded <code>x-api-key</code> and an endpoint the buttons never call.',
      'Call it with the key: <code>curl -H "x-api-key: tf_live_8f2a4c90d1" "http://127.0.0.1:8081/u_jsbundle/export.php?admin=1"</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<script src="/u_jsbundle/app.min.js"></script>
<?php doc_close();
