@extends('layouts.admin')

@section('title','Edit Pengguna')
@section('header','Pengguna & Peran • Edit')

@php
    $roles = [
        'administrator' => 'Administrator',
        'kasir'         => 'Kasir',
        'waiter'        => 'Waiter',
        'owner'         => 'Owner',
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto">
    <form action="{{ route('admin.users.update',$user) }}" method="POST"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-semibold text-slate-900">Edit Pengguna</h2>
            <p class="text-sm text-slate-600 mt-1">Perbarui data untuk <span class="font-medium">{{ $user->name }}</span>.</p>
        </div>

        <div class="p-6 space-y-5">
            {{-- Nama --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama</label>
                <input type="text" name="name" value="{{ old('name',$user->name) }}" required
                       class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('name') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Email --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email',$user->email) }}" required
                       class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('email') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Peran --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Peran</label>
                <select name="role" required
                        class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                    @foreach($roles as $k => $v)
                        <option value="{{ $k }}" @selected(old('role',$user->role)===$k)>{{ $v }}</option>
                    @endforeach
                </select>
                @error('role') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Password (opsional) --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password Baru (opsional)</label>
                <input type="password" name="password" minlength="6" autocomplete="new-password"
                       class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                @error('password') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
                <p class="text-xs text-slate-500 mt-1">Kosongkan jika tidak ingin mengubah password.</p>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
            <a href="{{ route('admin.users.index') }}"
               class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 justify-center text-center inline-flex items-center">Kembali</a>
            <button type="submit"
                    class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95">
                <i class="fa-solid fa-save mr-2"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

@push('scripts')
@if(session('success'))
<script>Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});</script>
@endif
@endpush
@endsection
