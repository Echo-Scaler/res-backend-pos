<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $restaurant->name }} — Self-Checkout Kiosk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mada:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-canvas: #0b0f17;
            --bg-surface: #111724;
            --bg-card: #161e2e;
            --bg-elevated: #1c2638;
            --border-hairline: #222d42;
            --text-primary: #f1f5f9;
            --text-muted: #94a3b8;
            --accent: #9ec63b;
            --accent-hover: #b2dc47;
            --danger: #ef4444;
            --warning: #eab308;
            --success: #22c55e;
            --radius-md: 12px;
            --radius-lg: 16px;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Mada", system-ui, sans-serif; }

        body {
            background: var(--bg-canvas);
            color: var(--text-primary);
            min-height: 100vh;
            line-height: 1.6;
            display: flex;
            flex-direction: column;
        }

        :focus-visible {
            outline: 3px solid var(--accent);
            outline-offset: 2px;
        }

        .tabular { font-variant-numeric: tabular-nums; }
        .hidden { display: none !important; }

        header {
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border-hairline);
            padding: 1rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .brand-wrap { display: flex; align-items: center; gap: 0.75rem; }
        .brand-badge {
            width: 40px; height: 40px; border-radius: 10px;
            background: rgba(158, 198, 59, 0.15); border: 1px solid rgba(158, 198, 59, 0.4);
            color: var(--accent); display: grid; place-items: center; font-weight: 800;
        }
        .brand-title { font-size: 1.25rem; font-weight: 800; line-height: 1.25; }
        .brand-sub { font-size: 0.8125rem; color: var(--text-muted); }

        nav.mode-tabs { display: flex; gap: 0.5rem; }
        .tab-btn {
            min-height: 48px; padding: 0.65rem 1.25rem; border-radius: var(--radius-md);
            border: 1px solid var(--border-hairline); background: var(--bg-card);
            color: var(--text-muted); font-weight: 700; font-size: 0.9375rem;
            cursor: pointer; transition: transform 160ms var(--ease-out), background 160ms var(--ease-out);
        }
        .tab-btn:active { transform: scale(0.98); }
        .tab-btn.active { background: var(--accent); color: var(--bg-canvas); border-color: var(--accent); }

        main {
            flex: 1; width: 100%; max-width: 1280px; margin: 0 auto; padding: 1.5rem;
        }

        .alert-banner {
            padding: 0.9rem 1.1rem; border-radius: var(--radius-md); margin-bottom: 1rem;
            font-weight: 600; display: flex; justify-content: space-between; align-items: center; gap: 1rem;
        }
        .alert-error { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.45); color: #fecaca; }
        .alert-warn { background: rgba(234, 179, 8, 0.14); border: 1px solid rgba(234, 179, 8, 0.45); color: #fef08a; }

        .card {
            background: var(--bg-card); border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg); padding: 1.5rem;
        }

        .takeaway-layout {
            display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 1.5rem; align-items: start;
        }

        .cat-bar { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1rem 0 1.25rem; }
        .cat-pill {
            min-height: 44px; padding: 0.5rem 1rem; border-radius: 9999px;
            border: 1px solid var(--border-hairline); background: var(--bg-elevated);
            color: var(--text-muted); font-weight: 700; font-size: 0.875rem; cursor: pointer;
        }
        .cat-pill.active { background: rgba(158, 198, 59, 0.18); color: var(--accent); border-color: var(--accent); }

        .menu-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 0.875rem;
        }
        .item-tile {
            min-height: 112px; background: var(--bg-elevated); border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md); padding: 1rem; text-align: left; color: var(--text-primary);
            cursor: pointer; display: flex; flex-direction: column; justify-content: space-between; gap: 0.5rem;
            transition: border-color 160ms var(--ease-out), transform 120ms var(--ease-out);
        }
        .item-tile:hover { border-color: var(--accent); }
        .item-tile:active { transform: scale(0.98); }
        .item-name { font-weight: 700; font-size: 1rem; line-height: 1.45; }
        .item-meta { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; }
        .item-price { color: var(--accent); font-weight: 800; font-size: 1rem; }
        .age-tag {
            font-size: 0.7rem; font-weight: 800; padding: 0.15rem 0.45rem; border-radius: 6px;
            background: rgba(234, 179, 8, 0.18); color: #fde047; border: 1px solid rgba(234, 179, 8, 0.4);
        }

        .cart-rail { position: sticky; top: 1rem; }
        .cart-list { display: flex; flex-direction: column; gap: 0.75rem; margin: 1rem 0; max-height: 360px; overflow-y: auto; }
        .cart-row {
            display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;
            padding: 0.75rem; background: var(--bg-elevated); border-radius: var(--radius-md); border: 1px solid var(--border-hairline);
        }
        .stepper { display: flex; align-items: center; gap: 0.4rem; }
        .step-btn {
            width: 44px; height: 44px; border-radius: 10px; border: 1px solid var(--border-hairline);
            background: var(--bg-card); color: var(--text-primary); font-size: 1.15rem; font-weight: 800; cursor: pointer;
        }
        .step-qty { min-width: 24px; text-align: center; font-weight: 800; }

        .btn-primary {
            width: 100%; min-height: 52px; padding: 0.85rem 1.25rem; border-radius: var(--radius-md);
            border: none; background: var(--accent); color: var(--bg-canvas); font-weight: 800;
            font-size: 1rem; cursor: pointer; transition: background 160ms var(--ease-out);
        }
        .btn-primary:hover:not(:disabled) { background: var(--accent-hover); }
        .btn-primary:disabled { opacity: 0.55; cursor: not-allowed; }

        .btn-secondary {
            width: 100%; min-height: 48px; padding: 0.75rem 1rem; border-radius: var(--radius-md);
            border: 1px solid var(--border-hairline); background: var(--bg-elevated);
            color: var(--text-primary); font-weight: 700; font-size: 0.9375rem; cursor: pointer; margin-top: 0.65rem;
        }

        .input-row { display: flex; gap: 0.75rem; margin-top: 1rem; }
        input.kiosk-input {
            flex: 1; min-height: 52px; padding: 0.75rem 1rem; border-radius: var(--radius-md);
            border: 1px solid var(--border-hairline); background: var(--bg-canvas);
            color: var(--text-primary); font-size: 1.05rem;
        }

        .bill-card {
            margin-top: 1.25rem; padding: 1.25rem; border-radius: var(--radius-md);
            background: var(--bg-elevated); border: 1px solid var(--border-hairline);
        }
        .bill-lines { list-style: none; margin: 0.85rem 0; border-top: 1px solid var(--border-hairline); border-bottom: 1px solid var(--border-hairline); padding: 0.75rem 0; }
        .bill-lines li { display: flex; justify-content: space-between; padding: 0.3rem 0; }

        .skeleton {
            height: 96px; border-radius: var(--radius-md); margin-top: 1.25rem;
            background: linear-gradient(90deg, var(--bg-elevated) 25%, #233046 50%, var(--bg-elevated) 75%);
            background-size: 200% 100%; animation: shimmer 1.2s infinite;
        }
        @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

        /* Accessible Modal Dialog */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(5, 8, 14, 0.78); backdrop-filter: blur(4px);
            display: grid; place-items: center; padding: 1rem; z-index: 50;
        }
        .modal-panel {
            width: 100%; max-width: 440px; background: var(--bg-card);
            border: 1px solid var(--border-hairline); border-radius: var(--radius-lg); padding: 1.5rem;
        }
        .pin-pad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.6rem; margin: 1rem 0; }
        .pin-key {
            min-height: 54px; border-radius: var(--radius-md); border: 1px solid var(--border-hairline);
            background: var(--bg-elevated); color: var(--text-primary); font-size: 1.2rem; font-weight: 800; cursor: pointer;
        }
        .token-hero {
            text-align: center; padding: 1.25rem; margin: 1rem 0; border-radius: var(--radius-md);
            background: rgba(158, 198, 59, 0.12); border: 1px solid rgba(158, 198, 59, 0.4);
        }
        .token-number { font-size: 2.5rem; font-weight: 800; color: var(--accent); letter-spacing: 0.04em; }

        @media (max-width: 900px) {
            .takeaway-layout { grid-template-columns: 1fr; }
            .cart-rail { position: static; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
<header>
    <div class="brand-wrap">
        <div class="brand-badge" aria-hidden="true">POS</div>
        <div>
            <div class="brand-title">{{ $restaurant->name }}</div>
            <div class="brand-sub">Self-Checkout Kiosk • MMK</div>
        </div>
    </div>
    <nav class="mode-tabs" aria-label="Checkout Mode">
        <button type="button" class="tab-btn active" onclick="switchMode('dinein', this)">Dine-In Bill Scan</button>
        <button type="button" class="tab-btn" onclick="switchMode('takeaway', this)">Takeaway Pre-Pay</button>
    </nav>
</header>

<main>
    <div id="idle-banner" class="alert-banner alert-warn hidden" role="status" aria-live="polite">
        <span id="idle-text">Still there? Session resets in 10s for your privacy.</span>
        <button type="button" class="cat-pill active" onclick="resetIdleTimer()">I'm Still Here</button>
    </div>

    <div id="error-banner" class="alert-banner alert-error hidden" role="alert">
        <span id="error-text"></span>
        <button type="button" class="cat-pill" onclick="hideError()">Dismiss</button>
    </div>

    <!-- DINE-IN POST-PAY BILL SCAN -->
    <section id="mode-dinein" class="card" aria-labelledby="dinein-heading">
        <h1 id="dinein-heading" style="font-size:1.35rem; font-weight:800;">Scan Table Bill Slip or Enter Order Number</h1>
        <p style="color:var(--text-muted); margin-top:0.25rem;">Pay via KBZPay, WavePay, or Card — or choose Cash to pay at the counter.</p>

        <form onsubmit="event.preventDefault(); lookupBill();" class="input-row">
            <label for="lookup-order-input" class="hidden">Order Number</label>
            <input id="lookup-order-input" class="kiosk-input" placeholder="e.g. ORD-20261215-0001" autocomplete="off">
            <button type="submit" id="lookup-btn" class="tab-btn active" style="min-width:120px;">Lookup Bill</button>
        </form>

        <div id="bill-skeleton" class="skeleton hidden" aria-hidden="true"></div>

        <div id="bill-preview" class="bill-card hidden">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h2 id="bill-title" style="font-size:1.15rem; font-weight:800;"></h2>
                <span id="bill-table-pill" class="cat-pill active"></span>
            </div>
            <ul id="bill-items" class="bill-lines"></ul>
            <div style="display:flex; justify-content:space-between; font-size:1.25rem; font-weight:800; color:var(--accent);" class="tabular">
                <span>Total Due</span>
                <span id="bill-total">0 MMK</span>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:0.75rem; margin-top:1rem;">
                <button type="button" class="btn-primary" onclick="payDineIn('KBZPAY')">Pay KBZPay QR</button>
                <button type="button" class="btn-primary" onclick="payDineIn('WAVEPAY')">Pay WavePay QR</button>
                <button type="button" class="btn-primary" onclick="payDineIn('MMQR')">Pay MMQR (AYA / CB)</button>
                <button type="button" class="btn-primary" onclick="payDineIn('CARD')">Pay Card</button>
            </div>
            <button type="button" class="btn-secondary" onclick="payDineIn('CASH_COUNTER')">Pay Cash at Counter</button>
        </div>
    </section>

    <!-- TAKEAWAY PRE-PAY KIOSK -->
    <section id="mode-takeaway" class="takeaway-layout hidden" aria-labelledby="takeaway-heading">
        <div class="card">
            <h1 id="takeaway-heading" style="font-size:1.35rem; font-weight:800;">Takeaway Menu</h1>
            <div class="cat-bar" role="tablist" aria-label="Menu Categories">
                <button type="button" class="cat-pill active" onclick="filterCategory('all', this)">All Items</button>
                @foreach($categories as $category)
                    <button type="button" class="cat-pill" onclick="filterCategory('cat-{{ $category->id }}', this)">{{ $category->name }}</button>
                @endforeach
            </div>

            <div class="menu-grid" id="takeaway-menu-grid">
                @foreach($categories as $category)
                    @foreach($category->products as $product)
                        <button type="button"
                                class="item-tile"
                                data-cat="cat-{{ $category->id }}"
                                onclick="addToCart({{ $product->id }}, @js($product->name), {{ (int) $product->price }}, {{ $product->is_age_restricted ? 'true' : 'false' }})">
                            <span class="item-name">{{ $product->name }}</span>
                            <span class="item-meta">
                                <span class="item-price tabular">{{ number_format($product->price) }} MMK</span>
                                @if($product->is_age_restricted)
                                    <span class="age-tag">18+</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                @endforeach
            </div>
        </div>

        <aside class="card cart-rail" aria-label="Takeaway Order Summary">
            <h2 style="font-size:1.2rem; font-weight:800;">Your Takeaway Cart</h2>
            <div id="cart-empty" style="padding:2rem 0; text-align:center; color:var(--text-muted);">
                Tap any dish on the left to start your takeaway order.
            </div>
            <div id="cart-list" class="cart-list hidden"></div>

            <div style="border-top:1px solid var(--border-hairline); padding-top:0.85rem; margin-top:0.5rem;">
                <div style="display:flex; justify-content:space-between; font-size:1.2rem; font-weight:800;" class="tabular">
                    <span>Subtotal</span>
                    <span id="cart-total" style="color:var(--accent);">0 MMK</span>
                </div>
                <p style="font-size:0.8rem; color:var(--text-muted); margin-top:0.25rem;">Tax & rounding calculated at checkout.</p>
                <button type="button" id="kiosk-pay-btn" class="btn-primary" style="margin-top:0.85rem;" onclick="checkoutTakeaway('KBZPAY')" disabled>
                    Pay KBZPay QR &amp; Get Token
                </button>
                <button type="button" id="kiosk-cash-btn" class="btn-secondary" onclick="checkoutTakeaway('CASH_COUNTER')" disabled>
                    Pay Cash at Counter
                </button>
            </div>
        </aside>
    </section>
</main>

<!-- Staff PIN Modal for Age-Restricted Items -->
<div id="pin-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="pin-modal-title">
    <div class="modal-panel">
        <h2 id="pin-modal-title" style="font-size:1.2rem; font-weight:800;">Attendant Approval Required</h2>
        <p style="color:var(--text-muted); font-size:0.9rem; margin-top:0.25rem;">An age-restricted item is in this cart. Please ask a staff member to enter their PIN.</p>
        <input id="pin-input" type="password" class="kiosk-input" style="margin-top:0.85rem; text-align:center; letter-spacing:0.35em;" placeholder="••••" readonly>
        <div class="pin-pad">
            @foreach([1,2,3,4,5,6,7,8,9,'Clear',0,'OK'] as $key)
                <button type="button" class="pin-key" onclick="handlePinKey('{{ $key }}')">{{ $key }}</button>
            @endforeach
        </div>
        <button type="button" class="btn-secondary" onclick="closePinModal()">Cancel</button>
    </div>
</div>

<!-- Peak-End Success Modal -->
<div id="success-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="success-title">
    <div class="modal-panel">
        <h2 id="success-title" style="font-size:1.3rem; font-weight:800; color:var(--accent);">Order Confirmed</h2>
        <div id="token-box" class="token-hero hidden">
            <div style="font-size:0.85rem; color:var(--text-muted); font-weight:700;">PICKUP TOKEN NUMBER</div>
            <div id="token-value" class="token-number tabular">T-001</div>
        </div>
        <p id="success-message" style="margin:0.75rem 0; font-size:1rem;"></p>
        <button type="button" class="btn-primary" onclick="closeSuccessModal()">Done (New Guest)</button>
    </div>
</div>

<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const kioskToken = @json($kioskToken);
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
let currentOrderId = null;
let pendingVoidItemId = null;
let cart = [];
let pendingTakeawayMethod = 'KBZPAY';
let idleSeconds = 0;
let isAuthorizing = false;

setInterval(() => {
    if (isAuthorizing) return;
    idleSeconds++;
    const banner = document.getElementById('idle-banner');
    if (idleSeconds >= 35 && idleSeconds < 45) {
        banner.classList.remove('hidden');
        document.getElementById('idle-text').innerText = `Still there? Session resets in ${45 - idleSeconds}s for your privacy.`;
    } else if (idleSeconds >= 45) {
        clearSessionState();
        banner.classList.add('hidden');
        idleSeconds = 0;
    }
}, 1000);

function resetIdleTimer() {
    idleSeconds = 0;
    document.getElementById('idle-banner').classList.add('hidden');
}
['click', 'touchstart', 'keydown'].forEach(ev => document.addEventListener(ev, resetIdleTimer));
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closePinModal();
        closeSuccessModal();
    }
});

