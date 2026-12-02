(() => {
    const container = document.querySelector('.captcha-field');
    if (!container) return;

    const form = container.closest('form');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    const statusEl = container.querySelector('[data-captcha-status]');

    const STATUS_VERIFYING = 'Verificando…';
    const STATUS_ERROR = 'No se ha podido verificar que no eres un robot. Vuelve a intentarlo.';

    const setStatus = (text, isError) => {
        if (!statusEl) return;
        if (!text) {
            statusEl.hidden = true;
            statusEl.textContent = '';
            statusEl.classList.remove('captcha-field__status--error');
            return;
        }
        statusEl.hidden = false;
        statusEl.textContent = text;
        statusEl.classList.toggle('captcha-field__status--error', Boolean(isError));
    };

    const setBlocked = (blocked) => {
        if (submitBtn) submitBtn.disabled = blocked;
    };

    setBlocked(true);
    setStatus(STATUS_VERIFYING, false);

    window.psicocmsCaptchaReady = () => {
        setStatus('', false);
        setBlocked(false);
    };

    window.psicocmsCaptchaError = () => {
        setStatus(STATUS_ERROR, true);
        setBlocked(true);
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            window.turnstile.reset();
        }
    };
})();
