/**
 * Header behaviour: mobile burger menu (accessible: aria-expanded, Esc, closes on link click,
 * focus returns to the toggle), "scrolled" state, active-section highlight, and subtle reveal.
 */
const header = document.querySelector('[data-header]');
const nav = document.querySelector('[data-nav]');
const toggle = document.querySelector('[data-nav-toggle]');
const mqDesktop = window.matchMedia('(min-width: 60rem)');

/* ---------- Burger menu ---------- */
if (nav && toggle) {
  const setOpen = (open, { focusToggle = false } = {}) => {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
    nav.classList.toggle('is-open', open);
    document.body.classList.toggle('has-menu-open', open);
    if (open) {
      // Wait a frame so the panel is visible (visibility transition) before moving focus
      requestAnimationFrame(() => nav.querySelector('a')?.focus({ preventScroll: true }));
    } else if (focusToggle) {
      toggle.focus();
    }
  };

  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));

  nav.addEventListener('click', (e) => {
    if (e.target.closest('a') && !mqDesktop.matches) setOpen(false);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) setOpen(false, { focusToggle: true });
  });

  // Keep focus inside the open menu (header actions stay reachable: toggle + theme + phone)
  document.addEventListener('focusin', (e) => {
    if (nav.classList.contains('is-open') && !header.contains(e.target)) setOpen(false);
  });

  mqDesktop.addEventListener('change', (e) => {
    if (e.matches) setOpen(false);
  });
}

/* ---------- Scrolled state ---------- */
if (header) {
  const sentinel = document.createElement('div');
  sentinel.setAttribute('aria-hidden', 'true');
  sentinel.style.cssText = 'position:absolute;top:0;height:1px;width:1px;';
  document.body.prepend(sentinel);
  new IntersectionObserver(([entry]) => header.classList.toggle('is-scrolled', !entry.isIntersecting)).observe(sentinel);
}

/* ---------- Active section in nav ---------- */
// Only same-page anchors (inner pages link to /lang/#section instead)
const links = [...document.querySelectorAll('[data-nav-link]')].filter((a) => a.getAttribute('href').startsWith('#'));
const sections = links.map((a) => document.querySelector(a.getAttribute('href'))).filter(Boolean);
// Service detail sections count as "Services"
const servicesLink = links.find((a) => a.getAttribute('href') === '#services');
const groupOf = (id) => (document.getElementById(id)?.classList.contains('service-detail') ? 'services' : id);

if (links.length) {
  const observed = [...sections, ...document.querySelectorAll('.service-detail, #process')];
  const visible = new Map();
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((en) => visible.set(en.target.id, en.isIntersecting));
      const current = observed.find((s) => visible.get(s.id));
      let id = current ? groupOf(current.id) : null;
      if (id === 'process') id = 'why-us';
      links.forEach((a) => {
        const match = a.getAttribute('href') === `#${id}` || (id === 'services' && a === servicesLink);
        if (match) a.setAttribute('aria-current', 'true');
        else a.removeAttribute('aria-current');
      });
    },
    { rootMargin: '-45% 0px -50% 0px' }
  );
  observed.forEach((s) => io.observe(s));
}

/* ---------- Reveal on scroll ---------- */
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduce && 'IntersectionObserver' in window) {
  const targets = document.querySelectorAll(
    '.section-head, .service-card, .service-detail__content, .service-detail__media, .why-card, .process__step, .contact__form-card'
  );
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const el = en.target;
        io.unobserve(el);
        el.classList.add('is-visible');
        // Hand transitions back to the component (hover effects) once revealed
        const delay = parseInt(el.style.transitionDelay, 10) || 0;
        setTimeout(() => {
          el.classList.remove('reveal', 'is-visible');
          el.style.removeProperty('transition-delay');
        }, 600 + delay);
      });
    },
    { rootMargin: '0px 0px -8% 0px' }
  );
  targets.forEach((el) => {
    // Stagger siblings in a grid slightly
    const idx = [...el.parentElement.children].indexOf(el);
    el.style.transitionDelay = `${Math.min(idx, 5) * 70}ms`;
    el.classList.add('reveal');
    io.observe(el);
  });
}
