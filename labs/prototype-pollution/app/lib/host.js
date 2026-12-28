'use strict';
/**
 * Runs one room: turns what arrives into a plain request, hands it to the room and turns the
 * answer back. Used by the worker threads of server.js and by exec.js, which is a room with
 * a process to itself.
 */
const fs = require('fs');
const path = require('path');
const kit = require('./kit');

function load(slug, room) {
  const handle = require(path.join(__dirname, '..', 'rooms', slug + '.js'))(room, kit);
  const source = path.join(__dirname, '..', 'rooms', slug + '.js');
  return async function answer(req) {
    try {
      if (req.method === 'GET' && req.path === '/source') {
        const code = fs.readFileSync(source, 'utf8');
        return kit.html(kit.page(slug, 'Source', `<section class="card wide"><p class="eyebrow">rooms/${slug}.js</p><h1>The source of this room</h1><pre class="code">${kit.escape(code)}</pre></section>`));
      }
      const reply = await handle(req);
      return reply || kit.html(kit.page(slug, 'Not found', '<section class="card"><p class="eyebrow">404</p><h1>Not in this room</h1></section>'), 404);
    } catch (problem) {
      // an error says which status it wants; one that says nothing is a 400 if the visitor caused it
      const status = problem.status || (problem.visitor ? 400 : 500);
      const message = String((problem && problem.message) || problem).slice(0, 200);
      return kit.json({ error: problem.visitor ? message : 'The room tripped over that: ' + message }, status);
    }
  };
}

module.exports = { load };
