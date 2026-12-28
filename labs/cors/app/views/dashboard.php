<p class="eyebrow">Dashboard</p>
<h1>Good to see you, <?= h(explode(' ', $member['display'])[0]) ?>.</h1>
<div class="cards">
  <section class="card">
    <h2>API key</h2>
    <p class="key"><?= h($member['api_key']) ?></p>
    <p class="hint">Authenticates everything you send. <code>GET /api/v1/account</code></p>
  </section>
  <section class="card">
    <h2>This month</h2>
    <p class="figure"><?= number_format((int) $member['sent']) ?> <small>emails sent</small></p>
    <p class="hint">Sending key <code><?= h($member['sending_key']) ?></code> · <code>GET /api/v1/usage</code></p>
  </section>
  <section class="card">
    <h2>Billing</h2>
    <p class="figure"><?= h($member['plan']) ?></p>
    <p class="hint">Card •••• <?= h($member['card']) ?> · invoice token <code><?= h($member['invoice_token']) ?></code> · <code>GET /api/v1/billing</code></p>
  </section>
  <section class="card">
    <h2>Sending domain</h2>
    <p class="figure"><?= h($member['username']) ?>-mail.test</p>
    <p class="hint">Domain key <code><?= h($member['domain_key']) ?></code> · <code>GET /api/v2/domains</code></p>
  </section>
</div>
