<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\KdsTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KdsController extends Controller
{
    public function index(Request $request): View
    {
        $restaurant = $request->user()->restaurant;
        $station = $request->query('station');

        $tickets = KdsTicket::where('restaurant_id', $restaurant->id)
            ->whereIn('status', ['FIRED', 'IN_PREP'])
            ->when($station, fn ($q) => $q->where('station', $station))
            ->with('order')
            ->orderBy('fired_at')
            ->get();

        return view('kds.index', compact('restaurant', 'tickets', 'station'));
    }

    public function tickets(Request $request): JsonResponse
    {
        $restaurant = $request->user()->restaurant;
        $station = $request->query('station');

        $tickets = KdsTicket::where('restaurant_id', $restaurant->id)
            ->whereIn('status', ['FIRED', 'IN_PREP'])
            ->when($station, fn ($q) => $q->where('station', $station))
            ->with('order')
            ->orderBy('fired_at')
            ->get();

        return response()->json([
            'success' => true,
            'tickets' => $tickets,
        ]);
    }

    public function bump(Request $request, KdsTicket $ticket): JsonResponse
    {
        $user = $request->user();
        if ($ticket->restaurant_id !== $user->restaurant_id) {
            abort(403, 'Unauthorized KDS ticket.');
        }

        $ticket->update([
            'status' => 'READY',
            'bumped_at' => now(),
            'bumped_by' => $user->id,
        ]);

        // If all tickets for this order are READY/SERVED, mark order READY_FOR_DELIVERY
        $hasPending = KdsTicket::where('order_id', $ticket->order_id)
            ->whereIn('status', ['FIRED', 'IN_PREP'])
            ->exists();

        if (! $hasPending) {
            $ticket->order->update(['kitchen_status' => 'READY_FOR_DELIVERY']);
        }

        return response()->json([
            'success' => true,
            'message' => "Ticket #{$ticket->id} marked READY.",
            'ticket' => $ticket->fresh(),
        ]);
    }
}
