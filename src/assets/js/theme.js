/**
 * Theme toggle (light/dark).
 * The initial theme is set before first paint by the inline script in <head>
 * (stored choice → otherwise prefers-color-scheme). This module handles the button
 * and follows OS changes while the user hasn't picked a theme explicitly.
 */
const KEY = 'gc-theme';
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

const getStored = () => {
  try {
    return localStorage.getItem(KEY);
  } catch {
    return null;
  }
};

const store = (value) => {
  try {
    localStorage.setItem(KEY, value);
  } catch {
    /* private mode — choice just won't persist */
  }
};

const buttons = document.querySelectorAll('[data-theme-toggle]');

function apply(theme) {
  root.setAttribute('data-theme', theme);
  buttons.forEach((btn) => {
    const next = theme === 'dark' ? 'light' : 'dark';
    btn.setAttribute('aria-label', btn.dataset[next === 'dark' ? 'labelDark' : 'labelLight']);
  });
}

apply(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

buttons.forEach((btn) =>
  btn.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    store(next);
    apply(next);
  })
);

media.addEventListener('change', (e) => {
  if (!getStored()) apply(e.matches ? 'dark' : 'light');
});
