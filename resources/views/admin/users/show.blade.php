@extends('layouts.admin')

@section('title','Detail Promo')
@section('header','Promo & Diskon • Detail')

@php
    $chipMap = [
        'active'   => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'upcoming' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'expired'  => 'bg-rose-50 text-rose-700 ring-rose-200',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $status = $promo->status;
    $chip   = $chipMap[$status] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
@endphp

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Header --}}
        <div class="p-6 border-b border-slate-100 flex items-start gap-4">
            <div class="shrink-0 w-14 h-14 rounded-2xl grid place-items-center text-2xl font-bold ring-1 ring-slate-200"
                 style="background: {{ $promo->banner_color ?: '#f8fafc' }}20; color:#1f2937;">
                %
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xl font-semibold text-slate-900 truncate">{{ $promo->name ?? 'Tanpa Nama' }}</h2>
                    <span class="inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 {{ $chip }}">
                        {{ ucfirst($status) }}
                    </span>
                </div>
                <div class="mt-1 text-slate-700">
                    Kode: <span class="font-mono">{{ $promo->code }}</span> •
                    Tipe: {{ $promo->type==='percentage'?'Persen':'Nominal' }} •
                    Nilai: <span class="font-semibold">{{ $promo->pretty_value }}</span>
                </div>
                @if($promo->banner_text)
                    <div class="mt-1 text-sm"
                         style="color:{{ $promo->banner_color ?: '#f59e0b' }}">
                        <i class="fa-solid fa-bullhorn mr-1"></i>{{ $promo->banner_text }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Body --}}
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-slate-500 text-sm">Periode</div>
                    <div class="text-slate-800">
                        Mulai: {{ optional($promo->starts_at)->format('d M Y H:i') ?: '—' }}<br>
                        Selesai: {{ optional($promo->ends_at)->format('d M Y H:i') ?: '—' }}
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-slate-500 text-sm">Batas & Pemakaian</div>
                    <div class="text-slate-800">
                        Min. Belanja: {{ $promo->min_amount ? 'Rp '.number_format($promo->min_amount,0,',','.') : '—' }}<br>
                        Maks. Pakai: {{ $promo->max_uses ?? '—' }}<br>
                        Terpakai: {{ $promo->used_count ?? 0 }}
                    </div>
                </div>
            </div>
            <div class="space-y-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-slate-500 text-sm">Flags</div>
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <span class="inline-flex items-center justify-center gap-1.5 px-2.5 h-8 rounded-lg text-xs font-medium ring-1
                            {{ $promo->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                            <i class="fa-solid {{ $promo->is_active?'fa-circle-check':'fa-circle' }}"></i>
                            {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <span class="inline-flex items-center justify-center gap-1.5 px-2.5 h-8 rounded-lg text-xs font-medium ring-1
                            {{ $promo->show_on_landing ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                            <i class="fa-solid fa-bullhorn"></i>
                            {{ $promo->show_on_landing ? 'Landing: Ya' : 'Landing: Tidak' }}
                        </span>
                        <span class="inline-flex items-center justify-center gap-1.5 px-2.5 h-8 rounded-lg text-xs font-medium ring-1 bg-white text-slate-700 ring-slate-200">
                            Prioritas: {{ $promo->priority ?? 0 }}
                        </span>
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-slate-500 text-sm">Dibuat / Diubah</div>
                    <div class="text-slate-800">
                        Dibuat: {{ optional($promo->created_at)->format('d M Y H:i') }}<br>
                        Diubah: {{ optional($promo->updated_at)->format('d M Y H:i') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer actions --}}
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
            <a href="{{ route('admin.promos.index') }}"
               class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
               <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
            </a>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.promos.edit',$promo) }}"
                   class="h-10 px-5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center">
                   <i class="fa-solid fa-pen mr-2"></i> Edit
                </a>
                <form action="{{ route('admin.promos.destroy',$promo) }}" method="POST" onsubmit="return delPromo(event)">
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
function delPromo(e){
    e.preventDefault();
    const form = e.target;
    Swal.fire({
        title:'Hapus promo ini?',
        text:'Tindakan ini tidak dapat dibatalkan.',
        icon:'warning',
        showCancelButton:true,
        confirmButtonColor:'#dc2626',
        cancelButtonColor:'#64748b',
        confirmButtonText:'<i class="fa-solid fa-trash mr-2"></i>Hapus',
        cancelButtonText:'Batal',
        reverseButtons:true
    }).then(res=>{ if(res.isConfirmed) form.submit(); });
    return false;
}
@if(session('success'))
Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});
@endif
@if(session('error'))
Swal.fire({icon:'error',title:'Gagal',text:@json(session('error'))});
@endif
</script>
@endpush
