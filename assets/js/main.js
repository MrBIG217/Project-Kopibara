// ============================================================
// assets/js/main.js
// Mobile nav, tabs, password toggles, copy buttons, and checkout stepper.
// ============================================================

document.addEventListener('DOMContentLoaded', function () {
    // 0. Light / Dark theme toggle
    setupThemeToggle();

    // 1. Mobile navigation toggle
    const navToggle = document.getElementById('navToggle');
    const navLinks  = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

    // 2. Tabs (Account sign-in / orders / profile)
    document.querySelectorAll('.kb-tab-btn[data-tab-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const scope = btn.closest('section, main');
            if (!scope) return;

            scope.querySelectorAll('.kb-tab-btn').forEach(function (b) { b.classList.remove('active'); });
            scope.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });

            btn.classList.add('active');
            const target = document.getElementById(btn.dataset.tabTarget);
            if (target) target.classList.add('active');
        });
    });

    // 3. Password show/hide toggles
    document.querySelectorAll('.kb-pass-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.parentElement.querySelector('input');
            if (!input) return;
            const isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            btn.textContent = isText ? 'Show' : 'Hide';
        });
    });

    // 4. Copy buttons (promo codes & order references)
    document.querySelectorAll('.js-copy-ref').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const text = btn.dataset.copy || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                showToast('Copied ' + text);
            } catch (e) {
                showToast('Code: ' + text);
            }
        });
    });

    // 5. Guided 3-step Checkout flow
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        setupCheckoutStepper(checkoutForm);
    }

    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        setupCheckoutStepper(registerForm);
    }
});

function setupCheckoutStepper(form) {
    const panes = form.querySelectorAll('[data-step-pane]');
    const pills = form.querySelectorAll('[data-step-btn]');
    const tableField = document.getElementById('tableField');

    function goToStep(stepNum) {
        panes.forEach(function (pane) {
            pane.classList.toggle('active', Number(pane.dataset.stepPane) === stepNum);
        });
        pills.forEach(function (pill) {
            const n = Number(pill.dataset.stepBtn);
            pill.classList.toggle('active', n === stepNum);
            pill.classList.toggle('done', n < stepNum);
        });
    }

    function validateStep(stepNum) {
        const pane = form.querySelector('[data-step-pane="' + stepNum + '"]');
        if (!pane) return true;
        const fields = pane.querySelectorAll('input[required], select[required], textarea[required]');
        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }
        return true;
    }

    form.querySelectorAll('[data-next-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const next = Number(btn.dataset.nextStep);
            if (validateStep(next - 1)) {
                goToStep(next);
            }
        });
    });

    form.querySelectorAll('[data-prev-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToStep(Number(btn.dataset.prevStep));
        });
    });

    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            const target = Number(pill.dataset.stepBtn);
            const activePane = form.querySelector('.kb-step-pane.active');
            const current = activePane ? Number(activePane.dataset.stepPane) : 1;
            if (target <= current || validateStep(current)) {
                goToStep(target);
            }
        });
    });

    form.querySelectorAll('input[name="order_type"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (tableField) {
                tableField.style.display = (radio.value === 'dine_in') ? 'block' : 'none';
            }
        });
    });

    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
            const activePane = form.querySelector('.kb-step-pane.active');
            const nextBtn = activePane ? activePane.querySelector('[data-next-step]') : null;
            if (nextBtn) {
                e.preventDefault();
                nextBtn.click();
            }
        }
    });

    goToStep(Number(form.dataset.initialStep || 1));
}

function setupThemeToggle() {
    const toggleBtn = document.getElementById('themeToggle');
    const root = document.documentElement;
    const storageKey = 'kopibara-theme';

    function currentTheme() {
        return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(theme, persist) {
        root.setAttribute('data-theme', theme);
        if (persist) {
            try { localStorage.setItem(storageKey, theme); } catch (e) {}
        }
        if (toggleBtn) {
            const nextLabel = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
            toggleBtn.setAttribute('aria-label', nextLabel);
            toggleBtn.setAttribute('title', nextLabel);
            toggleBtn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        }
    }

    applyTheme(currentTheme(), false);

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const next = currentTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(next, true);
        });
    }

    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        const onSystemChange = function (e) {
            try {
                if (!localStorage.getItem(storageKey)) {
                    applyTheme(e.matches ? 'dark' : 'light', false);
                }
            } catch (err) {}
        };
        if (mq.addEventListener) {
            mq.addEventListener('change', onSystemChange);
        } else if (mq.addListener) {
            mq.addListener(onSystemChange);
        }
    }
}

function showToast(message) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    setTimeout(function () {
        toast.classList.remove('show');
    }, 2400);
}
