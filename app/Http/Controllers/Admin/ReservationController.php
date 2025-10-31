<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    private array $statusList = ['pending', 'confirmed', 'seated', 'completed', 'cancelled', 'no_show'];

    public function index(Request $r)
    {
        $q        = trim((string)$r->query('q', ''));
        $statusQ  = (string)$r->query('status', '');
        $dateFrom = (string)$r->query('date_from', '');
        $dateTo   = (string)$r->query('date_to', '');

        // Buat query dasar dengan semua filter
        $baseQuery = Reservation::query()
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($statusQ !== '', fn($x) => $x->where('status', $statusQ))
            ->when($dateFrom !== '', fn($x) => $x->whereDate('slot_date', '>=', $dateFrom))
            ->when($dateTo   !== '', fn($x) => $x->whereDate('slot_date', '<=', $dateTo));

        // === TAMBAHKAN KODE DI BAWAH INI ===
        // Hitung statistik menggunakan query yang sudah difilter
        $totalReservations = (clone $baseQuery)->count();
        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $confirmedCount = (clone $baseQuery)->where('status', 'confirmed')->count();
        $seatedCount = (clone $baseQuery)->where('status', 'seated')->count();
        $completedCount = (clone $baseQuery)->where('status', 'completed')->count();
        $cancelledCount = (clone $baseQuery)->where('status', 'cancelled')->count();
        $noShowCount = (clone $baseQuery)->where('status', 'no_show')->count();
        // === BATAS PENAMBAHAN KODE ===

        // Lanjutkan query utama untuk pagination
        $rows = (clone $baseQuery)->with(['table:id,code'])
            ->latest()
            ->paginate(12) // Diubah ke 12 agar lebih pas dengan layout grid
            ->withQueryString();

        $statuses = $this->statusList;

        return view('admin.reservations.index', compact(
            'rows',
            'q',
            'statusQ',
            'dateFrom',
            'dateTo',
            'statuses',
            // Kirim semua data statistik ke view
            'totalReservations',
            'pendingCount',
            'confirmedCount',
            'seatedCount',
            'completedCount',
            'cancelledCount',
            'noShowCount'
        ));
    }

    public function create()
    {
        $tables   = Table::orderBy('code')->get(['id', 'code']);
        $statuses = $this->statusList;
        return view('admin.reservations.create', compact('tables', 'statuses'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'      => ['required', 'string', 'max:120'],
            'phone'     => ['required', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'slot_date' => ['required', 'date'],
            'slot_time' => ['required', 'string', 'max:10'], // format "HH:MM"
            'people'    => ['required', 'integer', 'min:1', 'max:200'],
            'table_id'  => ['nullable', 'exists:tables,id'],
            'status'    => ['required', Rule::in($this->statusList)],
            'note'      => ['nullable', 'string', 'max:255'],
        ]);

        $data['created_by'] = auth()->id();

        Reservation::create($data);

        return redirect()->route('admin.reservations.index')->with('success', 'Reservasi dibuat.');
    }

    public function show(Reservation $reservation)
    {
        $row = $reservation->load('table:id,code');
        return view('admin.reservations.show', compact('row'));
    }

    public function edit(Reservation $reservation)
    {
        $row      = $reservation->load('table:id,code');
        $tables   = Table::orderBy('code')->get(['id', 'code']);
        $statuses = $this->statusList;
        return view('admin.reservations.edit', compact('row', 'tables', 'statuses'));
    }

    public function update(Request $r, Reservation $reservation)
    {
        $data = $r->validate([
            'name'      => ['required', 'string', 'max:120'],
            'phone'     => ['required', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'slot_date' => ['required', 'date'],
            'slot_time' => ['required', 'string', 'max:10'],
            'people'    => ['required', 'integer', 'min:1', 'max:200'],
            'table_id'  => ['nullable', 'exists:tables,id'],
            'status'    => ['required', Rule::in($this->statusList)],
            'note'      => ['nullable', 'string', 'max:255'],
        ]);

        $reservation->update($data);

        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Reservasi diperbarui.');
    }

    public function destroy(Reservation $reservation)
    {
        $reservation->delete();
        return back()->with('success', 'Reservasi dihapus.');
    }
}
