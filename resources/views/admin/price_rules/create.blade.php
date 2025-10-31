@extends('layouts.admin')

@section('title','Tambah Aturan Harga')
@section('header','Operasional • Aturan Harga • Tambah')

@section('content')
<div class="max-w-4xl mx-auto">
<form action="{{ route('admin.price-rules.store') }}" method="POST"
      class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
@csrf
    <div class="p-6 border-b border-slate-100">
        <h2 class="text-lg font-semibold text-slate-900">Aturan Baru</h2>
        <p class="text-sm text-slate-600 mt-1">Berlaku untuk menu, hari, dan rentang waktu tertentu.</p>
    </div>

    <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Menu <span class="text-rose-500">*</span></label>
                <select name="menu_id" required
                        class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    <option value="">Pilih menu…</option>
                    @foreach($menus as $m)
                        <option value="{{ $m->id }}" @selected(old('menu_id')==$m->id)>{{ $m->name }} @if($m->category) ({{ ucfirst($m->category) }}) @endif</option>
                    @endforeach
                </select>
                @error('menu_id')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Hari <span class="text-rose-500">*</span></label>
                <select name="day_of_week" required
                        class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    <option value="">Pilih hari…</option>
                    @foreach($dayMap as $i=>$label)
                        <option value="{{ $i }}" @selected(old('day_of_week')==$i)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('day_of_week')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Mulai <span class="text-rose-500">*</span></label>
                    <input type="time" name="start_time" value="{{ old('start_time') }}" required
                           class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    @error('start_time')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Selesai <span class="text-rose-500">*</span></label>
                    <input type="time" name="end_time" value="{{ old('end_time') }}" required
                           class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    @error('end_time')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga Berlaku <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-600">Rp</span>
                    <input type="number" name="price" value="{{ old('price') }}" min="0" step="1000" required
                           class="w-full h-11 pl-10 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                </div>
                @error('price')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
        <a href="{{ route('admin.price-rules.index') }}"
           class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">Batal</a>
        <button class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center">
            <i class="fa-solid fa-save mr-2"></i> Simpan
        </button>
    </div>
</form>
</div>
@endsection

@push('scripts')
@if(session('success'))
<script>Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});</script>
@endif
@if($errors->any())
<script>Swal.fire({icon:'error',title:'Gagal',text:@json($errors->first())});</script>
@endif
@endpush
