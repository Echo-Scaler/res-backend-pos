@extends('admin.layouts.app')

@section('title', 'Payments & Cash Drawer Hub')

@push('styles')
<style>
    .pay-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem; }
    .pay-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:1rem; margin-bottom:1.5rem; }
    .pay-kpi { background:var(--bg-card); border:1px solid var(--border-color); border-radius:14px; padding:1.25rem; }
    .pay-kpi-label { font-size:0.78rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; }
    .pay-kpi-value { font-size:1.55rem; font-weight:800; margin-top:0.25rem; font-variant-numeric:tabular-nums; }
    .pay-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; overflow:hidden; margin-bottom:1.5rem; }
    .pay-table { width:100%; border-collapse:collapse; }
    .pay-table th, .pay-table td { padding:0.85rem 1rem; text-align:left; border-bottom:1px solid var(--border-color); }
    .pay-table th { font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); }
    .pay-input { min-height:44px; padding:0.5rem 0.85rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-card); color:var(--text-main); }
    .method-pill { padding:0.25rem 0.65rem; border-radius:9999px; font-size:0.75rem; font-weight:800; background:var(--primary-light); color:var(--primary); }
</style>
@endpush

@section('content')
<div class="pay-header">
    <div>
        <h1 style="font-size:1.5rem; font-weight:800;">Payments &amp; Cash Drawer Reconciliation</h1>
        <p style="color:var(--text-muted); font-size:0.875rem;">PCI-DSS safe payment ledger (Cash, KBZPay, WavePay, Masked Card) and shift Z-Report balances.</p>
    </div>
    <a href="{{ route('cashier.dashboard') }}" class="btn-modern-primary" style="min-height:44px;">
        <i class="ti ti-cash-register"></i> Open Cashier Register
    </a>
</div>

<div class="pay-kpi-grid">
    <div class="pay-kpi">
        <div class="pay-kpi-label">Total Settled Volume</div>
        <div class="pay-kpi-value">{{ number_format($stats['total_volume']) }} <span style="font-size:0.8rem; color:var(--text-muted);">MMK</span></div>
    </div>
    <div class="pay-kpi">
        <div class="pay-kpi-label">Cash Payments</div>
        <div class="pay-kpi-value" style="color:var(--success);">{{ number_format($stats['cash_volume']) }} <span style="font-size:0.8rem; color:var(--text-muted);">MMK</span></div>
    </div>
    <div class="pay-kpi">
        <div class="pay-kpi-label">Digital (KBZPay / Wave / Card)</div>
        <div class="pay-kpi-value" style="color:var(--primary);">{{ number_format($stats['digital_volume']) }} <span style="font-size:0.8rem; color:var(--text-muted);">MMK</span></div>
    </div>
    <div class="pay-kpi">
        <div class="pay-kpi-label">Open Cash Drawers</div>
        <div class="pay-kpi-value">{{ $stats['open_shifts'] }}</div>
    </div>
</div>

<form method="GET" action="{{ route('admin.payments.index') }}" style="display:flex; flex-wrap:wrap; gap:0.65rem; margin-bottom:1rem;">
    <input type="text" name="search" value="{{ $search }}" class="pay-input" style="min-width:240px;" placeholder="Search order #, ref, or gateway txn...">
    <select name="method" class="pay-input">
        <option value="">All Methods</option>
        @foreach(['CASH', 'KBZPAY', 'WAVEPAY', 'AYAPAY', 'CBPAY', 'MMQR', 'CARD'] as $m)
            <option value="{{ $m }}" {{ $method === $m ? 'selected' : '' }}>{{ $m }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-modern-primary" style="min-height:44px;">Filter</button>
    @if($search || $method)
        <a href="{{ route('admin.payments.index') }}" class="pay-input" style="display:inline-flex; align-items:center; text-decoration:none;">Reset</a>
    @endif
</form>

<div class="pay-card" style="overflow-x:auto;">
    <table class="pay-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Method</th>
                <th>Amount</th>
                <th>Reference / Gateway</th>
                <th>Terminal</th>
                <th>Status</th>
                <th>Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td style="font-weight:700;">{{ $payment->order?->order_number ?? '—' }}</td>
                    <td>
                        <span class="method-pill">{{ $payment->payment_method }}</span>
                        @if($payment->masked_pan_last4)
                            <span style="font-size:0.78rem; color:var(--text-muted);">•••• {{ $payment->masked_pan_last4 }}</span>
                        @endif
                    </td>
                    <td class="tabular-nums" style="font-weight:800;">{{ number_format($payment->amount) }} MMK</td>
                    <td style="font-size:0.85rem; color:var(--text-muted);">{{ $payment->gateway_txn_id ?: ($payment->reference_no ?? '—') }}</td>
                    <td style="font-size:0.85rem;">{{ $payment->terminal_serial ?? ($payment->cashDrawerSession?->terminal_code ?? 'POS-REG-01') }}</td>
                    <td><span style="font-weight:700; color:var(--success);">{{ $payment->status }}</span></td>
                    <td class="tabular-nums" style="font-size:0.82rem; color:var(--text-muted);">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; padding:2.5rem; color:var(--text-muted);">No payments recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-bottom:1.5rem;">{{ $payments->links() }}</div>

<div class="pay-card" style="overflow-x:auto;">
    <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--border-color); font-weight:800;">Recent Cash Drawer Shifts</div>
    <table class="pay-table">
        <thead>
            <tr>
                <th>Terminal</th>
                <th>Cashier</th>
                <th>Opening Float</th>
                <th>Expected Cash</th>
                <th>Variance</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shifts as $shift)
                <tr>
                    <td style="font-weight:700;">{{ $shift->terminal_code }}</td>
                    <td>{{ $shift->cashier?->name ?? '—' }}</td>
                    <td class="tabular-nums">{{ number_format($shift->opening_float) }} MMK</td>
                    <td class="tabular-nums">{{ number_format($shift->expected_cash) }} MMK</td>
                    <td class="tabular-nums" style="font-weight:700;">
                        {{ $shift->cash_difference !== null ? number_format($shift->cash_difference).' MMK' : 'Open' }}
                    </td>
                    <td><span class="method-pill">{{ $shift->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">No cash drawer shifts yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
