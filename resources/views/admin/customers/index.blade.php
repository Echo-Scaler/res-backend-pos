@extends('admin.layouts.app')

@section('title', 'Customer CRM & Loyalty')

@push('styles')
<style>
    .crm-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem; }
    .crm-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:1rem; margin-bottom:1.5rem; }
    .crm-kpi { background:var(--bg-card); border:1px solid var(--border-color); border-radius:14px; padding:1.25rem; }
    .crm-kpi-label { font-size:0.8rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; }
    .crm-kpi-value { font-size:1.6rem; font-weight:800; color:var(--text-main); margin-top:0.25rem; font-variant-numeric:tabular-nums; }

    .crm-toolbar { display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center; justify-content:space-between; margin-bottom:1rem; }
    .crm-filter-form { display:flex; flex-wrap:wrap; gap:0.65rem; flex:1; }
    .crm-input { min-height:44px; padding:0.55rem 0.9rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-card); color:var(--text-main); font-size:0.9rem; }
    .crm-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; overflow:hidden; }
    .crm-table { width:100%; border-collapse:collapse; }
    .crm-table th, .crm-table td { padding:0.9rem 1rem; text-align:left; border-bottom:1px solid var(--border-color); }
    .crm-table th { font-size:0.78rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); }
    .tier-badge { padding:0.25rem 0.65rem; border-radius:9999px; font-size:0.75rem; font-weight:800; }
    .tier-vip { background:rgba(158, 198, 59, 0.16); color:var(--primary); border:1px solid rgba(158, 198, 59, 0.4); }
    .tier-standard { background:var(--bg-hover); color:var(--text-muted); border:1px solid var(--border-color); }

    .modal-backdrop-crm { position:fixed; inset:0; background:rgba(5,8,14,0.75); display:none; place-items:center; padding:1rem; z-index:1200; }
    .modal-backdrop-crm.open { display:grid; }
    .modal-panel-crm { width:100%; max-width:480px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:1.5rem; }
</style>
@endpush

@section('content')
<div class="crm-header">
    <div>
        <h1 style="font-size:1.5rem; font-weight:800;">Customer CRM &amp; Loyalty</h1>
        <p style="color:var(--text-muted); font-size:0.875rem;">Phone-first guest directory, VIP dining notes, and immutable loyalty points ledger.</p>
    </div>
    <button type="button" class="btn-modern-primary" style="min-height:44px;" onclick="openCreateModal()">
        <i class="ti ti-user-plus"></i> Add Member
    </button>
</div>

@if(session('success'))
    <div style="padding:0.85rem 1rem; border-radius:10px; background:var(--success-light); color:var(--success); margin-bottom:1rem; font-weight:700;">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="padding:0.85rem 1rem; border-radius:10px; background:var(--danger-light); color:var(--danger); margin-bottom:1rem; font-weight:700;">{{ session('error') }}</div>
@endif

<div class="crm-kpi-grid">
    <div class="crm-kpi">
        <div class="crm-kpi-label">Total Members</div>
        <div class="crm-kpi-value">{{ number_format($stats['total_customers']) }}</div>
    </div>
    <div class="crm-kpi">
        <div class="crm-kpi-label">VIP Guests</div>
        <div class="crm-kpi-value" style="color:var(--primary);">{{ number_format($stats['vip_count']) }}</div>
    </div>
    <div class="crm-kpi">
        <div class="crm-kpi-label">Active Points Liability</div>
        <div class="crm-kpi-value">{{ number_format($stats['total_points']) }} <span style="font-size:0.85rem; color:var(--text-muted);">pts</span></div>
    </div>
    <div class="crm-kpi">
        <div class="crm-kpi-label">Member Lifetime Spend</div>
        <div class="crm-kpi-value">{{ number_format($stats['total_spent']) }} <span style="font-size:0.85rem; color:var(--text-muted);">MMK</span></div>
    </div>
</div>

<div class="crm-toolbar">
    <form method="GET" action="{{ route('admin.customers.index') }}" class="crm-filter-form">
        <input type="text" name="search" value="{{ $search }}" class="crm-input" style="min-width:240px;" placeholder="Search name, phone, or email...">
        <select name="tier" class="crm-input">
            <option value="">All Tiers</option>
            <option value="VIP" {{ $tier === 'VIP' ? 'selected' : '' }}>VIP</option>
            <option value="STANDARD" {{ $tier === 'STANDARD' ? 'selected' : '' }}>Standard</option>
        </select>
        <button type="submit" class="btn-modern-primary" style="min-height:44px;">Filter</button>
        @if($search || $tier)
            <a href="{{ route('admin.customers.index') }}" class="crm-input" style="display:inline-flex; align-items:center; text-decoration:none;">Reset</a>
        @endif
    </form>
