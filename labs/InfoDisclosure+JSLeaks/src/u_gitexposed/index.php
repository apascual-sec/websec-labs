<?php
require __DIR__.'/../lib.php';
$slug = 'gitexposed';
$css = ':root{--accent:#fb923c;--accent-d:#c26a1d}'
     . '.post{display:grid;grid-template-columns:1fr 200px;gap:18px;margin:14px 0}'
     . '@media(max-width:620px){.post{grid-template-columns:1fr}}'
     . '.post article h2{color:var(--text);margin:0 0 4px;font-size:18px}'
     . '.post .by{color:var(--muted);font-size:12px;margin-bottom:10px}'
     . '.post article p{color:var(--soft);font-size:13.5px;line-height:1.7;margin:0 0 10px}'
     . '.side{border-left:1px solid var(--border);padding-left:16px}'
     . '.side h5{margin:0 0 8px;font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}'
     . '.side a{display:block;color:var(--soft);font-size:12.5px;padding:5px 0;border-bottom:1px solid var(--border)}'
     . '.side a span{display:block;color:var(--muted);font-size:10.5px}'
     . '.tagrow{display:flex;gap:6px;margin-top:4px}.tagrow .t{font-size:10px;padding:2px 8px;border-radius:20px;background:#2a1a0a;color:#fb923c;border:1px solid #3d2810}';
doc_open('DevBlog', $css);
?>
<div class="lab">
  <div class="scene">
    <svg viewBox="0 0 1040 160" width="100%" height="160" preserveAspectRatio="xMidYMid slice">
      <rect width="1040" height="160" fill="#1e1206"/>
      <rect x="40" y="26" width="620" height="108" rx="9" fill="#2a1a0a" stroke="#c26a1d"/>
      <rect x="60" y="42" width="340" height="14" rx="4" fill="#fb923c" opacity=".7"/>
      <rect x="60" y="66" width="200" height="7" rx="3" fill="#4a3012"/>
      <?php for($k=0;$k<4;$k++){ ?><rect x="60" y="<?=84+$k*12?>" width="<?=560-($k*40)?>" height="6" rx="3" fill="#3d2810"/><?php } ?>
      <rect x="690" y="26" width="310" height="108" rx="9" fill="#241607" stroke="#3d2810"/>
      <?php for($k=0;$k<3;$k++){ ?>
        <rect x="708" y="<?=42+$k*32?>" width="180" height="8" rx="3" fill="#4a3012"/>
        <rect x="708" y="<?=54+$k*32?>" width="110" height="6" rx="3" fill="#311f0c"/>
      <?php } ?>
    </svg>
  </div>

  <div class="app">
    <div class="apphead">
      <div class="logo">✎</div>
      <div><h1>DevBlog</h1><div class="tagline">notes on code &amp; infra · deployed straight from git</div></div>
      <span class="state <?=is_solved($slug)?'solved':''?>"><?=is_solved($slug)?'solved ✓':'unsolved'?></span>
    </div>

    <?=objective('This blog is deployed from a git working tree and the repo metadata came along for the ride. Recover it, dig through the history, and read the flag a careless commit left behind.')?>

    <div class="post">
      <article>
        <h2>Deploying a tiny blog with just <code>git pull</code></h2>
        <div class="by">by m. · 3 days ago · 4 min read</div>
        <p>I keep this blog deliberately boring: no CI, no build step, no containers. I SSH in, run
        <code>git pull</code>, and it's live. The whole site is the working tree sitting in the web root.</p>
        <p>Had a small scare last week — pushed a commit with the database password still hardcoded in
        <code>config.php</code>. Rotated the creds and removed it the next commit, so no harm done. Lesson
        learned: secrets go in the environment from now on.</p>
        <div class="tagrow"><span class="t">devops</span><span class="t">git</span><span class="t">php</span></div>
      </article>
      <aside class="side">
        <h5>Recent posts</h5>
        <a href="#">Switching to env vars<span>5 days ago</span></a>
        <a href="#">A cheap VPS setup<span>2 weeks ago</span></a>
        <a href="#">Why I dropped Docker<span>1 month ago</span></a>
      </aside>
    </div>

    <?=hints_block([
      'Deploying a working tree often drops the <code>.git</code> folder in the web root. Check: <code>curl -s http://127.0.0.1:8080/u_gitexposed/.git/HEAD</code>.',
      'If it\'s there, pull the whole repo: <code>git-dumper http://127.0.0.1:8080/u_gitexposed/.git ./loot</code>.',
      'Audit the history — a secret added and then "removed" still lives in the earlier commit: <code>cd loot; git log --all --oneline; git show &lt;first-commit&gt;</code> (or <code>git log --all -p</code>).',
    ])?>

    <?=submit_form($slug)?>
    <a class="back" href="/">← all labs</a>
  </div>
</div>
<?php doc_close();
