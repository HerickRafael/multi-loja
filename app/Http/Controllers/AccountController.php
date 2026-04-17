<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        $customer = Auth::user();
        $recentOrders = $customer->orders()
            ->with('items')
            ->latest()
            ->limit(5)
            ->get();

        return view('storefront.account.index', compact('customer', 'recentOrders'));
    }

    public function orders(): View
    {
        $customer = Auth::user();
        $orders = $customer->orders()
            ->with('items')
            ->latest()
            ->paginate(10);

        return view('storefront.account.orders', compact('customer', 'orders'));
    }

    public function orderShow(string $uuid): View
    {
        $customer = Auth::user();
        $order = $customer->orders()
            ->with(['items.product', 'items.variation', 'events', 'payments'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('storefront.account.order-detail', compact('customer', 'order'));
    }

    public function profile(): View
    {
        return view('storefront.account.profile', ['customer' => Auth::user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customer = Auth::user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:32',
        ]);

        $customer->update($data);

        return back()->with('success', 'Dados atualizados!');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|confirmed|min:6',
        ]);

        $customer = Auth::user();

        if (! Hash::check($request->current_password, $customer->password)) {
            return back()->withErrors(['current_password' => 'Senha atual incorreta.']);
        }

        $customer->update(['password' => $request->password]);

        return back()->with('success', 'Senha alterada!');
    }
}
