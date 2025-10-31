@extends('layouts.admin')

@section('title', 'Buat Token QR')
@section('header', 'QR & Reservasi • Buat Token')

@section('content')
    <div class="max-w-3xl mx-auto">
        <form action="{{ route('admin.qr-tokens.store') }}" method="POST"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @csrf
            <div class="p-6 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-900">Token QR Baru</h2>
                <p class="text-sm text-slate-600 mt-1">Pilih meja dan masa berlaku (opsional).</p>
            </div>

            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Meja <span
                            class="text-rose-500">*</span></label>
                    <select name="table_id" required
                        class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
                        <option value="">Pilih meja…</option>
                        @foreach ($tables as $tb)
                            <option value="{{ $tb->id }}">{{ $tb->code }}</option>
                        @endforeach
                    </select>
                    @error('table_id')
                        <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Masa berlaku (hari)</label>
                    <input type="number" name="days" min="1" max="365"
                        class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20"
                        placeholder="Kosongkan jika tanpa kadaluarsa">
                    @error('days')
                        <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.qr-tokens.index') }}"
                    class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">Batal</a>
                <button
                    class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center">
                    <i class="fa-solid fa-save mr-2"></i> Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
