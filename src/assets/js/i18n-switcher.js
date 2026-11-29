/**
 * Language switcher: keep the reader's place when changing language.
 * Section ids are identical on every language page, so we append the hash of the section
 * currently in view (or the current URL hash) to each language link.
 */
const links = document.querySelectorAll('[data-lang-link]');
const sections = [...document.querySelectorAll('main section[id]')];

if (links.length && sections.length) {
  let current = '';

  const update = () => {
    const hash = current && current !== 'top' ? `#${current}` : '';
    links.forEach((a) => {
      const url = new URL(a.href, location.href);
      url.hash = hash;
      a.href = url.pathname + url.hash;
    });
  };

  const visible = new Map();
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((en) => visible.set(en.target.id, en.isIntersecting));
      const inView = sections.find((s) => visible.get(s.id));
      if (inView && inView.id !== current) {
        current = inView.id;
        update();
      }
    },
    { rootMargin: '-40% 0px -55% 0px' }
  );
  sections.forEach((s) => io.observe(s));

  window.addEventListener('hashchange', () => {
    current = location.hash.slice(1);
    update();
  });

  // Make sure the latest position is used at click time
  links.forEach((a) => a.addEventListener('pointerdown', update));
}
