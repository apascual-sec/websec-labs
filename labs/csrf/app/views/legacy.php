<section class="oldpage">
  <h1>Settings</h1>
  <p>This is the settings page Tenner had until 2019. It is kept for accounts that never moved to the new one.</p>
  <form method="post" action="/legacy/settings/password">
    <p><label>New password: <input name="password" type="password"></label> <button>Change</button></p>
  </form>
  <p>Signed in as <b><?= h($member['username']) ?></b>. <a href="/account">Go to the new account page</a></p>
</section>