function clearSessionState() {
    cart = [];
    currentOrderId = null;
    renderCart();
    document.getElementById('bill-preview').classList.add('hidden');
    document.getElementById('lookup-order-input').value = '';
}

function showError(msg) {
    document.getElementById('error-text').innerText = msg;
    document.getElementById('error-banner').classList.remove('hidden');
}
function hideError() { document.getElementById('error-banner').classList.add('hidden'); }

function switchMode(mode, btn) {
    hideError();
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('mode-dinein').classList.toggle('hidden', mode !== 'dinein');
    document.getElementById('mode-takeaway').classList.toggle('hidden', mode !== 'takeaway');
}

function filterCategory(catId, btn) {
    document.querySelectorAll('.cat-bar .cat-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.item-tile').forEach(tile => {
        tile.classList.toggle('hidden', catId !== 'all' && tile.dataset.cat !== catId);
    });
}

async function lookupBill() {
    hideError();
    const num = document.getElementById('lookup-order-input').value.trim();
    if (!num) return showError('Please scan a bill slip or enter an Order Number.');

    document.getElementById('bill-skeleton').classList.remove('hidden');
    document.getElementById('bill-preview').classList.add('hidden');

    try {
        const res = await fetch(`/kiosk/lookup/${encodeURIComponent(num)}?restaurant_id={{ $restaurant->id }}&kiosk_token=${encodeURIComponent(kioskToken)}`);
        const data = await res.json();
        if (!res.ok || !data.success) return showError(data.message || 'Order not found.');

        currentOrderId = data.order.id;
        document.getElementById('bill-title').innerText = `Order #${data.order.order_number}`;
        document.getElementById('bill-table-pill').innerText = data.order.table_number ? `Table ${data.order.table_number}` : 'Dine-In';
        document.getElementById('bill-items').innerHTML = data.order.items
            .map(i => `<li>
                <span>${Number(i.quantity)}x ${escapeHtml(i.item_name)}</span>
                <span style="display:flex; align-items:center; gap:0.65rem;">
                    <span class="tabular">${Number(i.subtotal).toLocaleString()} MMK</span>
                    <button type="button" class="cat-pill" style="min-height:36px; padding:0.25rem 0.65rem; font-size:0.75rem;" onclick="requestVoidItem(${Number(i.id)})">Staff Void</button>
                </span>
            </li>`)
            .join('');
        document.getElementById('bill-total').innerText = `${Number(data.order.total_amount).toLocaleString()} MMK`;
        document.getElementById('bill-preview').classList.remove('hidden');
    } catch {
        showError('Unable to reach server. Please try again.');
    } finally {
        document.getElementById('bill-skeleton').classList.add('hidden');
    }
}

