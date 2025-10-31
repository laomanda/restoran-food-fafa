@extends('layouts.admin')
@section('title','Edit Pelanggan')
@section('header','Edit Pelanggan')

@section('content')
<div class="max-w-4xl mx-auto">
  <form action="{{ route('admin.customers.update',$customer) }}" method="POST"
        class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    @csrf @method('PUT')

    <div class="p-6 border-b border-slate-100">
      <h2 class="text-lg font-semibold text-slate-900">Edit Data Pelanggan</h2>
    </div>

    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium mb-1">Nama <span class="text-rose-500">*</span></label>
          <input type="text" name="name" value="{{ old('name',$customer->name) }}" required
                 class="w-full rounded-lg border-slate-300 focus:ring-gold-leaf/20 focus:border-gold-leaf">
          @error('name')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Telepon <span class="text-rose-500">*</span></label>
          <input type="text" name="phone" value="{{ old('phone',$customer->phone) }}" required
                 class="w-full rounded-lg border-slate-300 focus:ring-gold-leaf/20 focus:border-gold-leaf">
          @error('phone')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Jenis Kelamin</label>
          <select name="gender" class="w-full rounded-lg border-slate-300 focus:ring-gold-leaf/20 focus:border-gold-leaf">
            <option value="">— Pilih —</option>
            <option value="L" @selected(old('gender',$customer->gender)==='L')>Laki-laki</option>
            <option value="P" @selected(old('gender',$customer->gender)==='P')>Perempuan</option>
          </select>
          @error('gender')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <label class="inline-flex items-center gap-2">
          <input type="checkbox" name="is_member" value="1"
                 class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600/20"
                 @checked(old('is_member',$customer->is_member))>
          <span class="text-sm">Member</span>
        </label>
      </div>

      <div>
        <label class="block text-sm font-medium mb-1">Alamat</label>
        <textarea name="address" rows="8"
                  class="w-full rounded-lg border-slate-300 focus:ring-gold-leaf/20 focus:border-gold-leaf"
                  placeholder="Alamat lengkap (opsional)">{{ old('address',$customer->address) }}</textarea>
        @error('address')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
      <div class="flex gap-2">
        <a href="{{ route('admin.customers.index') }}"
           class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
          Kembali
        </a>
        <a href="{{ route('admin.customers.show',$customer) }}"
           class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
          Detail
        </a>
      </div>
      <button type="submit"
        class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center">
        Simpan Perubahan
      </button>
    </div>
  </form>
</div>
@endsection
