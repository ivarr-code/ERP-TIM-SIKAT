<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::with(['branchLocation', 'salesOrders', 'billingInvoices'])
            ->orderBy('code')
            ->get()
            ->map(function ($c) {
                $c->orders_count = $c->salesOrders->count();
                $c->total_sales = (float) $c->salesOrders->sum('total_amount');
                $c->ar_outstanding = (float) $c->billingInvoices
                    ->whereIn('ar_status', ['UNPAID', 'PARTIAL'])
                    ->sum(fn ($inv) => $inv->outstandingAmount());

                return $c;
            });

        $locations = Location::orderBy('id')->get();

        return view('sd.customers.index', compact('customers', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:customers,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:RETAIL,BOUTIQUE,VIP,CORPORATE'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string'],
            'branch_location_id' => ['nullable', 'exists:locations,id'],
            'payment_term_days' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $customer = Customer::create($data);

        return back()->with('success', "Customer Master <strong>{$customer->code} — {$customer->name}</strong> berhasil dibuat (Termin: {$customer->paymentTermLabel()}).");
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:RETAIL,BOUTIQUE,VIP,CORPORATE'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string'],
            'branch_location_id' => ['nullable', 'exists:locations,id'],
            'payment_term_days' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $customer->update($data);

        return back()->with('success', "Customer <strong>{$customer->code}</strong> berhasil diperbarui.");
    }
}
