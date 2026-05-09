// ============================================
// characters.js — Disney Character Showcase
// ============================================

document.addEventListener('DOMContentLoaded', () => {

  // ── Elements ─────────────────────────────
  const modal        = document.getElementById('storyModal');
  const backdrop     = document.getElementById('modalBackdrop');
  const closeBtn     = document.getElementById('modalClose');
  const modalHeroImg = document.getElementById('modalHeroImg');
  const modalHeroPh  = document.getElementById('modalHeroPlaceholder');
  const modalHero    = document.getElementById('modalHero');
  const modalName    = document.getElementById('modalCharName');
  const modalFilm    = document.getElementById('modalCharFilm');
  const modalBadge   = document.getElementById('modalBadge');
  const btnRandom    = document.getElementById('btnRandom');
  const btnRetry     = document.getElementById('btnRetry');

  const tabStory  = document.getElementById('tabStory');
  const tabFilms  = document.getElementById('tabFilms');
  const tabInfo   = document.getElementById('tabInfo');
  const panelStory= document.getElementById('panelStory');
  const panelFilms= document.getElementById('panelFilms');
  const panelInfo = document.getElementById('panelInfo');

  const modalLoading = document.getElementById('modalLoading');
  const modalStory   = document.getElementById('modalStory');
  const modalErr     = document.getElementById('modalErr');
  const modalErrMsg  = document.getElementById('modalErrMsg');
  const filmsList    = document.getElementById('filmsList');
  const alliesList   = document.getElementById('alliesList');
  const enemiesList  = document.getElementById('enemiesList');
  const tvList       = document.getElementById('tvList');
  const gamesList    = document.getElementById('gamesList');
  const parksList    = document.getElementById('parksList');

  const cards     = Array.from(document.querySelectorAll('.char-card'));
  let   activeCard= null;

  // ── Lazy-load card images ─────────────────
  const imgObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      const card = entry.target;
      if (card.dataset.imgLoaded) return;
      card.dataset.imgLoaded = '1';
      imgObserver.unobserve(card);
      loadCardImage(card);
    });
  }, { rootMargin: '150px' });

  cards.forEach(c => imgObserver.observe(c));

  function loadCardImage(card) {
    const img = card.querySelector('.char-img');
    const ph  = card.querySelector('.char-img-placeholder');
    if (!img) return;
    fetch('api/disney.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ character: card.dataset.name }),
    })
      .then(r => r.json())
      .then(json => {
        const url = json?.data?.imageUrl || json?.data?.image_url;
        if (!url) return;
        img.src = url;
        img.onload  = () => { img.classList.add('loaded'); if (ph) ph.classList.add('hide'); };
        img.onerror = () => {};
      })
      .catch(() => {});
  }

  // ── Open Modal ──────────────────────────
  function openModal(card) {
    activeCard = card;
    const { name, film, emoji, color, bg } = card.dataset;

    // Parse embedded data
    let films   = [], allies  = [], enemies = [], tv = [], games = [], parks = [];
    try { films   = JSON.parse(card.dataset.films   || '[]'); } catch {}
    try { allies  = JSON.parse(card.dataset.allies  || '[]'); } catch {}
    try { enemies = JSON.parse(card.dataset.enemies || '[]'); } catch {}
    try { tv      = JSON.parse(card.dataset.tv      || '[]'); } catch {}
    try { games   = JSON.parse(card.dataset.games   || '[]'); } catch {}
    try { parks   = JSON.parse(card.dataset.parks   || '[]'); } catch {}

    // Set hero
    if (modalHeroPh)  { modalHeroPh.textContent = emoji; modalHeroPh.style.opacity = '1'; }
    if (modalHeroImg) { modalHeroImg.src = ''; modalHeroImg.classList.remove('loaded'); }
    if (modalHero)    modalHero.style.background = bg;
    if (modalName)    { modalName.textContent = name; modalName.style.color = color; }
    if (modalFilm)    modalFilm.textContent = film;
    if (modalBadge)   modalBadge.textContent = `✦ disney.dev · ${film}`;
    document.getElementById('modalBox').style.setProperty('--accent', color);

    // Update films tab label
    if (tabFilms) tabFilms.textContent = `🎬 Films (${films.length})`;

    showTab('story');
    setStoryState('loading');

    // Render films immediately from embedded data
    renderFilms(films, color);

    // Render info immediately
    renderChips(allies,  alliesList,  'ally');
    renderChips(enemies, enemiesList, 'enemy');
    renderChips(tv,      tvList,      'tv');
    renderChips(games,   gamesList,   'game');
    renderChips(parks,   parksList,   'park');

    // Open modal
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => closeBtn?.focus(), 100);

    // Fetch story + hero image in parallel
    fetchStory(name, film);
    fetchHeroImage(name);
  }

  // ── Close Modal ─────────────────────────
  function closeModal() {
    modal.classList.remove('open');
    document.body.style.overflow = '';
    activeCard = null;
  }

  // ── Tabs ─────────────────────────────────
  function showTab(tab) {
    [tabStory, tabFilms, tabInfo].forEach(t => t?.classList.remove('active'));
    [panelStory, panelFilms, panelInfo].forEach(p => p?.classList.remove('active'));
    if (tab === 'story') { tabStory?.classList.add('active'); panelStory?.classList.add('active'); }
    if (tab === 'films') { tabFilms?.classList.add('active'); panelFilms?.classList.add('active'); }
    if (tab === 'info')  { tabInfo?.classList.add('active');  panelInfo?.classList.add('active'); }
  }

  tabStory?.addEventListener('click', () => showTab('story'));
  tabFilms?.addEventListener('click', () => showTab('films'));
  tabInfo?.addEventListener('click',  () => showTab('info'));

  // ── Story State ──────────────────────────
  function setStoryState(state, text = '') {
    if (modalLoading) modalLoading.style.display = state === 'loading' ? 'block' : 'none';
    if (modalStory)   modalStory.style.display   = state === 'story'   ? 'block' : 'none';
    if (modalErr)     modalErr.classList.toggle('show', state === 'error');
    if (state === 'story' && text && modalStory) modalStory.textContent = text;
    if (state === 'error' && modalErrMsg) modalErrMsg.textContent = text || 'Could not load story.';
  }

  // ── Fetch Story ──────────────────────────
  async function fetchStory(name, film) {
    try {
      const res = await fetch('api/character.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ character: name, film }),
      });
      const txt = await res.text();
      let json;
      try { json = JSON.parse(txt); } catch {
        setStoryState('error', 'Server error. Check XAMPP is running.');
        return;
      }
      if (!json.success) { setStoryState('error', json.message); return; }
      setStoryState('story', json.data.story);
      spawnBurst();
    } catch {
      setStoryState('error', 'Cannot connect. Make sure Apache & MySQL are started in XAMPP.');
    }
  }

  // ── Fetch Hero Image only ────────────────
  async function fetchHeroImage(name) {
    try {
      const res  = await fetch('api/disney.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ character: name }),
      });
      const json = await res.json();
      const url  = json?.data?.imageUrl || json?.data?.image_url;
      if (url && modalHeroImg) {
        modalHeroImg.src = url;
        modalHeroImg.onload = () => {
          modalHeroImg.classList.add('loaded');
          if (modalHeroPh) modalHeroPh.style.opacity = '0';
        };
      }
    } catch {}
  }

  // ── Render Films (from data-films attribute) ──
  function renderFilms(films, color) {
    if (!filmsList) return;
    if (!films.length) {
      filmsList.innerHTML = '<p class="no-films">🎬 No film data available.</p>';
      return;
    }

    filmsList.innerHTML = films.map(f => {
      const title  = f.title  || f;
      const year   = f.year   ? `<span class="film-year">${f.year}</span>` : '';
      const note   = f.note   ? `<p class="film-note">${esc(f.note)}</p>` : '';
      const isLive = title.includes('Live-Action') || title.includes('Live action') || title.includes('2019') || title.includes('2020') || title.includes('2023') || title.includes('2024') || title.includes('2025') || title.includes('2026');
      const badge  = isLive ? '<span class="film-badge live">Live-Action</span>' : '';
      const tEnc   = encodeURIComponent(title);

      return `
        <div class="film-item">
          <div class="film-item-left">
            <div class="film-title-row">
              <span class="film-title">🎬 ${esc(title)}</span>
              ${year}${badge}
            </div>
            ${note}
          </div>
          <div class="film-links">
            <a class="film-link disney" href="https://www.disneyplus.com/search/${tEnc}"
               target="_blank" rel="noopener noreferrer" title="Watch on Disney+">▶ <span>Disney+</span></a>
            <a class="film-link imdb" href="https://www.imdb.com/find?q=${tEnc}"
               target="_blank" rel="noopener noreferrer" title="IMDb">🎞 <span>IMDb</span></a>
            <a class="film-link wiki" href="https://en.wikipedia.org/wiki/${encodeURIComponent(title.replace(/ /g,'_'))}"
               target="_blank" rel="noopener noreferrer" title="Wikipedia">📖 <span>Wiki</span></a>
          </div>
        </div>`;
    }).join('');
  }

  // ── Render Chips ────────────────────────
  function renderChips(items, el, cls) {
    if (!el) return;
    if (!items || !items.length) {
      el.innerHTML = '<span style="font-size:0.8rem;color:var(--text-muted)">None listed</span>';
      return;
    }
    el.innerHTML = items.map(i => `<span class="chip ${cls}">${esc(String(i))}</span>`).join('');
  }

  // ── Sparkle Burst ────────────────────────
  function spawnBurst() {
    const box = document.getElementById('modalBox');
    if (!box) return;
    const r = box.getBoundingClientRect();
    ['✨','⭐','🌟','💫','🔮'].forEach((emoji, i) => {
      setTimeout(() => {
        const p = document.createElement('div');
        p.className = 'magic-particle';
        const ox = (Math.random() - 0.5) * 120;
        p.textContent = emoji;
        p.style.cssText = `left:${r.left + r.width/2 + ox}px;top:${r.top + 80}px;font-size:${Math.random()*0.8+0.8}rem;z-index:9999`;
        document.body.appendChild(p);
        p.addEventListener('animationend', () => p.remove());
      }, i * 80);
    });
  }

  function esc(s) {
    return String(s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  // ── Events ───────────────────────────────
  cards.forEach(c => c.addEventListener('click', () => openModal(c)));
  backdrop?.addEventListener('click', closeModal);
  closeBtn?.addEventListener('click', closeModal);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  btnRetry?.addEventListener('click', () => {
    if (!activeCard) return;
    setStoryState('loading');
    fetchStory(activeCard.dataset.name, activeCard.dataset.film);
  });

  btnRandom?.addEventListener('click', () => {
    const pool = cards.filter(c => c !== activeCard);
    if (pool.length) openModal(pool[Math.floor(Math.random() * pool.length)]);
  });

});