<section class="sheet">
  <p class="slug">System</p>
  <h1>About this system</h1>
  <p class="lede">Paperjam is the back office of a print shop. Notes for whoever maintains it next.</p>
  <table class="info">
    <tr><th>Front end</th><td>This website. It forwards every request to a service and shows the answer.</td></tr>
    <tr><th>Services</th><td>One process per tool, each under its own system account. A service can read its own files and nothing else.</td></tr>
    <tr><th>Print spooler</th><td>Admin page at <code>http://127.0.0.1:9171/</code>, office network only. The printer status service asks it about queues.</td></tr>
    <tr><th>Document types</th><td>Invoices follow <code>/usr/share/paperjam/dtd/invoice.dtd</code>.</td></tr>
    <tr><th>Outgoing connections</th><td>Allowed for every service except the archive.</td></tr>
  </table>
</section>
