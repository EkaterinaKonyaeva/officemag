BX.ready(function () {
    document.querySelectorAll('[data-discount]').forEach(function (page) {
        const result = page.querySelector('[data-discount-result]');
        const message = result.querySelector('[data-discount-message]');
        const codeBlock = result.querySelector('[data-discount-code]');
        const code = codeBlock.querySelector('code');
        const copy = codeBlock.querySelector('[data-discount-copy]');
        const status = codeBlock.querySelector('[data-discount-copy-status]');

        if (navigator.clipboard && navigator.clipboard.writeText) {
            copy.hidden = false;
            copy.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(code.textContent.trim());
                    status.textContent = 'Код скопирован.';
                } catch {
                    const range = document.createRange();
                    range.selectNodeContents(code);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                    status.textContent = 'Код выделен. Скопируйте его вручную.';
                }
            });
        }

        if (!window.fetch) {
            return;
        }

        const buttons = page.querySelectorAll('button[type="submit"]');
        let pending = false;

        function showResult(text, discountCode) {
            result.hidden = false;
            message.textContent = text;
            status.textContent = '';
            code.textContent = discountCode || '';
            codeBlock.hidden = !discountCode;
        }

        page.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (pending) {
                    return;
                }

                const button = event.submitter || form.querySelector('button[type="submit"]');
                const body = new URLSearchParams(new FormData(form));
                body.set(button.name, button.value);
                const label = button.textContent;
                pending = true;
                buttons.forEach(function (item) { item.disabled = true; });
                button.textContent = 'Подождите…';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body
                    });

                    if (response.redirected) {
                        showResult('Сессия истекла. Войдите в аккаунт и попробуйте снова.');
                        return;
                    }

                    const data = await response.json();
                    showResult(data.message || 'Не удалось выполнить запрос. Попробуйте ещё раз.', data.code);
                } catch {
                    showResult('Не удалось выполнить запрос. Попробуйте ещё раз.');
                } finally {
                    button.textContent = label;
                    buttons.forEach(function (item) { item.disabled = false; });
                    pending = false;
                }
            });
        });
    });
});
