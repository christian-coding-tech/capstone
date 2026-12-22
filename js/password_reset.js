document.addEventListener('DOMContentLoaded', () => {
    const notice = document.getElementById('passwordResetNotice');
    const requestForm = document.getElementById('passwordResetRequestForm');
    const completeForm = document.getElementById('passwordResetCompleteForm');

    function showNotice(message, type = '') {
        notice.textContent = message;
        notice.className = `password-reset-notice${type ? ` is-${type}` : ''}`;
        notice.hidden = false;
    }

    async function submitResetForm(form, button, endpoint, successCallback) {
        button.disabled = true;
        const label = button.querySelector('span');
        const originalLabel = label.textContent;
        label.textContent = 'Please wait…';
        notice.hidden = true;

        try {
            const response = await fetch(endpoint, { method: 'POST', body: new FormData(form) });
            const data = await response.json();
            if (!response.ok || !data.success) {
                showNotice(data.message || 'Unable to process the request. Please try again.', 'error');
                return;
            }
            showNotice(data.message, 'success');
            if (successCallback) successCallback();
        } catch {
            showNotice('Unable to connect right now. Please try again later.', 'error');
        } finally {
            button.disabled = false;
            label.textContent = originalLabel;
        }
    }

    if (requestForm) {
        requestForm.addEventListener('submit', event => {
            event.preventDefault();
            const button = requestForm.querySelector('button[type="submit"]');
            submitResetForm(requestForm, button, requestForm.action, () => requestForm.reset());
        });
    }

    if (completeForm) {
        const tokenField = completeForm.querySelector('[name="token"]');
        if (tokenField && new URLSearchParams(window.location.search).has('token')) {
            window.history.replaceState(null, '', window.location.pathname);
        }

        completeForm.addEventListener('submit', event => {
            event.preventDefault();
            const password = completeForm.elements.password.value;
            const confirmation = completeForm.elements.password_confirmation.value;
            if (password !== confirmation) {
                showNotice('The passwords do not match.', 'error');
                return;
            }

            const button = completeForm.querySelector('button[type="submit"]');
            submitResetForm(completeForm, button, completeForm.action, () => {
                completeForm.hidden = true;
                document.getElementById('passwordResetTitle').textContent = 'Password updated';
            });
        });
    }
});
