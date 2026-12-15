// FleetConnect - installable app (Sprint 12): service worker, "Installer l'application" buttons, iPhone help.
(() => {
    const base = document.currentScript?.dataset.base ?? '';
    const autonome = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const montrer = (sel, oui) => document.querySelectorAll(sel).forEach((el) => { el.hidden = !oui; });
    let invite = null;

    if ('serviceWorker' in navigator) {
        addEventListener('load', () => navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(() => {}));
    }
    document.documentElement.classList.toggle('fc-app', autonome);
    montrer('[data-installee]', autonome);

    // Chrome, Edge, Samsung Internet: the browser offers the install prompt, we show our own button
    addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        invite = e;
        montrer('[data-installer]', true);
        bandeau();
    });
    document.addEventListener('click', async (e) => {
        if (e.target.closest('[data-installer] button, button[data-installer]')) {
            if (!invite) return;
            invite.prompt();
            await invite.userChoice.catch(() => null);
            invite = null;
            montrer('[data-installer]', false);
        }
        if (e.target.closest('[data-fermer-bandeau]')) {
            montrer('[data-bandeau-app]', false);
            try { localStorage.setItem('fc-bandeau-app', String(Date.now())); } catch (_) {}
        }
    });
    addEventListener('appinstalled', () => { montrer('[data-installer], [data-bandeau-app]', false); });

    // iPhone / iPad Safari: no prompt exists, we explain "Partager > Sur l'écran d'accueil"
    if (ios && !autonome) {
        montrer('[data-ios]', true);
        bandeau();
    }

    // Small banner on phones, at most once every 14 days after it was closed
    function bandeau() {
        if (autonome || innerWidth > 991) return;
        let ferme = 0;
        try { ferme = Number(localStorage.getItem('fc-bandeau-app') || 0); } catch (_) {}
        if (Date.now() - ferme > 14 * 864e5) montrer('[data-bandeau-app]', true);
    }
})();
