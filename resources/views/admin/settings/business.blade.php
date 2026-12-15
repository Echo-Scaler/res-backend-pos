@extends('admin.layouts.app')

@section('title', 'Business & Hardware Settings')

@push('styles')
<style>
    .biz-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem; }
    .biz-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 380px), 1fr)); gap:1.5rem; }
    .biz-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:1.5rem; }
    .biz-field { display:flex; flex-direction:column; gap:0.4rem; margin-bottom:1rem; }
    .biz-field label { font-size:0.85rem; font-weight:700; color:var(--text-main); }
    .biz-input { min-height:44px; padding:0.55rem 0.9rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-body); color:var(--text-main); font-size:0.92rem; }
    .biz-toggle { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:0.85rem 0; border-bottom:1px solid var(--border-color); cursor:pointer; }
    .biz-toggle:last-child { border-bottom:none; }
    .biz-toggle input[type="checkbox"] { width:20px; height:20px; accent-color:var(--primary); }
</style>
@endpush

@section('content')
<form method="POST" action="{{ route('admin.settings.business.update') }}">
    @csrf
    <div class="biz-header">
        <div>
            <h1 style="font-size:1.5rem; font-weight:800;">Business &amp; Hardware Settings</h1>
            <p style="color:var(--text-muted); font-size:0.875rem;">Configure 58mm/80mm thermal printers, LAN ESC/POS IPs, cash drawer kick, Kiosk idle wipe, and KDS auto-dispatch.</p>
        </div>
        <button type="submit" class="btn-modern-primary" style="min-height:44px;">
            <i class="ti ti-device-floppy"></i> Save Hardware Settings
        </button>
    </div>

    @if(session('success'))
        <div style="padding:0.85rem 1rem; border-radius:10px; background:var(--success-light); color:var(--success); margin-bottom:1rem; font-weight:700;">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div style="padding:0.85rem 1rem; border-radius:10px; background:var(--danger-light); color:var(--danger); margin-bottom:1rem;">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="biz-grid">
        <section class="biz-card">
            <h2 style="font-size:1.1rem; font-weight:800; margin-bottom:1rem;"><i class="ti ti-printer"></i> Thermal Printers &amp; Cash Drawer</h2>

            <div class="biz-field">
                <label for="printer_paper_width">Receipt Paper Width</label>
                <select id="printer_paper_width" name="printer_paper_width" class="biz-input">
                    <option value="80mm" {{ ($restaurant->printer_paper_width ?? '80mm') === '80mm' ? 'selected' : '' }}>80mm Standard Thermal</option>
                    <option value="58mm" {{ ($restaurant->printer_paper_width ?? '80mm') === '58mm' ? 'selected' : '' }}>58mm Compact Thermal</option>
                </select>
            </div>

            <div class="biz-field">
                <label for="kitchen_printer_ip">Kitchen Printer LAN IP (TCP 9100)</label>
                <input id="kitchen_printer_ip" name="kitchen_printer_ip" value="{{ old('kitchen_printer_ip', $restaurant->kitchen_printer_ip) }}" class="biz-input" placeholder="e.g. 192.168.1.200">
            </div>

            <div class="biz-field">
                <label for="counter_printer_ip">Counter Receipt Printer LAN IP (TCP 9100)</label>
                <input id="counter_printer_ip" name="counter_printer_ip" value="{{ old('counter_printer_ip', $restaurant->counter_printer_ip) }}" class="biz-input" placeholder="e.g. 192.168.1.201">
            </div>

            <label class="biz-toggle">
                <span>
                    <strong style="display:block;">Auto-Kick Cash Drawer (RJ11)</strong>
                    <small style="color:var(--text-muted);">Pulse drawer open automatically on CASH settlement</small>
                </span>
                <input type="hidden" name="auto_kick_drawer" value="0">
                <input type="checkbox" name="auto_kick_drawer" value="1" {{ old('auto_kick_drawer', $restaurant->auto_kick_drawer) ? 'checked' : '' }}>
            </label>

            <label class="biz-toggle">
                <span>
                    <strong style="display:block;">Auto-Print Customer Receipt</strong>
                    <small style="color:var(--text-muted);">Print receipt immediately after checkout completes</small>
                </span>
                <input type="hidden" name="auto_print_receipt" value="0">
                <input type="checkbox" name="auto_print_receipt" value="1" {{ old('auto_print_receipt', $restaurant->auto_print_receipt) ? 'checked' : '' }}>
            </label>
        </section>

        <section class="biz-card">
            <h2 style="font-size:1.1rem; font-weight:800; margin-bottom:1rem;"><i class="ti ti-device-tablet"></i> Self-Checkout Kiosk &amp; KDS Automation</h2>

            <div class="biz-field">
                <label for="kiosk_idle_timeout_seconds">Kiosk Idle Privacy Wipe (Seconds)</label>
                <input id="kiosk_idle_timeout_seconds" name="kiosk_idle_timeout_seconds" type="number" min="15" max="300" value="{{ old('kiosk_idle_timeout_seconds', $restaurant->kiosk_idle_timeout_seconds ?? 45) }}" class="biz-input">
            </div>

            <label class="biz-toggle">
                <span>
                    <strong style="display:block;">KDS Auto-Dispatch (Labor-Saving)</strong>
                    <small style="color:var(--text-muted);">Fire QR &amp; Kiosk orders directly to KDS without manual staff verify</small>
                </span>
                <input type="hidden" name="kds_auto_dispatch" value="0">
                <input type="checkbox" name="kds_auto_dispatch" value="1" {{ old('kds_auto_dispatch', $restaurant->kds_auto_dispatch ?? true) ? 'checked' : '' }}>
            </label>

            <label class="biz-toggle">
                <span>
                    <strong style="display:block;">Mark Table DIRTY After Checkout</strong>
                    <small style="color:var(--text-muted);">Require busser cleaning confirmation before next guest</small>
                </span>
                <input type="hidden" name="table_dirty_after_checkout" value="0">
                <input type="checkbox" name="table_dirty_after_checkout" value="1" {{ old('table_dirty_after_checkout', $restaurant->table_dirty_after_checkout ?? false) ? 'checked' : '' }}>
            </label>
        </section>
    </div>
</form>
@endsection
