document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', (e) => {
            let isValid = true;
            form.querySelectorAll('.error-text').forEach(el => el.remove());
            form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

            const showError = (input, msg) => {
                isValid = false;
                input.classList.add('input-error');
                const span = document.createElement('span');
                span.className = 'error-text';
                span.textContent = msg;
                input.parentElement.appendChild(span);
            };

            form.querySelectorAll('[required]').forEach(input => {
                if (!input.value.trim()) showError(input, 'Це поле є обов’язковим.');
            });

            form.querySelectorAll('input[data-plate]').forEach(input => {
                const val = input.value.trim().toUpperCase();
                input.value = val;
                if (val && !/^[A-ZА-ЯІЇЄ0-9]{4,12}$/u.test(val)) {
                    showError(input, 'Некоректний держномер (4–12 літер/цифр).');
                }
            });

            form.querySelectorAll('input[data-ip]').forEach(input => {
                const val = input.value.trim();
                const ipRegex = /^(25[0-5]|2[0-4]\d|[01]?\d\d?)\.(25[0-5]|2[0-4]\d|[01]?\d\d?)\.(25[0-5]|2[0-4]\d|[01]?\d\d?)\.(25[0-5]|2[0-4]\d|[01]?\d\d?)$/;
                if (val && !ipRegex.test(val)) showError(input, 'Некоректна IPv4-адреса.');
            });

            form.querySelectorAll('input[data-mac]').forEach(input => {
                const val = input.value.trim().toUpperCase();
                input.value = val;
                if (val && !/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/.test(val)) {
                    showError(input, 'Формат MAC: XX:XX:XX:XX:XX:XX');
                }
            });

            form.querySelectorAll('input[type="password"][data-minlen]').forEach(input => {
                if (input.value.length > 0 && input.value.length < 6) {
                    showError(input, 'Мінімум 6 символів.');
                }
            });

            if (!isValid) e.preventDefault();
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirm(btn.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
});