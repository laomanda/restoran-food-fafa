@extends('layouts.admin')

@section('title', 'Detail Reservasi')
@section('header', 'QR & Reservasi • Detail')

@section('content')
    @php
        $wib =
            \Carbon\Carbon::parse(($row->slot_date?->format('Y-m-d') ?? $row->slot_date) . ' ' . $row->slot_time)
                ->timezone('Asia/Jakarta')
                ->format('d M Y H:i') . ' WIB';
        $chip = match ($row->status) {
            'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'seated' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'no_show' => 'bg-amber-50 text-amber-700 ring-amber-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-start justify-between gap-4">
                <div>
                    <div class="text-sm text-slate-500">Nama Tamu</div>
                    <h2 class="text-xl font-semibold text-slate-900">{{ $row->name }}</h2>
                    <div class="mt-2 text-slate-700"><i class="fa-regular fa-clock mr-2"></i>{{ $wib }}</div>
                </div>
                <div class="text-right">
                    <div class="text-sm text-slate-500">Status</div>
                    <div><span
                            class="inline-flex items-center justify-center px-2 py-0.5 rounded-lg text-xs font-semibold ring-1 {{ $chip }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span>
                    </div>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="text-slate-500 text-sm mb-1">Kontak</div>
                    <div class="text-slate-800">{{ $row->phone }}</div>
                    @if ($row->email)
                        <div class="text-slate-500 text-sm">{{ $row->email }}</div>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="text-slate-500 text-sm mb-1">Jumlah Orang</div>
                    <div class="text-slate-800">{{ $row->people }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="text-slate-500 text-sm mb-1">Meja</div>
                    <div class="text-slate-800">{{ $row->table->code ?? '—' }}</div>
                </div>
            </div>

            <div class="px-6 pb-6">
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="text-slate-500 text-sm mb-1">Catatan</div>
                    <div class="text-slate-800">{{ $row->note ?: '—' }}</div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                <a href="{{ route('admin.reservations.index') }}"
                    class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i><span>Kembali</span>
                </a>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.reservations.edit', $row) }}"
                        class="h-10 px-5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center gap-2"><i
                            class="fa-solid fa-pen"></i><span>Edit</span></a>
                    <form action="{{ route('admin.reservations.destroy', $row) }}" method="POST"
                        onsubmit="return confirmDelete(event)">
                        @csrf @method('DELETE')
                        <button
                            class="h-10 px-5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center gap-2"><i
                                class="fa-solid fa-trash"></i><span>Hapus</span></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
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
                })
                .then(res => {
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
