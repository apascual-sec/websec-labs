<h1>Your account</h1>
<div class="two-up">
  <section>
    <h2 class="rule">Collection code</h2>
    <p class="secret"><code><?= h($member['code']) ?></code></p>
    <p class="dim">This code opens the parcel locker when a swap arrives. It is yours alone: tell nobody.</p>

    <h2 class="rule">Profile</h2>
    <form method="post" action="/account/profile" class="stack">
      <label for="display">Name on your card</label>
      <input id="display" name="display" value="<?= h($member['display']) ?>" maxlength="80">
      <label for="city">City</label>
      <input id="city" name="city" value="<?= h($member['city']) ?>" maxlength="60">
      <label for="bio">About you</label>
      <textarea id="bio" name="bio" rows="3" maxlength="600"><?= h($member['bio']) ?></textarea>
      <label for="website">Website</label>
      <input id="website" name="website" value="<?= h($member['website']) ?>" placeholder="https://">
      <button class="btn">Save profile</button>
    </form>
    <p><a class="textlink" href="/member/<?= h($member['username']) ?>">See your public profile</a></p>

    <h2 class="rule">Say hello</h2>
    <form method="post" action="/account/verify" class="inline-action">
      <button class="btn">Ask for the verified stamp</button>
      <span class="dim">Bram reads your profile and follows your website link.</span>
    </form>
    <form method="post" action="/account/maker-request" class="inline-action">
      <button class="btn"><?= $member['maker_request'] ? 'Ask again for maker status' : 'Ask for maker status' ?></button>
      <span class="dim">Reviewed in the console by the admin.</span>
    </form>
  </section>

  <section>
    <h2 class="rule">Your zines</h2>
    <?php if (!$zines): ?><p class="empty">You have not listed anything yet.</p><?php endif; ?>
    <ul class="plain-list">
      <?php foreach ($zines as $zine): ?>
      <li><a href="/zine/<?= (int) $zine['id'] ?>"><?= h($zine['title']) ?></a> <span class="dim"><?= $zine['status'] === 'listed' ? 'on the shelf' : 'waiting for a look' ?></span></li>
      <?php endforeach; ?>
    </ul>

    <h2 class="rule">List a zine</h2>
    <form method="post" action="/account/zines" enctype="multipart/form-data" class="stack">
      <label for="title">Title</label>
      <input id="title" name="title" maxlength="80" required>
      <label for="tagline">One line about it</label>
      <input id="tagline" name="tagline" maxlength="140">
      <label for="description">Description <span class="dim">simple formatting is allowed: &lt;p&gt;, &lt;b&gt;, &lt;em&gt;, &lt;img&gt;</span></label>
      <textarea id="description" name="description" rows="5"></textarea>
      <fieldset class="checks">
        <legend>Tags</legend>
        <?php foreach (TAGS as $tag): ?>
        <label><input type="checkbox" name="tags[]" value="<?= h($tag) ?>"> <?= h($tag) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <label for="pages">Pages</label>
      <input id="pages" name="pages" type="number" min="1" max="400" value="16">
      <label for="cover">Cover <span class="dim">PNG, JPG, GIF or SVG, optional</span></label>
      <input id="cover" name="cover" type="file" accept=".png,.jpg,.jpeg,.gif,.svg">
      <button class="btn">List it</button>
    </form>
  </section>
</div>
