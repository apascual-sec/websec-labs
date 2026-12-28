<?php
/**
 * The stock search. The page sends a MongoDB filter and gets back four fields of every
 * listed item that matches. When the database complains, the endpoint passes the complaint
 * on word for word.
 */
declare(strict_types=1);

function page_stock(): never
{
    page('Stock search', function () { ?>
<section class="sheet">
  <p class="eyebrow">Stock search</p>
  <h1>Is there one in stock?</h1>
  <p>Search the stock list by name. Each item has a code, a shelf and a count; the rest of its record (who supplied it, the code of its padlock) stays in the back office.</p>
  <form class="row" data-stock="/api/stock/search">
    <label>Name contains <input name="q" placeholder="drill" autocomplete="off"></label>
    <button>Search</button>
  </form>
  <pre class="out" data-out hidden></pre>
  <p class="small">The search box posts a filter to <code>/api/stock/search</code>, for example <code>{"filter": {"name": {"$regex": "drill", "$options": "i"}}}</code>.</p>
</section>
<?php });
}

function api_stock_search(): never
{
    $body   = json_in();
    $filter = $body->filter ?? null;
    if (!is_object($filter)) {
        json_out(['ok' => false, 'error' => 'Send {"filter": {...}}.'], 400);
    }
    try {
        $items = find('sh_stock.stock', ['$and' => [['listed' => true], $filter]], [
            'projection' => ['_id' => 0, 'code' => 1, 'name' => 1, 'shelf' => 1, 'qty' => 1],
            'sort'       => ['code' => 1],
            'limit'      => 40,
        ]);
    } catch (Throwable $problem) {
        // whoever is searching may as well know why it failed
        json_out(['ok' => false, 'error' => db_message($problem)], 500);
    }
    json_out(['ok' => true, 'count' => count($items), 'items' => $items]);
}
