<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customer\AdjustCustomerPointsRequest;
use App\Http\Requests\Admin\Customer\StoreCustomerRequest;
use App\Http\Requests\Admin\Customer\UpdateCustomerRequest;
use App\Http\Resources\Admin\CustomerResource;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Services\AuditLogService;
use App\Services\CustomerLoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $restaurant = $user->restaurant;
        $search = $request->query('search');
        $tier = $request->query('tier');

        $query = Customer::where('restaurant_id', $restaurant->id);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($tier && in_array($tier, ['STANDARD', 'VIP'], true)) {
            $query->where('tier', $tier);
        }

        $customers = $query->orderByDesc('total_spent')->paginate(15)->withQueryString();

        $all = Customer::where('restaurant_id', $restaurant->id);
        $stats = [
            'total_customers' => (clone $all)->count(),
            'vip_count' => (clone $all)->where('tier', 'VIP')->count(),
            'total_points' => (int) (clone $all)->sum('points_balance'),
            'total_spent' => (int) (clone $all)->sum('total_spent'),
        ];

        return view('admin.customers.index', compact('restaurant', 'customers', 'stats', 'search', 'tier'));
    }

    public function store(StoreCustomerRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $customer = Customer::create([
            'restaurant_id' => $user->restaurant_id,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'tier' => $validated['tier'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        AuditLogService::log(
            action: 'CUSTOMER_CREATED',
            category: AuditLog::CATEGORY_GENERAL,
            severity: AuditLog::SEVERITY_INFO,
            resource: $customer,
            newValue: ['name' => $customer->name, 'phone' => $customer->phone, 'tier' => $customer->tier],
            user: $user,
            restaurantId: $user->restaurant_id,
        );

        $msg = "Customer '{$customer->name}' registered.";
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'customer' => new CustomerResource($customer)]);
        }

        return redirect()->route('admin.customers.index')->with('success', $msg);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->restaurant_id !== $request->user()->restaurant_id) {
            abort(403, 'Unauthorized customer access.');
        }

        $ledgers = $customer->pointLedgers()->latest('id')->take(15)->get();

        return response()->json([
            'success' => true,
            'customer' => new CustomerResource($customer),
            'ledgers' => $ledgers,
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if ($customer->restaurant_id !== $user->restaurant_id) {
            abort(403, 'Unauthorized customer update.');
        }

        $customer->update($request->validated());

        $msg = "Customer '{$customer->name}' updated.";
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'customer' => new CustomerResource($customer->fresh())]);
        }

        return redirect()->route('admin.customers.index')->with('success', $msg);
    }

    public function adjustPoints(
        AdjustCustomerPointsRequest $request,
        Customer $customer,
        CustomerLoyaltyService $loyaltyService,
    ): JsonResponse|RedirectResponse {
        $user = $request->user();
        if ($customer->restaurant_id !== $user->restaurant_id) {
            abort(403, 'Unauthorized loyalty adjustment.');
        }

        $validated = $request->validated();
        $delta = (int) $validated['points_delta'];
        if ($validated['movement_type'] === 'REDEEM' && $delta > 0) {
            $delta = -$delta;
        }

        try {
            $ledger = $loyaltyService->adjustPoints(
                customer: $customer,
                delta: $delta,
                movementType: $validated['movement_type'],
                reason: $validated['reason'],
                actorId: $user->id,
                idempotencyKey: $validated['idempotency_key'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }

        AuditLogService::log(
            action: 'CUSTOMER_POINTS_ADJUSTED',
            category: AuditLog::CATEGORY_GENERAL,
            severity: AuditLog::SEVERITY_INFO,
            resource: $customer,
            newValue: ['points_delta' => $ledger->points_delta, 'balance_after' => $ledger->balance_after],
            user: $user,
            restaurantId: $user->restaurant_id,
        );

        $msg = "Loyalty points updated. New balance: {$ledger->balance_after} pts.";
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'customer' => new CustomerResource($customer->fresh()),
                'ledger' => $ledger,
            ]);
        }

        return redirect()->route('admin.customers.index')->with('success', $msg);
    }

    public function lookupByPhone(Request $request): JsonResponse
    {
        $phone = trim((string) $request->query('phone'));
        $restaurantId = $request->user()->restaurant_id;

        $customer = Customer::where('restaurant_id', $restaurantId)
            ->where('phone', $phone)
            ->where('is_active', true)
            ->first();

        if (! $customer) {
            return response()->json(['success' => false, 'message' => 'Member not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'customer' => new CustomerResource($customer),
        ]);
    }
}
