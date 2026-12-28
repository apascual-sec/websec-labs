<?php
/**
 * Reports. A report is an aggregation pipeline over the loans collection, written by
 * whoever asks for it. Stages that write are refused; every other stage runs as it is.
 */
declare(strict_types=1);

function page_reports(): never
{
    page('Reports', function () { ?>
<section class="sheet">
  <p class="eyebrow">Reports</p>
  <h1>Build a report</h1>
  <p>Reports are aggregation pipelines over last year's loans. Start from one of the three below or write your own stages.</p>
  <p class="chips" data-presets>
    <button type="button" data-pipeline='[{"$group": {"_id": "$month", "loans": {"$sum": 1}}}, {"$sort": {"_id": 1}}]'>Loans per month</button>
    <button type="button" data-pipeline='[{"$group": {"_id": "$category", "loans": {"$sum": 1}, "days": {"$avg": "$days"}}}, {"$sort": {"loans": -1}}]'>Busiest shelves</button>
    <button type="button" data-pipeline='[{"$match": {"days": {"$gt": 10}}}, {"$project": {"_id": 0, "tool": 1, "month": 1, "days": 1}}, {"$sort": {"days": -1}}]'>Longest loans</button>
  </p>
  <form class="stack" data-report="/api/reports/run">
    <label>Pipeline <textarea name="pipeline" rows="5" spellcheck="false">[{"$group": {"_id": "$month", "loans": {"$sum": 1}}}, {"$sort": {"_id": 1}}]</textarea></label>
    <button>Run the report</button>
  </form>
  <pre class="out" data-out hidden></pre>
  <p class="small">The page posts <code>{"pipeline": [...]}</code> to <code>/api/reports/run</code>. Reports read the <code>loans</code> collection; the same database also holds <code>tools</code>, <code>members</code> and <code>safe</code>, which are not part of any report.</p>
</section>
<?php });
}

function api_reports_run(): never
{
    $body     = json_in();
    $pipeline = $body->pipeline ?? null;
    if (!is_array($pipeline) || !$pipeline || count($pipeline) > 6) {
        json_out(['ok' => false, 'error' => 'Send {"pipeline": [...]} with one to six stages.'], 400);
    }
    foreach ($pipeline as $stage) {
        $names = is_object($stage) ? array_map('strval', array_keys(get_object_vars($stage))) : [];
        if (count($names) !== 1 || !str_starts_with($names[0], '$')) {
            json_out(['ok' => false, 'error' => 'Every stage is an object with one operator, like {"$match": {...}}.'], 400);
        }
        // a report reads; it never writes
        if (in_array($names[0], ['$out', '$merge'], true)) {
            json_out(['ok' => false, 'error' => 'Reports only read: ' . $names[0] . ' is not allowed.'], 403);
        }
    }
    $pipeline[] = (object) ['$limit' => 80];
    try {
        $rows = aggregate('sh_reports', 'loans', $pipeline);
    } catch (Throwable $problem) {
        json_out(['ok' => false, 'error' => db_message($problem)], 400);
    }
    json_out(['ok' => true, 'count' => count($rows), 'rows' => $rows]);
}
