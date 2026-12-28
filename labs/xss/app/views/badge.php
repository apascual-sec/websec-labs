<?php $safe = str_replace(['<', '>', "'"], ['&lt;', '&gt;', "\\'"], $name); ?>
<h1>Fair badge maker</h1>
<p class="lede">Going to the Winter Zine Fair? Type your name, print the badge, pin it on.</p>
<form class="filter" action="/badge">
  <label for="name">Name on the badge</label>
  <input id="name" name="name" value="<?= h($name) ?>" maxlength="60">
  <button class="btn small">Make it</button>
</form>
<div class="badge-card">
  <p class="fair">Winter Zine Fair · 2027</p>
  <p class="hello">hello, I am</p>
  <p class="badge-name" id="badge-name"></p>
  <p class="fair">swaps · trades · staples</p>
</div>
<script>
  var badgeName = '<?= $safe ?>';
  document.getElementById('badge-name').textContent = badgeName;
</script>
