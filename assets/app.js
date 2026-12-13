document.addEventListener('DOMContentLoaded', () => {
    // 1. Live Password & Confirm-Password Match Check (register.php & users.php)
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');

    function validatePasswordMatch() {
        if (!passwordInput || !confirmInput) return;
        if (confirmInput.value !== '' && passwordInput.value !== confirmInput.value) {
            confirmInput.setCustomValidity('Passwords do not match.');
        } else {
            confirmInput.setCustomValidity('');
        }
    }

    if (passwordInput && confirmInput) {
        passwordInput.addEventListener('input', validatePasswordMatch);
        confirmInput.addEventListener('input', validatePasswordMatch);
    }

    // 2. Show / Hide Password Toggle Button (DOM Manipulation)
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'input-group';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'btn btn-outline-secondary btn-sm';
        toggleBtn.textContent = 'Show';
        toggleBtn.setAttribute('aria-label', 'Toggle password visibility');

        toggleBtn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
        });

        wrapper.appendChild(toggleBtn);

        // Keep Bootstrap's invalid-feedback visible inside an input-group
        const feedback = wrapper.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            wrapper.appendChild(feedback);
        }
    });

    // 3. Bootstrap 5 Client-Side Form Validation on Submit
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            validatePasswordMatch();

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        });
    });

    // 4. Confirmation Dialogs for Destructive Actions (Delete / Deactivate)
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            const message = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});