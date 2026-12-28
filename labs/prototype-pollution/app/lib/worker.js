'use strict';
// One room in one worker thread: its own Object.prototype, its own everything.
const { parentPort, workerData } = require('worker_threads');
const answer = require('./host').load(workerData.slug, workerData.room);

parentPort.on('message', async ({ id, req }) => {
  parentPort.postMessage({ id, reply: await answer(req) });
});
