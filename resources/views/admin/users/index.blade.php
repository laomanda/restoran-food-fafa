@extends('layouts.admin')

@section('title', 'Pengguna & Peran')
@section('header', 'Pengguna & Peran')

@php
    $q = $q ?? request('q', '');
    $roleQ = $role ?? request('role', '');
    $roleMap = [
        'administrator' => ['Administrator', 'bg-purple-50 text-purple-700 ring-1 ring-purple-200'],
        'kasir' => ['Kasir', 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'],
        'waiter' => ['Waiter', 'bg-sky-50 text-sky-700 ring-1 ring-sky-200'],
        'owner' => ['Owner', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'],
    ];
@endphp

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6 mb-6">
        {{-- Card Total Pengguna --}}
        <div class="bg-slate-700 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="text-slate-200 text-sm">Total</p>
                <span class="text-3xl font-bold">{{ number_format($totalUsers) }}</span>
            </div>
        </div>

        {{-- Card Administrator --}}
        <div class="bg-purple-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <p class="text-purple-100 text-sm">Admin</p>
                <span class="text-3xl font-bold">{{ number_format($totalAdmins) }}</span>
            </div>
        </div>

        {{-- Card Kasir --}}
        <div class="bg-amber-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <div>
                <p class="text-amber-100 text-sm">Kasir</p>
                <span class="text-3xl font-bold">{{ number_format($totalKasir) }}</span>
            </div>
        </div>

        {{-- Card Waiter --}}
        <div class="bg-sky-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-bell-concierge"></i>
            </div>
            <div>
                <p class="text-sky-100 text-sm">Waiter</p>
                <span class="text-3xl font-bold">{{ number_format($totalWaiter) }}</span>
            </div>
        </div>

        {{-- Card Owner --}}
        <div class="bg-emerald-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-crown"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Owner</p>
                <span class="text-3xl font-bold">{{ number_format($totalOwner) }}</span>
            </div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <form method="GET" action="{{ route('admin.users.index') }}"
            class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="relative flex-1 max-w-xl">
                <input type="text" name="q" value="{{ $q }}"
                    class="w-full h-11 pl-11 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20"
                    placeholder="Cari nama atau email…">
                <span class="absolute inset-y-0 left-0 w-11 grid place-items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
            </div>

            <select name="role" class="h-11 rounded-xl border-2 border-slate-200 bg-white px-3">
                <option value="">Semua peran</option>
                <option value="administrator" @selected($roleQ === 'administrator')>Administrator</option>
                <option value="kasir" @selected($roleQ === 'kasir')>Kasir</option>
                <option value="waiter" @selected($roleQ === 'waiter')>Waiter</option>
                <option value="owner" @selected($roleQ === 'owner')>Owner</option>
            </select>

            <div class="flex items-center gap-3">
                <button class="h-11 px-5 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">
                    <i class="fa-solid fa-filter mr-2"></i> Terapkan
                </button>
                <a href="{{ route('admin.users.index') }}"
                    class="h-11 px-4 rounded-xl border border-slate-300 bg-white justify-center text-center inline-flex items-center hover:bg-slate-50">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                <a href="{{ route('admin.users.create') }}"
                    class="h-11 px-5 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 shadow-sm inline-flex items-center">
                    <i class="fa-solid fa-user-plus mr-2"></i> Tambah Pengguna
                </a>
            </div>
        </form>
    </div>

    {{-- GRID LIST --}}
    @if ($users->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($users as $u)
                @php
                    $chip = $roleMap[$u->role] ?? [
                        ucfirst($u->role ?? '—'),
                        'bg-slate-50 text-slate-700 ring-1 ring-slate-200',
                    ];
                @endphp
                <article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-4 flex items-start gap-3">
                        <div
                            class="shrink-0 w-12 h-12 rounded-xl bg-yellow-100 text-yellow-800 grid place-items-center font-bold text-lg">
                            {{ strtoupper(substr($u->name ?? '?', 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-semibold text-slate-900 truncate">{{ $u->name }}</h3>
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $chip[1] }}">
                                    <i class="fa-solid fa-id-badge"></i> {{ $chip[0] }}
                                </span>
                            </div>
                            <div class="mt-1 text-sm text-slate-600 truncate">
                                <i class="fa-regular fa-envelope mr-1.5"></i> {{ $u->email }}
                            </div>
                            <div class="mt-1 text-xs text-slate-500">
                                <i class="fa-regular fa-clock mr-1"></i>
                                Terdaftar: {{ optional($u->created_at)->format('d M Y') }}
                            </div>
                        </div>
                    </div>

                    <div class="px-4 pb-4 flex items-center gap-2">
                        <a href="{{ route('admin.users.show', $u) }}"
                            class="flex-1 h-9 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 inline-flex items-center justify-center gap-2">
                            <i class="fa-regular fa-eye"></i> Detail
                        </a>
                        <a href="{{ route('admin.users.edit', $u) }}"
                            class="flex-1 h-9 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-pen"></i> Edit
                        </a>
                        <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="flex-1"
                            onsubmit="return confirmDelete(event)">
                            @csrf @method('DELETE')
                            <button type="submit"
                                class="w-full h-9 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center gap-2">
                                <i class="fa-solid fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- PAGINATION --}}
        <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <div class="text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $users->firstItem() }}</span>
                –
                <span class="font-semibold text-slate-900">{{ $users->lastItem() }}</span>
                <span class="mx-1">dari</span>
                <span class="font-semibold text-slate-900">{{ $users->total() }}</span> pengguna
            </div>
            <div>
                {{ $users->onEachSide(1)->withQueryString()->links() }}
            </div>
        </div>
    @else
        {{-- EMPTY STATE --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
            <img src="{{ asset('assets/404-notFound.jpg') }}" class="h-32 mx-auto opacity-60 mb-4" alt="">
            <p class="text-slate-600">Tidak ada pengguna yang cocok.</p>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function confirmDelete(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Hapus pengguna?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(res => {
                if (res.isConfirmed) form.submit();
            });
            return false;
        }
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: @json(session('success')),
                timer: 1500,
                showConfirmButton: false
            });
        @endif
        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: @json(session('error'))
            });
        @endif
    </script>
@endpush
