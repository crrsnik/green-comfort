/**
 * Analytics consent (Google Consent Mode v2).
 * The inline script in <head> sets consent to "denied" before Google Tag Manager loads, unless the
 * visitor accepted earlier. This module shows the banner until a choice is made, stores it, and
 * sends the update to Google. Footer "Cookie settings" reopens the banner.
 */
const KEY = 'gc-consent';
const banner = document.querySelector('[data-consent]');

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
    /* private mode — the banner will just show again next visit */
  }
};

if (banner) {
  const stored = getStored();
  if (stored !== 'granted' && stored !== 'denied') banner.hidden = false;

  banner.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-consent-choice]');
    if (!btn) return;
    const value = btn.dataset.consentChoice === 'granted' ? 'granted' : 'denied';
    store(value);
    if (typeof window.gtag === 'function') window.gtag('consent', 'update', { analytics_storage: value });
    banner.hidden = true;
  });

  for (const open of document.querySelectorAll('[data-consent-open]')) {
    open.hidden = false;
    open.addEventListener('click', () => {
      banner.hidden = false;
      banner.querySelector('[data-consent-choice]')?.focus();
    });
  }
}
