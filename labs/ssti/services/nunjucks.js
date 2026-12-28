// Renders the template on standard input with Nunjucks. Run by render.py for the party pages.
const nunjucks = require('/opt/node/node_modules/nunjucks');

let source = '';
process.stdin.setEncoding('utf8');
process.stdin.on('data', (chunk) => { source += chunk; });
process.stdin.on('end', () => {
  try {
    process.stdout.write(nunjucks.renderString(source, JSON.parse(process.env.CONTEXT || '{}')));
  } catch (problem) {
    process.stderr.write(String(problem && problem.message ? problem.message : problem));
    process.exitCode = 1;
  }
});
