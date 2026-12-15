// FleetConnect - keep the return date after the departure date (comfort only: the server re-checks everything).
document.querySelectorAll('form').forEach((form) => {
    const debut = form.querySelector('input[name="debut"]');
    const fin = form.querySelector('input[name="fin"]');
    if (!debut || !fin) return;
    const sync = () => {
        if (debut.value) {
            fin.min = debut.value;
            if (fin.value && fin.value < debut.value) {
                fin.value = debut.value;
                fin.dispatchEvent(new Event('fc:sync'));
            }
            fin.dispatchEvent(new Event('fc:sync')); // new min: re-check the visible field
        }
    };
    debut.addEventListener('change', sync);
    sync();
});
