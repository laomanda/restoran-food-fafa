@extends('layouts.admin')

@section('title','Detail Promo')
@section('header','Promo & Diskon • Detail')

@php
    $status = $promo->status;
    $chipMap = [
        'active'   => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'upcoming' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'expired'  => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $chip = $chipMap[$status] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
@endphp

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-semibold ring-1 {{ $chip }}">
                    {{ ucfirst($status) }}
                </div>
                <h2 class="mt-2 text-2xl font-semibold text-slate-900 truncate">{{ $promo->name ?? $promo->code }}</h2>
                <div class="mt-1 text-sm text-slate-600">Kode: <span class="font-mono">{{ $promo->code }}</span></div>
                <div class="mt-1 text-sm text-slate-600">Nilai: <span class="font-semibold">{{ $promo->pretty_value }}</span></div>
            </div>
            <div class="text-right">
                <div class="text-sm text-slate-500">Tipe</div>
                <div class="text-2xl font-bold text-slate-900">
                    {{ $promo->type === 'percentage' ? 'Persentase' : 'Nominal' }}
                </div>
            </div>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Periode</div>
                <div class="mt-1 text-slate-800">
                    {{ optional($promo->starts_at)->format('d M Y, H:i') ?: '-' }} s/d
                    {{ optional($promo->ends_at)->format('d M Y, H:i') ?: '-' }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="text-slate-500 text-sm">Syarat & Pemakaian</div>
                <div class="mt-1 text-slate-800">
                    Batas pakai: {{ $promo->max_uses ?? '—' }}<br>
                    Terpakai: {{ $promo->used_count ?? 0 }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4 sm:col-span-2">
                <div class="text-slate-500 text-sm">Visibilitas</div>
                <div class="mt-1 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-medium ring-1
                        {{ $promo->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                        <i class="fa-solid {{ $promo->is_active ? 'fa-circle-check' : 'fa-circle' }} mr-1"></i>
                        {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    @if($promo->show_on_landing)
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-medium ring-1 bg-amber-50 text-amber-700 ring-amber-200">
                            <i class="fa-solid fa-bullhorn mr-1"></i> Tampil di Landing
                        </span>
                    @endif
                </div>

                @if($promo->banner_text)
                    @php
                        $hex = $promo->banner_color ?? '#f59e0b';
                        // 8-digit hex utk transparansi: terakhir '20' ≈ 12.5% alpha
                        $bg  = $hex . '20';
                    @endphp
                    <div class="mt-3">
                        <div class="text-slate-500 text-sm mb-1">Banner</div>
                        <div class="rounded-lg px-3 py-2 font-medium"
                             style="background: {{ $bg }}; color: #1f2937; border: 1px dashed {{ $hex }};">
                            {{ $promo->banner_text }}
                        </div>
                    </div>
                @endif

                @if(!is_null($promo->priority))
                    <div class="mt-3 text-sm text-slate-600">
                        Prioritas: <span class="font-semibold text-slate-800">{{ $promo->priority }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="p-6 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.promos.index') }}"
               class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
                Kembali
            </a>
            <a href="{{ route('admin.promos.edit', $promo) }}"
               class="h-10 px-5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 inline-flex items-center justify-center">
                <i class="fa-solid fa-pen mr-2"></i> Edit
            </a>
            <form action="{{ route('admin.promos.destroy', $promo) }}" method="POST" onsubmit="return delPromo(event)">
                @csrf
                @method('DELETE')
                <button class="h-10 px-5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center">
                    <i class="fa-solid fa-trash mr-2"></i> Hapus
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function delPromo(e){
    e.preventDefault();
    const f = e.target;
    Swal.fire({
        title:'Hapus promo?',
        text:'Tindakan ini tidak dapat dibatalkan.',
        icon:'warning',
        showCancelButton:true,
        confirmButtonColor:'#dc2626',
        cancelButtonColor:'#64748b',
        confirmButtonText:'<i class="fa-solid fa-trash mr-2"></i>Hapus',
        cancelButtonText:'Batal',
        reverseButtons:true
    }).then(res=>{ if(res.isConfirmed) f.submit(); });
    return false;
}
@if(session('success'))
Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});
@endif
</script>
@endpush
