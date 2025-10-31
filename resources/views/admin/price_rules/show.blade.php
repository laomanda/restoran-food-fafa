@extends('layouts.admin')

@section('title','Detail Aturan Harga')
@section('header','Operasional • Aturan Harga • Detail')

@php
    $fmt = fn($n)=>'Rp '.number_format((float)$n,0,',','.');
    $dayLabel = $dayMap[$priceRule->day_of_week] ?? '—';
@endphp

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-semibold text-slate-900">
                {{ $priceRule->menu->name ?? '—' }}
            </h2>
            <p class="text-sm text-slate-600 mt-1">Kategori: {{ ucfirst($priceRule->menu->category ?? '—') }}</p>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-lg bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Hari</div>
                <div class="text-slate-800 font-semibold">{{ $dayLabel }}</div>
            </div>
            <div class="rounded-lg bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Harga Berlaku</div>
                <div class="text-slate-800 font-semibold">{{ $fmt($priceRule->price) }}</div>
            </div>
            <div class="rounded-lg bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Waktu</div>
                <div class="text-slate-800 font-semibold">{{ substr($priceRule->start_time,0,5) }} – {{ substr($priceRule->end_time,0,5) }}</div>
            </div>
            <div class="rounded-lg bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Dibuat</div>
                <div class="text-slate-800 font-semibold">{{ optional($priceRule->created_at)->format('d M Y, H:i') }}</div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
            <a href="{{ route('admin.price-rules.index') }}"
               class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">Kembali</a>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.price-rules.edit',$priceRule) }}"
                   class="h-10 px-5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center">
                    <i class="fa-solid fa-pen mr-2"></i> Edit
                </a>
                <form action="{{ route('admin.price-rules.destroy',$priceRule) }}" method="POST" onsubmit="return delRule(event)">
                    @csrf @method('DELETE')
                    <button type="submit"
                        class="h-10 px-5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center">
                        <i class="fa-solid fa-trash mr-2"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function delRule(e){
    e.preventDefault();
    const form = e.target;
    Swal.fire({
        title: 'Hapus aturan ini?',
        text: 'Tindakan ini tidak dapat dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
    }).then(res=>{ if(res.isConfirmed) form.submit(); });
    return false;
}
@if(session('success'))
    Swal.fire({icon:'success', title:@json(session('success')), timer:1500, showConfirmButton:false});
@endif
</script>
@endpush
