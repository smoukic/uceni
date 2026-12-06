const activation = document.querySelector('[data-guardian-activation]');
const code = activation.querySelector('input');
const copy = activation.querySelector('[data-copy-activation]');
const status = activation.querySelector('[data-copy-status]');

copy.classList.add('btn', 'secondary');
copy.hidden = false;
copy.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(code.value);
        status.textContent = 'Kód zkopírován.';
    } catch {
        code.focus();
        code.select();
        status.textContent = 'Kód je označený. Zkopírujte ho ručně.';
    }
});
