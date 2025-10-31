@extends('layouts.admin')

@section('title', 'Buat Reservasi')
@section('header', 'QR & Reservasi • Buat Reservasi')

@section('content')
    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.reservations.store') }}" method="POST"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @csrf
            <div class="p-6 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-900">Reservasi Baru</h2>
                <p class="text-sm text-slate-600 mt-1">Isi data tamu dan jadwal reservasi.</p>
            </div>

            <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama <span
                                class="text-rose-500">*</span></label>
                        <input name="name" value="{{ old('name') }}" required
                            class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                        @error('name')
                            <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Telepon <span
                                    class="text-rose-500">*</span></label>
                            <input name="phone" value="{{ old('phone') }}" required
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                            @error('phone')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                            <input name="email" type="email" value="{{ old('email') }}"
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                            @error('email')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal <span
                                    class="text-rose-500">*</span></label>
                            <input type="date" name="slot_date" value="{{ old('slot_date') }}" required
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                            @error('slot_date')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Jam <span
                                    class="text-rose-500">*</span></label>
                            <input type="time" name="slot_time" value="{{ old('slot_time') }}" required
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                            @error('slot_time')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Orang <span
                                    class="text-rose-500">*</span></label>
                            <input type="number" name="people" min="1" value="{{ old('people', 2) }}" required
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                            @error('people')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Meja</label>
                            <select name="table_id"
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                                <option value="">— Belum tentukan —</option>
                                @foreach ($tables as $tb)
                                    <option value="{{ $tb->id }}" @selected(old('table_id') == $tb->id)>{{ $tb->code }}
                                    </option>
                                @endforeach
                            </select>
                            @error('table_id')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                            <select name="status"
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" @selected(old('status', 'pending') === $s)>
                                        {{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                            <input name="note" value="{{ old('note') }}"
                                class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20"
                                placeholder="Opsional">
                            @error('note')
                                <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.reservations.index') }}"
                    class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">Batal</a>
                <button
                    class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center">
                    <i class="fa-solid fa-save mr-2"></i> Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
