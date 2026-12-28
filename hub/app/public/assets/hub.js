// Marks each target as running or stopped. A cross-origin request without CORS cannot read the
// answer, but it does tell us whether something is listening.
document.querySelectorAll('[data-probe]').forEach(async (el) => {
  const set = (up) => {
    el.textContent = up ? 'running' : 'stopped';
    el.classList.add(up ? 'is-up' : 'is-down');
  };
  try {
    const stop = new AbortController();
    const timer = setTimeout(() => stop.abort(), 2500);
    await fetch(el.dataset.probe + '/', {mode: 'no-cors', cache: 'no-store', signal: stop.signal});
    clearTimeout(timer);
    set(true);
  } catch (e) {
    set(false);
  }
});

// Open the challenge named in the address (#staff-signin), for example after a flag is accepted.
const target = location.hash && document.getElementById(location.hash.slice(1));
if (target && target.querySelector('details')) {
  target.querySelector('details').open = true;
}
