@extends('layouts.admin')

@section('title', 'Reservasi')
@section('header', 'QR & Reservasi • Reservasi')

@section('content')
    {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        {{-- Card Total Reservasi --}}
        <div class="bg-slate-700 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div>
                <p class="text-slate-200 text-sm">Total Reservasi</p>
                <span class="text-3xl font-bold">{{ number_format($totalReservations) }}</span>
            </div>
        </div>

        {{-- Card Pending --}}
        <div class="bg-amber-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div>
                <p class="text-amber-100 text-sm">Pending</p>
                <span class="text-3xl font-bold">{{ number_format($pendingCount) }}</span>
            </div>
        </div>

        {{-- Card Confirmed --}}
        <div class="bg-sky-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-check-double"></i>
            </div>
            <div>
                <p class="text-sky-100 text-sm">Confirmed</p>
                <span class="text-3xl font-bold">{{ number_format($confirmedCount) }}</span>
            </div>
        </div>

        {{-- Card Seated --}}
        <div class="bg-indigo-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-chair"></i>
            </div>
            <div>
                <p class="text-indigo-100 text-sm">Seated</p>
                <span class="text-3xl font-bold">{{ number_format($seatedCount) }}</span>
            </div>
        </div>

        {{-- Card Completed --}}
        <div class="bg-emerald-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-flag-checkered"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm">Completed</p>
                <span class="text-3xl font-bold">{{ number_format($completedCount) }}</span>
            </div>
        </div>

        {{-- Card Cancelled --}}
        <div class="bg-rose-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-ban"></i>
            </div>
            <div>
                <p class="text-rose-100 text-sm">Cancelled</p>
                <span class="text-3xl font-bold">{{ number_format($cancelledCount) }}</span>
            </div>
        </div>

        {{-- Card No Show --}}
        <div class="bg-orange-600 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
            <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
                <i class="fa-solid fa-user-slash"></i>
            </div>
            <div>
                <p class="text-orange-100 text-sm">No Show</p>
                <span class="text-3xl font-bold">{{ number_format($noShowCount) }}</span>
            </div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="GET" action="{{ route('admin.reservations.index') }}" class="space-y-4">
            {{-- Search Input --}}
            <div class="relative">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama/telepon/email…"
                    class="w-full h-12 pl-12 pr-4 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-900 placeholder-slate-400 focus:bg-white focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20 transition-all">
                <span class="absolute inset-y-0 left-0 w-12 grid place-items-center text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
            </div>

            {{-- Date & Status Filters --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <input type="date" name="date_from" value="{{ $dateFrom }}"
                    class="h-12 rounded-xl border-2 border-slate-200 bg-white text-slate-900 px-4 focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20 transition-all">
                <input type="date" name="date_to" value="{{ $dateTo }}"
                    class="h-12 rounded-xl border-2 border-slate-200 bg-white text-slate-900 px-4 focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20 transition-all">
                <select name="status"
                    class="h-12 rounded-xl border-2 border-slate-200 bg-white text-slate-900 px-4 focus:border-gold-leaf focus:ring-2 focus:ring-gold-leaf/20 transition-all">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" @selected($statusQ === $s)>
                            {{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.reservations.create') }}"
                    class="h-11 px-5 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-500 inline-flex items-center justify-center gap-2 transition-colors">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span>Buat Reservasi</span>
                </a>
                <a href="{{ route('admin.reservations.index') }}"
                    class="h-11 w-11 rounded-xl border-2 border-slate-300 bg-white text-slate-600 grid place-items-center hover:bg-slate-50 transition-colors"
                    title="Reset">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                <button type="submit"
                    class="h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 inline-flex items-center justify-center gap-2 transition-all">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
            </div>
        </form>
    </div>

    {{-- CARD LIST --}}
    @if ($rows->count())
        <div class="grid grid-cols-1 gap-4">
            @foreach ($rows as $r)
                @php
                    $dt = \Carbon\Carbon::parse(($r->slot_date?->format('Y-m-d') ?? $r->slot_date) . ' ' . $r->slot_time)->timezone('Asia/Jakarta')->format('d M Y H:i');
                    $chip = match ($r->status) {
                        'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
                        'seated' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
                        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
                        'no_show' => 'bg-amber-50 text-amber-700 ring-amber-200',
                        default => 'bg-slate-100 text-slate-600 ring-slate-200',
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                    <div class="p-6">
                        <div class="flex items-start justify-between gap-4 mb-4">
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg font-bold text-slate-900 mb-1 truncate">{{ $r->name }}</h3>
                                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                                    <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-phone text-xs"></i> {{ $r->phone }}</span>
                                    @if ($r->email)
                                        <span class="text-slate-300">•</span>
                                        <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-envelope text-xs"></i> {{ $r->email }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold ring-1 whitespace-nowrap {{ $chip }}">
                                {{ ucfirst(str_replace('_', ' ', $r->status)) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-5 pb-5 border-b border-slate-100">
                            <div class="space-y-1">
                                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Waktu (WIB)</div>
                                <div class="text-sm font-semibold text-slate-900">{{ $dt }}</div>
                            </div>
                            <div class="space-y-1">
                                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Jumlah Orang</div>
                                <div class="inline-flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center h-7 w-7 rounded-lg bg-slate-100 text-slate-700 font-bold text-sm">{{ $r->people }}</span>
                                    <span class="text-sm text-slate-600">orang</span>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Meja</div>
                                <div class="text-sm font-semibold text-slate-900">{{ $r->table->code ?? '—' }}</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.reservations.show', $r) }}" class="h-10 px-4 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center gap-2 text-sm font-medium transition-colors"><i class="fa-regular fa-eye"></i><span>Detail</span></a>
                            <a href="{{ route('admin.reservations.edit', $r) }}" class="h-10 px-4 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center gap-2 text-sm font-medium transition-colors"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                            <form action="{{ route('admin.reservations.destroy', $r) }}" method="POST" onsubmit="return confirmDelete(event)" class="inline-block">
                                @csrf @method('DELETE')
                                <button type="submit" class="h-10 px-4 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center gap-2 text-sm font-medium transition-colors"><i class="fa-solid fa-trash"></i><span>Hapus</span></button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-600">
                    Menampilkan <span class="font-semibold text-slate-900">{{ $rows->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $rows->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $rows->total() }}</span> reservasi
                </div>
                <div>{{ $rows->onEachSide(1)->withQueryString()->links() }}</div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-16 text-center">
            <div class="max-w-sm mx-auto space-y-4">
                <img src="{{ asset('assets/404-notFound.jpg') }}" class="h-32 mx-auto opacity-50" alt="Tidak ada data">
                <p class="text-slate-600 text-lg">Belum ada reservasi yang cocok.</p>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function confirmDelete(e) {
            e.preventDefault();
            const f = e.target;
            Swal.fire({
                title: 'Hapus reservasi?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(res => {
                if (res.isConfirmed) f.submit();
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
    </script>
@endpush
