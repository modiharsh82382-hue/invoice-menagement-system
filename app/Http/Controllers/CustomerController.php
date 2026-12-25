<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Customer;

class CustomerController extends Controller
{
    // Customer List + Search
    public function index(Request $request)
    {
        $search = $request->search;

        $customers = Customer::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('customer_name', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('phone', 'LIKE', "%{$search}%")
                      ->orWhere('gst_number', 'LIKE', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        return view('customers.index', compact('customers'));
    }

    // Add Customer Form
    public function create()
    {
        return view('customers.create');
    }

    // Save Customer
    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $request->validate([
            'customer_name' => 'required|min:3|max:100',
            'email' => ['required', 'email', Rule::unique('customers', 'email')->where('user_id', $userId)],
            'phone' => 'required|digits:10',
            'address' => 'required|min:5',
            'gst_number' => ['required', 'size:15', Rule::unique('customers', 'gst_number')->where('user_id', $userId)],
        ]);

        Customer::create([
            'customer_name' => $request->customer_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'gst_number' => strtoupper($request->gst_number),
        ]);

        return redirect('/customers')
            ->with('success', 'Customer Added Successfully.');
    }

    // Edit Customer Form
    public function edit($id)
    {
        $customer = Customer::findOrFail($id);

        return view('customers.edit', compact('customer'));
    }

    // Update Customer
    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $userId = $request->user()->id;

        $request->validate([
            'customer_name' => 'required|min:3|max:100',
            'email' => ['required', 'email', Rule::unique('customers', 'email')->ignore($customer->id)->where('user_id', $userId)],
            'phone' => 'required|digits:10',
            'address' => 'required|min:5',
            'gst_number' => ['required', 'size:15', Rule::unique('customers', 'gst_number')->ignore($customer->id)->where('user_id', $userId)],
        ]);

        $customer->update([
            'customer_name' => $request->customer_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'gst_number' => strtoupper($request->gst_number),
        ]);

        return redirect('/customers')
            ->with('success', 'Customer Updated Successfully.');
    }

    // Delete Customer
    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);

        $customer->delete();

        return redirect('/customers')
            ->with('success', 'Customer Deleted Successfully.');
    }
}
