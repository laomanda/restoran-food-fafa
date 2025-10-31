@extends('layouts.admin')
@section('title','Tambah Pengguna')
@section('header','Tambah Pengguna')

@section('content')
<div class="max-w-4xl mx-auto">
    <form action="{{ route('admin.users.store') }}" method="POST"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @csrf

        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-semibold text-slate-900">Form Pengguna Baru</h2>
            <p class="text-sm text-slate-600 mt-1">Lengkapi data pengguna dan tentukan perannya.</p>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('name')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email <span class="text-rose-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('email')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Peran <span class="text-rose-500">*</span></label>
                <select name="role" required class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    <option value="">Pilih Peran</option>
                    <option value="administrator" @selected(old('role')==='administrator')>Administrator</option>
                    <option value="kasir" @selected(old('role')==='kasir')>Kasir</option>
                    <option value="waiter" @selected(old('role')==='waiter')>Waiter</option>
                    <option value="owner" @selected(old('role')==='owner')>Owner</option>
                </select>
                @error('role')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('password')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="{{ route('admin.users.index') }}" class="h-10 px-5 rounded-lg border border-slate-300 bg-white justify-center text-center inline-flex items-center hover:bg-slate-50">Batal</a>
            <button class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95">
                <i class="fa-solid fa-save mr-1"></i> Simpan
            </button>
        </div>
    </form>
</div>

@push('scripts')
@if(session('success'))
<script>Swal.fire({icon:'success',title:@json(session('success')),timer:1600,showConfirmButton:false});</script>
@endif
@endpush
@endsection
