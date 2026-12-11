(() => {
    const container = document.querySelector('.captcha-field');
    if (!container) return;

    const widget = container.querySelector('.captcha-widget');
    if (!widget) return;

    const form = container.closest('form');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    const statusEl = container.querySelector('[data-captcha-status]');

    const STATUS_VERIFYING = 'Verificando…';
    const STATUS_ERROR = 'No se ha podido verificar que no eres un robot. Vuelve a intentarlo.';

    let widgetId = null;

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

    const onReady = () => {
        setStatus('', false);
        setBlocked(false);
    };

    const onError = () => {
        setStatus(STATUS_ERROR, true);
        setBlocked(true);
        if (window.turnstile && widgetId !== null) {
            window.turnstile.reset(widgetId);
        }
    };

    setBlocked(true);
    setStatus(STATUS_VERIFYING, false);

    const renderWidget = () => {
        if (widgetId !== null || !window.turnstile) return;
        widgetId = window.turnstile.render(widget, {
            sitekey: widget.dataset.sitekey,
            language: widget.dataset.language,
            size: widget.dataset.size,
            'response-field-name': widget.dataset.responseFieldName,
            callback: onReady,
            'error-callback': onError,
            'expired-callback': onError,
        });
    };

    const isVisible = () => widget.getClientRects().length > 0;

    const waitForVisible = () => {
        if (widgetId !== null) return;
        if (!isVisible() || !window.turnstile) {
            requestAnimationFrame(waitForVisible);
            return;
        }
        renderWidget();
    };

    waitForVisible();
})();
