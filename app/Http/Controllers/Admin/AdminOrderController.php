<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['items', 'payments'])
            ->latest('created_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('uuid', 'ilike', "%{$search}%")
                  ->orWhere('customer_name', 'ilike', "%{$search}%")
                  ->orWhere('customer_email', 'ilike', "%{$search}%");
            });
        }

        $orders = $query->paginate(30)->withQueryString();

        $statusCounts = Order::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(Order $order)
    {
        $order->load(['items', 'payments', 'events', 'shippingAddress', 'customer']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::availableStatuses(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Order::availableStatuses())],
            'note' => 'nullable|string|max:1000',
        ]);

        if ($order->status !== $validated['status']) {
            $oldStatus = $order->status;
            $order->update(['status' => $validated['status']]);

            $order->events()->create([
                'type' => 'admin',
                'title' => 'Status alterado manualmente',
                'description' => trim(implode(' ', array_filter([
                    "Status alterado de {$oldStatus} para {$validated['status']}.",
                    $validated['note'] ?? null,
                ]))),
                'context' => [
                    'old_status' => $oldStatus,
                    'new_status' => $validated['status'],
                ],
            ]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status do pedido atualizado.');
    }
}