<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBusinessSettingsRequest;
use App\Http\Resources\Admin\BusinessSettingsResource;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $restaurant = $request->user()->restaurant;

        return view('admin.settings.business', compact('restaurant'));
    }

    public function update(UpdateBusinessSettingsRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $restaurant = $user->restaurant;
        $validated = $request->validated();

        $oldValues = [
            'printer_paper_width' => $restaurant->printer_paper_width,
            'kitchen_printer_ip' => $restaurant->kitchen_printer_ip,
            'counter_printer_ip' => $restaurant->counter_printer_ip,
            'auto_kick_drawer' => $restaurant->auto_kick_drawer,
            'auto_print_receipt' => $restaurant->auto_print_receipt,
            'kiosk_idle_timeout_seconds' => $restaurant->kiosk_idle_timeout_seconds,
            'kds_auto_dispatch' => $restaurant->kds_auto_dispatch,
            'table_dirty_after_checkout' => $restaurant->table_dirty_after_checkout,
        ];

        $restaurant->update($validated);

        AuditLogService::log(
            action: 'BUSINESS_SETTINGS_UPDATED',
            category: AuditLog::CATEGORY_GENERAL,
            severity: AuditLog::SEVERITY_INFO,
            resource: $restaurant,
            oldValue: $oldValues,
            newValue: $validated,
            user: $user,
            restaurantId: $restaurant->id,
        );

        $msg = 'POS Hardware & Business Settings saved successfully.';
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'settings' => new BusinessSettingsResource($restaurant->fresh()),
            ]);
        }

        return redirect()->route('admin.settings.business')->with('success', $msg);
    }
}
