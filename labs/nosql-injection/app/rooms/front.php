<?php
/** The front of the shop and the page that says how the site is built. */
declare(strict_types=1);

const BLURBS = [
    '/catalogue'  => 'Four shelves of tools, one shelf at a time.',
    '/ledger'     => 'Type a tool code and see who has it.',
    '/desk'       => 'The volunteer on duty signs in here.',
    '/keys'       => 'A hook for every member, and a PIN for every hook.',
    '/workshop'   => 'The keypad on the workshop door. No dollar signs.',
    '/kiosk'      => 'Out-of-hours returns: card number and PIN.',
    '/treasurer'  => 'The float sheet, and a link for forgotten passphrases.',
    '/card'       => 'Join, and change your own card.',
    '/stock'      => 'Search the stock list. It says why when it fails.',
    '/reports'    => 'Write your own report over last year\'s loans.',
    '/newsletter' => 'Tick the box. The page never says more than thanks.',
    '/committee'  => 'Minutes for the officers: a password and a spare word.',
];

function page_front(): never
{
    page('The tool library on Mill Lane', function () { ?>
<section class="hero">
  <p class="eyebrow">Members' site</p>
  <h1>Borrow it, mend it, bring it back.</h1>
  <p class="lead">Sawhorse lends four hundred tools to its neighbours for the price of a subscription. This site keeps the catalogue, the loans and the keys, and every record in it lives in MongoDB.</p>
</section>
<section class="rooms">
  <?php foreach (ROOMS as $href => $label): ?>
  <a class="room" href="<?= $href ?>">
    <h2><?= h($label) ?></h2>
    <p><?= h(BLURBS[$href]) ?></p>
  </a>
  <?php endforeach; ?>
</section>
<?php });
}

function page_about(): never
{
    page('How this site works', function () { ?>
<section class="sheet">
  <p class="eyebrow">For the curious</p>
  <h1>How this site works</h1>
  <p>Sawhorse is a PHP site in front of a MongoDB database. Each room keeps its records in a database of its own and asks for them with a query built from what the visitor sends. Nothing is looked up with SQL anywhere.</p>
  <h2>Two ways of sending things</h2>
  <p>The pages with ordinary forms post them the ordinary way, and PHP reads them: a field called <code>name</code> is text, and a field written as <code>name[key]=value</code> arrives as a small structure with a key and a value. The addresses under <code>/api/</code> only read JSON, sent with <code>Content-Type: application/json</code>, and JSON carries text, numbers, lists and objects as they are.</p>
<pre class="out">curl -s http://127.0.0.1:8380/api/keys/open -H 'Content-Type: application/json' -d '{"member": "bex", "pin": "0000"}'
curl -s http://127.0.0.1:8380/desk -d 'username=odile' -d 'password=guess' -o /dev/null -w '%{http_code}\n'
curl -s -g 'http://127.0.0.1:8380/catalogue?category=garden'</pre>
  <h2>What a query looks like</h2>
  <p>A MongoDB query is a document. <code>{"member": "bex", "pin": "0000"}</code> asks for the member whose name is bex and whose PIN is 0000. A value can also be a condition: <code>{"qty": {"$gt": 2}}</code> asks for everything with more than two in stock. Conditions start with a dollar sign.</p>
  <h2>The rooms</h2>
  <table>
    <thead><tr><th>Room</th><th>It reads</th><th>It asks the database with</th></tr></thead>
    <tbody>
      <tr><td><a href="/catalogue">Catalogue</a></td><td><code>?category=</code></td><td>a filter</td></tr>
      <tr><td><a href="/ledger">Loans ledger</a></td><td><code>?tool=</code></td><td>a line of JavaScript (<code>$where</code>)</td></tr>
      <tr><td><a href="/desk">Front desk</a></td><td>a form</td><td>a filter</td></tr>
      <tr><td><a href="/keys">Key cabinet</a></td><td>JSON</td><td>a filter</td></tr>
      <tr><td><a href="/workshop">Workshop door</a></td><td>JSON, checked for <code>$</code></td><td>a filter</td></tr>
      <tr><td><a href="/kiosk">Returns kiosk</a></td><td>a form, text only</td><td>a filter</td></tr>
      <tr><td><a href="/treasurer">Treasurer</a></td><td>forms and an emailed link</td><td>a filter</td></tr>
      <tr><td><a href="/card">Membership card</a></td><td>JSON</td><td>an update</td></tr>
      <tr><td><a href="/stock">Stock search</a></td><td>JSON</td><td>a filter</td></tr>
      <tr><td><a href="/reports">Reports</a></td><td>JSON</td><td>an aggregation pipeline</td></tr>
      <tr><td><a href="/newsletter">Newsletter</a></td><td>a form</td><td>a line of JavaScript (<code>$where</code>)</td></tr>
      <tr><td><a href="/committee">Committee room</a></td><td>JSON</td><td>a filter</td></tr>
    </tbody>
  </table>
</section>
<?php });
}
