<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;

class PromoController extends Controller
{
    public function index(Request $r)
    {
        $q       = trim((string) $r->query('q', ''));
        $state   = (string) $r->query('state', '');
        $type    = (string) $r->query('type', '');
        $active  = (string) $r->query('active', '');
        $landing = (string) $r->query('landing', '');

        $promos = Promo::query()
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('code', 'like', "%{$q}%")
                    ->orWhere('banner_text', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%");
            }))
            ->when($type !== '', fn($x) => $x->where('type', $type))
            ->when($active !== '', fn($x) => $x->where('is_active', $active === '1'))
            ->when($landing !== '', fn($x) => $x->where('show_on_landing', $landing === '1'))
            ->when($state !== '', function ($x) use ($state) {
                $x->where(function ($w) use ($state) {
                    $w->when($state === 'inactive', fn($q) => $q->where('is_active', false))
                        ->when($state === 'active', fn($q) => $q->where('is_active', true)
                            ->where(function ($qq) {
                                $qq->whereNull('starts_at')->orWhere('starts_at', '<=', now());
                            })
                            ->where(function ($qq) {
                                $qq->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                            }))
                        ->when($state === 'upcoming', fn($q) => $q->where('is_active', true)->where('starts_at', '>', now()))
                        ->when($state === 'expired',  fn($q) => $q->where('is_active', true)->whereNotNull('ends_at')->where('ends_at', '<', now()));
                });
            })
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $chipMap = [
            'active'   => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'upcoming' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'expired'  => 'bg-rose-50 text-rose-700 ring-rose-200',
            'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200',
        ];

        // === TAMBAHKAN KODE DI BAWAH INI ===
        $totalPromos = Promo::count();
        $totalActivePromos = Promo::where('is_active', true)->count();
        $totalInactivePromos = Promo::where('is_active', false)->count();
        // === BATAS PENAMBAHAN KODE ===

        return view('admin.promos.index', compact(
            'promos',
            'q',
            'state',
            'type',
            'active',
            'landing',
            'chipMap',
            // Kirim semua data statistik ke view
            'totalPromos',
            'totalActivePromos',
            'totalInactivePromos'
        ));
    }

    public function create()
    {
        return view('admin.promos.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // boolean from checkbox (unchecked = false)
        $data['is_active']       = $request->boolean('is_active', true);
        $data['show_on_landing'] = $request->boolean('show_on_landing', false);
        $data['used_count']      = 0;
        $data['min_amount']      = $data['min_amount'] ?? 0;
        $data['priority']        = $data['priority'] ?? 0;

        // Terapkan status_mode (auto/active/upcoming/expired/inactive)
        $mode = $request->input('status_mode', 'auto');
        $this->applyStatusMode($mode, $data);

        Promo::create($data);

        return redirect()->route('admin.promos.index')->with('success', 'Promo berhasil dibuat.');
    }

    public function show(Promo $promo)
    {
        return view('admin.promos.show', compact('promo'));
    }

    public function edit(Promo $promo)
    {
        return view('admin.promos.edit', compact('promo'));
    }

    public function update(Request $request, Promo $promo)
    {
        $data = $this->validated($request, $promo->id);
        $data['is_active']       = $request->boolean('is_active', $promo->is_active);
        $data['show_on_landing'] = $request->boolean('show_on_landing', $promo->show_on_landing);
        $data['used_count']      = $promo->used_count; // jangan diubah manual via form
        $data['min_amount']      = $data['min_amount'] ?? 0;
        $data['priority']        = $data['priority'] ?? 0;

        // Terapkan status_mode (kalau tidak dikirim, pakai 'auto')
        $mode = $request->input('status_mode', 'auto');
        $this->applyStatusMode($mode, $data);

        $promo->update($data);

        return redirect()->route('admin.promos.index')->with('success', 'Promo berhasil diperbarui.');
    }

    public function destroy(Request $request, Promo $promo)
    {
        $promo->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }
        return back()->with('success', 'Promo dihapus.');
    }

    /* ====== QUICK TOGGLES ====== */
    public function toggleActive(Promo $promo)
    {
        $promo->is_active = ! $promo->is_active;
        $promo->save();

        return response()->json(['ok' => true, 'is_active' => $promo->is_active]);
    }

    public function toggleLanding(Promo $promo)
    {
        $promo->show_on_landing = ! $promo->show_on_landing;
        $promo->save();

        return response()->json(['ok' => true, 'show_on_landing' => $promo->show_on_landing]);
    }

    /* ====== Validation ====== */
    private function validated(Request $r, ?int $ignoreId = null): array
    {
        return $r->validate([
            'name'            => ['required', 'string', 'max:120'],
            'code'            => ['required', 'string', 'max:50', Rule::unique('promos', 'code')->ignore($ignoreId)],
            'type'            => ['required', 'in:percentage,fixed'],
            'value'           => ['required', 'numeric', 'min:0'],
            'min_amount'      => ['nullable', 'numeric', 'min:0'],
            'max_uses'        => ['nullable', 'integer', 'min:1'],
            'starts_at'       => ['nullable', 'date'],
            'ends_at'         => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active'       => ['sometimes', 'boolean'],
            'show_on_landing' => ['sometimes', 'boolean'],
            'banner_text'     => ['nullable', 'string', 'max:120'],
            'banner_color'    => ['nullable', 'string', 'max:30'],
            'priority'        => ['nullable', 'integer', 'min:0'],
            // opsional: kontrol paksa status via form
            'status_mode'     => ['nullable', 'in:auto,active,upcoming,expired,inactive'],
        ]);
    }

    /**
     * Terapkan "status_mode" dari form ke $data (mass assignable).
     * - auto     : tidak memaksa apa-apa (pakai tanggal & is_active apa adanya)
     * - inactive : nonaktif; abaikan tanggal
     * - active   : aktif sekarang; pastikan starts_at <= now & ends_at null/masa depan
     * - upcoming : aktif tapi mulai di masa depan (kalau kosong → +1 jam)
     * - expired  : aktif tapi sudah berakhir (paksa ends_at < now)
     */
    private function applyStatusMode(?string $mode, array &$data): void
    {
        $mode = $mode ?: 'auto';
        if ($mode === 'auto') {
            // tidak diutak-atik
            return;
        }

        $now = now();

        // ambil nilai awal sebagai Carbon (jika ada)
        $starts = !empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
        $ends   = !empty($data['ends_at'])   ? Carbon::parse($data['ends_at'])   : null;

        switch ($mode) {
            case 'inactive':
                $data['is_active'] = false;
                // tanggal boleh dibiarkan (tidak dipakai), atau bisa dikosongkan:
                // $data['starts_at'] = null; $data['ends_at'] = null;
                break;

            case 'active':
                $data['is_active'] = true;
                // pastikan sudah berlaku sekarang
                if (is_null($starts) || $starts->gt($now)) {
                    $data['starts_at'] = $now;
                }
                // jangan biarkan berakhir di masa lalu
                if (!is_null($ends) && $ends->lt($now)) {
                    $data['ends_at'] = null; // atau set ke $now->copy()->addHour()
                }
                break;

            case 'upcoming':
                $data['is_active'] = true;
                // pastikan mulai di masa depan
                if (is_null($starts) || $starts->lte($now)) {
                    $data['starts_at'] = (clone $now)->addHour(); // default +1 jam
                }
                // ends_at boleh null atau masa depan — biarkan apa adanya
                break;

            case 'expired':
                $data['is_active'] = true;
                // paksa sudah berakhir
                $data['ends_at'] = (clone $now)->subMinute();
                // jaga starts_at < ends_at (optional rapikan)
                if (!is_null($starts) && Carbon::parse($data['ends_at'])->lt($starts)) {
                    $data['starts_at'] = (clone $now)->subHours(2);
                }
                break;
        }
    }
}
