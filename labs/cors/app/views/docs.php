<?php $app = cfg('app_url'); ?>
<p class="eyebrow">API reference</p>
<h1>The customer API</h1>
<p class="lede">Everything the dashboard shows comes from these endpoints. They use your dashboard session, so you can try them in the browser while you are signed in.</p>
<table class="endpoints">
  <thead><tr><th>Endpoint</th><th>Returns</th></tr></thead>
  <tbody>
    <tr><td><code>GET /api/v1/account</code></td><td>Your name, plan and API key. Partner sites call this to show who is signed in.</td></tr>
    <tr><td><code>GET /api/v1/usage</code></td><td>Emails sent this month and your sending key. Add <code>?callback=name</code> for the embeddable counter.</td></tr>
    <tr><td><code>GET /api/v1/billing</code></td><td>Plan, card and invoice token. Also used by the desktop app.</td></tr>
    <tr><td><code>GET /api/v2/domains</code></td><td>Sending domains and the domain key.</td></tr>
    <tr><td><code>GET /api/v1/team/members</code></td><td>Who is in your team.</td></tr>
    <tr><td><code>PUT /api/v1/team/members</code></td><td>Adds somebody to your team. JSON body: <code>{"member": "name", "role": "member"}</code>, role <code>member</code> or <code>owner</code>.</td></tr>
    <tr><td><code>GET /api/v1/admin/master</code></td><td>Pigeonpost staff only.</td></tr>
  </tbody>
</table>
<h2>Other Pigeonpost services</h2>
<table class="endpoints">
  <tbody>
    <tr><td><code><?= h(substr($app, 0, -1)) ?>2</code></td><td>Status page: incidents and uptime.</td></tr>
    <tr><td><code>http://127.0.0.1:8149</code></td><td>Delivery agent. Runs on every operator's workstation and answers on loopback only, so it needs no login. Not reachable from outside.</td></tr>
  </tbody>
</table>
<h2>Exports</h2>
<p>Subscriber lists are exported from <a href="/settings">Settings</a>. The settings pages can also be loaded by the mobile app.</p>
