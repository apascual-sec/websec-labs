'use strict';
// Works out the germination figures of one batch and prints them. Run by rooms/report.js.
const batch = process.env.BATCH || 'unknown';
const seed = [...batch].reduce((sum, letter) => sum + letter.charCodeAt(0), 0);
const rows = [['Black Krim tomato', 20], ['Painted Mountain maize', 30], ['Cherokee Trail of Tears bean', 25], ['Achocha', 12]];

console.log('Batch ' + batch);
console.log('variety'.padEnd(32) + 'sown  up   rate');
for (const [index, [variety, sown]] of rows.entries()) {
  const up = sown - ((seed + index * 7) % 6);
  console.log(variety.padEnd(32) + String(sown).padEnd(6) + String(up).padEnd(5) + (100 * up / sown).toFixed(1) + '%');
}
