@extends('layouts.admin')
@section('title','Operasional • Detail Meja')
@section('header','Operasional • Detail Meja')

@php
    $statusBadge = [
        'tersedia' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'terisi'   => 'bg-amber-50 text-amber-700 ring-amber-200',
        'dibooking'=> 'bg-sky-50 text-sky-700 ring-sky-200',
        ''         => 'bg-slate-50 text-slate-700 ring-slate-200',
    ];
    $badge = $statusBadge[$table->status] ?? $statusBadge[''];
@endphp

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-start justify-between">
            <div>
                <div class="text-xs uppercase tracking-wider text-slate-500">Kode Meja</div>
                <h2 class="text-2xl font-bold text-slate-900 mt-1">{{ $table->code }}</h2>
                @if($table->name)
                    <div class="text-slate-700 mt-1"><i class="fa-regular fa-rectangle-list mr-2"></i>{{ $table->name }}</div>
                @endif
                <div class="text-slate-600 mt-1"><i class="fa-solid fa-user-group mr-2"></i> Kapasitas: <span class="font-semibold">{{ $table->capacity }}</span> orang</div>
            </div>
            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium ring-1 {{ $badge }}">
                <i class="fa-solid fa-circle"></i> {{ ucfirst($table->status) }}
            </span>
        </div>

        <div class="p-6 flex items-center gap-3">
            <a href="{{ route('admin.tables.edit',$table) }}" class="h-10 px-5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 inline-flex items-center gap-2 font-medium">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            @if(Route::has('admin.tables.toggleStatus'))
            <form action="{{ route('admin.tables.toggleStatus',$table) }}" method="POST" onsubmit="return confirmToggle(event)">
                @csrf @method('PATCH')
                <button type="submit" class="h-10 px-5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 inline-flex items-center gap-2 font-medium">
                    <i class="fa-solid fa-repeat"></i> Ubah Status
                </button>
            </form>
            @endif
            <a href="{{ route('admin.tables.index') }}" class="ml-auto h-10 px-5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 font-medium">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
function confirmToggle(e){
    e.preventDefault();
    const form = e.target;
    Swal.fire({
        title: 'Ubah Status Meja?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0f172a',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Ubah',
        cancelButtonText: 'Batal',
    }).then(res=>{ if(res.isConfirmed) form.submit(); });
    return false;
}
</script>
@endpush
@endsection
