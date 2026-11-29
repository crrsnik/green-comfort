/**
 * Photo carousel — progressive enhancement over a native scroll-snap strip.
 * Native: touch swipe / trackpad scroll / lazy-loaded images (loading="lazy").
 * Added: prev/next buttons, dots, counter, arrow/Home/End keys, live announcement.
 * No autoplay. Smooth scrolling is disabled under prefers-reduced-motion.
 */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function initCarousel(root) {
  const viewport = root.querySelector('[data-carousel-viewport]');
  const slides = [...root.querySelectorAll('[data-carousel-slide]')];
  const prev = root.querySelector('[data-carousel-prev]');
  const next = root.querySelector('[data-carousel-next]');
  const dots = [...root.querySelectorAll('[data-carousel-dot]')];
  const counter = root.querySelector('[data-carousel-current]');
  const status = root.querySelector('[data-carousel-status]');
  if (!viewport || slides.length === 0) return;

  let index = 0;
  let announce = false;

  const behavior = () => (reduceMotion.matches ? 'auto' : 'smooth');

  function goTo(i, { userInitiated = true } = {}) {
    const target = Math.max(0, Math.min(slides.length - 1, i));
    announce = userInitiated;
    viewport.scrollTo({ left: slides[target].offsetLeft - slides[0].offsetLeft, behavior: behavior() });
    setIndex(target);
  }

  function setIndex(i) {
    index = i;
    render();
  }

  function render() {
    dots.forEach((d, n) => (n === index ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current')));
    if (counter) counter.textContent = String(index + 1).padStart(2, '0');
    if (prev) prev.disabled = index === 0;
    if (next) next.disabled = index === slides.length - 1;
    slides.forEach((s, n) => s.setAttribute('aria-hidden', String(n !== index)));
    if (announce && status) {
      const img = slides[index].querySelector('img');
      status.textContent = `${slides[index].getAttribute('aria-label')}${img?.alt ? ` — ${img.alt}` : ''}`;
      announce = false;
    }
  }

  // Sync index with native scrolling (swipe)
  let raf = 0;
  viewport.addEventListener(
    'scroll',
    () => {
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(() => {
        const i = Math.round(viewport.scrollLeft / viewport.clientWidth);
        if (i !== index) setIndex(i);
      });
    },
    { passive: true }
  );

  prev?.addEventListener('click', () => goTo(index - 1));
  next?.addEventListener('click', () => goTo(index + 1));
  dots.forEach((d) => d.addEventListener('click', () => goTo(Number(d.dataset.carouselDot))));

  root.addEventListener('keydown', (e) => {
    if (e.target.closest('.carousel__dots') && (e.key === 'Enter' || e.key === ' ')) return;
    const map = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: slides.length - 1 };
    if (e.key in map) {
      e.preventDefault();
      goTo(map[e.key]);
    }
  });

  // Keep the current slide aligned after resize
  new ResizeObserver(() => {
    viewport.scrollTo({ left: slides[index].offsetLeft - slides[0].offsetLeft, behavior: 'auto' });
  }).observe(viewport);

  // Warm the next image when the user starts interacting
  const preloadNeighbour = () => {
    const img = slides[index + 1]?.querySelector('img');
    if (img && img.loading === 'lazy') img.loading = 'eager';
  };
  root.addEventListener('pointerenter', preloadNeighbour);
  root.addEventListener('focusin', preloadNeighbour);
  viewport.addEventListener('scrollend', preloadNeighbour);

  render();
}

document.querySelectorAll('[data-carousel]').forEach(initCarousel);
