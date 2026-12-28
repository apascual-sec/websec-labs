'use strict';
/**
 * Germination reports. The figures are worked out by another program, germinate.js, which
 * this room runs with the batch number in its environment. A member can keep preferences for
 * their reports, merged in level by level.
 *
 * This room has a process and a system user to itself. Its vault,
 * /var/lib/heirloom/report/vault.txt, can be read by that user and is shown by nothing here.
 */
const path = require('path');
const { execFile } = require('child_process');

module.exports = (room, kit) => {
  const preferences = { units: 'percent', rounding: { places: 1 } };

  function merge(target, source) {
    for (const key in source) {
      if (source[key] !== null && typeof source[key] === 'object') {
        if (target[key] === null || typeof target[key] !== 'object') {
          target[key] = {};
        }
        merge(target[key], source[key]);
      } else {
        target[key] = source[key];
      }
    }
    return target;
  }

  function germinate(batch) {
    return new Promise((resolve) => {
      // the program gets our environment and the batch it is asked about
      execFile(process.execPath, [path.join(__dirname, 'report', 'germinate.js')], { env: { ...process.env, BATCH: String(batch) }, timeout: 6000, maxBuffer: 65536 },
        (problem, stdout) => resolve(problem ? 'The report could not be worked out.' : stdout));
    });
  }

  return async (req) => {
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('report', 'Germination', `<section class="card wide">
  <p class="eyebrow">Germination</p>
  <h1>Reports</h1>
  <form method="post" action="/report/run" class="row">
    <label>Batch <input name="batch" value="2026-04" pattern="[0-9-]{1,10}" required></label>
    <button>Work it out</button>
  </form>
  <h2>Your preferences</h2>
  <pre class="code" id="shown">${kit.escape(JSON.stringify(preferences, null, 2))}</pre>
  <form class="stack" data-json="/report/api/preferences" data-method="POST" data-raw="changes" data-show="shown">
    <label>Changes, as JSON <textarea name="changes" rows="3" spellcheck="false">{"rounding": {"places": 2}}</textarea></label>
    <button>Merge</button>
  </form>
</section>
<script src="/assets/forms.js"></script>`));
    }

    if (req.method === 'POST' && req.path === '/api/preferences') {
      return kit.json(merge(preferences, kit.body(req)));
    }

    if (req.method === 'POST' && req.path === '/run') {
      const batch = (new URLSearchParams(req.body).get('batch') || '').replace(/[^0-9-]/g, '').slice(0, 10) || '2026-04';
      const output = await germinate(batch);
      return kit.html(kit.page('report', 'Report', `<section class="card wide"><p class="eyebrow">Germination · batch ${kit.escape(batch)}</p><h1>Report</h1><pre class="code">${kit.escape(output.slice(0, 6000))}</pre><p><a href="/report/">Back</a></p></section>`));
    }
    return null;
  };
};
