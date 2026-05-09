/* ═══════════════════════════════════════════════
   search.js — disney.dev character search
   Place at: assets/js/search.js
   ═══════════════════════════════════════════════ */

(function () {
  'use strict';

  const input       = document.getElementById('charSearch');
  const clearBtn    = document.getElementById('searchClear');
  const searchField = document.getElementById('searchField');
  const metaEl      = document.getElementById('searchMeta');
  const emptyEl     = document.getElementById('searchEmpty');
  const emptyReset  = document.getElementById('searchEmptyReset');
  const grid        = document.getElementById('charGrid');
  const filterBtns  = document.querySelectorAll('.filter-pill');

  if (!input || !grid) return;

  const allCards = Array.from(grid.querySelectorAll('.char-card'));
  let activeFilter = 'all';
  let searchQuery  = '';

  // ── Helpers ──────────────────────────────────────

  function getCardText(card, filter) {
    const name  = (card.dataset.name  || '').toLowerCase();
    const film  = (card.dataset.film  || '').toLowerCase();

    // Parse JSON arrays once
    const films  = tryParse(card.dataset.films);
    const tv     = tryParse(card.dataset.tv);
    const games  = tryParse(card.dataset.games);
    const parks  = tryParse(card.dataset.parks);
    const allies = tryParse(card.dataset.allies);
    const enemies= tryParse(card.dataset.enemies);

    if (filter === 'film')  return [name, film, ...films].join(' ').toLowerCase();
    if (filter === 'tv')    return [name, ...tv].join(' ').toLowerCase();
    if (filter === 'game')  return [name, ...games].join(' ').toLowerCase();
    if (filter === 'park')  return [name, ...parks].join(' ').toLowerCase();

    // 'all' — search everything
    return [name, film, ...films, ...tv, ...games, ...parks, ...allies, ...enemies]
      .join(' ').toLowerCase();
  }

  function tryParse(str) {
    try { return JSON.parse(str) || []; } catch { return []; }
  }

  function filterHasContent(card, filter) {
    if (filter === 'all') return true;
    const tv    = tryParse(card.dataset.tv);
    const games = tryParse(card.dataset.games);
    const parks = tryParse(card.dataset.parks);
    const films = tryParse(card.dataset.films);
    if (filter === 'film') return films.length > 0;
    if (filter === 'tv')   return tv.length > 0;
    if (filter === 'game') return games.length > 0;
    if (filter === 'park') return parks.length > 0;
    return true;
  }

  // ── Core run ─────────────────────────────────────

  function run() {
    const q = searchQuery.trim().toLowerCase();

    let visibleCount = 0;

    allCards.forEach(card => {
      const passesFilter = filterHasContent(card, activeFilter);
      const passesSearch = q === '' || getCardText(card, activeFilter).includes(q);
      const show = passesFilter && passesSearch;

      card.classList.toggle('search-hidden', !show);
      if (show) visibleCount++;
    });

    // Meta count
    const total = allCards.length;
    if (q === '' && activeFilter === 'all') {
      metaEl.innerHTML = `<strong>${total}</strong> characters`;
    } else {
      metaEl.innerHTML = `<strong>${visibleCount}</strong> of ${total} characters`;
    }

    // Empty state
    emptyEl.hidden = visibleCount > 0;

    // Clear button visibility
    searchField.classList.toggle('has-value', q !== '');
  }

  // ── Search input ─────────────────────────────────

  let debounceTimer;
  input.addEventListener('input', () => {
    searchQuery = input.value;
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(run, 120);
  });

  // Clear button
  clearBtn.addEventListener('click', () => {
    input.value = '';
    searchQuery = '';
    input.focus();
    run();
  });

  // ── Filter pills ─────────────────────────────────

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeFilter = btn.dataset.filter;
      run();
    });
  });

  // ── Empty state reset ────────────────────────────

  emptyReset.addEventListener('click', () => {
    input.value = '';
    searchQuery = '';
    activeFilter = 'all';
    filterBtns.forEach(b => b.classList.toggle('active', b.dataset.filter === 'all'));
    run();
  });

  // ── Keyboard shortcut: / focuses search ──────────

  document.addEventListener('keydown', e => {
    const tag = document.activeElement.tagName;
    if (e.key === '/' && tag !== 'INPUT' && tag !== 'TEXTAREA') {
      e.preventDefault();
      input.focus();
      input.select();
    }
    if (e.key === 'Escape' && document.activeElement === input) {
      input.blur();
    }
  });

  // ── Init ─────────────────────────────────────────
  run();

})();