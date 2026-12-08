// ============================================================
// assets/js/cart.js
// Handles quick-add, customizer form, and bag updates via api/cart_handler.php.
// ============================================================

function getCurrencySymbol() {
    return (typeof CURRENCY_SYMBOL !== 'undefined' && CURRENCY_SYMBOL) ? CURRENCY_SYMBOL : '\u20B1';
}

function formatPeso(amount) {
    const num = Number(amount || 0);
    const sym = getCurrencySymbol();
    const isWhole = Math.abs(num - Math.round(num)) < 0.005;
    return sym + num.toLocaleString('en-PH', {
        minimumFractionDigits: isWhole ? 0 : 2,
        maximumFractionDigits: 2
    });
}

async function postCartAction(formData) {
    try {
        const response = await fetch(BASE_URL + '/api/cart_handler.php', {
            method: 'POST',
            body: formData
        });
        if (!response.ok) {
            throw new Error('Status ' + response.status);
        }
        return await response.json();
    } catch (error) {
        console.error('Cart request failed:', error);
        showToast('Oops! Could not update your bag.');
        return { success: false };
    }
}

function updateCartUI(data) {
    const badge = document.getElementById('headerCartCount');
    if (badge) {
        badge.textContent = data.cartCount;
        badge.style.display = data.cartCount > 0 ? 'inline-flex' : 'none';
        badge.classList.remove('is-pop');
        void badge.offsetWidth; // Forces browser to restart CSS animation
        if (data.cartCount > 0) {
            badge.classList.add('is-pop');
        }
    }

    const dock = document.getElementById('ovMenuCartDock');
    const summary = document.getElementById('ovMenuCartSummary');
    if (dock && summary) {
        summary.textContent = data.cartCount + (data.cartCount === 1 ? ' item' : ' items') + ' • ' + getCurrencySymbol() + Number(data.subtotal || 0).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
    });
        dock.classList.toggle('visible', data.cartCount > 0);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // 1. Quick "+" buttons on Home & Menu cards
    document.querySelectorAll('.js-quick-add').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (btn.disabled) return;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('product_id', btn.dataset.id);
            formData.append('quantity', 1);

            const data = await postCartAction(formData);
            if (data.success) {
                updateCartUI(data);
                showToast(data.message);
                btn.innerHTML = '&#10003;';
                setTimeout(function () {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }, 650);
            } else {
                btn.disabled = false;
                if (data.message) showToast(data.message);
            }
        });
    });

    // 2. Drink customizer form on product.php
    const productForm = document.getElementById('productCustomForm');
    if (productForm) {
        setupProductForm(productForm);
    }
});

function setupProductForm(form) {
    const basePrice = parseFloat(form.dataset.basePrice) || 0;
    const totalEl   = document.getElementById('liveProductPrice');
    const qtyInput  = document.getElementById('qtyInput');
    const minusBtn  = document.getElementById('qtyMinus');
    const plusBtn   = document.getElementById('qtyPlus');

    function recalcPrice() {
        let unit = basePrice;
        const sizeRadio = form.querySelector('input[name="size"]:checked');
        if (sizeRadio) unit += parseFloat(sizeRadio.dataset.mod || 0);

        form.querySelectorAll('input[name="addons[]"]:checked').forEach(function (cb) {
            unit += parseFloat(cb.dataset.price || 0);
        });

        const qty = Math.max(1, parseInt(qtyInput.value || 1, 10));
        totalEl.textContent = formatPeso(unit * qty);
    }

    recalcPrice();
    form.addEventListener('change', recalcPrice);

    if (minusBtn) {
        minusBtn.addEventListener('click', function () {
            const current = parseInt(qtyInput.value, 10);
            if (current > 1) {
                qtyInput.value = current - 1;
                recalcPrice();
            }
        });
    }

    if (plusBtn) {
        plusBtn.addEventListener('click', function () {
            qtyInput.value = parseInt(qtyInput.value, 10) + 1;
            recalcPrice();
        });
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const formData = new FormData(form);
        formData.append('action', 'add');

        const data = await postCartAction(formData);
        if (data.success) {
            updateCartUI(data);
            const postAdd = document.getElementById('postAddActions');
            if (postAdd) postAdd.classList.add('visible');
            showToast(data.message);
        } else if (data.message) {
            showToast(data.message);
        }
    });
}

async function updateCartItem(key, delta) {
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('key', key);
    formData.append('delta', delta);

    const data = await postCartAction(formData);
    if (data.success) window.location.reload();
}

async function removeCartItem(key) {
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('key', key);

    const data = await postCartAction(formData);
    if (data.success) window.location.reload();
}
