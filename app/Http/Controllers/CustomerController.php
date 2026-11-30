<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->withCount('sales')
            ->withSum('sales as omzet', 'total')
            ->withSum('sales as dibayar', 'paid')
            ->when($request->filled('q'), fn ($q) => $q->whereLike('name', '%'.$request->q.'%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function edit(Customer $customer): View
    {
        $sales = $customer->sales()->latest()->limit(20)->get();

        return view('customers.form', compact('customer', 'sales'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('customers')->ignore($customer)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('customers.index')->with('ok', 'Pelanggan diperbarui.');
    }
}
