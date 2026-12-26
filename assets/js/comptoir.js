// FleetConnect - show the computed price of a counter booking (comfort only: the server computes the real one).
(() => {
    const form = document.getElementById('form-comptoir');
    if (!form) return;
    // By name: date-fr.js moves the ids of the date fields to its own text fields
    const debut = form.querySelector('input[name="debut"]');
    const fin = form.querySelector('input[name="fin"]');
    const sortie = document.getElementById('prix-calcule');
    const vide = sortie.textContent;
    const calculer = () => {
        const prix = parseFloat(form.id_vehicule.selectedOptions[0]?.dataset.prix ?? '');
        const jours = Math.round((Date.parse(fin.value) - Date.parse(debut.value)) / 86400000) + 1; // return day included
        if (!(prix > 0) || !(jours > 0)) {
            sortie.textContent = vide;
            return;
        }
        const total = (prix * jours).toLocaleString('fr-FR', { maximumFractionDigits: 2 });
        sortie.textContent = `${total} MAD (${jours} jour${jours > 1 ? 's' : ''})`;
    };
    form.addEventListener('change', calculer);
    calculer();
})();
