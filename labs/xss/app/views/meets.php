<?php $cities = array_values(array_unique(array_column($meets, 'city'))); ?>
<h1>Swap meets</h1>
<p class="lede">Tables, tea and a lot of paper. Pick a city or see them all.</p>
<p class="tags big">
  <?php foreach ($cities as $city): ?>
  <a class="tag" href="/meets#city=<?= h(rawurlencode($city)) ?>"><?= h($city) ?></a>
  <?php endforeach; ?>
</p>
<p id="picked" class="found" hidden></p>
<table class="meets">
  <thead><tr><th>When</th><th>City</th><th>Where</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($meets as $meet): ?>
  <tr data-city="<?= h($meet['city']) ?>">
    <td><?= h(date('D j M', strtotime($meet['day']))) ?></td>
    <td><?= h($meet['city']) ?></td>
    <td><?= h($meet['venue']) ?></td>
    <td class="dim"><?= h($meet['note']) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<script src="/assets/meets.js"></script>
