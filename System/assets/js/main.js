/* ============================================================
   NightMarket — Main JavaScript
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

    // ── Hamburger Menu ──────────────────────────────────────
    const hamburger = document.getElementById('hamburger');
    const navLinks  = document.querySelector('.nav-links');
    const navActions = document.querySelector('.nav-actions');

    if (hamburger) {
        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('open');
            navLinks && navLinks.classList.toggle('mobile-open');
            navActions && navActions.classList.toggle('mobile-open');
        });
    }

    // ── Countdown Timer ─────────────────────────────────────
    const countdownEl = document.getElementById('countdown');
    if (countdownEl) {
        const endTime = new Date(countdownEl.dataset.end).getTime();

        function updateCountdown() {
            const now  = Date.now();
            const diff = endTime - now;

            if (diff <= 0) {
                countdownEl.innerHTML = '<span style="color:var(--accent-red)">EXPIRED</span>';
                return;
            }

            const d = Math.floor(diff / 86400000);
            const h = Math.floor((diff % 86400000) / 3600000);
            const m = Math.floor((diff % 3600000)  / 60000);
            const s = Math.floor((diff % 60000)    / 1000);

            document.getElementById('cd-days')  && (document.getElementById('cd-days').textContent  = String(d).padStart(2,'0'));
            document.getElementById('cd-hours') && (document.getElementById('cd-hours').textContent = String(h).padStart(2,'0'));
            document.getElementById('cd-mins')  && (document.getElementById('cd-mins').textContent  = String(m).padStart(2,'0'));
            document.getElementById('cd-secs')  && (document.getElementById('cd-secs').textContent  = String(s).padStart(2,'0'));
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    // ── Category Filters ────────────────────────────────────
    const filterBtns = document.querySelectorAll('.filter-btn[data-filter]');
    const itemCards  = document.querySelectorAll('.item-card[data-category]');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const filter = btn.dataset.filter;

            itemCards.forEach(card => {
                if (filter === 'all' || card.dataset.category === filter) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // ── Search Filter ───────────────────────────────────────
    const searchInput = document.getElementById('item-search');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase().trim();
            itemCards.forEach(card => {
                const name = card.querySelector('.item-card-name')?.textContent.toLowerCase() || '';
                card.style.display = name.includes(q) ? '' : 'none';
            });
        });
    }

    // ── Payment Method Selection ─────────────────────────────
    const paymentOptions = document.querySelectorAll('.payment-option');
    paymentOptions.forEach(option => {
        option.addEventListener('click', () => {
            paymentOptions.forEach(o => o.classList.remove('selected'));
            option.classList.add('selected');
            const radio = option.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        });
    });

    // ── Price Calculator (Listing Form) ──────────────────────
    const priceInput   = document.getElementById('listing-price');
    const discountSlider = document.getElementById('discount-slider');
    const discountValue  = document.getElementById('discount-value');
    const finalPriceEl   = document.getElementById('final-price');
    const originalPriceEl = document.getElementById('original-price-display');

    function updatePricePreview() {
        if (!priceInput) return;
        const basePrice = parseFloat(priceInput.value) || 0;
        const discount  = parseInt(discountSlider?.value || 0);

        if (discountValue) discountValue.textContent = discount + '%';

        const finalPrice = basePrice * (1 - discount / 100);
        if (finalPriceEl) finalPriceEl.textContent = 'PHP ' + finalPrice.toFixed(2);
        if (originalPriceEl && discount > 0) {
            originalPriceEl.textContent = 'PHP ' + basePrice.toFixed(2);
            originalPriceEl.style.display = 'block';
        } else if (originalPriceEl) {
            originalPriceEl.style.display = 'none';
        }
    }

    if (priceInput)    priceInput.addEventListener('input', updatePricePreview);
    if (discountSlider) discountSlider.addEventListener('input', updatePricePreview);

    // ── Inventory Item Preview on Listing Form ───────────────
    const itemSelect = document.getElementById('inventory-select');
    const previewImg = document.getElementById('preview-item-img');
    const previewName = document.getElementById('preview-item-name');

    if (itemSelect) {
        itemSelect.addEventListener('change', () => {
            const selected = itemSelect.options[itemSelect.selectedIndex];
            if (previewImg)  previewImg.src  = selected.dataset.image  || '/nightmarket/images/placeholder/item_default.jpg';
            if (previewName) previewName.textContent = selected.dataset.name || 'Select an item';
        });
    }

    // ── Modals ───────────────────────────────────────────────
    document.querySelectorAll('[data-modal]').forEach(trigger => {
        trigger.addEventListener('click', () => {
            const target = document.getElementById(trigger.dataset.modal);
            if (target) target.classList.add('active');
        });
    });

    document.querySelectorAll('.modal-close, .modal-overlay').forEach(el => {
        el.addEventListener('click', (e) => {
            if (e.target === el) {
                document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
            }
        });
    });

    // prevent modal content clicks from closing
    document.querySelectorAll('.modal').forEach(m => {
        m.addEventListener('click', e => e.stopPropagation());
    });

    // ── Flash Message Auto-dismiss ───────────────────────────
    const alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // ── Rarity Sort ──────────────────────────────────────────
    const sortSelect = document.getElementById('sort-select');
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const form = sortSelect.closest('form') || document.getElementById('filter-form');
            if (form) form.submit();
        });
    }

    // ── Confirm Delete / Cancel ──────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });

});

// ── PayPal Button Renderer (called from payment.php) ────────
function renderPayPalButton(containerId, amount, listingId) {
    if (typeof paypal === 'undefined') return;

    paypal.Buttons({
        createOrder: (data, actions) => {
            return actions.order.create({
                purchase_units: [{
                    amount: { value: amount.toFixed(2), currency_code: 'PHP' },
                    description: 'NightMarket Item Purchase #' + listingId
                }]
            });
        },
        onApprove: (data, actions) => {
            return actions.order.capture().then(details => {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/nightmarket/payment_success.php';

                const fields = {
                    listing_id:  listingId,
                    order_id:    data.orderID,
                    method:      'paypal'
                };

                Object.entries(fields).forEach(([k, v]) => {
                    const input = document.createElement('input');
                    input.type  = 'hidden';
                    input.name  = k;
                    input.value = v;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            });
        },
        onError: err => {
            alert('PayPal error: ' + err);
        }
    }).render('#' + containerId);
}
