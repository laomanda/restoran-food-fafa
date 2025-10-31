<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{

    // GET /admin/users
    public function index(Request $r)
    {
        $q = trim((string)$r->query('q', ''));
        $role = (string)$r->query('role', '');

        $users = User::query()
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($role !== '', fn($x) => $x->where('role', $role))
            ->latest()
            ->paginate(12); // Mengubah ke 12 agar konsisten dengan halaman lain

        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'administrator')->count();
        $totalKasir = User::where('role', 'kasir')->count();
        $totalWaiter = User::where('role', 'waiter')->count();
        $totalOwner = User::where('role', 'owner')->count();

        return view('admin.users.index', compact(
            'users',
            'q',
            'role',
            // Kirim semua data statistik ke view
            'totalUsers',
            'totalAdmins',
            'totalKasir',
            'totalWaiter',
            'totalOwner'
        ));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    // POST /admin/users
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role'     => ['required', Rule::in(['administrator', 'waiter', 'kasir', 'owner'])],
        ]);

        $data['password'] = bcrypt($data['password']);
        $user = User::create($data);

        return redirect()->route('admin.users.index', $user)->with('success', 'User berhasil dibuat');
    }

    // GET /admin/users/{user}
    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    // PUT/PATCH /admin/users/{user}
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'  => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role'  => ['sometimes', Rule::in(['administrator', 'waiter', 'kasir', 'owner'])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (!empty($data['password'])) $data['password'] = bcrypt($data['password']);
        else unset($data['password']);

        $user->update($data);
        return redirect()->route('admin.users.index', $user)->with('success', 'User berhasil diperbarui');
    }

    // DELETE /admin/users/{user}
    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('admin.users.index', $user)->with('success', 'User berhasil dihapus');
    }
}
