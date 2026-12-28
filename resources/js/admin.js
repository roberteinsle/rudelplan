import { Passkeys } from '@laravel/passkeys';

/** Runs a passkey dialog of the browser and shows its outcome next to the button. */
const run = async (box, action) => {
    const button = box.querySelector('[data-passkey-button]');
    const error = box.querySelector('[data-passkey-error]');
    error.hidden = true;

    if (!Passkeys.isSupported()) {
        error.textContent = box.dataset.unsupported;
        error.hidden = false;
        return;
    }

    button.disabled = true;
    try {
        await action();
    } catch (exception) {
        button.disabled = false;
        // Closing the dialog is a decision, not a mistake
        if (exception.name === 'UserCancelledError') return;
        error.textContent = box.dataset.failed;
        error.hidden = false;
    }
};

const routes = (box) => ({ options: box.dataset.url, submit: box.dataset.url });

// Livewire replaces parts of the page, so the listeners sit on the document
document.addEventListener('click', (event) => {
    const box = event.target.closest('[data-passkey-button]')?.closest('[data-passkey-login]');
    if (!box) return;
    run(box, async () => {
        const { redirect } = await Passkeys.verify({ routes: routes(box) });
        window.location.assign(redirect);
    });
});

document.addEventListener('submit', (event) => {
    const box = event.target.closest('[data-passkey-register]');
    if (!box) return;
    event.preventDefault();
    run(box, async () => {
        await Passkeys.register({ name: box.elements.name.value, routes: routes(box) });
        window.location.reload();
    });
});
