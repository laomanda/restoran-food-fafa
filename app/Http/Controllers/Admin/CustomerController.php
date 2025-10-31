<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $customers = Customer::query()
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $totalCustomers = Customer::count();
        $maleCustomers = Customer::where('gender', 'L')->count();
        $femaleCustomers = Customer::where('gender', 'P')->count();
        // === BATAS PENAMBAHAN KODE ===

        return view('admin.customers.index', compact(
            'customers',
            'q',
            'totalCustomers', // Kirim data ke view
            'maleCustomers',    // Kirim data ke view
            'femaleCustomers'   // Kirim data ke view
        ));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'phone'     => ['required', 'string', 'max:30'],
            'gender'    => ['nullable', Rule::in(['L', 'P'])],
            'address'   => ['nullable', 'string', 'max:500'],
            'is_member' => ['nullable', 'boolean'],
        ]);

        $data['is_member'] = $request->boolean('is_member');

        $customer = Customer::create($data);

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Customer $customer)
    {
        return view('admin.customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'      => ['sometimes', 'string', 'max:120'],
            'phone'     => ['sometimes', 'string', 'max:30'],
            'gender'    => ['nullable', Rule::in(['L', 'P'])],
            'address'   => ['nullable', 'string', 'max:500'],
            'is_member' => ['nullable', 'boolean'],
        ]);

        // normalisasi checkbox
        if ($request->has('is_member')) {
            $data['is_member'] = $request->boolean('is_member');
        } else {
            // jika user uncheck, kita set false
            $data['is_member'] = false;
        }

        $customer->update($data);

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Pelanggan dihapus.');
    }
}
