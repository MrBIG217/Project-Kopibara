// ============================================================
// assets/js/main.js
// Mobile nav, tabs, password toggles, copy buttons, and checkout stepper.
// ============================================================

document.addEventListener('DOMContentLoaded', function () {
    // 0. Light / Dark theme toggle
    setupThemeToggle();
    setupDynamicSketchStrokes();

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

function setupDynamicSketchStrokes() {
    // Configure which UI elements get hand-drawn SVG borders
    const targets = [
        { selector: '.kb-card:not(.kb-hero)', wobble: 2.0, width: 2.0, double: false, colorVar: '--border-strong' },
        { selector: '.kb-product-card',       wobble: 1.8, width: 2.0, double: false, colorVar: '--border-strong' },
        { selector: '.kb-hero',               wobble: 2.8, width: 2.4, double: true,  haloOffset: 0, colorVar: '--border-strong' },
        { selector: '.kb-promo-banner',       wobble: 2.2, width: 2.2, double: false, dashed: true,  colorVar: '--peach-ink' },
        { selector: '.kb-btn-pink, .kb-btn-primary, .kb-btn-soft', wobble: 1.3, width: 2.0, double: true, haloOffset: 4, colorVar: '--cocoa' },
        { selector: '.kb-cat-pill, .kb-nav-links, .kb-pill-link',  wobble: 1.3, width: 1.8, double: false, colorVar: '--border-strong' }
    ];

    function createRng(seed) {
        let s = seed >>> 0;
        return function () {
            s = (s * 1664525 + 1013904223) >>> 0;
            return s / 4294967296;
        };
    }

    function buildSketchPath(w, h, radius, wobble, rng) {
        const r = Math.min(radius, w / 2, h / 2);
        const pts = [];
        const step = 20; // spacing between anchor dots in px

        function addArc(cx, cy, startDeg, endDeg, steps) {
            for (let i = 0; i < steps; i++) {
                const a = ((startDeg + (endDeg - startDeg) * (i / steps)) * Math.PI) / 180;
                const j = (rng() - 0.5) * wobble * 0.6;
                pts.push({
                    x: cx + (r + j) * Math.cos(a),
                    y: cy + (r + j) * Math.sin(a)
                });
            }
        }

        function addEdge(x1, y1, x2, y2) {
            const dist = Math.hypot(x2 - x1, y2 - y1);
            const count = Math.max(1, Math.floor(dist / step));
            const nx = -(y2 - y1) / (dist || 1);
            const ny = (x2 - x1) / (dist || 1);

            for (let i = 1; i < count; i++) {
                const t = i / count;
                const j = (rng() - 0.5) * wobble * 2;
                pts.push({
                    x: x1 + (x2 - x1) * t + nx * j,
                    y: y1 + (y2 - y1) * t + ny * j
                });
            }
        }

        addArc(r, r, 180, 270, 4);
        addEdge(r, 0, w - r, 0);
        addArc(w - r, r, 270, 360, 4);
        addEdge(w, r, w, h - r);
        addArc(w - r, h - r, 0, 90, 4);
        addEdge(w - r, h, r, h);
        addArc(r, h - r, 90, 180, 4);
        addEdge(0, h - r, 0, r);

        if (pts.length < 3) return '';

        const mid = (a, b) => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });
        const start = mid(pts[pts.length - 1], pts[0]);
        let d = `M ${start.x.toFixed(1)} ${start.y.toFixed(1)}`;

        for (let i = 0; i < pts.length; i++) {
            const next = pts[(i + 1) % pts.length];
            const m = mid(pts[i], next);
            d += ` Q ${pts[i].x.toFixed(1)} ${pts[i].y.toFixed(1)} ${m.x.toFixed(1)} ${m.y.toFixed(1)}`;
        }
        return d + ' Z';
    }

    function renderElementStroke(el, cfg, seed) {
        const w = el.offsetWidth;
        const h = el.offsetHeight;
        if (w < 10 || h < 10) return;

        const cs = getComputedStyle(el);
        const radius = parseFloat(cs.borderTopLeftRadius) || 18;
        const rootCs = getComputedStyle(document.documentElement);
        const strokeColor = rootCs.getPropertyValue(cfg.colorVar).trim() || '#47312B';

        let svg = el.querySelector(':scope > .kb-sketch-svg');
        if (!svg) {
            svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.classList.add('kb-sketch-svg');
            svg.setAttribute('aria-hidden', 'true');
            el.prepend(svg);
        }

        svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
        svg.innerHTML = '';

        const rng = createRng(seed);
        const p1 = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        p1.setAttribute('d', buildSketchPath(w, h, radius, cfg.wobble, rng));
        p1.setAttribute('fill', 'none');
        p1.setAttribute('stroke', strokeColor);
        p1.setAttribute('stroke-width', cfg.width);
        p1.setAttribute('stroke-linecap', 'round');
        p1.setAttribute('stroke-linejoin', 'round');
        if (cfg.dashed) p1.setAttribute('stroke-dasharray', '9 6 5 7');
        svg.appendChild(p1);

        if (cfg.double) {
            const pad = cfg.haloOffset || 0;
            const p2 = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            p2.setAttribute('d', buildSketchPath(w + pad * 2, h + pad * 2, radius + pad, cfg.wobble * 1.15, rng));
            p2.setAttribute('transform', `translate(${-pad}, ${-pad})`);
            p2.setAttribute('fill', 'none');
            p2.setAttribute('stroke', strokeColor);
            p2.setAttribute('stroke-width', Math.max(1.2, cfg.width - 0.6));
            p2.setAttribute('stroke-opacity', pad ? '0.4' : '0.35');
            p2.setAttribute('stroke-linecap', 'round');
            svg.appendChild(p2);
        }
    }

    const ro = new ResizeObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.target._sketchRender) entry.target._sketchRender();
        });
    });

    let globalSeed = 104729;
    targets.forEach((cfg) => {
        document.querySelectorAll(cfg.selector).forEach((el) => {
            if (el.dataset.sketch === 'done') return;
            const seed = (globalSeed += 7919);
            el.dataset.sketch = 'done';
            el._sketchRender = () => renderElementStroke(el, cfg, seed);
            el._sketchRender();
            ro.observe(el);
        });
    });

    // Redraw colors when Light / Dark mode toggles
    new MutationObserver(() => {
        document.querySelectorAll('[data-sketch="done"]').forEach((el) => {
            if (el._sketchRender) el._sketchRender();
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
}

function setupScrollReveals() {
    const items = document.querySelectorAll('.kb-product-card, .kb-cat-pill, .kb-promo-banner');
    if (!items.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

    items.forEach(function (el, idx) {
        // Stagger cards slightly within rows without delaying too long
        const delayMs = (idx % 6) * 45;
        el.style.setProperty('--reveal-delay', delayMs + 'ms');
        el.classList.add('kb-reveal');
        observer.observe(el);
    });
}