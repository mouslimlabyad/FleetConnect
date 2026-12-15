// FleetConnect - every date field is shown as jj/mm/aaaa, whatever the browser language.
// The real <input type="date"> stays in the form (hidden) and still sends AAAA-MM-JJ to the server,
// so nothing changes on the PHP side. Its calendar opens from the button next to the text field.
(() => {
    const iso2fr = (v) => (/^\d{4}-\d{2}-\d{2}$/.test(v) ? v.split('-').reverse().join('/') : '');
    const fr2iso = (v) => {
        const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(v.trim());
        if (!m) return null;
        const [j, mo, a] = [+m[1], +m[2], +m[3]];
        const d = new Date(a, mo - 1, j);
        if (d.getFullYear() !== a || d.getMonth() !== mo - 1 || d.getDate() !== j) return null;
        return `${a}-${String(mo).padStart(2, '0')}-${String(j).padStart(2, '0')}`;
    };

    document.querySelectorAll('input[type="date"]').forEach((natif) => {
        const texte = document.createElement('input');
        texte.type = 'text';
        texte.className = natif.className;
        texte.id = natif.id;
        natif.removeAttribute('id');
        texte.placeholder = 'jj/mm/aaaa';
        texte.inputMode = 'numeric';
        texte.autocomplete = 'off';
        texte.maxLength = 10;
        texte.required = natif.required;
        natif.required = false;
        texte.value = iso2fr(natif.value);
        for (const a of ['aria-describedby', 'aria-invalid']) {
            if (natif.hasAttribute(a)) texte.setAttribute(a, natif.getAttribute(a));
        }

        const boite = document.createElement('span');
        boite.className = 'fc-date';
        natif.before(boite);
        boite.append(texte, natif);
        natif.tabIndex = -1;
        natif.setAttribute('aria-hidden', 'true');
        natif.classList.add('fc-date-natif');

        if (typeof natif.showPicker === 'function') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fc-date-btn';
            btn.setAttribute('aria-label', 'Ouvrir le calendrier');
            btn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
            btn.addEventListener('click', () => { try { natif.showPicker(); } catch (e) { texte.focus(); } });
            boite.append(btn);
        }

        const verifier = () => {
            let msg = '';
            if (texte.value.trim() !== '') {
                const iso = fr2iso(texte.value);
                if (!iso) msg = 'Date au format jj/mm/aaaa, par exemple 25/12/2026.';
                else if (natif.min && iso < natif.min) msg = `Choisissez une date à partir du ${iso2fr(natif.min)}.`;
                else if (natif.max && iso > natif.max) msg = `Choisissez une date jusqu'au ${iso2fr(natif.max)}.`;
            }
            texte.setCustomValidity(msg);
        };

        texte.addEventListener('input', () => {
            // Type 25122026 -> 25/12/2026
            const brut = texte.value.replace(/[^\d/]/g, '');
            if (/^\d{8}$/.test(brut)) texte.value = `${brut.slice(0, 2)}/${brut.slice(2, 4)}/${brut.slice(4)}`;
            const iso = texte.value.trim() === '' ? '' : fr2iso(texte.value);
            if (iso !== null && iso !== natif.value) {
                natif.value = iso;
                natif.dispatchEvent(new Event('change', { bubbles: true }));
            }
            verifier();
        });
        texte.addEventListener('blur', () => { const iso = fr2iso(texte.value); if (iso) texte.value = iso2fr(iso); verifier(); });

        // Calendar choice, or a value set by another script (dates.js keeps fin after debut).
        const depuisNatif = () => { texte.value = iso2fr(natif.value); verifier(); };
        natif.addEventListener('change', (e) => { if (e.isTrusted) depuisNatif(); });
        natif.addEventListener('input', depuisNatif);
        natif.addEventListener('fc:sync', depuisNatif);
        verifier();
    });
})();
