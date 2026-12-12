// Asks for confirmation before submitting destructive forms (data-confirm="…").
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

// Freighter calculator: recalculates the ship counts when the loot share changes.
const formatNumber = (n) => n.toLocaleString('de-DE');
document.addEventListener('input', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.classList.contains('loot-percent')) {
        return;
    }
    const box = input.closest('.freighters');
    const percent = Math.min(100, Math.max(0, parseInt(input.value, 10) || 0));
    const loot = Math.floor(parseInt(box.dataset.total, 10) * percent / 100);
    box.querySelector('.loot-amount').textContent = formatNumber(loot);
    box.querySelectorAll('[data-capacity]').forEach((item) => {
        const count = Math.ceil(loot / parseInt(item.dataset.capacity, 10));
        item.querySelector('.ship-count').textContent = formatNumber(count);
    });
});

// Selects marked with data-autosubmit submit their form on change.
document.addEventListener('change', (event) => {
    const select = event.target;
    if (select instanceof HTMLSelectElement && select.hasAttribute('data-autosubmit')) {
        select.form?.submit();
    }
});
