<h1>Your account</h1>
<div class="grid">
  <section class="slip">
    <p class="slip-head">Profile</p>
    <form method="post" action="/account/profile" class="stack">
      <?= csrf_field() ?>
      <label for="display">Name</label>
      <input id="display" name="display" value="<?= h($member['display']) ?>" maxlength="60">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="<?= h($member['email']) ?>">
      <button class="button">Save</button>
    </form>
  </section>

  <section class="slip">
    <p class="slip-head">Private note</p>
    <form method="post" action="/account/note" class="stack">
      <?= csrf_field() ?>
      <label for="note">Only you can read this</label>
      <textarea id="note" name="note" rows="3"><?= h($member['note']) ?></textarea>
      <button class="button">Save note</button>
    </form>
  </section>

  <section class="slip">
    <p class="slip-head">Payout account</p>
    <form method="post" action="/account/payout" class="stack">
      <?= csrf_field() ?>
      <label for="payout-iban">IBAN where your housemates pay you back</label>
      <input id="payout-iban" name="iban" value="<?= h($member['iban']) ?>" autocomplete="off">
      <button class="button" id="payout-save">Save account</button>
    </form>
  </section>

  <section class="slip">
    <p class="slip-head">Password</p>
    <form method="post" action="/account/security/password" class="stack" id="password-form">
      <input type="hidden" name="csrf" id="password-csrf">
      <label for="new-password">New password</label>
      <input id="new-password" name="password" type="password" autocomplete="new-password" required>
      <button class="button">Change password</button>
    </form>
    <p class="dim">Account from before 2019? The <a href="/legacy/settings">old settings page</a> still works for you.</p>
  </section>

  <section class="slip wide">
    <p class="slip-head">Webhook</p>
    <form method="post" action="/account/webhook" class="stack">
      <?= csrf_field() ?>
      <label for="url">Tell another service when your balance changes</label>
      <input id="url" name="url" value="<?= h($member['webhook']) ?>" placeholder="https://">
      <button class="button">Save webhook</button>
    </form>
    <p class="dim">A new webhook receives a snapshot of your account straight away, so you can test your end.</p>
  </section>
</div>
<script src="/account/session.js"></script>
<script src="/assets/account.js"></script>
