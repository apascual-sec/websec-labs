<h1>Shelf widget</h1>
<p class="lede">Put the newest zines on your own site. This page is the widget: load it in a frame or a window and talk to it.</p>
<div class="widget-frame">
  <h2 id="shelf-title">New on Staplebound</h2>
  <ul id="shelf-list" class="plain-list"><li class="dim">Loading…</li></ul>
</div>
<h2 class="rule">Talking to the widget</h2>
<p>The page that opened the widget can change its heading and its colour with a message:</p>
<pre class="code">shelf.postMessage({ kind: 'shelf-title', title: 'Zines I would swap for' }, '*');
shelf.postMessage({ kind: 'shelf-accent', colour: '#17877f' }, '*');</pre>
<p class="dim">The list itself comes from <code>/api/zines?callback=…</code>, which you can also call from your own page.</p>
<script src="/assets/widget.js"></script>
<script src="/api/zines?callback=showShelf"></script>
