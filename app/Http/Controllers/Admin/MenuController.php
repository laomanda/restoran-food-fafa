<?php
// app\Http\Controllers\Admin\MenuController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $q   = trim((string) $request->query('q', ''));
        $cat = strtolower((string) $request->query('category', ''));

        $validCats = ['makanan', 'minuman', 'dessert'];
        if (!in_array($cat, $validCats, true)) {
            $cat = null;
        }

        $menus = Menu::query()
            ->when($q !== '', fn($x) => $x->where('name', 'like', "%{$q}%"))
            ->when($cat,      fn($x) => $x->where('category', $cat))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        // Data statistik sudah benar
        $totalMenus = Menu::count();
        $totalMakanan = Menu::where('category', 'makanan')->count();
        $totalMinuman = Menu::where('category', 'minuman')->count();
        $totalDessert = Menu::where('category', 'dessert')->count();
        $totalHalal = Menu::where('halal', true)->count();
        $totalNonHalal = Menu::where('halal', false)->count();
        $totalActive = Menu::where('is_active', true)->count();
        $totalInactive = Menu::where('is_active', false)->count();

        return view('admin.menus.index', compact(
            'menus', 'q', 'cat', 'validCats',
            'totalMenus', 'totalMakanan', 'totalMinuman', 'totalDessert',
            'totalHalal', 'totalNonHalal', 'totalActive', 'totalInactive'
        ));
    }

    public function create()
    {
        return view('admin.menus.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'category'   => ['required', 'in:makanan,minuman,dessert'],
            'price'      => ['required', 'numeric', 'min:0'],
            'photo'      => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'halal'      => ['nullable', 'boolean'],
            'allergens'  => ['nullable'],
            'calories'   => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['halal']     = $request->boolean('halal');
        $data['allergens'] = $this->normalizeAllergens($data['allergens'] ?? null);
        $data['photo_path'] = $request->file('photo')->store('menus', 'public');

        Menu::create($data);

        // ===== PERUBAHAN DI SINI =====
        // Ganti dari `view()` menjadi `redirect()->route()`
        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil dibuat.');
    }

    public function show(Menu $menu)
    {
        return view('admin.menus.show', compact('menu'));
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:120'],
            'category'   => ['sometimes', 'in:makanan,minuman,dessert'],
            'price'      => ['sometimes', 'numeric', 'min:0'],
            'photo'      => ['sometimes', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'halal'      => ['nullable', 'boolean'],
            'allergens'  => ['nullable'],
            'calories'   => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['halal']     = $request->boolean('halal');

        if (array_key_exists('allergens', $data)) {
            $data['allergens'] = $this->normalizeAllergens($data['allergens']);
        }

        if ($request->hasFile('photo')) {
            if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
                Storage::disk('public')->delete($menu->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('menus', 'public');
        }

        $menu->update($data);

        // ===== PERUBAHAN DI SINI =====
        // Ganti dari `view()` menjadi `redirect()->route()`
        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Request $request, Menu $menu)
    {
        if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
            Storage::disk('public')->delete($menu->photo_path);
        }

        $menu->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Menu dihapus']);
        }

        // ===== PERUBAHAN DI SINI =====
        // Ganti dari `view()` menjadi `redirect()->route()`
        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil dihapus.');
    }

    // ... method normalizeAllergens() tetap sama ...
    private function normalizeAllergens($val): ?array
    {
        if ($val === null) {
            return null;
        }

        if (is_array($val)) {
            $arr = array_map(fn($s) => trim((string)$s), $val);
            $arr = array_values(array_filter($arr, fn($s) => $s !== ''));
            return $arr ?: null;
        }

        $s = trim((string) $val);
        if ($s === '') {
            return null;
        }

        $decoded = json_decode($s, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            if (is_array($decoded)) {
                $arr = array_map(fn($x) => is_string($x) ? trim($x) : $x, $decoded);
                $arr = array_values(array_filter($arr, fn($x) => $x !== '' && $x !== null));
                return $arr ?: null;
            }
            return [$decoded];
        }

        $parts = preg_split('/[,;]+/', $s);
        $arr = array_map(fn($x) => trim($x), $parts);
        $arr = array_values(array_filter($arr, fn($x) => $x !== ''));
        return $arr ?: null;
    }
}
