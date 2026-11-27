export function initAuthPage() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;
        button.hidden = false;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Ẩn' : 'Hiện';
            button.setAttribute('aria-pressed', String(show));
        });
    });

    document.querySelector('[data-form-errors]')?.focus();
    document.querySelectorAll('[data-auth-form]').forEach((form) => {
        const button = form.querySelector('[type="submit"]');
        const progress = form.querySelector('[data-auth-progress]');
        if (!button) return;
        const initialLabel = button.textContent;
        let resetTimer;
        const reset = () => {
            clearTimeout(resetTimer);
            button.disabled = false;
            button.textContent = initialLabel;
            form.removeAttribute('aria-busy');
            if (progress) progress.hidden = true;
        };

        form.addEventListener('submit', () => {
            button.disabled = true;
            button.textContent = button.dataset.submitLabel;
            form.setAttribute('aria-busy', 'true');
            if (progress) progress.hidden = false;
            // Cho phép thử lại nếu việc điều hướng bị gián đoạn.
            resetTimer = setTimeout(reset, 15000);
        });
        window.addEventListener('pageshow', reset);
    });
}
