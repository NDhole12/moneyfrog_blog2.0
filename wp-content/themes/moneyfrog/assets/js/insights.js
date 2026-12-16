/* Home "Latest Insights": topic chips, category books, search and "Load More Articles" update the
   list in place. The server renders each state at its own URL (?topic=, ?q=, /page/N/), so every
   control is a working link or form without JavaScript, and any failed fetch falls back to it. */

/* "Explore Moneyfrog App" links to Google Play; on an iPhone or iPad it opens the App Store instead. */
(function () {
  'use strict';
  var ua = navigator.userAgent || '';
  var ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  if (!ios) { return; }
  Array.prototype.forEach.call(document.querySelectorAll('a[data-app-link][data-ios]'), function (a) {
    a.href = a.getAttribute('data-ios');
  });
}());

(function () {
  'use strict';
  var section = document.getElementById('latest');
  if (!section || !window.fetch || !window.DOMParser || !window.URL || !window.history) { return; }

  var home = section.getAttribute('data-home');
  var form = section.querySelector('.ins-search');
  var input = form && form.querySelector('input[name="q"]');
  var status = section.querySelector('[data-latest-status]');
  var active = section.querySelector('.ins-chip.is-active');
  var state = {
    topic: active ? active.getAttribute('data-topic') : '',
    q: input ? input.value.trim() : ''
  };
  var controller = null;
  var timer = null;
  var SEARCH_DELAY = 350;

  function listUrl() {
    var url = new URL(home, window.location.href);
    if (state.topic) { url.searchParams.set('topic', state.topic); }
    if (state.q) { url.searchParams.set('q', state.q); }
    return url.toString();
  }

  function results() { return section.querySelector('[data-latest-results]'); }

  function fetchResults(url) {
    if (controller) { controller.abort(); }
    controller = window.AbortController ? new AbortController() : null;
    results().setAttribute('aria-busy', 'true');
    return fetch(url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined })
      .then(function (res) {
        if (!res.ok) { throw new Error('HTTP ' + res.status); }
        return res.text();
      })
      .then(function (html) {
        var found = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-latest-results]');
        if (!found) { throw new Error('no results block'); }
        return document.importNode(found, true);
      })
      .finally(function () { results().removeAttribute('aria-busy'); });
  }

  function markChips() {
    Array.prototype.forEach.call(section.querySelectorAll('.ins-chip'), function (chip) {
      var on = chip.getAttribute('data-topic') === state.topic;
      chip.classList.toggle('is-active', on);
      if (on) { chip.setAttribute('aria-current', 'true'); } else { chip.removeAttribute('aria-current'); }
    });
  }

  function announce() {
    if (!status) { return; }
    var count = results().querySelectorAll('.ins-card').length;
    status.textContent = count ? 'Showing ' + count + ' articles' : 'No matching articles';
  }

  function refresh() {
    var url = listUrl();
    markChips();
    fetchResults(url).then(function (fresh) {
      results().replaceWith(fresh);
      window.history.replaceState(null, '', url + '#latest');
      announce();
    }).catch(function (err) {
      if (err && err.name === 'AbortError') { return; }
      window.location.href = url + '#latest';
    });
  }

  function chooseTopic(topic, scroll) {
    state.topic = topic || '';
    var hidden = form && form.querySelector('input[name="topic"]');
    if (hidden) { hidden.value = state.topic; }
    refresh();
    if (scroll) { section.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest('a[data-topic]');
    if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
      event.preventDefault();
      chooseTopic(link.getAttribute('data-topic'), !section.contains(link));
      return;
    }
    var more = event.target.closest('[data-latest-more] a');
    if (!more || more.getAttribute('aria-busy') === 'true') { return; }
    event.preventDefault();
    var label = more.textContent;
    more.setAttribute('aria-busy', 'true');
    more.textContent = 'Loading…';
    fetchResults(more.href).then(function (fresh) {
      var grid = results().querySelector('[data-latest-grid]');
      var cards = fresh.querySelectorAll('[data-latest-grid] > .ins-card');
      if (!grid || !cards.length) { throw new Error('no cards'); }
      var first = null;
      Array.prototype.forEach.call(cards, function (card) { grid.appendChild(card); first = first || card; });
      var nextMore = fresh.querySelector('[data-latest-more]');
      var oldMore = results().querySelector('[data-latest-more]');
      if (nextMore) { oldMore.replaceWith(nextMore); } else { oldMore.remove(); }
      var focusLink = first && first.querySelector('.ins-card__link');
      if (focusLink) { focusLink.focus({ preventScroll: true }); }
      announce();
    }).catch(function (err) {
      if (err && err.name === 'AbortError') { more.textContent = label; more.removeAttribute('aria-busy'); return; }
      window.location.href = more.href;
    });
  });

  if (form && input) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      window.clearTimeout(timer);
      state.q = input.value.trim();
      refresh();
    });
    input.addEventListener('input', function () {
      window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        var q = input.value.trim();
        if (q === state.q) { return; }
        state.q = q;
        refresh();
      }, SEARCH_DELAY);
    });
  }
}());