</div>

<div class="crm-card" style="overflow-x:auto;">
    <table class="crm-table">
        <thead>
            <tr>
                <th>Member</th>
                <th>Phone</th>
                <th>Tier</th>
                <th>Points Balance</th>
                <th>Visits</th>
                <th>Total Spent</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $customer->name }}</div>
                        @if($customer->notes)
                            <div style="font-size:0.78rem; color:var(--text-muted);">{{ $customer->notes }}</div>
                        @endif
                    </td>
                    <td class="tabular-nums">{{ $customer->phone }}</td>
                    <td>
                        <span class="tier-badge {{ $customer->tier === 'VIP' ? 'tier-vip' : 'tier-standard' }}">{{ $customer->tier }}</span>
                    </td>
                    <td class="tabular-nums" style="font-weight:800; color:var(--primary);">{{ number_format($customer->points_balance) }} pts</td>
                    <td class="tabular-nums">{{ number_format($customer->visit_count) }}</td>
                    <td class="tabular-nums">{{ number_format($customer->total_spent) }} MMK</td>
                    <td>
                        <button type="button" class="crm-input" style="cursor:pointer; font-weight:700;"
                                onclick="openPointsModal({{ $customer->id }}, @js($customer->name), {{ $customer->points_balance }})">
                            Adjust Points
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
                        No members found. Add your first dining guest or adjust your filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:1rem;">{{ $customers->links() }}</div>

<!-- Create Member Modal -->
<div id="createCustomerModal" class="modal-backdrop-crm" role="dialog" aria-modal="true" aria-labelledby="create-crm-title">
    <div class="modal-panel-crm">
        <h2 id="create-crm-title" style="font-size:1.2rem; font-weight:800; margin-bottom:1rem;">Register Dining Member</h2>
        <form method="POST" action="{{ route('admin.customers.store') }}" style="display:flex; flex-direction:column; gap:0.85rem;">
            @csrf
            <input name="name" class="crm-input" placeholder="Full Name *" required>
            <input name="phone" class="crm-input" placeholder="Phone Number (e.g. 09791234567) *" required>
            <input name="email" type="email" class="crm-input" placeholder="Email (optional)">
            <select name="tier" class="crm-input">
                <option value="STANDARD">Standard Member</option>
                <option value="VIP">VIP Member</option>
            </select>
            <input name="notes" class="crm-input" placeholder="Allergies / Seating Preferences (optional)">
            <div style="display:flex; gap:0.75rem; justify-content:flex-end; margin-top:0.5rem;">
                <button type="button" class="crm-input" style="cursor:pointer;" onclick="closeModals()">Cancel</button>
                <button type="submit" class="btn-modern-primary" style="min-height:44px;">Save Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Points Modal -->
<div id="pointsModal" class="modal-backdrop-crm" role="dialog" aria-modal="true" aria-labelledby="points-crm-title">
    <div class="modal-panel-crm">
        <h2 id="points-crm-title" style="font-size:1.2rem; font-weight:800; margin-bottom:0.25rem;">Adjust Loyalty Points</h2>
        <p id="points-member-sub" style="color:var(--text-muted); font-size:0.875rem; margin-bottom:1rem;"></p>
        <form id="pointsForm" method="POST" action="" style="display:flex; flex-direction:column; gap:0.85rem;">
            @csrf
            <select name="movement_type" class="crm-input">
                <option value="EARN">Award Bonus Points (+)</option>
                <option value="REDEEM">Redeem Points (-)</option>
                <option value="ADJUSTMENT">Manual Adjustment (+/-)</option>
            </select>
            <input name="points_delta" type="number" class="crm-input" placeholder="Points Amount (e.g. 50)" required>
            <input name="reason" class="crm-input" placeholder="Reason (e.g. Birthday bonus / Free dessert) *" required>
            <div style="display:flex; gap:0.75rem; justify-content:flex-end; margin-top:0.5rem;">
                <button type="button" class="crm-input" style="cursor:pointer;" onclick="closeModals()">Cancel</button>
                <button type="submit" class="btn-modern-primary" style="min-height:44px;">Apply Ledger Entry</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateModal() { document.getElementById('createCustomerModal').classList.add('open'); }
function openPointsModal(id, name, balance) {
    document.getElementById('points-member-sub').innerText = `${name} • Current Balance: ${balance} pts`;
    document.getElementById('pointsForm').action = `/admin/customers/${id}/points`;
    document.getElementById('pointsModal').classList.add('open');
}
function closeModals() {
    document.querySelectorAll('.modal-backdrop-crm').forEach(m => m.classList.remove('open'));
}
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModals(); });
</script>
@endsection