async function payDineIn(method) {
    if (!currentOrderId) return;
    hideError();
    isAuthorizing = true;
    try {
        const res = await fetch(`/kiosk/orders/${currentOrderId}/settle`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ restaurant_id: {{ $restaurant->id }}, kiosk_token: kioskToken, idempotency_key: crypto.randomUUID(), payment_method: method })
        });
        const data = await res.json();
        if (!res.ok || !data.success) return showError(data.message || 'Payment failed.');
        openSuccessModal(data.message, null);
        clearSessionState();
    } catch {
        showError('Network error during payment. Please retry safely.');
    } finally {
        isAuthorizing = false;
    }
}

function addToCart(id, name, price, isAgeRestricted) {
    hideError();
    const existing = cart.find(i => i.product_id === id);
    if (existing) existing.quantity++;
    else cart.push({ product_id: id, name, price, quantity: 1, is_age_restricted: isAgeRestricted });
    renderCart();
}

function updateQty(id, delta) {
    const idx = cart.findIndex(i => i.product_id === id);
    if (idx === -1) return;
    cart[idx].quantity += delta;
    if (cart[idx].quantity <= 0) cart.splice(idx, 1);
    renderCart();
}

function renderCart() {
    const emptyEl = document.getElementById('cart-empty');
    const listEl = document.getElementById('cart-list');
    const payBtn = document.getElementById('kiosk-pay-btn');
    const cashBtn = document.getElementById('kiosk-cash-btn');

    if (!cart.length) {
        emptyEl.classList.remove('hidden');
        listEl.classList.add('hidden');
        document.getElementById('cart-total').innerText = '0 MMK';
        payBtn.disabled = true;
        cashBtn.disabled = true;
        return;
    }

    emptyEl.classList.add('hidden');
    listEl.classList.remove('hidden');
    payBtn.disabled = false;
    cashBtn.disabled = false;

    listEl.innerHTML = cart.map(i => `
        <div class="cart-row">
            <div>
                <div style="font-weight:700;">${i.name}</div>
                <div style="font-size:0.85rem; color:var(--accent);" class="tabular">${(i.price * i.quantity).toLocaleString()} MMK</div>
            </div>
            <div class="stepper">
                <button type="button" class="step-btn" aria-label="Decrease ${i.name}" onclick="updateQty(${i.product_id}, -1)">−</button>
                <span class="step-qty tabular">${i.quantity}</span>
                <button type="button" class="step-btn" aria-label="Increase ${i.name}" onclick="updateQty(${i.product_id}, 1)">+</button>
            </div>
        </div>
    `).join('');

    const total = cart.reduce((s, i) => s + i.price * i.quantity, 0);
    document.getElementById('cart-total').innerText = `${total.toLocaleString()} MMK`;
}

