<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Request $request)
    {
        $q       = trim((string) $request->query('q', ''));
        $status  = (string) $request->query('status', '');
        $minCap  = $request->integer('min_cap');
        $maxCap  = $request->integer('max_cap');

        $validStatuses = ['tersedia', 'terisi', 'dibooking'];

        $tables = Table::query()
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('code', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, $validStatuses, true), fn($x) => $x->where('status', $status))
            ->when($minCap, fn($x) => $x->where('capacity', '>=', $minCap))
            ->when($maxCap, fn($x) => $x->where('capacity', '<=', $maxCap))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        // === TAMBAHKAN KODE DI BAWAH INI ===
        $totalTables = Table::count();
        $totalTersedia = Table::where('status', 'tersedia')->count();
        $totalTerisi = Table::where('status', 'terisi')->count();
        $totalDibooking = Table::where('status', 'dibooking')->count();
        // === BATAS PENAMBAHAN KODE ===

        return view('admin.tables.index', compact(
            'tables',
            'q',
            'status',
            'minCap',
            'maxCap',
            'validStatuses',
            'totalTables',
            'totalTersedia',
            'totalTerisi',
            'totalDibooking'
        ));
    }

    public function create()
    {
        return view('admin.tables.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:20', 'unique:tables,code'],
            'name'     => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status'   => ['required', Rule::in(['tersedia', 'terisi', 'dibooking'])],
        ]);

        $table = Table::create($data);

        // jika ajax/json
        if ($request->wantsJson()) {
            return response()->json(['message' => 'Meja dibuat', 'table' => $table], 201);
        }

        return redirect()->route('admin.tables.index')->with('success', 'Meja berhasil dibuat.');
    }

    public function show(Table $table)
    {
        return view('admin.tables.show', compact('table'));
    }

    public function edit(Table $table)
    {
        return view('admin.tables.edit', compact('table'));
    }

    public function update(Request $request, Table $table)
    {
        $data = $request->validate([
            'code'     => ['sometimes', 'string', 'max:20', Rule::unique('tables', 'code')->ignore($table->id)],
            'name'     => ['nullable', 'string', 'max:100'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'status'   => ['sometimes', Rule::in(['tersedia', 'terisi', 'dibooking'])],
        ]);

        $table->update($data);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Meja diupdate', 'table' => $table]);
        }

        return redirect()->route('admin.tables.index')->with('success', 'Meja berhasil diperbarui.');
    }

    public function destroy(Request $request, Table $table)
    {
        $table->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Meja dihapus']);
        }

        return redirect()->route('admin.tables.index')->with('success', 'Meja berhasil dihapus.');
    }

    // Toggle status cepat (optional; dipakai di Index)
    public function toggleStatus(Request $request, Table $table)
    {
        $next = match ($table->status) {
            'tersedia' => 'terisi',
            'terisi'   => 'dibooking',
            default    => 'tersedia',
        };
        $table->update(['status' => $next]);

        return back()->with('success', "Status meja {$table->code} diubah menjadi {$next}.");
    }
}
