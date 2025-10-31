@extends('layouts.admin')
@section('title','Operasional • Edit Meja')
@section('header','Operasional • Edit Meja')

@section('content')
<div class="max-w-3xl mx-auto">
    <form action="{{ route('admin.tables.update',$table) }}" method="POST"
          class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        @csrf @method('PUT')

        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-semibold text-slate-900">Edit Meja</h2>
            <p class="text-sm text-slate-600 mt-1">Perbarui data meja {{ $table->code }}</p>
        </div>

        <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kode Meja</label>
                    <input type="text" name="code" value="{{ old('code',$table->code) }}" required
                           class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                    @error('code') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama (opsional)</label>
                    <input type="text" name="name" value="{{ old('name',$table->name) }}"
                           class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                    @error('name') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kapasitas</label>
                    <input type="number" name="capacity" min="1" value="{{ old('capacity',$table->capacity) }}" required
                           class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition">
                    @error('capacity') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring focus:ring-gold-leaf/20 transition" required>
                        <option value="tersedia" @selected(old('status',$table->status)==='tersedia')>Tersedia</option>
                        <option value="terisi"   @selected(old('status',$table->status)==='terisi')>Terisi</option>
                        <option value="dibooking"@selected(old('status',$table->status)==='dibooking')>Dipesan</option>
                    </select>
                    @error('status') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
            <a href="{{ route('admin.tables.index') }}"
               class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition inline-flex items-center justify-center font-medium">
                <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
            </a>
            <button type="submit" class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 transition inline-flex items-center justify-center gap-2">
                <i class="fa-solid fa-save"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

@push('scripts')
@if(session('success'))
<script>
    Swal.fire({ icon:'success', title:'Berhasil!', text:@json(session('success')), timer:2000, showConfirmButton:false, toast:true, position:'top-end' });
</script>
@endif
@endpush
@endsection
