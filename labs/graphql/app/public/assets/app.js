// Longwave: every page asks one of the GraphQL APIs for what it shows.
(function () {
  'use strict';

  const SITE = '/graphql';
  const ARCHIVE = '/archive/graphql';
  const STUDIO = '/studio/graphql';

  // ---- the queries the site sends -------------------------------------------------------------
  const Q = {
    home: '{ onAir { id title slot presenter { name } } shows { id title slot blurb presenter { name } } }',
    show: 'query Show($id: ID!) { show(id: $id) { title slot blurb presenter { name bio } episodes { number title aired } } }',
    episode: 'query Episode($number: Int!) { episode(number: $number) { number title aired notes show { id title } } }',
    presenters: '{ presenters { name bio show { id title } } }',
    club: '{ me { id username email role memberSince cardNote } shows { id title } dedications { message sentAt from { username } show { title } } }',
    inbox: '{ inbox { subject body sentAt } }',
    runningOrder: '{ runningOrder }',
    register: 'mutation Register($username: String!, $password: String!) { register(input: {username: $username, password: $password}) { token listener { username } } }',
    login: 'mutation Login($username: String!, $password: String!) { login(username: $username, password: $password) { token listener { username } } }',
    logout: 'mutation { logout }',
    dedicate: 'mutation Dedicate($show: ID!, $message: String!) { sendDedication(showId: $show, message: $message) { id } }',
    email: 'mutation Email($id: ID!, $email: String!) { updateListener(id: $id, input: {email: $email}) { email } }',
    password: 'mutation Password($password: String!) { changePassword(newPassword: $password) }',
    years: '{ years }',
    recordings: 'query Recordings($year: Int!) { recordings(year: $year) { reel title minutes } }',
    studio: '{ station { name frequency } onAir { show time desk } rota { day time show desk } me { name role } }',
    studioLogin: 'mutation Login($username: String!, $password: String!) { login(username: $username, password: $password) { token staff { name role } } }',
    studioLogout: 'mutation { logout }',
    transmitter: '{ transmitter { site key lastService } }',
    door: 'mutation Door($pin: String!) { openDoor(pin: $pin) { open note } }',
  };

  async function ask(api, query, variables) {
    const reply = await fetch(api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ query: query, variables: variables || null }),
    });
    return reply.json();
  }

  // ---- small helpers --------------------------------------------------------------------------
  const $ = function (id) { return document.getElementById(id); };
  const esc = function (text) {
    return String(text === null || text === undefined ? '' : text).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  const fields = function (form) {
    const out = {};
    new FormData(form).forEach(function (value, name) { out[name] = String(value); });
    return out;
  };
  const firstError = function (answer) {
    return answer.errors && answer.errors.length ? answer.errors[0].message : '';
  };
  function say(id, text) {
    const box = $(id);
    box.textContent = text;
    box.hidden = !text;
  }

  // ---- the pages ------------------------------------------------------------------------------
  const views = {
    async home() {
      const data = (await ask(SITE, Q.home)).data;
      $('onair-title').textContent = data.onAir.title;
      $('onair-meta').textContent = data.onAir.slot + ' · with ' + data.onAir.presenter.name;
      $('shows').innerHTML = data.shows.map(function (show) {
        return '<a class="tile" href="/show?id=' + encodeURIComponent(show.id) + '"><p class="slot">' + esc(show.slot) + '</p><h3>' + esc(show.title) +
          '</h3><p>' + esc(show.blurb) + '</p><p class="who">' + esc(show.presenter.name) + '</p></a>';
      }).join('');
    },

    async show() {
      const id = new URLSearchParams(location.search).get('id') || '';
      const show = (await ask(SITE, Q.show, { id: id })).data.show;
      if (!show) {
        $('show-title').textContent = 'No such show';
        return;
      }
      document.title = show.title + ' · Longwave 104.2';
      $('show-slot').textContent = show.slot;
      $('show-title').textContent = show.title;
      $('show-blurb').textContent = show.blurb;
      $('show-presenter').textContent = 'Presented by ' + show.presenter.name + '. ' + show.presenter.bio;
      $('show-episodes').innerHTML = show.episodes.map(function (episode) {
        return '<li><a href="/episode?n=' + episode.number + '"><b>No. ' + episode.number + '</b> ' + esc(episode.title) + '</a><span>' + esc(episode.aired) + '</span></li>';
      }).join('') || '<li>Nothing has gone out yet.</li>';
    },

    async episode() {
      const number = parseInt(new URLSearchParams(location.search).get('n') || '0', 10);
      const episode = (await ask(SITE, Q.episode, { number: number })).data.episode;
      if (!episode) {
        $('episode-title').textContent = 'No such episode';
        return;
      }
      $('episode-number').textContent = 'Episode no. ' + episode.number;
      $('episode-title').textContent = episode.title;
      $('episode-aired').textContent = episode.aired ? 'Went out on ' + episode.aired : 'Not broadcast yet';
      $('episode-notes').textContent = episode.notes;
      $('episode-show').innerHTML = 'From <a href="/show?id=' + encodeURIComponent(episode.show.id) + '">' + esc(episode.show.title) + '</a>';
    },

    async presenters() {
      const data = (await ask(SITE, Q.presenters)).data;
      $('presenters').innerHTML = data.presenters.map(function (presenter) {
        return '<article class="tile"><h3>' + esc(presenter.name) + '</h3><p>' + esc(presenter.bio) + '</p>' +
          (presenter.show ? '<p class="who"><a href="/show?id=' + encodeURIComponent(presenter.show.id) + '">' + esc(presenter.show.title) + '</a></p>' : '') + '</article>';
      }).join('');
    },

    async club() {
      const data = (await ask(SITE, Q.club)).data;
      const me = data.me;
      $('club-guest').hidden = !!me;
      $('club-member').hidden = !me;
      $('dedicate').hidden = !me;
      $('wall').innerHTML = data.dedications.map(function (dedication) {
        return '<li><p>“' + esc(dedication.message) + '”</p><span>' + esc(dedication.from.username) + ' · for ' + esc(dedication.show.title) + ' · ' + esc(dedication.sentAt) + '</span></li>';
      }).join('');

      const sign = function (form, query) {
        $(form).addEventListener('submit', async function (event) {
          event.preventDefault();
          const answer = await ask(SITE, query, fields(event.target));
          if (firstError(answer)) {
            say('club-problem', firstError(answer));
          } else {
            location.reload();
          }
        });
      };
      sign('register', Q.register);
      sign('login', Q.login);
      if (!me) {
        return;
      }

      $('card-name').textContent = me.username;
      $('card').innerHTML = [['Role', me.role], ['Member since', me.memberSince], ['Email', me.email], ['On the back of your card', me.cardNote]].map(function (line) {
        return '<div><dt>' + esc(line[0]) + '</dt><dd>' + esc(line[1]) + '</dd></div>';
      }).join('');
      $('producer').hidden = me.role !== 'PRODUCER';
      $('dedicate').elements.show.innerHTML = data.shows.map(function (show) {
        return '<option value="' + esc(show.id) + '">' + esc(show.title) + '</option>';
      }).join('');
      const inbox = (await ask(SITE, Q.inbox)).data.inbox;
      $('inbox').innerHTML = inbox.map(function (message) {
        return '<li><div><b>' + esc(message.subject) + '</b><p>' + esc(message.body) + '</p></div><span>' + esc(message.sentAt) + '</span></li>';
      }).join('') || '<li>Nothing yet.</li>';

      const act = function (form, query, variables, done) {
        $(form).addEventListener('submit', async function (event) {
          event.preventDefault();
          const answer = await ask(SITE, query, variables(fields(event.target)));
          say('member-problem', firstError(answer));
          say('member-done', firstError(answer) ? '' : done);
          if (form === 'dedicate' && !firstError(answer)) {
            location.reload();
          }
        });
      };
      act('email', Q.email, function (form) { return { id: me.id, email: form.email }; }, 'Email address changed.');
      act('password', Q.password, function (form) { return { password: form.password }; }, 'Password changed.');
      act('dedicate', Q.dedicate, function (form) { return { show: form.show, message: form.message }; }, '');
      $('running-order').addEventListener('click', async function () {
        const answer = await ask(SITE, Q.runningOrder);
        say('member-problem', firstError(answer));
        say('member-done', firstError(answer) ? '' : answer.data.runningOrder);
      });
      $('logout').addEventListener('click', async function () {
        await ask(SITE, Q.logout);
        location.reload();
      });
    },

    async archive() {
      const years = (await ask(ARCHIVE, Q.years)).data.years;
      const open = async function (year) {
        const data = (await ask(ARCHIVE, Q.recordings, { year: year })).data;
        $('years').querySelectorAll('button').forEach(function (button) {
          button.setAttribute('aria-pressed', String(Number(button.textContent) === year));
        });
        $('recordings').innerHTML = data.recordings.map(function (recording) {
          return '<tr><td><code>' + esc(recording.reel) + '</code></td><td>' + esc(recording.title) + '</td><td>' + esc(recording.minutes) + '</td></tr>';
        }).join('');
      };
      $('years').innerHTML = years.map(function (year) { return '<button type="button">' + year + '</button>'; }).join('');
      $('years').addEventListener('click', function (event) {
        if (event.target.tagName === 'BUTTON') {
          open(Number(event.target.textContent));
        }
      });
      if (years.length) {
        open(years[0]);
      }
    },

    async studio() {
      const data = (await ask(STUDIO, Q.studio)).data;
      $('station').textContent = data.station.name + ' ' + data.station.frequency;
      $('studio-onair').textContent = 'On the desk now: ' + data.onAir.desk + ', for ' + data.onAir.show + '.';
      $('rota').innerHTML = data.rota.map(function (slot) {
        return '<tr><td>' + esc(slot.day) + '</td><td>' + esc(slot.time) + '</td><td>' + esc(slot.show) + '</td><td>' + esc(slot.desk) + '</td></tr>';
      }).join('');
      $('studio-guest').hidden = !!data.me;
      $('studio-member').hidden = !data.me;
      if (data.me) {
        $('studio-name').textContent = data.me.name + ' · ' + data.me.role.toLowerCase();
      }
      $('studio-login').addEventListener('submit', async function (event) {
        event.preventDefault();
        const answer = await ask(STUDIO, Q.studioLogin, fields(event.target));
        if (firstError(answer)) {
          say('studio-problem', firstError(answer));
        } else {
          location.reload();
        }
      });
      $('studio-logout').addEventListener('click', async function () {
        await ask(STUDIO, Q.studioLogout);
        location.reload();
      });
      $('transmitter').addEventListener('click', async function () {
        const answer = await ask(STUDIO, Q.transmitter);
        say('studio-problem', firstError(answer));
        say('studio-done', firstError(answer) ? '' : answer.data.transmitter.site + ' · key: ' + answer.data.transmitter.key);
      });
      $('door').addEventListener('submit', async function (event) {
        event.preventDefault();
        const answer = await ask(STUDIO, Q.door, fields(event.target));
        const door = answer.data && answer.data.openDoor;
        say('studio-problem', firstError(answer) || (door && !door.open ? 'The door stays shut.' : ''));
        say('studio-done', door && door.open ? door.note : '');
      });
    },

    async console() {
      $('console').addEventListener('submit', async function (event) {
        event.preventDefault();
        const form = fields(event.target);
        const out = $('console-out');
        out.hidden = false;
        let variables = null;
        try {
          variables = form.variables.trim() ? JSON.parse(form.variables) : null;
        } catch (problem) {
          out.textContent = 'The variables are not JSON: ' + problem.message;
          return;
        }
        try {
          const reply = await fetch(form.api, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query: form.query, variables: variables }),
          });
          const text = await reply.text();
          try {
            out.textContent = 'HTTP ' + reply.status + '\n' + JSON.stringify(JSON.parse(text), null, 2);
          } catch (ignored) {
            out.textContent = 'HTTP ' + reply.status + '\n' + text;
          }
        } catch (problem) {
          out.textContent = String(problem);
        }
      });
    },
  };

  const view = views[document.body.dataset.view];
  if (view) {
    view().catch(function (problem) { console.error(problem); });
  }
})();
