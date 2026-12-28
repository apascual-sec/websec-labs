<?php page_open('How it works', 'how'); ?>
<section class="text">
  <h1>How it works</h1>
  <p class="lead">One lab per vulnerability. Each lab is a full web application, and its levels are features of that application.</p>

  <h2>Start and stop</h2>
  <pre><code>docker compose up -d --build                 # the hub and every lab
docker compose up -d --build sql-injection   # one lab, the hub comes with it
docker compose down                          # stop; the next start deals new flags</code></pre>
  <p>The hub is this page, on <code>127.0.0.1:8000</code>. Each lab publishes its own ports; the list on the front page shows which ones are running.</p>

  <h2>Two ways to play</h2>
  <p><b>Guided</b> tells you where each flag is and what to get, and offers up to three hints. The hints name the idea, never the payload. Use it to learn a technique.</p>
  <p><b>Black box</b> gives you the address of the target and the number of flags, nothing else. You explore the application the way you would in an assessment, and a challenge gets its name when you solve it. Use it to practise finding things.</p>

  <h2>Flags</h2>
  <p>A flag looks like <code>FLAG{sqli_3f9a61c2}</code>. Every level has its own, and each level is fenced off from the others: the flag of one cannot be read through another. Flags are generated when a container is created, so they are different on every machine and nothing in the repository gives them away.</p>
  <p>Paste a flag in any flag box. The hub works out which lab and level it belongs to.</p>

  <h2>When something breaks</h2>
  <p>Some levels let you change data. If a lab ends up in a state you cannot recover from, restart it: <code>docker compose restart &lt;lab&gt;</code> rebuilds its databases and keeps your flags and progress.</p>

  <h2>Scope</h2>
  <p>Everything runs on your own machine and is published on loopback only. The applications are vulnerable on purpose: do not expose their ports, and do not reuse their code.</p>
</section>
<?php page_close();