async function checkoutTakeaway(method, attendantPin = null) {
    if (!cart.length) return;
    hideError();
    pendingTakeawayMethod = method;
    isAuthorizing = true;
    try {
        const res = await fetch('/kiosk/takeaway', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                restaurant_id: {{ $restaurant->id }},
                kiosk_token: kioskToken,
                idempotency_key: crypto.randomUUID(),
                payment_method: method,
                attendant_pin: attendantPin,
                items: cart
            })
        });
        const data = await res.json();
        if (res.status === 422 && data.code === 'ATTENDANT_APPROVAL_REQUIRED') {
            openPinModal();
            return;
        }
        if (!res.ok || !data.success) return showError(data.message || 'Unable to process order.');
        closePinModal();
        openSuccessModal(data.message, data.cash_fallback ? null : data.pickup_token);
        clearSessionState();
    } catch {
        showError('Network error while submitting takeaway order.');
    } finally {
        isAuthorizing = false;
    }
}

function requestVoidItem(itemId) {
    pendingVoidItemId = itemId;
    openPinModal();
}

function openPinModal() {
    document.getElementById('pin-input').value = '';
    document.getElementById('pin-modal').classList.remove('hidden');
}
function closePinModal() {
    pendingVoidItemId = null;
    document.getElementById('pin-modal').classList.add('hidden');
}
async function handlePinKey(key) {
    const input = document.getElementById('pin-input');
    if (key === 'Clear') { input.value = ''; return; }
    if (key === 'OK') {
        if (input.value.length >= 4) {
            if (pendingVoidItemId && currentOrderId) {
                const pin = input.value;
                const itemId = pendingVoidItemId;
                closePinModal();
                await submitVoidItem(itemId, pin);
            } else {
                checkoutTakeaway(pendingTakeawayMethod, input.value);
            }
        }
        return;
    }
    if (input.value.length < 6) input.value += key;
}

async function submitVoidItem(itemId, pin) {
    hideError();
    try {
        const res = await fetch(`/kiosk/orders/${currentOrderId}/void-item`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ restaurant_id: {{ $restaurant->id }}, kiosk_token: kioskToken, order_item_id: itemId, attendant_pin: pin, void_reason: 'Guest requested removal at Kiosk' })
        });
        const data = await res.json();
        if (!res.ok || !data.success) return showError(data.message || 'Staff PIN rejected.');
        lookupBill();
    } catch {
        showError('Unable to void item. Please try again.');
    }
}

function openSuccessModal(msg, token) {
    document.getElementById('success-message').innerText = msg;
    const tokenBox = document.getElementById('token-box');
    if (token) {
        document.getElementById('token-value').innerText = token;
        tokenBox.classList.remove('hidden');
    } else {
        tokenBox.classList.add('hidden');
    }
    document.getElementById('success-modal').classList.remove('hidden');
}
function closeSuccessModal() { document.getElementById('success-modal').classList.add('hidden'); }
</script>
</body>
</html>
