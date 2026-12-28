<p class="eyebrow">Settings</p>
<h1>Settings</h1>
<div class="cards">
  <section class="card">
    <h2>Export subscribers</h2>
    <p>Download everybody on your lists as a CSV file. The file starts with your export key, which other tools need to import it.</p>
    <form method="post" action="/settings/export">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <button class="button">Export as CSV</button>
    </form>
  </section>
  <section class="card">
    <h2>Account</h2>
    <p>Signed in as <strong><?= h($member['username']) ?></strong> on the <?= h($member['plan']) ?> plan.</p>
  </section>
</div>
