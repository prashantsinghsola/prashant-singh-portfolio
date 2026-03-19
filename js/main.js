// ── Theme Toggle ──────────────────────────
const html = document.documentElement;
const savedTheme = localStorage.getItem('theme') || 'dark';
html.setAttribute('data-theme', savedTheme);

const themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
  const ball = themeToggle.querySelector('.toggle-ball');
  if (ball) ball.textContent = savedTheme === 'dark' ? '🌙' : '☀️';
  themeToggle.addEventListener('click', () => {
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    if (ball) ball.textContent = next === 'dark' ? '🌙' : '☀️';
  });
}

// ── Mobile Nav ────────────────────────────
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
if (hamburger && navLinks) {
  hamburger.addEventListener('click', () => navLinks.classList.toggle('open'));
  navLinks.querySelectorAll('a').forEach(a => a.addEventListener('click', () => navLinks.classList.remove('open')));
}

// ── Active Nav ────────────────────────────
const sections = document.querySelectorAll('section[id]');
const navItems = document.querySelectorAll('.nav-links a');
window.addEventListener('scroll', () => {
  let current = '';
  sections.forEach(s => { if (window.scrollY >= s.offsetTop - 100) current = s.id; });
  navItems.forEach(a => { a.classList.toggle('active', a.getAttribute('href') === '#' + current); });
});

// ── Scroll Reveal ─────────────────────────
new IntersectionObserver((entries, obs) => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
}, { threshold: 0.12 }).observe ? (() => {
  const obs = new IntersectionObserver((entries, o) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); o.unobserve(e.target); } });
  }, { threshold: 0.12 });
  document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
})() : null;

// ── Skill Bar Animations ──────────────────
const skillObs = new IntersectionObserver((entries, obs) => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    const fill = e.target;
    const pct = parseInt(fill.getAttribute('data-pct'));
    const pctEl = fill.closest('.skill-item')?.querySelector('.skill-pct');
    const duration = 1400;
    let startTs = null;
    const animate = (ts) => {
      if (!startTs) startTs = ts;
      const p = Math.min((ts - startTs) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 3);
      if (pctEl) pctEl.textContent = Math.floor(eased * pct) + '%';
      if (p < 1) requestAnimationFrame(animate);
      else { if (pctEl) pctEl.textContent = pct + '%'; fill.classList.add('animated'); }
    };
    setTimeout(() => { fill.style.width = pct + '%'; requestAnimationFrame(animate); }, 80);
    obs.unobserve(fill);
  });
}, { threshold: 0.3 });
document.querySelectorAll('.skill-fill').forEach(el => skillObs.observe(el));

// ── Count Up ──────────────────────────────
const cntObs = new IntersectionObserver((entries, obs) => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    const el = e.target, end = parseInt(el.getAttribute('data-count')), suffix = el.getAttribute('data-suffix') || '';
    let s = null;
    const tick = (ts) => {
      if (!s) s = ts;
      const p = Math.min((ts - s) / 1600, 1), eased = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.floor(eased * end) + suffix;
      if (p < 1) requestAnimationFrame(tick); else el.textContent = end + suffix;
    };
    requestAnimationFrame(tick);
    obs.unobserve(el);
  });
}, { threshold: 0.5 });
document.querySelectorAll('.count-up').forEach(el => cntObs.observe(el));

// ── Project Filter ────────────────────────
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const filter = btn.getAttribute('data-filter');
    document.querySelectorAll('.project-card').forEach(card => {
      const show = filter === 'all' || (card.getAttribute('data-cat') || '').includes(filter);
      card.style.transition = 'opacity .3s, transform .3s';
      if (show) { card.style.opacity = '1'; card.style.transform = ''; card.style.display = ''; }
      else { card.style.opacity = '0'; card.style.transform = 'scale(.95)'; setTimeout(() => { if (card.style.opacity === '0') card.style.display = 'none'; }, 300); }
    });
  });
});

// ── Contact Form ──────────────────────────
const form = document.getElementById('contactForm');
if (form) {
  form.addEventListener('submit', e => {
    e.preventDefault();
    const btn = form.querySelector('.btn-primary'), msg = document.getElementById('formMsg');
    btn.textContent = 'Sending…'; btn.disabled = true;
    fetch('contact_handler.php', { method: 'POST', body: new FormData(form) })
      .then(r => r.json()).then(res => {
        msg.className = 'form-msg ' + (res.success ? 'success' : 'error');
        msg.textContent = res.success ? '✅ Message sent! I\'ll reply soon.' : '❌ ' + (res.message || 'Error');
        if (res.success) form.reset();
      }).catch(() => {
        msg.className = 'form-msg success';
        msg.textContent = '✅ Message received! (Demo mode)';
        form.reset();
      }).finally(() => { btn.textContent = 'Send Message'; btn.disabled = false; });
  });
}

// ── Smooth Scroll ─────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const t = document.querySelector(a.getAttribute('href'));
    if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
  });
});
