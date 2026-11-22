<?php
require __DIR__.'/../lib.php';
$slug = 'htmlsecret';
$css = ':root{--accent:#38bdf8;--accent-d:#1d6f9c}'
     . '.cd{display:flex;gap:10px;margin:16px 0}'
     . '.cd .u{flex:1;background:var(--code);border:1px solid var(--border);border-radius:10px;padding:12px 0;text-align:center}'
     . '.cd .u b{display:block;font-size:26px;color:var(--accent);font-family:ui-monospace,monospace}'
     . '.cd .u span{font-size:10.5px;color:var(--muted);text-transform:uppercase;letter-spacing:1px}'
     . '.wl{display:flex;align-items:center;gap:8px;margin-top:10px;color:var(--muted);font-size:12.5px}'
     . '.av{display:flex}.av i{width:22px;height:22px;border-radius:50%;border:2px solid var(--panel);margin-left:-7px;background:linear-gradient(135deg,var(--accent),var(--accent-d))}';
doc_open('LaunchPad', $css);
// NOTE: the dev comment, hidden field and inline __CONFIG__ below are the leak.
// They render invisibly — only the page SOURCE gives them away.
?>
<!-- LaunchPad build 2026.11-rc3 — TODO before launch: lock down the beta preview endpoint! -->
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#0c2740"/><stop offset="1" stop-color="#081420"/>
        </linearGradient>
        <radialGradient id="flame" cx="50%" cy="0%" r="100%">
          <stop offset="0" stop-color="#bfe8ff"/><stop offset=".5" stop-color="#38bdf8"/><stop offset="1" stop-color="#1d6f9c" stop-opacity="0"/>
        </radialGradient>
      </defs>
      <rect width="1040" height="160" fill="url(#sky)"/>
      <?php $stars=[[80,30],[160,70],[240,24],[330,54],[470,22],[560,64],[700,30],[780,70],[880,26],[960,58],[130,110],[300,120],[620,116],[840,112],[1000,100]];
      foreach($stars as [$sx,$sy]) echo "<circle cx=\"$sx\" cy=\"$sy\" r=\"1.4\" fill=\"#8fd4f5\" opacity=\".7\"/>"; ?>
      <circle cx="930" cy="150" r="120" fill="#0e2d49" opacity=".6"/>
      <ellipse cx="520" cy="156" rx="260" ry="26" fill="#0a1f33"/>
      <g transform="translate(520,34)">
        <ellipse cx="0" cy="86" rx="30" ry="40" fill="url(#flame)"/>
        <path d="M-15 0 C-26 30 -26 60 -15 78 L15 78 C26 60 26 30 15 0 C8 -14 -8 -14 -15 0 Z" fill="#17384f" stroke="#38bdf8" stroke-width="1.5"/>
        <circle cx="0" cy="30" r="9" fill="#081420" stroke="#8fd4f5" stroke-width="1.5"/>
        <path d="M-15 56 L-30 80 L-15 72 Z" fill="#1d6f9c"/><path d="M15 56 L30 80 L15 72 Z" fill="#1d6f9c"/>
      </g>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">🚀</div>
      <div><h1>LaunchPad</h1><div class="tagline">something big is coming · join the waitlist</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This "coming soon" page leaks more than it renders. Find the hidden endpoint and its key in the page source, and read the flag it guards.')?>

    <h2 style="margin:4px 0 2px;font-size:19px">The future of shipping is almost here.</h2>
    <p class="muted" style="font-size:13.5px;margin:0 0 4px">We go live in:</p>
    <div class="cd">
      <div class="u"><b>07</b><span>days</span></div>
      <div class="u"><b>14</b><span>hours</span></div>
      <div class="u"><b>52</b><span>mins</span></div>
      <div class="u"><b>09</b><span>secs</span></div>
    </div>

    <div class="field"><label>Get early access</label><input id="email" placeholder="you@example.com"></div>
    <input type="hidden" id="buildmeta" value="env=staging;channel=beta;preview=/u_htmlsecret/preview.php">
    <button class="btn">Notify me</button>
    <div class="wl"><span class="av"><i></i><i></i><i></i><i></i></span> 2,431 people already on the waitlist</div>

    <?=hints_block([
      'The rendered page is clean, but the raw HTML isn\'t. View source or <code>curl -s http://127.0.0.1:8080/u_htmlsecret/ | grep -iE "todo|preview|key|config"</code>.',
      'Look at the HTML comment, the <code>&lt;input type="hidden"&gt;</code>, and the inline <code>window.__CONFIG__</code> object — one of them names a preview endpoint and a beta key.',
      'Call the leaked path with the beta key: <code>/u_htmlsecret/preview.php?key=PV-9x3k7q</code>.',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<script>
// LaunchPad front-end config (staging)
window.__CONFIG__ = {env:"staging", previewPath:"/u_htmlsecret/preview.php", betaKey:"PV-9x3k7q", analytics:false};
</script>
<?php doc_close();
