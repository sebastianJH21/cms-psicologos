(() => {
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('email-test-btn');
        const resultado = document.getElementById('email-test-resultado');
        const csrfToken = document.querySelector('meta[name="csrf-token"]');

        if (!btn || !resultado || !csrfToken) {
            return;
        }

        btn.addEventListener('click', async (event) => {
            event.preventDefault();

            const usuario = document.getElementById('smtp_user').value.trim();
            const clave = document.getElementById('smtp_password').value;

            resultado.textContent = 'Enviando correo de prueba…';
            resultado.className = 'email-test__resultado';

            const payload = new FormData();
            payload.append('smtp_user', usuario);
            payload.append('smtp_password', clave);

            try {
                const response = await fetch(btn.dataset.pruebaUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken.content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: payload,
                });
                const data = await response.json();

                if (data.ok) {
                    resultado.textContent = 'Correo enviado. Revisa tu bandeja de entrada.';
                    resultado.classList.add('email-test__resultado--ok');
                } else {
                    resultado.textContent = data.error || 'No se pudo enviar el correo de prueba.';
                    resultado.classList.add('email-test__resultado--ko');
                }
            } catch (error) {
                resultado.textContent = 'No se pudo conectar con el servidor. Inténtalo de nuevo.';
                resultado.classList.add('email-test__resultado--ko');
            }
        });
    });
})();
