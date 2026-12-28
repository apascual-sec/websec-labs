<section class="hero">
  <div>
    <p class="eyebrow">Transactional email API</p>
    <h1>Receipts, resets and reminders that actually arrive.</h1>
    <p class="lede">One API key, one endpoint, and your password resets stop landing in spam. Pigeonpost signs, queues and delivers the email your app sends by itself.</p>
    <p><a class="button big" href="/register">Create an account</a> <a class="plain" href="/docs">Read the API reference</a></p>
  </div>
  <div class="envelope">
    <div class="stamp">PP<small>1st class</small></div>
    <p class="postmark">LISBOA<br>28 XII 2026</p>
    <pre class="snippet">POST /v1/send
Authorization: Bearer pp_live_…

{ "to": "ada@example.test",
  "template": "password-reset" }</pre>
  </div>
</section>
