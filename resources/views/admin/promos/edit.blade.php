@extends('layouts.admin')

@section('title','Edit Promo')
@section('header','Promo & Diskon • Edit')

@section('content')
<div class="max-w-5xl mx-auto">
<form action="{{ route('admin.promos.update',$promo) }}" method="POST"
      class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
@csrf @method('PUT')
  <div class="p-6 border-b border-slate-100">
    <h2 class="text-lg font-semibold text-slate-900">Edit Promo</h2>
    <p class="text-sm text-slate-600 mt-1">Perbarui promo <span class="font-medium">{{ $promo->code }}</span>.</p>
  </div>

  <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- LEFT --}}
    <div class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
          Nama Promo <span class="text-rose-500">*</span>
        </label>
        <input name="name" value="{{ old('name',$promo->name) }}" required
               class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
        @error('name')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Kode Promo</label>
        <input name="code" value="{{ old('code',$promo->code) }}" required
               class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
        @error('code')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Tipe</label>
          <select name="type" class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20" required>
            <option value="percentage" @selected(old('type',$promo->type)==='percentage')>Persentase (%)</option>
            <option value="fixed"       @selected(old('type',$promo->type)==='fixed')>Nominal (Rp)</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Nilai</label>
          <input type="number" name="value" value="{{ old('value',$promo->value) }}" min="0" step="0.01" required
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          @error('value')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Min. Belanja</label>
          <input type="number" name="min_amount" value="{{ old('min_amount',$promo->min_amount) }}" min="0" step="1000"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          @error('min_amount')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Batas Pakai</label>
          <input type="number" name="max_uses" value="{{ old('max_uses',$promo->max_uses) }}" min="1" step="1"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20"
                 placeholder="Kosongkan jika tanpa batas">
          @error('max_uses')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Mulai</label>
          <input type="datetime-local" name="starts_at"
                 value="{{ old('starts_at', optional($promo->starts_at)->format('Y-m-d\TH:i')) }}"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          @error('starts_at')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Selesai</label>
          <input type="datetime-local" name="ends_at"
                 value="{{ old('ends_at', optional($promo->ends_at)->format('Y-m-d\TH:i')) }}"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          @error('ends_at')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>

    {{-- RIGHT --}}
    <div class="space-y-4">
      {{-- Status Cepat --}}
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Status Cepat</label>
        <select name="status_mode" class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          <option value="">(Ikuti pengaturan tanggal & aktif)</option>
          <option value="active"   @selected(old('status_mode')==='active')>Aktif sekarang</option>
          <option value="upcoming" @selected(old('status_mode')==='upcoming')>Akan datang</option>
          <option value="expired"  @selected(old('status_mode')==='expired')>Tandai berakhir</option>
          <option value="inactive" @selected(old('status_mode')==='inactive')>Nonaktif</option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Aktif?</label>
          <input type="hidden" name="is_active" value="0">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1"
                   class="rounded border-slate-300 text-gold-leaf focus:ring-gold-leaf/20"
                   @checked(old('is_active',$promo->is_active))>
            <span class="text-sm">Ya</span>
          </label>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Tampilkan di Landing?</label>
          <input type="hidden" name="show_on_landing" value="0">
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="show_on_landing" value="1"
                   class="rounded border-slate-300 text-amber-500 focus:ring-amber-500/20"
                   @checked(old('show_on_landing',$promo->show_on_landing))>
            <span class="text-sm">Ya</span>
          </label>
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Teks Banner (opsional)</label>
        <input name="banner_text" value="{{ old('banner_text',$promo->banner_text) }}"
               class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
        @error('banner_text')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Warna Banner</label>
          <input name="banner_color" value="{{ old('banner_color',$promo->banner_color) }}"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20"
                 placeholder="#f59e0b">
          @error('banner_color')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Prioritas</label>
          <input type="number" name="priority" value="{{ old('priority',$promo->priority) }}" min="0" step="1"
                 class="w-full h-11 rounded-xl border-slate-300 focus:border-gold-leaf focus:ring-gold-leaf/20">
          @error('priority')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>
  </div>

  <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
    <a href="{{ route('admin.promos.index') }}"
       class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">Kembali</a>
    <button class="h-10 px-6 rounded-lg bg-gold-leaf text-dark-shrine font-semibold hover:brightness-95 inline-flex items-center justify-center">
      <i class="fa-solid fa-save mr-2"></i> Simpan Perubahan
    </button>
  </div>
</form>
</div>
@endsection
