/**
 * Header language dropdown (<details data-lang-menu>).
 * The native element already opens and closes on click / Enter / Space; this adds the
 * behaviour people expect from a menu: close on outside click, on Escape, and when focus leaves.
 */
const menu = document.querySelector('[data-lang-menu]');

if (menu) {
  const toggle = menu.querySelector('summary');
  const close = ({ focusToggle = false } = {}) => {
    if (!menu.open) return;
    menu.open = false;
    if (focusToggle) toggle.focus();
  };

  document.addEventListener('click', (e) => {
    if (!menu.contains(e.target)) close();
  });

  menu.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      e.preventDefault();
      close({ focusToggle: true });
    }
  });

  menu.addEventListener('focusout', (e) => {
    if (e.relatedTarget && !menu.contains(e.relatedTarget)) close();
  });
}
