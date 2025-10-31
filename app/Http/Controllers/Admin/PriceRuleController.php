<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceRule;
use App\Models\Menu;
use Illuminate\Http\Request;

class PriceRuleController extends Controller
{
    public function index(Request $r)
    {
        $menuId = (int) $r->query('menu_id', 0);
        $day    = (int) $r->query('day', 0);
        $q      = trim((string) $r->query('q', ''));

        $rules = PriceRule::with('menu:id,name,category,price')
            ->when($menuId > 0, fn($x) => $x->where('menu_id', $menuId))
            ->when($day >= 1 && $day <= 7, fn($x) => $x->where('day_of_week', $day))
            ->when($q !== '', fn($x) => $x->whereHas('menu', function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%");
            }))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->orderBy('menu_id')
            ->paginate(12)
            ->withQueryString();

        $menus = Menu::orderBy('name')->get(['id', 'name', 'category']);
        $dayMap = $this->dayMap();

        $totalRules = PriceRule::count();
        $totalMenusWithRules = PriceRule::distinct()->count('menu_id');

        return view('admin.price_rules.index', compact(
            'rules',
            'menus',
            'menuId',
            'day',
            'q',
            'dayMap',
            // Kirim semua data statistik ke view
            'totalRules',
            'totalMenusWithRules'
        ));
    }

    public function create()
    {
        $menus  = Menu::orderBy('name')->get(['id', 'name', 'category', 'price']);
        $dayMap = $this->dayMap();
        return view('admin.price_rules.create', compact('menus', 'dayMap'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'menu_id'     => ['required', 'exists:menus,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'start_time'  => ['required', 'date_format:H:i'],
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
            'price'       => ['required', 'numeric', 'min:0'],
        ]);

        // Cek kombinasi unik (hindari error 500 karena unique index)
        $dup = PriceRule::where('menu_id', $data['menu_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', $data['start_time'])
            ->where('end_time', $data['end_time'])
            ->exists();

        if ($dup) {
            return back()
                ->withErrors(['start_time' => 'Aturan untuk kombinasi menu/hari/jam tersebut sudah ada.'])
                ->withInput();
        }

        PriceRule::create($data);

        return redirect()
            ->route('admin.price-rules.index')
            ->with('success', 'Aturan harga berhasil dibuat.');
    }

    public function show(PriceRule $priceRule)
    {
        $priceRule->load('menu:id,name,category,price');
        $dayMap = $this->dayMap();
        return view('admin.price_rules.show', compact('priceRule', 'dayMap'));
    }

    public function edit(PriceRule $priceRule)
    {
        $priceRule->load('menu:id,name,category,price');
        $menus  = Menu::orderBy('name')->get(['id', 'name', 'category', 'price']);
        $dayMap = $this->dayMap();
        return view('admin.price_rules.edit', compact('priceRule', 'menus', 'dayMap'));
    }

    public function update(Request $request, PriceRule $priceRule)
    {
        $data = $request->validate([
            'menu_id'     => ['sometimes', 'exists:menus,id'],
            'day_of_week' => ['sometimes', 'integer', 'min:1', 'max:7'],
            'start_time'  => ['sometimes', 'date_format:H:i'],
            'end_time'    => ['sometimes', 'date_format:H:i'],
            'price'       => ['sometimes', 'numeric', 'min:0'],
        ]);

        // validasi after:start_time bila keduanya ada di input
        if ($request->filled('start_time') && $request->filled('end_time')) {
            $request->validate([
                'end_time' => ['after:start_time'],
            ]);
        }

        // Gabungkan dengan nilai lama untuk cek duplikat
        $payload = [
            'menu_id'     => $data['menu_id']     ?? $priceRule->menu_id,
            'day_of_week' => $data['day_of_week'] ?? $priceRule->day_of_week,
            'start_time'  => $data['start_time']  ?? $priceRule->start_time,
            'end_time'    => $data['end_time']    ?? $priceRule->end_time,
        ];

        $dup = PriceRule::where('menu_id', $payload['menu_id'])
            ->where('day_of_week', $payload['day_of_week'])
            ->where('start_time', $payload['start_time'])
            ->where('end_time', $payload['end_time'])
            ->where('id', '!=', $priceRule->id)
            ->exists();

        if ($dup) {
            return back()
                ->withErrors(['start_time' => 'Aturan untuk kombinasi menu/hari/jam tersebut sudah ada.'])
                ->withInput();
        }

        $priceRule->update($data);

        return redirect()
            ->route('admin.price-rules.index')
            ->with('success', 'Aturan harga berhasil diperbarui.');
    }

    public function destroy(PriceRule $priceRule)
    {
        $priceRule->delete();
        return redirect()
            ->back()
            ->with('success', 'Aturan harga dihapus.');
    }

    private function dayMap(): array
    {
        // 1=Mon ... 7=Sun (pakai label Indonesia)
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
    }
}
