<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $restaurant->name }} — Kitchen Display System (KDS)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mada:wght@400;600;700;800&display=swap" rel="stylesheet">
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
            --emerald: #22c55e;
            --amber: #eab308;
            --rose: #ef4444;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Mada", system-ui, sans-serif; }
        body { background: var(--bg-canvas); color: var(--text-primary); min-height: 100vh; line-height: 1.55; }
        :focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        .tabular { font-variant-numeric: tabular-nums; }

        header {
            background: var(--bg-surface); border-bottom: 1px solid var(--border-hairline);
            padding: 1rem 1.5rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;
        }
        h1 { font-size: 1.3rem; font-weight: 800; color: var(--accent); }
        .status-pill {
            display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.35rem 0.8rem;
            border-radius: 9999px; background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.4);
            color: #86efac; font-size: 0.85rem; font-weight: 700;
        }
        .pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--emerald); }

        nav.station-tabs {
            display: flex; flex-wrap: wrap; gap: 0.5rem; padding: 1rem 1.5rem 0;
        }
        .station-btn {
            min-height: 44px; padding: 0.5rem 1rem; border-radius: 10px;
            border: 1px solid var(--border-hairline); background: var(--bg-card);
            color: var(--text-muted); font-weight: 700; cursor: pointer;
        }
        .station-btn.active { background: var(--accent); color: var(--bg-canvas); border-color: var(--accent); }

        main { padding: 1.5rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }

        .ticket {
            background: var(--bg-card); border: 1px solid var(--border-hairline); border-top: 4px solid var(--emerald);
            border-radius: 14px; padding: 1.15rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;
        }
        .ticket.warn { border-top-color: var(--amber); }
        .ticket.urgent { border-top-color: var(--rose); }

        .ticket-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; }
        .loc-badge { font-size: 1.05rem; font-weight: 800; color: var(--text-primary); }
        .station-tag { font-size: 0.78rem; font-weight: 700; color: var(--accent); }
        .timer-pill {
            font-size: 0.82rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 8px;
            background: rgba(34, 197, 94, 0.14); color: #86efac;
        }
        .ticket.warn .timer-pill { background: rgba(234, 179, 8, 0.15); color: #fde047; }
        .ticket.urgent .timer-pill { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }

        .items { list-style: none; border-top: 1px solid var(--border-hairline); padding-top: 0.65rem; }
        .items li { padding: 0.45rem 0; border-bottom: 1px solid rgba(34, 45, 66, 0.6); font-size: 1rem; }
        .note { font-size: 0.85rem; color: #fde047; margin-top: 0.15rem; font-weight: 600; }

        .bump-btn {
            width: 100%; min-height: 48px; padding: 0.75rem; border-radius: 10px; border: none;
            background: var(--accent); color: var(--bg-canvas); font-weight: 800; font-size: 0.95rem; cursor: pointer;
        }
        .bump-btn:hover { background: #b2dc47; }

        .empty-state {
            grid-column: 1 / -1; text-align: center; padding: 4rem 1.5rem;
            background: var(--bg-card); border: 1px dashed var(--border-hairline); border-radius: 16px;
        }
        .error-toast {
            margin-bottom: 1rem; padding: 0.85rem 1rem; border-radius: 10px;
            background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.45); color: #fecaca;
        }
        .hidden { display: none; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
<header>
    <div>
        <h1>{{ $restaurant->name }} — Kitchen Display System</h1>
        <div style="font-size:0.85rem; color:var(--text-muted);">Auto-Dispatch • Live Station Queue</div>
    </div>
    <div class="status-pill" aria-live="polite">
        <span class="pulse-dot" aria-hidden="true"></span>
        <span>Live Sync (5s)</span>
    </div>
</header>

<nav class="station-tabs" aria-label="Kitchen Stations">
    @foreach(['' => 'All Stations', 'HOT_KITCHEN' => 'Hot Kitchen', 'DRINK_BAR' => 'Drink Bar', 'COLD_BAR' => 'Cold Bar', 'EXPO' => 'Expo'] as $key => $label)
        <button type="button"
                class="station-btn {{ ($station ?? '') === $key ? 'active' : '' }}"
                onclick="selectStation('{{ $key }}', this)">
            {{ $label }}
        </button>
    @endforeach
</nav>

<main>
    <div id="kds-error" class="error-toast hidden" role="alert"></div>
    <div class="grid" id="tickets-grid">
        @forelse($tickets as $ticket)
            @php
                $mins = $ticket->fired_at ? (int) $ticket->fired_at->diffInMinutes(now()) : 0;
                $urgency = $mins >= 10 ? 'urgent' : ($mins >= 5 ? 'warn' : '');
            @endphp
            <article class="ticket {{ $urgency }}" id="ticket-{{ $ticket->id }}" data-station="{{ $ticket->station }}">
                <div>
                    <div class="ticket-head">
                        <div>
                            <div class="loc-badge">
                                {{ $ticket->order?->table_number ? 'Table '.$ticket->order->table_number : ($ticket->order?->pickup_token ? 'Token '.$ticket->order->pickup_token : 'Kiosk') }}
                            </div>
                            <div class="station-tag">{{ $ticket->station }} • Round #{{ $ticket->round_number }}</div>
                        </div>
                        <span class="timer-pill tabular">{{ $mins }}m</span>
                    </div>
                    <ul class="items">
                        @foreach($ticket->items_snapshot as $item)
                            <li>
                                <strong>{{ $item['quantity'] }}×</strong> {{ $item['item_name'] }}
                                @if(!empty($item['special_notes']))
                                    <div class="note">Note: {{ $item['special_notes'] }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="bump-btn" onclick="bumpTicket({{ $ticket->id }})">Bump / Mark Ready</button>
            </article>
        @empty
            <div class="empty-state">
                <h2 style="font-size:1.25rem; font-weight:800;">Kitchen Clear</h2>
                <p style="color:var(--text-muted); margin-top:0.35rem;">New Table QR and Takeaway Kiosk orders appear here automatically.</p>
            </div>
        @endforelse
    </div>
</main>

<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
let activeStation = @json($station ?? '');

function selectStation(station, btn) {
    activeStation = station;
    document.querySelectorAll('.station-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    fetchTickets();
}

async function fetchTickets() {
    try {
        const url = activeStation ? `/kds/tickets?station=${encodeURIComponent(activeStation)}` : '/kds/tickets';
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        renderTickets(data.tickets || []);
    } catch {
        // Keep current view on transient poll drop
    }
}

function renderTickets(tickets) {
    const grid = document.getElementById('tickets-grid');
    if (!tickets.length) {
        grid.innerHTML = `<div class="empty-state"><h2 style="font-size:1.25rem; font-weight:800;">Kitchen Clear</h2><p style="color:var(--text-muted); margin-top:0.35rem;">New Table QR and Takeaway Kiosk orders appear here automatically.</p></div>`;
        return;
    }

    grid.innerHTML = tickets.map(t => {
        const mins = t.fired_at ? Math.max(0, Math.floor((Date.now() - new Date(t.fired_at).getTime()) / 60000)) : 0;
        const urgency = mins >= 10 ? 'urgent' : (mins >= 5 ? 'warn' : '');
        const loc = t.order?.table_number ? `Table ${t.order.table_number}` : (t.order?.pickup_token ? `Token ${t.order.pickup_token}` : 'Kiosk');
        const itemsHtml = (t.items_snapshot || []).map(i => `
            <li><strong>${Number(i.quantity)}×</strong> ${escapeHtml(i.item_name)}
                ${i.special_notes ? `<div class="note">Note: ${escapeHtml(i.special_notes)}</div>` : ''}
            </li>
        `).join('');

        return `
            <article class="ticket ${urgency}" id="ticket-${Number(t.id)}" data-station="${escapeHtml(t.station)}">
                <div>
                    <div class="ticket-head">
                        <div>
                            <div class="loc-badge">${escapeHtml(loc)}</div>
                            <div class="station-tag">${escapeHtml(t.station)} • Round #${Number(t.round_number)}</div>
                        </div>
                        <span class="timer-pill tabular">${mins}m</span>
                    </div>
                    <ul class="items">${itemsHtml}</ul>
                </div>
                <button type="button" class="bump-btn" onclick="bumpTicket(${Number(t.id)})">Bump / Mark Ready</button>
            </article>
        `;
    }).join('');
}

async function bumpTicket(id) {
    const card = document.getElementById(`ticket-${id}`);
    const errEl = document.getElementById('kds-error');
    errEl.classList.add('hidden');
    if (card) card.style.opacity = '0.5';

    try {
        const res = await fetch(`/kds/tickets/${id}/bump`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Failed to bump ticket');
        card?.remove();
        if (!document.querySelectorAll('#tickets-grid .ticket').length) fetchTickets();
    } catch (e) {
        if (card) card.style.opacity = '1';
        errEl.innerText = e.message;
        errEl.classList.remove('hidden');
    }
}

setInterval(fetchTickets, 5000);
</script>
</body>
</html>
