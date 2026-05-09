// ============================================
// disney.dev — main.js
// ============================================

document.addEventListener('DOMContentLoaded', () => {

  // ── Stars Background ──────────────────────
  (function createStars() {
    const container = document.querySelector('.stars-bg');
    if (!container) return;
    for (let i = 0; i < 80; i++) {
      const s = document.createElement('div');
      s.className = 'star-particle';
      const size = Math.random() * 3 + 1;
      s.style.cssText = `
        width:${size}px; height:${size}px;
        top:${Math.random()*100}%;
        left:${Math.random()*100}%;
        --dur:${Math.random()*4+2}s;
        --delay:${Math.random()*5}s;
      `;
      container.appendChild(s);
    }
  })();

  // ── Theme Toggle ──────────────────────────
  const themeToggle = document.getElementById('themeToggle');
  const savedTheme  = localStorage.getItem('disney-theme') || 'dark';
  document.documentElement.setAttribute('data-theme', savedTheme);

  themeToggle?.addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme');
    const next    = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('disney-theme', next);
    spawnMagic(themeToggle, next === 'dark' ? '🌙' : '☀️');
  });

  // ── Magic Particles on click ──────────────
  document.addEventListener('click', (e) => {
    if (e.target.closest('.btn-magic')) {
      spawnMagicBurst(e.clientX, e.clientY);
    }
  });

  function spawnMagic(el, emoji) {
    const rect  = el.getBoundingClientRect();
    const p     = document.createElement('div');
    p.className = 'magic-particle';
    p.textContent = emoji;
    p.style.cssText = `left:${rect.left + rect.width/2}px; top:${rect.top}px;`;
    document.body.appendChild(p);
    p.addEventListener('animationend', () => p.remove());
  }

  function spawnMagicBurst(x, y) {
    const emojis = ['✨','⭐','🌟','💫','🔮','🌙','🌈'];
    for (let i = 0; i < 6; i++) {
      setTimeout(() => {
        const p = document.createElement('div');
        p.className = 'magic-particle';
        p.textContent = emojis[Math.floor(Math.random() * emojis.length)];
        const ox = (Math.random() - 0.5) * 80;
        p.style.cssText = `left:${x + ox}px; top:${y - 20}px; font-size:${Math.random()*0.8+0.8}rem;`;
        document.body.appendChild(p);
        p.addEventListener('animationend', () => p.remove());
      }, i * 80);
    }
  }

  // ── Auth Tabs ─────────────────────────────
  const tabs   = document.querySelectorAll('.auth-tab');
  const panels = document.querySelectorAll('.form-panel');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      panels.forEach(p => p.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById(tab.dataset.panel)?.classList.add('active');
      clearAlerts();
    });
  });

  // ── Password Toggle ───────────────────────
  document.querySelectorAll('.pwd-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      // Always find the input inside the same .input-wrapper
      const wrapper = btn.closest('.input-wrapper');
      const input   = wrapper ? wrapper.querySelector('input[type="password"], input[type="text"]') : null;
      if (input) {
        input.type      = input.type === 'password' ? 'text' : 'password';
        btn.textContent = input.type === 'password' ? '👁️' : '🙈';
      }
    });
  });

  // ── Password Strength ────────────────────
  const pwdInput = document.getElementById('reg_password');
  const bar      = document.getElementById('pwdStrengthBar');
  const hint     = document.getElementById('pwdHint');

  pwdInput?.addEventListener('input', () => {
    const v = pwdInput.value;
    let score = 0;
    if (v.length >= 8)          score++;
    if (/[A-Z]/.test(v))        score++;
    if (/[0-9]/.test(v))        score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const levels = [
      { w: '25%',  bg: '#ff5a5a', text: 'Too weak' },
      { w: '50%',  bg: '#FF9800', text: 'Fair' },
      { w: '75%',  bg: '#FFD700', text: 'Good' },
      { w: '100%', bg: '#32CD32', text: 'Strong ✨' },
    ];
    const l = levels[Math.max(0, score - 1)] || levels[0];
    if (bar) { bar.style.width = v.length ? l.w : '0'; bar.style.background = l.bg; }
    if (hint) hint.textContent = v.length ? l.text : '';
  });

  // ── Login Form ───────────────────────────
  const loginForm = document.getElementById('loginForm');
  loginForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn  = loginForm.querySelector('.btn-magic');
    const data = {
      login:    loginForm.querySelector('[name="login"]').value.trim(),
      password: loginForm.querySelector('[name="password"]').value,
      remember: loginForm.querySelector('[name="remember"]')?.checked || false,
    };

    if (!data.login || !data.password) {
      return showAlert('loginAlert', 'Please fill in all fields.', 'error');
    }

    setLoading(btn, true);
    try {
      const res  = await fetch('api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      });

      const text = await res.text();
      let json;
      try {
        json = JSON.parse(text);
      } catch {
        console.error('PHP error response:', text);
        return showAlert('loginAlert', 'Server error. Check XAMPP is running and database is imported.', 'error');
      }

      if (json.success) {
        showAlert('loginAlert', json.message, 'success');
        spawnMagicBurst(window.innerWidth/2, window.innerHeight/2);
        setTimeout(() => window.location.href = json.data.redirect, 1200);
      } else {
        showAlert('loginAlert', json.message, 'error');
      }
    } catch (err) {
      showAlert('loginAlert', 'Cannot connect to server. Make sure Apache & MySQL are started in XAMPP.', 'error');
    } finally {
      setLoading(btn, false);
    }
  });

  // ── Register Form ────────────────────────
  const regForm = document.getElementById('registerForm');
  regForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn   = regForm.querySelector('.btn-magic');
    const data  = {
      username:         regForm.querySelector('[name="username"]').value.trim(),
      email:            regForm.querySelector('[name="email"]').value.trim(),
      full_name:        regForm.querySelector('[name="full_name"]').value.trim(),
      password:         regForm.querySelector('[name="password"]').value,
      confirm_password: regForm.querySelector('[name="confirm_password"]').value,
    };

    if (!data.username || !data.email || !data.password) {
      return showAlert('registerAlert', 'Please fill in all required fields.', 'error');
    }

    if (data.password !== data.confirm_password) {
      return showAlert('registerAlert', 'Passwords do not match!', 'error');
    }

    setLoading(btn, true);
    try {
      const res  = await fetch('api/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      });

      const text = await res.text();
      let json;
      try {
        json = JSON.parse(text);
      } catch {
        console.error('PHP error response:', text);
        return showAlert('registerAlert', 'Server error. Check XAMPP is running and database is imported.', 'error');
      }

      if (json.success) {
        showAlert('registerAlert', json.message, 'success');
        spawnMagicBurst(window.innerWidth/2, window.innerHeight/2);
        regForm.reset();
        if (bar) bar.style.width = '0';
        if (hint) hint.textContent = '';
        setTimeout(() => {
          document.querySelector('.auth-tab[data-panel="loginPanel"]')?.click();
        }, 2000);
      } else {
        showAlert('registerAlert', json.message, 'error');
      }
    } catch (err) {
      showAlert('registerAlert', 'Cannot connect to server. Make sure Apache & MySQL are started in XAMPP.', 'error');
    } finally {
      setLoading(btn, false);
    }
  });

  // ── Helpers ──────────────────────────────
  function showAlert(id, msg, type) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = (type === 'error' ? '✦ ' : '✨ ') + msg;
    el.className   = `alert alert-${type} show`;
  }

  function clearAlerts() {
    document.querySelectorAll('.alert').forEach(a => a.classList.remove('show'));
  }

  function setLoading(btn, loading) {
    if (!btn) return;
    if (loading) {
      btn.dataset.original = btn.innerHTML;
      btn.innerHTML        = '<span class="spinner"></span> Casting Spell...';
      btn.disabled         = true;
    } else {
      btn.innerHTML = btn.dataset.original || btn.innerHTML;
      btn.disabled  = false;
    }
  }

  // ── Music Tooltip ─────────────────────────
  const musicBtn = document.getElementById('musicBtn');
  musicBtn?.addEventListener('click', () => spawnMagic(musicBtn, '🎵'));

  // ── Letter Animation init ──────────────────
  document.querySelectorAll('.animated-title').forEach(title => {
    const text = title.textContent;
    title.innerHTML = text.split('').map((ch, i) =>
      ch === ' '
        ? '<span style="width:0.4em;display:inline-block">&nbsp;</span>'
        : `<span class="letter" style="--i:${i}">${ch}</span>`
    ).join('');
  });

});
