<?php
// app\Http\Controllers\Waiter\MenuController.php
namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    /**
     * Tampilkan daftar menu dengan filter dan statistik.
     */
    public function index(Request $request)
    {
        $q   = trim((string) $request->query('q', ''));
        $cat = strtolower((string) $request->query('category', ''));

        $validCats = ['makanan', 'minuman', 'dessert'];
        if (!in_array($cat, $validCats, true)) {
            $cat = null;
        }

        $query = Menu::query()
            ->when($q !== '', fn($x) => $x->where('name', 'like', "%{$q}%"))
            ->when($cat, fn($x) => $x->where('category', $cat));

        $menus = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        // Statistik menu
        $totalMenus = Menu::count();
        $totalMakanan = Menu::where('category', 'makanan')->count();
        $totalMinuman = Menu::where('category', 'minuman')->count();
        $totalDessert = Menu::where('category', 'dessert')->count();
        $totalHalal = Menu::where('halal', true)->count();
        $totalNonHalal = Menu::where('halal', false)->count();
        $totalActive = Menu::where('is_active', true)->count();
        $totalInactive = Menu::where('is_active', false)->count();

        return view('waiter.menus.index', compact(
            'menus',
            'q',
            'cat',
            'validCats',
            'totalMenus',
            'totalMakanan',
            'totalMinuman',
            'totalDessert',
            'totalHalal',
            'totalNonHalal',
            'totalActive',
            'totalInactive'
        ));
    }

    /**
     * Tampilkan form buat menu baru.
     */
    public function create()
    {
        return view('waiter.menus.create');
    }

    /**
     * Simpan menu baru ke database.
     */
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

        // Konversi checkbox menjadi boolean
        $data['is_active'] = $request->boolean('is_active');
        $data['halal'] = $request->boolean('halal');

        // Normalisasi allergens
        $data['allergens'] = $this->normalizeAllergens($data['allergens'] ?? null);

        // Simpan foto
        $data['photo_path'] = $request->file('photo')->store('menus', 'public');

        Menu::create($data);

        return redirect()->route('waiter.menus.index')
            ->with('success', 'Menu berhasil dibuat.');
    }

    /**
     * Tampilkan detail menu.
     */
    public function show(Menu $menu)
    {
        return view('waiter.menus.show', compact('menu'));
    }

    /**
     * Tampilkan form edit menu.
     */
    public function edit(Menu $menu)
    {
        return view('waiter.menus.edit', compact('menu'));
    }

    /**
     * Perbarui data menu.
     */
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

        // Konversi checkbox menjadi boolean
        $data['is_active'] = $request->boolean('is_active');
        $data['halal'] = $request->boolean('halal');

        // Normalisasi allergens jika ada
        if (array_key_exists('allergens', $data)) {
            $data['allergens'] = $this->normalizeAllergens($data['allergens']);
        }

        // Ganti foto jika ada yang baru
        if ($request->hasFile('photo')) {
            if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
                Storage::disk('public')->delete($menu->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('menus', 'public');
        }

        $menu->update($data);

        return redirect()->route('waiter.menus.index')
            ->with('success', 'Menu berhasil diperbarui.');
    }

    /**
     * Hapus menu.
     */
    public function destroy(Request $request, Menu $menu)
    {
        // Hapus foto dari storage
        if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
            Storage::disk('public')->delete($menu->photo_path);
        }

        $menu->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Menu dihapus']);
        }

        return redirect()
            ->route('waiter.menus.index')
            ->with('success', 'Menu berhasil dihapus.');
    }

    /**
     * Upload/ganti foto menu.
     * Route: POST /waiter/menus/{menu}/photo
     */
    public function uploadPhoto(Request $request, Menu $menu)
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
        ]);

        // Hapus foto lama
        if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
            Storage::disk('public')->delete($menu->photo_path);
        }

        // Simpan foto baru
        $photoPath = $request->file('photo')->store('menus', 'public');
        $menu->update(['photo_path' => $photoPath]);

        return redirect()->back()->with('success', 'Foto menu berhasil diperbarui.');
    }

    /**
     * Hapus foto menu.
     * Route: DELETE /admin/menus/{menu}/photo
     */
    public function destroyPhoto(Menu $menu)
    {
        if (!empty($menu->photo_path) && Storage::disk('public')->exists($menu->photo_path)) {
            Storage::disk('public')->delete($menu->photo_path);
            $menu->update(['photo_path' => null]);
        }

        return redirect()->back()->with('success', 'Foto menu berhasil dihapus.');
    }

    /**
     * Normalisasi input allergens menjadi array yang aman.
     * Menerima: null, string kosong, string dengan koma/semicolon, JSON, atau array.
     * Mengembalikan: array atau null.
     */
    private function normalizeAllergens($val): ?array
    {
        if ($val === null) {
            return null;
        }

        // Jika sudah array
        if (is_array($val)) {
            $arr = array_map(fn($s) => trim((string)$s), $val);
            $arr = array_values(array_filter($arr, fn($s) => $s !== ''));
            return $arr ?: null;
        }

        // String kosong -> null
        $s = trim((string) $val);
        if ($s === '') {
            return null;
        }

        // Coba decode kalau user kirim JSON
        $decoded = json_decode($s, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            if (is_array($decoded)) {
                $arr = array_map(fn($x) => is_string($x) ? trim($x) : $x, $decoded);
                $arr = array_values(array_filter($arr, fn($x) => $x !== '' && $x !== null));
                return $arr ?: null;
            }
            // JSON primitif (mis. "susu") -> jadikan array
            return [$decoded];
        }

        // Fallback: pisahkan dengan koma atau titik-koma
        $parts = preg_split('/[,;]+/', $s);
        $arr = array_map(fn($x) => trim($x), $parts);
        $arr = array_values(array_filter($arr, fn($x) => $x !== ''));
        return $arr ?: null;
    }
}
